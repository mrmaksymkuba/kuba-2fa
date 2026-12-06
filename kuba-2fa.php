<?php
/**
 * Plugin Name:       Kuba's 2FA – TOTP, Email OTP, Static OTP
 * Description:       Two-factor authentication for WordPress: authenticator app, email code and static password, with backup codes.
 * Version:           0.1.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Maksym Kuba
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kuba-2fa
 * Domain Path:       /languages
 *
 * @package Kuba2FA
 */

declare( strict_types=1 );

namespace Kuba2FA;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KUBA2FA_VERSION', '0.1.1' );
define( 'KUBA2FA_FILE', __FILE__ );
define( 'KUBA2FA_DIR', plugin_dir_path( __FILE__ ) );
define( 'KUBA2FA_URL', plugin_dir_url( __FILE__ ) );

require_once KUBA2FA_DIR . 'includes/class-plugin.php';
require_once KUBA2FA_DIR . 'includes/class-donate.php';
require_once KUBA2FA_DIR . 'includes/class-activator.php';
require_once KUBA2FA_DIR . 'includes/class-totp.php';
require_once KUBA2FA_DIR . 'includes/class-crypto.php';
require_once KUBA2FA_DIR . 'includes/class-user.php';
require_once KUBA2FA_DIR . 'includes/class-providers.php';
require_once KUBA2FA_DIR . 'includes/class-mailer.php';
require_once KUBA2FA_DIR . 'includes/class-auth.php';
require_once KUBA2FA_DIR . 'includes/class-api.php';
require_once KUBA2FA_DIR . 'providers/class-provider.php';
require_once KUBA2FA_DIR . 'providers/class-totp-provider.php';
require_once KUBA2FA_DIR . 'providers/class-email-provider.php';
require_once KUBA2FA_DIR . 'providers/class-static-provider.php';
require_once KUBA2FA_DIR . 'admin/class-admin.php';
require_once KUBA2FA_DIR . 'admin/class-manager.php';
require_once KUBA2FA_DIR . 'admin/class-profile.php';

// Must be registered at file level: during activation wp-load includes this
// file after `plugins_loaded` has already fired.
register_activation_hook( __FILE__, array( Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Activator::class, 'deactivate' ) );

// Translations for WP.org are loaded automatically (WP 4.6+). The explicit
// call covers bundled files on WP 6.5–6.7, before just-in-time loading.
add_action( 'init', static function (): void {
	load_plugin_textdomain( 'kuba-2fa', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
