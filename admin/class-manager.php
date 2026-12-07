<?php
/**
 * One handler for every method action, one shared UI for profile and admin.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal\Admin;

use SecondSeal\Auth;
use SecondSeal\Providers;
use SecondSeal\Providers\Provider;
use SecondSeal\Providers\Static_Provider;
use SecondSeal\Totp;
use SecondSeal\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Every $_POST read in this class happens inside handle(), after
// check_admin_referer() with a dynamic action name the sniff cannot follow.
// phpcs:disable WordPress.Security.NonceVerification.Missing

final class Manager {

	public const NONCE = 'twofactor_manage';

	public function hooks(): void {
		add_action( 'admin_post_twofactor_manage', array( $this, 'handle' ) );
	}

	public function handle(): void {
		$target_id = isset( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;

		check_admin_referer( self::NONCE . '_' . $target_id );

		$target = get_user_by( 'id', $target_id );

		if ( ! $target instanceof \WP_User ) {
			wp_die( esc_html__( 'User not found.', 'secondseal' ), 404 );
		}

		if ( get_current_user_id() !== $target_id && ! current_user_can( 'edit_users' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'secondseal' ), 403 );
		}

		$action  = isset( $_POST['twofactor_action'] ) ? sanitize_key( wp_unslash( $_POST['twofactor_action'] ) ) : '';
		$method  = isset( $_POST['method'] ) ? sanitize_key( wp_unslash( $_POST['method'] ) ) : '';
		$context = isset( $_POST['twofactor_context'] ) && 'admin' === $_POST['twofactor_context'] ? 'admin' : 'profile';

		switch ( $action ) {
			case 'enable':
				$flag = $this->enable( $target, $method );
				break;

			case 'confirm_totp':
				$flag = $this->confirm_totp( $target );
				break;

			case 'disable':
				$flag = $this->disable( $target, $method );
				break;

			case 'cancel_totp':
				User::clear_pending_secret( (int) $target->ID );
				$flag = 'cancelled';
				break;

			case 'backup':
				$flag = $this->new_backup_codes( $target );
				break;

			case 'reset':
				$flag = $this->reset( $target );
				break;

			case 'forget_device':
				Auth::forget_trusted();
				$flag = 'device_forgotten';
				break;

			default:
				$flag = 'unknown';
		}

		if ( 'enabled' === $flag ) {
			/** Fires when a method is turned on for a user. */
			do_action( 'secondseal_user_enabled', (int) $target->ID, $method );
		} elseif ( 'disabled' === $flag ) {
			/** Fires when a method is turned off for a user. */
			do_action( 'secondseal_user_disabled', (int) $target->ID, $method );
		} elseif ( 'reset' === $flag ) {
			/** Fires when every method is removed for a user. */
			do_action( 'secondseal_user_disabled', (int) $target->ID, 'all' );
		}

		$this->redirect( $context, (int) $target->ID, $flag );
	}

	/**
	 * Renders the shared management block.
	 */
	public static function render_methods( \WP_User $target, string $context ): void {
		$enabled   = Providers::enabled_for( (int) $target->ID );
		$all       = Providers::all();
		$pending   = User::get_pending_secret( (int) $target->ID );
		$remaining = User::remaining_backup_codes( (int) $target->ID );
		$codes     = get_transient( 'twofactor_wp_backup_' . $target->ID );

		if ( is_array( $codes ) ) {
			delete_transient( 'twofactor_wp_backup_' . $target->ID );
		} else {
			$codes = array();
		}

		$notice = isset( $_GET['twofactor'] ) && is_string( $_GET['twofactor'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			? sanitize_key( wp_unslash( $_GET['twofactor'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			: '';

		require SECONDSEAL_DIR . 'admin/views/methods.php';
	}

	private function enable( \WP_User $target, string $method ): string {
		$provider = Providers::get( $method );

		if ( ! $provider instanceof Provider ) {
			return 'unknown';
		}

		if ( 'totp' === $method ) {
			User::set_pending_secret( (int) $target->ID, Totp::generate_secret() );

			return 'totp_setup';
		}

		if ( 'email' === $method ) {
			if ( ! is_email( $target->user_email ) ) {
				return 'no_email';
			}

			User::add_method( (int) $target->ID, $method );

			return 'enabled';
		}

		if ( 'static' === $method ) {
			$password = isset( $_POST['twofactor_static'] ) && is_string( $_POST['twofactor_static'] )
				? (string) wp_unslash( $_POST['twofactor_static'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are hashed verbatim, sanitizing would change them.
				: '';

			if ( strlen( $password ) < Static_Provider::MIN_LENGTH ) {
				return 'weak_password';
			}

			update_user_meta( (int) $target->ID, User::META_STATIC, wp_hash_password( $password ) );
			User::add_method( (int) $target->ID, $method );

			return 'enabled';
		}

		return 'unknown';
	}

	private function confirm_totp( \WP_User $target ): string {
		$secret = User::get_pending_secret( (int) $target->ID );
		$code   = isset( $_POST['twofactor_code'] ) && is_string( $_POST['twofactor_code'] )
			? sanitize_text_field( wp_unslash( $_POST['twofactor_code'] ) )
			: '';

		if ( '' === $secret ) {
			return 'expired';
		}

		if ( false === Totp::verify( $secret, $code ) ) {
			return 'bad_code';
		}

		User::set_secret( (int) $target->ID, $secret );
		User::add_method( (int) $target->ID, 'totp' );
		User::clear_pending_secret( (int) $target->ID );

		$this->ensure_backup_codes( (int) $target->ID );

		return 'enabled';
	}

	private function disable( \WP_User $target, string $method ): string {
		$provider = Providers::get( $method );

		if ( ! $provider instanceof Provider ) {
			return 'unknown';
		}

		$provider->forget( (int) $target->ID );
		User::remove_method( (int) $target->ID, $method );

		if ( ! User::is_enabled( (int) $target->ID ) ) {
			Auth::forget_trusted();
		}

		return 'disabled';
	}

	private function new_backup_codes( \WP_User $target ): string {
		$codes = User::generate_backup_codes( (int) $target->ID );

		set_transient( 'twofactor_wp_backup_' . $target->ID, $codes, 5 * MINUTE_IN_SECONDS );

		return 'backup_ready';
	}

	private function reset( \WP_User $target ): string {
		if ( empty( $_POST['twofactor_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return 'confirm_reset';
		}

		foreach ( Providers::all() as $provider ) {
			$provider->forget( (int) $target->ID );
		}

		delete_user_meta( (int) $target->ID, User::META_METHODS );
		delete_user_meta( (int) $target->ID, User::META_BACKUP );
		delete_transient( 'twofactor_wp_backup_' . $target->ID );
		delete_transient( 'twofactor_wp_email_' . $target->ID );
		Auth::forget_trusted();

		return 'reset';
	}

	private function ensure_backup_codes( int $user_id ): void {
		$existing = get_user_meta( $user_id, User::META_BACKUP, true );

		if ( is_array( $existing ) && array() !== $existing ) {
			return;
		}

		$codes = User::generate_backup_codes( $user_id );

		set_transient( 'twofactor_wp_backup_' . $user_id, $codes, 5 * MINUTE_IN_SECONDS );
	}

	private function redirect( string $context, int $user_id, string $flag ): void {
		if ( 'admin' === $context ) {
			$url = add_query_arg(
				array(
					'page'      => 'secondseal',
					'user'      => $user_id,
					'twofactor' => $flag,
				),
				admin_url( 'admin.php' )
			);
		} else {
			$url = add_query_arg(
				array(
					'page'      => 'secondseal-profile',
					'twofactor' => $flag,
				),
				admin_url( 'profile.php' )
			) . '#twofactor';
		}

		wp_safe_redirect( $url );
		exit;
	}
}
