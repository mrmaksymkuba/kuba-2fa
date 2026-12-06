<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * @package Kuba2FA
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'twofactor_wp_settings' );

$twofactor_wp_meta = array(
	'_twofactor_wp_methods',
	'_twofactor_wp_secret',
	'_twofactor_wp_static_hash',
	'_twofactor_wp_backup_codes',
	'_twofactor_wp_last_slice',
	'_twofactor_wp_pending_secret',
	'_twofactor_wp_enabled',
	'_twofactor_wp_donate_hidden',
	'_twofactor_wp_donate_notice',
);

foreach ( $twofactor_wp_meta as $twofactor_wp_key ) {
	delete_metadata( 'user', 0, $twofactor_wp_key, '', true );
}
