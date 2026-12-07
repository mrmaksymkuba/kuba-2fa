<?php
/**
 * Email one-time codes: sending, throttling, checking.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Mailer {

	public const TTL      = 600;
	public const COOLDOWN = 60;
	public const MAX_ATTEMPTS = 5;

	/**
	 * Sends a fresh code unless a live one is already in flight.
	 *
	 * @param \WP_User $user  Recipient.
	 * @param bool     $force Ignore the "already sent" check (resend button).
	 */
	public static function send( \WP_User $user, bool $force = false ): bool {
		$key      = self::key( (int) $user->ID );
		$existing = get_transient( $key );
		$now      = time();

		if ( is_array( $existing ) ) {
			$age = $now - (int) ( $existing['sent_at'] ?? 0 );

			if ( ! $force && $age < self::TTL ) {
				return true; // A live code is already on its way.
			}

			if ( $force && $age < self::COOLDOWN ) {
				return false; // Throttle: one resend per minute.
			}
		}

		if ( ! is_email( $user->user_email ) ) {
			return false;
		}

		$code = (string) random_int( 100000, 999999 );

		$subject = sprintf(
			/* translators: %s: site name. */
			__( '[%s] Your sign-in code', 'secondseal' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);

		$body = sprintf(
			/* translators: 1: verification code, 2: number of minutes, 3: site name. */
			__( "Your verification code: %1\$s\n\nIt expires in %2\$d minutes. If you did not try to sign in to %3\$s, change your password now.", 'secondseal' ),
			$code,
			(int) ( self::TTL / 60 ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);

		if ( ! wp_mail( $user->user_email, $subject, $body ) ) {
			return false;
		}

		set_transient(
			$key,
			array(
				'hash'     => self::hash( $code ),
				'sent_at'  => $now,
				'expires'  => $now + self::TTL,
				'attempts' => 0,
			),
			self::TTL
		);

		return true;
	}

	public static function verify( int $user_id, string $code ): bool {
		$key  = self::key( $user_id );
		$data = get_transient( $key );

		if ( ! is_array( $data ) ) {
			return false;
		}

		if ( (int) ( $data['attempts'] ?? 0 ) >= self::MAX_ATTEMPTS || time() > (int) ( $data['expires'] ?? 0 ) ) {
			delete_transient( $key );

			return false;
		}

		if ( ! hash_equals( (string) $data['hash'], self::hash( $code ) ) ) {
			++$data['attempts'];

			$remaining = max( 1, (int) $data['expires'] - time() );
			set_transient( $key, $data, $remaining );

			return false;
		}

		delete_transient( $key );

		return true;
	}

	public static function mask_email( string $email ): string {
		$at = strpos( $email, '@' );

		if ( false === $at || $at < 1 ) {
			return $email;
		}

		$name   = substr( $email, 0, $at );
		$domain = substr( $email, $at + 1 );
		$masked = substr( $name, 0, 1 ) . str_repeat( '*', max( 1, strlen( $name ) - 1 ) );

		return $masked . '@' . $domain;
	}

	private static function key( int $user_id ): string {
		return 'twofactor_wp_email_' . $user_id;
	}

	private static function hash( string $code ): string {
		return hash_hmac( 'sha256', $code, wp_salt( 'auth' ) . '|secondseal-email' );
	}
}
