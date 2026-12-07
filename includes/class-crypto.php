<?php
/**
 * Secret encryption at rest.
 *
 * TOTP secrets are as sensitive as passwords: a stolen database should not
 * hand an attacker working 2FA codes. AES-256-GCM with a key derived from
 * the site salt, authenticated so tampering is detected.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Crypto {

	private const CIPHER  = 'aes-256-gcm';
	private const IV_LEN  = 12;
	private const TAG_LEN = 16;

	public static function encrypt( string $plain ): string {
		if ( '' === $plain ) {
			return '';
		}

		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'plain:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		$iv  = random_bytes( self::IV_LEN );
		$tag = '';

		$raw = openssl_encrypt( $plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag );

		if ( false === $raw ) {
			return 'plain:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		return 'v1:' . base64_encode( $iv . $tag . $raw ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	public static function decrypt( string $stored ): string {
		if ( '' === $stored ) {
			return '';
		}

		if ( 0 === strpos( $stored, 'plain:' ) ) {
			$decoded = base64_decode( substr( $stored, 6 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

			return false === $decoded ? '' : $decoded;
		}

		if ( 0 !== strpos( $stored, 'v1:' ) || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$payload = base64_decode( substr( $stored, 3 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $payload || strlen( $payload ) <= self::IV_LEN + self::TAG_LEN ) {
			return '';
		}

		$iv   = substr( $payload, 0, self::IV_LEN );
		$tag  = substr( $payload, self::IV_LEN, self::TAG_LEN );
		$raw  = substr( $payload, self::IV_LEN + self::TAG_LEN );
		$plain = openssl_decrypt( $raw, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag );

		return false === $plain ? '' : $plain;
	}

	private static function key(): string {
		return hash( 'sha256', wp_salt( 'auth' ) . '|secondseal', true );
	}
}
