<?php
/**
 * Public API for themes and plugins.
 *
 * Every function is guarded with function_exists(), so a second copy of the
 * plugin cannot fatally redeclare them. Docs: 2FA with WP → For Developers.
 *
 * @package Kuba2FA
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'kuba2fa_is_enabled' ) ) {
	/**
	 * True when the user has at least one second factor ready to verify.
	 */
	function kuba2fa_is_enabled( int $user_id ): bool {
		return \Kuba2FA\User::is_enabled( $user_id );
	}
}

if ( ! function_exists( 'kuba2fa_methods' ) ) {
	/**
	 * Human labels of the user's enabled methods.
	 *
	 * @return string[]
	 */
	function kuba2fa_methods( int $user_id ): array {
		return \Kuba2FA\Providers::labels_for( $user_id );
	}
}

if ( ! function_exists( 'kuba2fa_check_code' ) ) {
	/**
	 * Verifies a code from any enabled method (TOTP, email, static password)
	 * and consumes a backup code if that is what was submitted. Use it after
	 * your own password check to gate a custom login form.
	 *
	 * Replay protection is applied, and the kuba2fa_verified action fires.
	 */
	function kuba2fa_check_code( int $user_id, string $code ): bool {
		return \Kuba2FA\Auth::verify_code( $user_id, $code );
	}
}

if ( ! function_exists( 'kuba2fa_send_email_code' ) ) {
	/**
	 * Sends a fresh email one-time code, ignoring the resend cooldown.
	 */
	function kuba2fa_send_email_code( \WP_User $user ): bool {
		return \Kuba2FA\Mailer::send( $user, true );
	}
}

if ( ! function_exists( 'kuba2fa_trust_device' ) ) {
	/**
	 * Marks the current browser as trusted for the configured period
	 * (90 days by default). Call it only after a successful code check.
	 */
	function kuba2fa_trust_device( \WP_User $user ): void {
		\Kuba2FA\Auth::trust_device( $user );
	}
}

if ( ! function_exists( 'kuba2fa_forget_device' ) ) {
	/**
	 * Drops the trust cookie of the current browser.
	 */
	function kuba2fa_forget_device(): void {
		\Kuba2FA\Auth::forget_trusted();
	}
}
