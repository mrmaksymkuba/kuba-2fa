<?php
/**
 * Per-user storage: enabled methods, secrets, backup codes.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class User {

	public const META_METHODS  = '_twofactor_wp_methods';
	public const META_SECRET   = '_twofactor_wp_secret';
	public const META_STATIC   = '_twofactor_wp_static_hash';
	public const META_BACKUP   = '_twofactor_wp_backup_codes';
	public const META_LAST     = '_twofactor_wp_last_slice';
	public const META_PENDING  = '_twofactor_wp_pending_secret';

	public const BACKUP_COUNT = 10;

	/**
	 * @return string[]
	 */
	public static function methods( int $user_id ): array {
		$methods = get_user_meta( $user_id, self::META_METHODS, true );

		if ( ! is_array( $methods ) ) {
			return array();
		}

		return array_values( array_filter( $methods, 'is_string' ) );
	}

	public static function has_method( int $user_id, string $slug ): bool {
		return in_array( $slug, self::methods( $user_id ), true );
	}

	public static function add_method( int $user_id, string $slug ): void {
		$methods = self::methods( $user_id );

		if ( ! in_array( $slug, $methods, true ) ) {
			$methods[] = $slug;
			update_user_meta( $user_id, self::META_METHODS, $methods );
		}
	}

	public static function remove_method( int $user_id, string $slug ): void {
		$methods = array_values( array_diff( self::methods( $user_id ), array( $slug ) ) );

		if ( array() === $methods ) {
			delete_user_meta( $user_id, self::META_METHODS );

			return;
		}

		update_user_meta( $user_id, self::META_METHODS, $methods );
	}

	public static function is_enabled( int $user_id ): bool {
		return array() !== Providers::enabled_for( $user_id );
	}

	public static function get_secret( int $user_id ): string {
		$stored = (string) get_user_meta( $user_id, self::META_SECRET, true );

		return '' === $stored ? '' : Crypto::decrypt( $stored );
	}

	public static function set_secret( int $user_id, string $secret ): void {
		update_user_meta( $user_id, self::META_SECRET, Crypto::encrypt( $secret ) );
		delete_user_meta( $user_id, self::META_LAST );
	}

	public static function set_pending_secret( int $user_id, string $secret ): void {
		update_user_meta( $user_id, self::META_PENDING, Crypto::encrypt( $secret ) );
	}

	public static function get_pending_secret( int $user_id ): string {
		$stored = (string) get_user_meta( $user_id, self::META_PENDING, true );

		return '' === $stored ? '' : Crypto::decrypt( $stored );
	}

	public static function clear_pending_secret( int $user_id ): void {
		delete_user_meta( $user_id, self::META_PENDING );
	}

	public static function remaining_backup_codes( int $user_id ): int {
		$hashes = get_user_meta( $user_id, self::META_BACKUP, true );

		return is_array( $hashes ) ? count( $hashes ) : 0;
	}

	/**
	 * Codes are high-entropy random strings, then HMAC-hashed with the site
	 * salt: bcrypt would cost ~10x on every failed login for no real gain.
	 *
	 * @return string[] Plaintext codes, for one-time display only.
	 */
	public static function generate_backup_codes( int $user_id ): array {
		$codes  = array();
		$hashes = array();

		for ( $i = 0; $i < self::BACKUP_COUNT; $i++ ) {
			$raw     = Totp::base32_encode( random_bytes( 5 ) );
			$code    = substr( $raw, 0, 4 ) . '-' . substr( $raw, 4, 4 );
			$codes[] = $code;

			$hashes[] = self::hash_code( $code );
		}

		update_user_meta( $user_id, self::META_BACKUP, $hashes );

		return $codes;
	}

	public static function consume_backup_code( int $user_id, string $code ): bool {
		$normalized = self::normalize_code( $code );

		if ( strlen( $normalized ) < 8 ) {
			return false;
		}

		$hashes = get_user_meta( $user_id, self::META_BACKUP, true );

		if ( ! is_array( $hashes ) || array() === $hashes ) {
			return false;
		}

		$target = self::hash_code( $normalized );

		foreach ( $hashes as $index => $hash ) {
			if ( is_string( $hash ) && hash_equals( $hash, $target ) ) {
				unset( $hashes[ $index ] );
				update_user_meta( $user_id, self::META_BACKUP, array_values( $hashes ) );

				return true;
			}
		}

		return false;
	}

	public static function normalize_code( string $code ): string {
		return strtoupper( (string) preg_replace( '/[^A-Za-z0-9]/', '', $code ) );
	}

	private static function hash_code( string $code ): string {
		return hash_hmac( 'sha256', self::normalize_code( $code ), wp_salt( 'auth' ) . '|secondseal-backup' );
	}
}
