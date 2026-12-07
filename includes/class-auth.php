<?php
/**
 * Login gate: password first, then a separate verification step.
 *
 * The pending login lives in a short-lived transient + HttpOnly cookie.
 * No secret ever travels in a URL, and the step expires after 5 minutes.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Auth {

	public const COOKIE = 'twofactor_wp_pending';

	/**
	 * Remembers a browser that already passed the second factor.
	 */
	public const TRUST_COOKIE = 'secondseal_trusted';

	private const TTL       = 300;
	private const MAX_TRIES = 5;
	private const TRUST_DAYS = 90;

	/**
	 * Set by core when the current request authenticated with an application
	 * password. Those are machine credentials and must not be blocked. We keep
	 * the user ID, not a bare flag: one request may authenticate more than one
	 * account (system.multicall), and the exemption must not leak to others.
	 */
	private static $app_password_user_id = 0;

	public static function hooks(): void {
		add_filter( 'authenticate', array( self::class, 'reset_app_password_marker' ), 19, 3 );
		add_filter( 'authenticate', array( self::class, 'intercept' ), 30, 3 );
		add_filter( 'authenticate', array( self::class, 'block_xmlrpc_auth' ), 31, 3 );
		add_action( 'application_password_did_authenticate', array( self::class, 'mark_app_password' ), 10, 2 );
		add_action( 'login_init', array( self::class, 'maybe_render_step' ) );
		add_action( 'login_enqueue_scripts', array( self::class, 'login_styles' ) );
		add_filter( 'login_message', array( self::class, 'login_notice' ) );
	}

	/**
	 * Runs before core's application-password callback (priority 20) on every
	 * wp_authenticate() call, so a marker from an earlier call in the same
	 * request cannot exempt the next one.
	 *
	 * @param \WP_User|\WP_Error|null $user       Incoming value.
	 * @param string                  $username   Submitted login.
	 * @param string                  $password   Submitted password.
	 * @return \WP_User|\WP_Error|null
	 */
	public static function reset_app_password_marker( $user, $username = '', $password = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		self::$app_password_user_id = 0;

		return $user;
	}

	/**
	 * Core fires this from its own authenticate callback (priority 20), before
	 * our XML-RPC guard runs.
	 *
	 * @param \WP_User $user Authenticated user.
	 * @param array    $item Application password row.
	 */
	public static function mark_app_password( $user, $item ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( $user instanceof \WP_User ) {
			self::$app_password_user_id = (int) $user->ID;
		}
	}

	/**
	 * XML-RPC has no login screen, so a valid password there must not skip the
	 * second factor. Application passwords keep working.
	 *
	 * @param \WP_User|\WP_Error|null $user     Result of the password check.
	 * @param string                  $username Submitted login.
	 * @param string                  $password Submitted password.
	 * @return \WP_User|\WP_Error|null
	 */
	public static function block_xmlrpc_auth( $user, $username, $password ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( ! $user instanceof \WP_User ) {
			// Wrong password: leave the original error untouched, so the
			// response does not reveal that the account uses 2FA.
			return $user;
		}

		if ( ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST ) {
			return $user;
		}

		if ( self::$app_password_user_id === (int) $user->ID ) {
			return $user;
		}

		if ( ! User::is_enabled( (int) $user->ID ) ) {
			return $user;
		}

		return new \WP_Error(
			'secondseal_xmlrpc_2fa',
			__( 'This account uses two-factor authentication. Sign in through the login form, or use an application password.', 'secondseal' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Explains why the user is back on the password form (expired step,
	 * too many wrong codes).
	 */
	public static function login_notice( string $message ): string {
		if ( ! isset( $_GET['twofactor'] ) || ! is_string( $_GET['twofactor'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $message;
		}

		$flag = sanitize_key( wp_unslash( $_GET['twofactor'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$notices = array(
			'expired'  => __( 'The two-factor step expired. Sign in again.', 'secondseal' ),
			'too_many' => __( 'Too many incorrect codes. Sign in again.', 'secondseal' ),
		);

		if ( ! isset( $notices[ $flag ] ) ) {
			return $message;
		}

		return $message . '<p class="message">' . esc_html( $notices[ $flag ] ) . '</p>';
	}

	public static function login_styles(): void {
		if ( ! isset( $_GET['step'] ) || 'verify' !== $_GET['step'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		wp_enqueue_style(
			'secondseal-login',
			SECONDSEAL_URL . 'assets/login.css',
			array(),
			SECONDSEAL_VERSION
		);
	}

	/**
	 * @param \WP_User|\WP_Error|null $user     Result of the password check.
	 * @param string                  $username Submitted login.
	 * @param string                  $password Submitted password.
	 * @return \WP_User|\WP_Error|null
	 */
	public static function intercept( $user, $username, $password ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( ! $user instanceof \WP_User || ! self::is_login_request() ) {
			return $user;
		}

		if ( ! User::is_enabled( (int) $user->ID ) ) {
			return $user;
		}

		// This browser already passed the check within the last 90 days.
		if ( self::is_trusted( $user ) ) {
			return $user;
		}

		$token = self::create_pending( $user );

		if ( '' === $token ) {
			return new \WP_Error( 'twofactor_error', __( 'Could not start the two-factor check. Please try again.', 'secondseal' ) );
		}

		self::set_cookie( $token );
		wp_safe_redirect( add_query_arg( 'step', 'verify', wp_login_url() ) );
		exit;
	}

	/**
	 * Renders and processes the code form. Runs at the very start of
	 * wp-login.php, before any output.
	 */
	public static function maybe_render_step(): void {
		if ( ! isset( $_GET['step'] ) || 'verify' !== $_GET['step'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$token   = self::get_cookie_token();
		$pending = self::get_pending( $token );

		if ( ! is_array( $pending ) ) {
			self::clear_cookie();
			wp_safe_redirect( add_query_arg( 'twofactor', 'expired', wp_login_url() ) );
			exit;
		}

		$user = get_user_by( 'id', (int) $pending['user_id'] );

		if ( ! $user instanceof \WP_User || ! User::is_enabled( (int) $user->ID ) ) {
			self::destroy_pending( $token );
			self::clear_cookie();
			wp_safe_redirect( add_query_arg( 'twofactor', 'expired', wp_login_url() ) );
			exit;
		}

		$email_note = self::maybe_send_email_code( $user );

		$error = '';

		if ( self::is_post() ) {
			$code = isset( $_POST['twofactor_code'] ) && is_string( $_POST['twofactor_code'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- login step, no form nonce exists.
				? (string) wp_unslash( $_POST['twofactor_code'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- codes are compared verbatim.
				: '';

			if ( self::verify_code( (int) $user->ID, $code ) ) {
				self::finish( $user, $pending, $token );
			}

			++$pending['tries'];

			if ( $pending['tries'] >= self::MAX_TRIES ) {
				self::destroy_pending( $token );
				self::clear_cookie();
				wp_safe_redirect( add_query_arg( 'twofactor', 'too_many', wp_login_url() ) );
				exit;
			}

			set_transient( self::pending_key( $token ), $pending, self::TTL );
			$error = __( 'That code did not work. Try again.', 'secondseal' );
		}

		self::render_page( $user, $error, $email_note );
	}

	/**
	 * Any enabled method, then a backup code.
	 */
	public static function verify_code( int $user_id, string $code ): bool {
		$code = trim( $code );

		if ( '' === $code ) {
			return false;
		}

		foreach ( Providers::enabled_for( $user_id ) as $provider ) {
			if ( $provider->accepts( $code ) && $provider->verify( $user_id, $code ) ) {
				/** Fires after a successful second-factor check. */
				do_action( 'secondseal_verified', $user_id, $provider->slug() );

				return true;
			}
		}

		if ( User::consume_backup_code( $user_id, $code ) ) {
			/** Fires after a successful second-factor check. */
			do_action( 'secondseal_verified', $user_id, 'backup' );

			return true;
		}

		return false;
	}

	/**
	 * Sends a code on entering the step, or a new one on the resend link.
	 * Returns a human note for the form.
	 */
	private static function maybe_send_email_code( \WP_User $user ): string {
		$provider = Providers::get( 'email' );

		if ( ! $provider instanceof Providers\Provider || ! $provider->is_enabled( (int) $user->ID ) ) {
			return '';
		}

		$resend = isset( $_GET['resend'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$sent = Mailer::send( $user, $resend );

		if ( $resend && ! $sent ) {
			return __( 'Please wait a minute before asking for another code.', 'secondseal' );
		}

		if ( ! $sent ) {
			return __( 'The email code could not be sent. Use another method.', 'secondseal' );
		}

		return sprintf(
			/* translators: %s: masked email address. */
			__( 'We emailed a code to %s.', 'secondseal' ),
			Mailer::mask_email( (string) $user->user_email )
		);
	}

	private static function finish( \WP_User $user, array $pending, string $token ): void {
		self::destroy_pending( $token );
		self::clear_cookie();

		wp_set_auth_cookie( (int) $user->ID, ! empty( $pending['remember'] ), is_ssl() );

		/** This action is documented in wp-includes/user.php */
		do_action( 'wp_login', $user->user_login, $user );

		self::remember_device( $user );

		$redirect = ! empty( $pending['redirect'] ) ? $pending['redirect'] : admin_url();

		wp_safe_redirect( $redirect );
		exit;
	}

	private static function create_pending( \WP_User $user ): string {
		$token = bin2hex( random_bytes( 32 ) );

		$redirect = '';

		if ( isset( $_REQUEST['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$redirect = esc_url_raw( wp_unslash( (string) $_REQUEST['redirect_to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		$data = array(
			'user_id'  => (int) $user->ID,
			'remember' => ! empty( $_POST['rememberme'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'redirect' => $redirect,
			'tries'    => 0,
		);

		return set_transient( self::pending_key( $token ), $data, self::TTL ) ? $token : '';
	}

	private static function pending_key( string $token ): string {
		return 'twofactor_wp_pending_' . hash( 'sha256', $token );
	}

	/**
	 * @return array<string, mixed>|false
	 */
	private static function get_pending( string $token ) {
		if ( '' === $token ) {
			return false;
		}

		return get_transient( self::pending_key( $token ) );
	}

	private static function destroy_pending( string $token ): void {
		if ( '' !== $token ) {
			delete_transient( self::pending_key( $token ) );
		}
	}

	/**
	 * Only the real login form triggers the second step: XML-RPC, REST and
	 * WP-CLI authenticate without cookies and would break otherwise.
	 */
	private static function is_login_request(): bool {
		return isset( $GLOBALS['pagenow'] )
			&& 'wp-login.php' === $GLOBALS['pagenow']
			&& self::is_post()
			&& ! defined( 'XMLRPC_REQUEST' )
			&& ! defined( 'REST_REQUEST' )
			&& ! defined( 'WP_CLI' );
	}

	/**
	 * Kept as one helper so the request method is sanitized in a single place.
	 */
	private static function is_post(): bool {
		return isset( $_SERVER['REQUEST_METHOD'] )
			&& 'POST' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) );
	}

	private static function get_cookie_token(): string {
		if ( empty( $_COOKIE[ self::COOKIE ] ) || ! is_string( $_COOKIE[ self::COOKIE ] ) ) {
			return '';
		}

		$raw   = sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) );
		$token = (string) preg_replace( '/[^a-f0-9]/', '', $raw );

		return strlen( $token ) >= 32 ? $token : '';
	}

	/**
	 * True when this browser holds a valid, unexpired, correctly signed
	 * trust cookie for the user. The signature includes the password hash,
	 * so a password change invalidates every trusted device at once.
	 */
	public static function is_trusted( \WP_User $user ): bool {
		$raw = self::get_trust_cookie();

		if ( '' === $raw ) {
			return false;
		}

		$parts = explode( '|', $raw );

		if ( 3 !== count( $parts ) ) {
			return false;
		}

		list( $user_id, $expires, $mac ) = $parts;

		if ( (int) $user_id !== (int) $user->ID || (int) $expires < time() ) {
			return false;
		}

		return hash_equals( self::trust_mac( (int) $user->ID, (int) $expires, (string) $user->user_pass ), $mac );
	}

	public static function forget_trusted(): void {
		self::cookie( self::TRUST_COOKIE, '', time() - 3600 );
	}

	private static function remember_device( \WP_User $user ): void {
		$days    = max( 1, (int) apply_filters( 'secondseal_trust_days', self::TRUST_DAYS ) );
		$expires = time() + $days * DAY_IN_SECONDS;
		$value   = $user->ID . '|' . $expires . '|' . self::trust_mac( (int) $user->ID, $expires, (string) $user->user_pass );

		self::cookie( self::TRUST_COOKIE, $value, $expires );

		/** Fires when a browser is remembered for the trust period. */
		do_action( 'secondseal_device_trusted', (int) $user->ID, $expires );
	}

	/**
	 * Public wrapper: lets integrations mark the browser after their own check.
	 */
	public static function trust_device( \WP_User $user ): void {
		self::remember_device( $user );
	}

	private static function trust_mac( int $user_id, int $expires, string $password_hash ): string {
		return hash_hmac(
			'sha256',
			$user_id . '|' . $expires,
			wp_salt( 'auth' ) . '|secondseal-trust|' . $password_hash
		);
	}

	private static function get_trust_cookie(): string {
		if ( empty( $_COOKIE[ self::TRUST_COOKIE ] ) || ! is_string( $_COOKIE[ self::TRUST_COOKIE ] ) ) {
			return '';
		}

		return sanitize_text_field( wp_unslash( $_COOKIE[ self::TRUST_COOKIE ] ) );
	}

	private static function set_cookie( string $token ): void {
		self::cookie( self::COOKIE, $token, time() + self::TTL );
	}

	private static function clear_cookie(): void {
		self::cookie( self::COOKIE, '', time() - 3600 );
	}

	private static function cookie( string $name, string $value, int $expires ): void {
		$path = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';

		if ( PHP_VERSION_ID >= 70300 ) {
			setcookie(
				$name,
				$value,
				array(
					'expires'  => $expires,
					'path'     => $path,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);

			return;
		}

		setcookie( $name, $value, $expires, $path . '; samesite=Lax', '', is_ssl(), true );
	}

	private static function render_page( \WP_User $user, string $error = '', string $email_note = '' ): void {
		$endpoint = add_query_arg( 'step', 'verify', wp_login_url() );
		$wp_error = '' === $error ? null : new \WP_Error( 'twofactor_failed', $error );

		login_header( __( 'Two-factor verification', 'secondseal' ), '', $wp_error );

		?>
		<form name="twofactorform" id="loginform" method="post" action="<?php echo esc_url( $endpoint ); ?>">
			<p class="twofactor-intro"><?php esc_html_e( 'Finish signing in with one of these:', 'secondseal' ); ?></p>

			<?php if ( array() !== Providers::enabled_for( (int) $user->ID ) ) : ?>
				<ul class="twofactor-methods">
					<?php foreach ( Providers::enabled_for( (int) $user->ID ) as $provider ) : ?>
						<li><?php echo esc_html( $provider->hint() ); ?></li>
					<?php endforeach; ?>
					<li><?php esc_html_e( 'a backup code', 'secondseal' ); ?></li>
				</ul>
			<?php endif; ?>

			<p class="twofactor-note">
				<?php esc_html_e( 'After a successful check this browser is trusted for 90 days.', 'secondseal' ); ?>
			</p>

			<p>
				<label for="twofactor_code"><?php esc_html_e( 'Verification code', 'secondseal' ); ?></label>
				<input type="text" name="twofactor_code" id="twofactor_code" class="input" value="" size="20" autocomplete="one-time-code" autofocus />
			</p>

			<?php if ( '' !== $email_note ) : ?>
				<p class="twofactor-note"><?php echo esc_html( $email_note ); ?></p>
			<?php endif; ?>

			<p class="submit">
				<input type="submit" name="wp-submit" id="wp-submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Verify', 'secondseal' ); ?>" />
			</p>
		</form>

		<p id="nav">
			<a href="<?php echo esc_url( wp_login_url() ); ?>"><?php esc_html_e( 'Back to log in', 'secondseal' ); ?></a>
			<?php if ( '' !== $email_note && false !== strpos( $email_note, '@' ) ) : ?>
				|
				<a href="<?php echo esc_url( add_query_arg( array( 'step' => 'verify', 'resend' => '1' ), wp_login_url() ) ); ?>">
					<?php esc_html_e( 'Send a new email code', 'secondseal' ); ?>
				</a>
			<?php endif; ?>
		</p>
		<?php

		login_footer();

		// login_footer() does not stop the request: without this exit
		// wp-login.php renders the regular login form right below our page.
		exit;
	}
}
