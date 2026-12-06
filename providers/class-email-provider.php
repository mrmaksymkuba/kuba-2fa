<?php
/**
 * Email one-time code provider.
 *
 * @package Kuba2FA
 */

declare( strict_types=1 );

namespace Kuba2FA\Providers;

use Kuba2FA\Mailer;
use Kuba2FA\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Email_Provider extends Provider {

	public function slug(): string {
		return 'email';
	}

	public function label(): string {
		return __( 'Email code', 'kuba-2fa' );
	}

	public function hint(): string {
		return __( 'the code we emailed you', 'kuba-2fa' );
	}

	public function accepts( string $code ): bool {
		return (bool) preg_match( '/^\d{6}$/', $code );
	}

	public function is_available(): bool {
		return true;
	}

	public function is_configured( int $user_id ): bool {
		$user = get_user_by( 'id', $user_id );

		return $user instanceof \WP_User && is_email( $user->user_email );
	}

	public function verify( int $user_id, string $code ): bool {
		return Mailer::verify( $user_id, $code );
	}
}
