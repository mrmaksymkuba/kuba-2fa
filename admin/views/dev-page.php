<?php
/**
 * For Developers page: public API and hooks.
 *
 * @package Kuba2FA
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$check_code = <<<'CODE'
if ( kuba2fa_is_enabled( $user_id ) ) {
	// The user has at least one method ready to verify.
}

$labels = kuba2fa_methods( $user_id );
// array( 'Authenticator app (TOTP)', 'Static password' )
CODE;

$custom_login = <<<'CODE'
// Your own login handler, after the password has been verified.
if ( $user instanceof WP_User && kuba2fa_is_enabled( $user->ID ) ) {
	if ( ! kuba2fa_check_code( $user->ID, $code ) ) {
		return new WP_Error( 'two_factor', 'Enter a valid code.' );
	}
}

// Then, optionally, remember this browser:
kuba2fa_trust_device( $user );
CODE;

$trust = <<<'CODE'
// Stop trusting the current browser (e.g. from a "sign out everywhere" action).
kuba2fa_forget_device();

// Change the 90-day window:
add_filter( 'kuba2fa_trust_days', function () {
	return 30;
} );
CODE;

$email = <<<'CODE'
// Send a code to the user's email, bypassing the one-minute cooldown.
kuba2fa_send_email_code( $user );
CODE;

$prompt = <<<'PROMPT'
You are integrating the WordPress plugin "Kuba's 2FA – TOTP, Email OTP, Static OTP" (slug kuba-2fa) into a theme, a plugin, or a custom login flow.

Public API (safe to call after plugins_loaded; guard with function_exists if the plugin is optional):

- kuba2fa_is_enabled( int $user_id ): bool — the user has at least one second factor ready.
- kuba2fa_methods( int $user_id ): string[] — human labels of the enabled methods.
- kuba2fa_check_code( int $user_id, string $code ): bool — verifies a TOTP code, an email code, the static password, or an unused backup code. Replay protection included.
- kuba2fa_send_email_code( WP_User $user ): bool — sends a fresh email code, ignoring the cooldown.
- kuba2fa_trust_device( WP_User $user ): void — marks the current browser trusted for 90 days (filter kuba2fa_trust_days changes the window).
- kuba2fa_forget_device(): void — drops the trust of the current browser.

Actions:
- kuba2fa_verified( int $user_id, string $method )
- kuba2fa_user_enabled( int $user_id, string $method )
- kuba2fa_user_disabled( int $user_id, string $method )
- kuba2fa_device_trusted( int $user_id, int $expires )

Filters:
- kuba2fa_providers — array of \Kuba2FA\Providers\Provider instances; add your own second factor by extending that class.
- kuba2fa_trust_days — trusted-device window in days.

Rules you must follow while writing the code:

1. Sanitize every input (sanitize_text_field, absint), verify a nonce on every form or AJAX request, and escape every output (esc_html, esc_attr, esc_url).
2. Never log, store or email a verification code in plain text.
3. Rate-limit failed attempts in your own flow.
4. Call kuba2fa_check_code() only after the password (or another primary credential) has been verified.
5. Keep the code compatible with PHP 7.4+ and WordPress coding standards; prefix your own functions.
6. Do not modify plugin files, do not copy their internals, use only the public API above.

My task: <describe what you are building here — e.g. "gate the AJAX login of my members area", "require 2FA before a WooCommerce checkout", "add an SMS provider", "show 2FA status in my custom account page">.

Return: a complete, copy-pasteable snippet; list of hooks used; and a short note about the risks you handled (nonce, escaping, rate limiting).
PROMPT;

$provider = <<<'CODE'
class My_Sms_Provider extends \Kuba2FA\Providers\Provider {

	public function slug(): string {
		return 'sms';
	}

	public function label(): string {
		return 'SMS code';
	}

	public function hint(): string {
		return 'the code we texted you';
	}

	public function is_configured( int $user_id ): bool {
		return '' !== (string) get_user_meta( $user_id, 'my_sms_number', true );
	}

	public function verify( int $user_id, string $code ): bool {
		// Check the code your SMS gateway sent for this user.
		return my_sms_gateway_verify( $user_id, $code );
	}

	public function forget( int $user_id ): void {
		delete_user_meta( $user_id, 'my_sms_number' );
	}
}

add_filter( 'kuba2fa_providers', function ( array $providers ): array {
	$providers[] = new My_Sms_Provider();
	return $providers;
} );
CODE;

wp_enqueue_script( 'kuba2fa-dev', KUBA2FA_URL . 'assets/dev.js', array(), KUBA2FA_VERSION, true );
?>
<div class="wrap twofactor-dev">
	<h1><?php esc_html_e( 'For Developers', 'kuba-2fa' ); ?></h1>

	<p class="twofactor-lead">
		<?php esc_html_e( 'Kuba\'s 2FA is not a closed box: the second-factor check can be reused by a theme, a membership plugin, a custom login form or an API endpoint. Everything below is part of the plugin\'s public API and keeps working across updates.', 'kuba-2fa' ); ?>
	</p>

	<h2><?php esc_html_e( 'Check a user', 'kuba-2fa' ); ?></h2>
	<p><?php esc_html_e( 'Two helpers read the state without touching meta keys directly.', 'kuba-2fa' ); ?></p>
	<pre class="twofactor-code"><code><?php echo esc_html( $check_code ); ?></code></pre>

	<h2><?php esc_html_e( 'Gate your own login form', 'kuba-2fa' ); ?></h2>
	<p>
		<?php esc_html_e( 'After your password check, ask for a code with kuba2fa_check_code(). It accepts any enabled method (authenticator app, email code, static password) or a unused backup code, and applies replay protection.', 'kuba-2fa' ); ?>
	</p>
	<pre class="twofactor-code"><code><?php echo esc_html( $custom_login ); ?></code></pre>
	<p class="description">
		<?php esc_html_e( 'Sanitize the submitted code, verify a nonce on your form, and rate-limit failures — exactly as you would for a password.', 'kuba-2fa' ); ?>
	</p>

	<h2><?php esc_html_e( 'Trusted devices', 'kuba-2fa' ); ?></h2>
	<p>
		<?php esc_html_e( 'A browser that passed the check is trusted for 90 days by default. Mark and drop that trust from your own flow.', 'kuba-2fa' ); ?>
	</p>
	<pre class="twofactor-code"><code><?php echo esc_html( $trust ); ?></code></pre>

	<h2><?php esc_html_e( 'Email codes', 'kuba-2fa' ); ?></h2>
	<pre class="twofactor-code"><code><?php echo esc_html( $email ); ?></code></pre>

	<h2><?php esc_html_e( 'Add a second factor of your own', 'kuba-2fa' ); ?></h2>
	<p>
		<?php esc_html_e( 'Extend the provider class and register it with the kuba2fa_providers filter. Your method then appears in the profile screen, the admin user screen, the login step and the API.', 'kuba-2fa' ); ?>
	</p>
	<pre class="twofactor-code"><code><?php echo esc_html( $provider ); ?></code></pre>

	<h2><?php esc_html_e( 'Prompt for an AI assistant', 'kuba-2fa' ); ?></h2>
	<p>
		<?php esc_html_e( 'Paste this into ChatGPT, Claude or any coding assistant, add your task at the end, and it can write an integration without guessing at the API. The prompt already contains the functions, the hooks and the security rules.', 'kuba-2fa' ); ?>
	</p>
	<textarea id="kuba2fa-prompt" class="twofactor-prompt" rows="18" readonly><?php echo esc_textarea( $prompt ); ?></textarea>
	<p>
		<button type="button" class="button" data-copy-target="kuba2fa-prompt" data-copied="<?php esc_attr_e( 'Copied', 'kuba-2fa' ); ?>">
			<?php esc_html_e( 'Copy prompt', 'kuba-2fa' ); ?>
		</button>
	</p>

	<h2><?php esc_html_e( 'Actions and filters', 'kuba-2fa' ); ?></h2>
	<ul class="twofactor-dev-list">
		<li><code>kuba2fa_verified</code> — <code>( int $user_id, string $method )</code> <?php esc_html_e( 'after a successful code check.', 'kuba-2fa' ); ?></li>
		<li><code>kuba2fa_user_enabled</code> — <code>( int $user_id, string $method )</code> <?php esc_html_e( 'when a method is turned on.', 'kuba-2fa' ); ?></li>
		<li><code>kuba2fa_user_disabled</code> — <code>( int $user_id, string $method )</code> <?php esc_html_e( 'when a method is turned off, or "all".', 'kuba-2fa' ); ?></li>
		<li><code>kuba2fa_device_trusted</code> — <code>( int $user_id, int $expires )</code> <?php esc_html_e( 'when a browser is remembered.', 'kuba-2fa' ); ?></li>
		<li><code>kuba2fa_providers</code> — <?php esc_html_e( 'filter the list of second-factor providers.', 'kuba-2fa' ); ?></li>
		<li><code>kuba2fa_trust_days</code> — <?php esc_html_e( 'filter the trusted-device window in days.', 'kuba-2fa' ); ?></li>
	</ul>

	<p class="description">
		<?php esc_html_e( 'Functions live in includes/class-api.php and are guarded with function_exists(), so they are safe to call conditionally. Full examples are in README.md.', 'kuba-2fa' ); ?>
	</p>
</div>
