<?php
/**
 * Main plugin class.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	public const OPTION = 'twofactor_wp_settings';

	/**
	 * Registers everything. Runs on `plugins_loaded`.
	 */
	public static function boot(): void {
		Auth::hooks();

		if ( is_admin() ) {
			( new Admin\Admin() )->hooks();
			( new Admin\Manager() )->hooks();
			( new Admin\Profile() )->hooks();
		}
	}

	/**
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback when the key is missing.
	 * @return mixed
	 */
	public static function option( string $key, $default = null ) {
		$options = get_option( self::OPTION, array() );

		if ( ! is_array( $options ) || ! array_key_exists( $key, $options ) ) {
			return $default;
		}

		return $options[ $key ];
	}
}
