<?php
/**
 * TOTP (RFC 6238) and Base32 helpers.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Totp {

	public const TIME_SLICE = 30;
	public const DIGITS     = 6;

	private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	/**
	 * 20 random bytes = the RFC 4226 recommended key length.
	 */
	public static function generate_secret( int $bytes = 20 ): string {
		return self::base32_encode( random_bytes( $bytes ) );
	}

	public static function base32_encode( string $data ): string {
		$length = strlen( $data );

		if ( 0 === $length ) {
			return '';
		}

		$bits = '';

		for ( $i = 0; $i < $length; $i++ ) {
			$bits .= str_pad( decbin( ord( $data[ $i ] ) ), 8, '0', STR_PAD_LEFT );
		}

		$encoded  = '';
		$bits_len = strlen( $bits );

		for ( $i = 0; $i < $bits_len; $i += 5 ) {
			$chunk    = str_pad( substr( $bits, $i, 5 ), 5, '0' );
			$encoded .= self::ALPHABET[ bindec( $chunk ) ];
		}

		return $encoded;
	}

	/**
	 * @return string Raw bytes, or an empty string for an invalid key.
	 */
	public static function base32_decode( string $encoded ): string {
		$encoded = strtoupper( (string) preg_replace( '/[^A-Za-z2-7]/', '', $encoded ) );
		$length  = strlen( $encoded );

		if ( 0 === $length ) {
			return '';
		}

		$bits = '';

		for ( $i = 0; $i < $length; $i++ ) {
			$position = strpos( self::ALPHABET, $encoded[ $i ] );

			if ( false === $position ) {
				return '';
			}

			$bits .= str_pad( decbin( $position ), 5, '0', STR_PAD_LEFT );
		}

		$decoded  = '';
		$bits_len = strlen( $bits );

		for ( $i = 0; $i + 8 <= $bits_len; $i += 8 ) {
			$decoded .= chr( bindec( substr( $bits, $i, 8 ) ) );
		}

		return $decoded;
	}

	/**
	 * @return string Six digits, or an empty string when the key is invalid.
	 */
	public static function hotp( string $secret, int $counter ): string {
		$key = self::base32_decode( $secret );

		if ( '' === $key ) {
			return '';
		}

		$binary = pack( 'N2', intdiv( $counter, 4294967296 ), $counter % 4294967296 );
		$hash   = hash_hmac( 'sha1', $binary, $key, true );
		$offset = ord( $hash[19] ) & 0x0F;

		$value = ( ( ord( $hash[ $offset ] ) & 0x7F ) << 24 )
			| ( ord( $hash[ $offset + 1 ] ) << 16 )
			| ( ord( $hash[ $offset + 2 ] ) << 8 )
			| ord( $hash[ $offset + 3 ] );

		return str_pad( (string) ( $value % 1000000 ), self::DIGITS, '0', STR_PAD_LEFT );
	}

	public static function code( string $secret, ?int $timestamp = null ): string {
		return self::hotp( $secret, intdiv( $timestamp ?? time(), self::TIME_SLICE ) );
	}

	/**
	 * Accepts the current time slice plus $window slices on each side
	 * (clock drift between the phone and the server).
	 *
	 * @return int|false Matched time slice, or false.
	 */
	public static function verify( string $secret, string $code, int $window = 1, ?int $timestamp = null ) {
		$code = (string) preg_replace( '/\D/', '', $code );

		if ( self::DIGITS !== strlen( $code ) ) {
			return false;
		}

		$current = intdiv( $timestamp ?? time(), self::TIME_SLICE );

		for ( $offset = -$window; $offset <= $window; $offset++ ) {
			$slice    = $current + $offset;
			$expected = self::hotp( $secret, $slice );

			if ( '' !== $expected && hash_equals( $expected, $code ) ) {
				return $slice;
			}
		}

		return false;
	}

	/**
	 * otpauth:// URI for authenticator apps (manual entry and QR).
	 */
	public static function uri( string $secret, string $account, string $issuer ): string {
		$label = rawurlencode( $issuer ) . ':' . rawurlencode( $account );

		return 'otpauth://totp/' . $label . '?' . http_build_query(
			array(
				'secret'    => $secret,
				'issuer'    => $issuer,
				'algorithm' => 'SHA1',
				'digits'    => self::DIGITS,
				'period'    => self::TIME_SLICE,
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}
}
