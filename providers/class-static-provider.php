<?php
/**
 * Static password provider.
 *
 * A long-lived second password. Weaker than TOTP (it can be phished and
 * never rotates), but it is the only option that needs no app and no email
 * delivery — which is exactly why it is here. Stored as a bcrypt hash.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal\Providers;

use SecondSeal\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Static_Provider extends Provider {

	public const MIN_LENGTH = 8;

	public function slug(): string {
		return 'static';
	}

	public function label(): string {
		return __( 'Static password', 'secondseal' );
	}

	public function hint(): string {
		return __( 'your static password', 'secondseal' );
	}

	public function is_configured( int $user_id ): bool {
		return '' !== (string) get_user_meta( $user_id, User::META_STATIC, true );
	}

	public function verify( int $user_id, string $code ): bool {
		$hash = (string) get_user_meta( $user_id, User::META_STATIC, true );

		if ( '' === $hash ) {
			return false;
		}

		return wp_check_password( $code, $hash, $user_id );
	}

	public function forget( int $user_id ): void {
		delete_user_meta( $user_id, User::META_STATIC );
	}
}
