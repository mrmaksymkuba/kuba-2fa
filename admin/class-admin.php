<?php
/**
 * Menu, settings screen, user list and per-user screen.
 *
 * @package Kuba2FA
 */

declare( strict_types=1 );

namespace Kuba2FA\Admin;

use Kuba2FA\Donate;
use Kuba2FA\Plugin;
use Kuba2FA\Providers;
use Kuba2FA\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin {

	private const PER_PAGE = 20;

	/**
	 * Per-user, per-site "not now" for the support bar: 90 days.
	 */
	private const META_DONATE_HIDDEN = '_twofactor_wp_donate_hidden';

	/**
	 * Last time the daily support notice was shown to this user.
	 */
	private const META_DONATE_NOTICE = '_twofactor_wp_donate_notice';

	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'maybe_nudge' ) );
		add_action( 'admin_notices', array( $this, 'maybe_donate_notice' ) );
		add_action( 'admin_post_twofactor_donate_dismiss', array( $this, 'dismiss_donate' ) );
		add_action( 'admin_post_twofactor_donate_snooze', array( $this, 'snooze_donate_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( KUBA2FA_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		add_filter( 'user_row_actions', array( $this, 'user_row_actions' ), 10, 2 );
	}

	/**
	 * "2FA Settings" next to "Edit" on the WordPress Users screen.
	 *
	 * @param string[] $actions Row action links.
	 * @param \WP_User $user    Row user.
	 * @return string[]
	 */
	public function user_row_actions( array $actions, \WP_User $user ): array {
		if ( ! current_user_can( 'edit_users' ) ) {
			return $actions;
		}

		$link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url(
				add_query_arg(
					array(
						'page' => 'twofactor-wp',
						'user' => (int) $user->ID,
					),
					admin_url( 'admin.php' )
				)
			),
			esc_html__( '2FA Settings', 'kuba-2fa' )
		);

		$result = array();

		foreach ( $actions as $key => $action ) {
			$result[ $key ] = $action;

			if ( 'edit' === $key ) {
				$result['twofactor_wp'] = $link;
			}
		}

		if ( ! isset( $result['twofactor_wp'] ) ) {
			$result['twofactor_wp'] = $link;
		}

		return $result;
	}

	public function menu(): void {
		add_menu_page(
			__( 'Kuba\'s 2FA', 'kuba-2fa' ),
			__( 'Kuba\'s 2FA', 'kuba-2fa' ),
			'edit_users',
			'twofactor-wp',
			array( $this, 'render' ),
			'dashicons-shield',
			71
		);

		add_submenu_page(
			'twofactor-wp',
			__( 'Users', 'kuba-2fa' ),
			__( 'Users', 'kuba-2fa' ),
			'edit_users',
			'twofactor-wp',
			array( $this, 'render' )
		);

		add_submenu_page(
			'twofactor-wp',
			__( 'Settings', 'kuba-2fa' ),
			__( 'Settings', 'kuba-2fa' ),
			'manage_options',
			'twofactor-wp-settings',
			array( $this, 'render_settings' )
		);

		add_submenu_page(
			'twofactor-wp',
			__( 'Support', 'kuba-2fa' ),
			__( 'Support', 'kuba-2fa' ),
			'manage_options',
			'twofactor-wp-donate',
			array( $this, 'render_donate_page' )
		);

		add_submenu_page(
			'twofactor-wp',
			__( 'For Developers', 'kuba-2fa' ),
			__( 'For Developers', 'kuba-2fa' ),
			'manage_options',
			'twofactor-wp-dev',
			array( $this, 'render_dev_page' )
		);

		// Rendered under Profile, outside the profile form: our forms must not
		// be nested inside <form id="your-profile">, or browsers drop them.
		add_users_page(
			__( 'Two-factor authentication', 'kuba-2fa' ),
			__( 'Two-factor authentication', 'kuba-2fa' ),
			'read',
			'twofactor-wp-profile',
			array( $this, 'render_profile_page' )
		);
	}

	public function assets( string $hook ): void {
		$ours = array( 'toplevel_page_twofactor-wp', 'profile.php', 'user-edit.php' );

		if ( ! in_array( $hook, $ours, true ) && false === strpos( $hook, 'twofactor-wp' ) ) {
			return;
		}

		wp_enqueue_style(
			'twofactor-wp',
			KUBA2FA_URL . 'assets/admin.css',
			array(),
			KUBA2FA_VERSION
		);
	}

	public function register_settings(): void {
		register_setting(
			'twofactor_wp',
			Plugin::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array( 'require' => 'none' ),
				'show_in_rest'      => false,
			)
		);

		add_settings_section( 'twofactor_wp_main', '', '__return_null', 'twofactor-wp-settings' );

		add_settings_field(
			'twofactor_wp_require',
			__( 'Who should enable 2FA', 'kuba-2fa' ),
			array( $this, 'field_require' ),
			'twofactor-wp-settings',
			'twofactor_wp_main'
		);
	}

	/**
	 * @param mixed $input Raw form value.
	 * @return array<string, string>
	 */
	public function sanitize( $input ): array {
		$input   = is_array( $input ) ? $input : array();
		$allowed = array( 'none', 'administrators', 'all' );
		$require = isset( $input['require'] ) ? sanitize_key( (string) $input['require'] ) : 'none';

		return array( 'require' => in_array( $require, $allowed, true ) ? $require : 'none' );
	}

	public function field_require(): void {
		$current = (string) Plugin::option( 'require', 'none' );
		$choices = array(
			'none'           => __( 'Nobody (users opt in themselves)', 'kuba-2fa' ),
			'administrators' => __( 'Administrators', 'kuba-2fa' ),
			'all'            => __( 'Everyone', 'kuba-2fa' ),
		);

		printf( '<select name="%1$s[require]" id="twofactor-wp-require">', esc_attr( Plugin::OPTION ) );

		foreach ( $choices as $value => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $value ),
				selected( $current, $value, false ),
				esc_html( $label )
			);
		}

		echo '</select>';

		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Users in this group get a reminder until they set up 2FA. Nobody is locked out for a missing setup — only for a missing code once 2FA is on.', 'kuba-2fa' )
		);
	}

	/**
	 * The support bar: only inside the plugin's screens, never on the rest of
	 * wp-admin, and a click on × hides it for 90 days.
	 */
	public static function render_donate(): void {
		if ( ! Donate::has_any() ) {
			return;
		}

		$hidden_until = (int) get_user_meta( get_current_user_id(), self::META_DONATE_HIDDEN, true );

		if ( time() < $hidden_until ) {
			return;
		}

		require KUBA2FA_DIR . 'admin/views/donate-bar.php';
	}

	public function dismiss_donate(): void {
		check_admin_referer( 'twofactor_donate_dismiss' );

		update_user_meta(
			get_current_user_id(),
			self::META_DONATE_HIDDEN,
			(string) ( time() + 90 * DAY_IN_SECONDS )
		);

		$back = wp_get_referer();

		wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=twofactor-wp' ) );
		exit;
	}

	/**
	 * One admin notice per day, admins only, and never on the plugin's own
	 * screens where the support bar already sits.
	 */
	public function maybe_donate_notice(): void {
		if ( ! current_user_can( 'manage_options' ) || ! Donate::has_any() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen instanceof \WP_Screen && false !== strpos( (string) $screen->id, 'twofactor' ) ) {
			return;
		}

		$user_id = get_current_user_id();
		$last    = (int) get_user_meta( $user_id, self::META_DONATE_NOTICE, true );

		if ( time() - $last < DAY_IN_SECONDS ) {
			return;
		}

		update_user_meta( $user_id, self::META_DONATE_NOTICE, (string) time() );

		$support = admin_url( 'admin.php?page=twofactor-wp-donate' );
		$snooze  = wp_nonce_url(
			admin_url( 'admin-post.php?action=twofactor_donate_snooze' ),
			'twofactor_donate_snooze'
		);
		?>
		<div class="notice notice-info twofactor-donate-notice">
			<p>
				<strong><?php esc_html_e( 'Kuba\'s 2FA', 'kuba-2fa' ); ?></strong> —
				<?php esc_html_e( 'free, no pro tier, no locked features. If it saved you a support ticket, you can chip in.', 'kuba-2fa' ); ?>
				<a class="button button-small" href="<?php echo esc_url( $support ); ?>"><?php esc_html_e( 'Donate', 'kuba-2fa' ); ?></a>
				<a href="<?php echo esc_url( $snooze ); ?>"><?php esc_html_e( 'Not today', 'kuba-2fa' ); ?></a>
			</p>
		</div>
		<?php
	}

	public function snooze_donate_notice(): void {
		check_admin_referer( 'twofactor_donate_snooze' );

		update_user_meta( get_current_user_id(), self::META_DONATE_NOTICE, (string) time() );

		$back = wp_get_referer();

		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}

	/**
	 * One quiet reminder for people the admin asked to enrol.
	 */
	public function maybe_nudge(): void {
		if ( ! current_user_can( 'read' ) ) {
			return;
		}

		$require = (string) Plugin::option( 'require', 'none' );

		if ( 'none' === $require ) {
			return;
		}

		$user = wp_get_current_user();

		if ( ! $user instanceof \WP_User || User::is_enabled( (int) $user->ID ) ) {
			return;
		}

		if ( 'administrators' === $require && ! in_array( 'administrator', (array) $user->roles, true ) ) {
			return;
		}

		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Your site recommends two-factor authentication. It takes about a minute to set up.', 'kuba-2fa' ),
			esc_url( admin_url( 'profile.php#twofactor' ) ),
			esc_html__( 'Set it up on your profile', 'kuba-2fa' )
		);
	}

	/**
	 * @param string[] $links Action links.
	 * @return string[]
	 */
	public function action_links( array $links ): array {
		array_unshift(
			$links,
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'admin.php?page=twofactor-wp-settings' ) ),
				esc_html__( 'Settings', 'kuba-2fa' )
			)
		);

		return $links;
	}

	/**
	 * @param string[] $links Plugin row links.
	 * @param string   $file  Plugin basename.
	 * @return string[]
	 */
	public function row_meta( array $links, string $file ): array {
		if ( plugin_basename( KUBA2FA_FILE ) !== $file || ! Donate::has_any() ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=twofactor-wp-donate' ) ),
			esc_html__( 'Support', 'kuba-2fa' )
		);

		return $links;
	}

	/**
	 * Users list, or one user's screen.
	 */
	public function render(): void {
		if ( ! current_user_can( 'edit_users' ) ) {
			return;
		}

		$user_id = isset( $_GET['user'] ) ? absint( wp_unslash( $_GET['user'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $user_id ) {
			$target = get_user_by( 'id', $user_id );

			if ( ! $target instanceof \WP_User ) {
				wp_die( esc_html__( 'User not found.', 'kuba-2fa' ), 404 );
			}

			require KUBA2FA_DIR . 'admin/views/user-detail.php';

			return;
		}

		$search = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$args = array(
			'number'  => self::PER_PAGE,
			'paged'   => $paged,
			'orderby' => 'login',
			'order'   => 'ASC',
		);

		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}

		$query    = new \WP_User_Query( $args );
		$users    = $query->get_results();
		$total    = (int) $query->get_total();
		$per_page = self::PER_PAGE;

		require KUBA2FA_DIR . 'admin/views/users-list.php';
	}

	public function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		require KUBA2FA_DIR . 'admin/views/settings-page.php';
	}

	public function render_donate_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		require KUBA2FA_DIR . 'admin/views/donate-page.php';
	}

	public function render_dev_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		require KUBA2FA_DIR . 'admin/views/dev-page.php';
	}

	/**
	 * Own screen for one's own methods — a submenu of Profile, so the forms
	 * are not nested inside the profile update form.
	 */
	public function render_profile_page(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$target = wp_get_current_user();

		if ( ! $target instanceof \WP_User ) {
			return;
		}

		Manager::render_methods( $target, 'profile' );
	}
}
