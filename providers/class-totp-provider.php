<?php
/**
 * TOTP provider.
 *
 * @package Kuba2FA
 */

declare( strict_types=1 );

namespace Kuba2FA\Providers;

use Kuba2FA\Totp;
use Kuba2FA\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Totp_Provider extends Provider {

	public function slug(): string {
		return 'totp';
	}

	public function label(): string {
		return __( 'Authenticator app (TOTP)', 'kuba-2fa' );
	}

	public function hint(): string {
		return __( 'the code from your authenticator app', 'kuba-2fa' );
	}

	public function accepts( string $code ): bool {
		return (bool) preg_match( '/^\d{6}$/', $code );
	}

	public function is_configured( int $user_id ): bool {
		return '' !== User::get_secret( $user_id );
	}

	public function verify( int $user_id, string $code ): bool {
		$secret = User::get_secret( $user_id );

		if ( '' === $secret ) {
			return false;
		}

		$slice = Totp::verify( $secret, $code );

		if ( false === $slice ) {
			return false;
		}

		$last = (int) get_user_meta( $user_id, User::META_LAST, true );

		if ( $slice <= $last ) {
			return false; // Replay of a code that was already used.
		}

		update_user_meta( $user_id, User::META_LAST, (string) $slice );

		return true;
	}

	public function forget( int $user_id ): void {
		delete_user_meta( $user_id, User::META_SECRET );
		delete_user_meta( $user_id, User::META_LAST );
		delete_user_meta( $user_id, User::META_PENDING );
	}
}
