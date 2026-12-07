<?php
/**
 * Profile hook: a short status block that links to the plugin's own screen.
 *
 * Nothing is rendered as a form here on purpose — on profile.php the hook
 * runs inside <form id="your-profile">, and nested forms are dropped by the
 * browser, which silently breaks every button inside them.
 *
 * @package SecondSeal
 */

declare( strict_types=1 );

namespace SecondSeal\Admin;

use SecondSeal\Providers;
use SecondSeal\User;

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
		$url     = admin_url( 'profile.php?page=secondseal-profile' );
		?>
		<h2 id="twofactor"><?php esc_html_e( 'Two-factor authentication', 'secondseal' ); ?></h2>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Status', 'secondseal' ); ?></th>
				<td>
					<?php if ( $enabled ) : ?>
						<strong><?php esc_html_e( 'On', 'secondseal' ); ?></strong>
						<?php echo esc_html( implode( ', ', $labels ) ); ?>
					<?php else : ?>
						<strong><?php esc_html_e( 'Off', 'secondseal' ); ?></strong>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Manage', 'secondseal' ); ?></th>
				<td>
					<a class="button" href="<?php echo esc_url( $url ); ?>">
						<?php esc_html_e( 'Open two-factor settings', 'secondseal' ); ?>
					</a>
				</td>
			</tr>
		</table>
		<?php
	}
}
