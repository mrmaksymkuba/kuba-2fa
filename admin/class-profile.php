<?php
/**
 * Profile hook: a short status block that links to the plugin's own screen.
 *
 * Nothing is rendered as a form here on purpose — on profile.php the hook
 * runs inside <form id="your-profile">, and nested forms are dropped by the
 * browser, which silently breaks every button inside them.
 *
 * @package Kuba2FA
 */

declare( strict_types=1 );

namespace Kuba2FA\Admin;

use Kuba2FA\Providers;
use Kuba2FA\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Profile {

	public function hooks(): void {
		add_action( 'show_user_profile', array( $this, 'render' ) );
	}

	public function render( \WP_User $user ): void {
		if ( get_current_user_id() !== (int) $user->ID ) {
			return;
		}

		$enabled = User::is_enabled( (int) $user->ID );
		$labels  = Providers::labels_for( (int) $user->ID );
		$url     = admin_url( 'profile.php?page=twofactor-wp-profile' );
		?>
		<h2 id="twofactor"><?php esc_html_e( 'Two-factor authentication', 'kuba-2fa' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Status', 'kuba-2fa' ); ?></th>
				<td>
					<?php if ( $enabled ) : ?>
						<strong><?php esc_html_e( 'On', 'kuba-2fa' ); ?></strong>
						<?php echo esc_html( implode( ', ', $labels ) ); ?>
					<?php else : ?>
						<strong><?php esc_html_e( 'Off', 'kuba-2fa' ); ?></strong>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Manage', 'kuba-2fa' ); ?></th>
				<td>
					<a class="button" href="<?php echo esc_url( $url ); ?>">
						<?php esc_html_e( 'Open two-factor settings', 'kuba-2fa' ); ?>
					</a>
				</td>
			</tr>
		</table>
		<?php
	}
}
