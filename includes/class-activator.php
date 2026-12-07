<?php
/**
 * Activation and deactivation routines.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Activator {

	/**
	 * Writes defaults, but never overwrites existing settings.
	 */
	public static function activate(): void {
		if ( false === get_option( Plugin::OPTION, false ) ) {
			add_option( Plugin::OPTION, array( 'require' => 'none' ) );
		}
	}

	public static function deactivate(): void {
		// Users keep their secrets: 2FA stays active for them after
		// the plugin is reactivated. Removal is handled in uninstall.php.
	}
}
