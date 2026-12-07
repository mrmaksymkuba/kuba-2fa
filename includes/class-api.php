<?php
/**
 * Public API for themes and plugins.
 *
 * Every function is guarded with function_exists(), so a second copy of the
 * plugin cannot fatally redeclare them. Docs: 2FA with WP → For Developers.
 *
 * @package SecondSeal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'secondseal_is_enabled' ) ) {
	/**
	 * True when the user has at least one second factor ready to verify.
	 */
	function secondseal_is_enabled( int $user_id ): bool {
		return \SecondSeal\User::is_enabled( $user_id );
	}
}

if ( ! function_exists( 'secondseal_methods' ) ) {
	/**
	 * Human labels of the user's enabled methods.
	 *
	 * @return string[]
	 */
	function secondseal_methods( int $user_id ): array {
		return \SecondSeal\Providers::labels_for( $user_id );
	}
}

if ( ! function_exists( 'secondseal_check_code' ) ) {
	/**
	 * Verifies a code from any enabled method (TOTP, email, static password)
	 * and consumes a backup code if that is what was submitted. Use it after
	 * your own password check to gate a custom login form.
	 *
	 * Replay protection is applied, and the secondseal_verified action fires.
	 */
	function secondseal_check_code( int $user_id, string $code ): bool {
		return \SecondSeal\Auth::verify_code( $user_id, $code );
	}
}

if ( ! function_exists( 'secondseal_send_email_code' ) ) {
	/**
	 * Sends a fresh email one-time code, ignoring the resend cooldown.
	 */
	function secondseal_send_email_code( \WP_User $user ): bool {
		return \SecondSeal\Mailer::send( $user, true );
	}
}

if ( ! function_exists( 'secondseal_trust_device' ) ) {
	/**
	 * Marks the current browser as trusted for the configured period
	 * (90 days by default). Call it only after a successful code check.
	 */
	function secondseal_trust_device( \WP_User $user ): void {
		\SecondSeal\Auth::trust_device( $user );
	}
}

if ( ! function_exists( 'secondseal_forget_device' ) ) {
	/**
	 * Drops the trust cookie of the current browser.
	 */
	function secondseal_forget_device(): void {
		\SecondSeal\Auth::forget_trusted();
	}
}
