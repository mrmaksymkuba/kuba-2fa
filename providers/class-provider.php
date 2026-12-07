<?php
/**
 * Base class for second-factor methods.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal\Providers;

use SecondSeal\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Provider {

	abstract public function slug(): string;

	abstract public function label(): string;

	/**
	 * Shown on the login screen: "the code from your …".
	 */
	abstract public function hint(): string;

	/**
	 * True when the user has actually set this method up.
	 */
	abstract public function is_configured( int $user_id ): bool;

	abstract public function verify( int $user_id, string $code ): bool;

	public function is_available(): bool {
		return true;
	}

	/**
	 * Cheap pre-filter before spending a verify() call.
	 */
	public function accepts( string $code ): bool {
		return '' !== $code;
	}

	/**
	 * Drops everything this method stored for the user.
	 */
	public function forget( int $user_id ): void {}

	public function is_enabled( int $user_id ): bool {
		return in_array( $this->slug(), User::methods( $user_id ), true ) && $this->is_configured( $user_id );
	}
}
