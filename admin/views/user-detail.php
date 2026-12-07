<?php
/**
 * One user's 2FA screen.
 *
 * @package SecondSeal
 *
 * @var \WP_User $target
 */

use SecondSeal\Admin\Admin;
use SecondSeal\Admin\Manager;
use SecondSeal\Providers;
use SecondSeal\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$labels = Providers::labels_for( (int) $target->ID );
$on     = array() !== $labels;
?>
<div class="wrap twofactor-user">
	<h1 class="wp-heading-inline">
		<?php
		printf(
			/* translators: %s: user display name. */
			esc_html__( '2FA — %s', 'secondseal' ),
			esc_html( $target->display_name )
		);
		?>
	</h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=secondseal' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'All users', 'secondseal' ); ?>
	</a>

	<hr class="wp-header-end" />

	<div class="card twofactor-user-card">
		<?php echo get_avatar( $target->ID, 48 ); ?>
		<div>
			<p>
				<strong><?php echo esc_html( $target->display_name ); ?></strong>
				<span class="twofactor-muted">(<?php echo esc_html( $target->user_login ); ?>)</span>
			</p>
			<p class="twofactor-muted">
				<?php echo esc_html( $target->user_email ); ?> ·
				<?php echo esc_html( implode( ', ', (array) $target->roles ) ); ?> ·
				<?php
				echo $on
					? '<span class="twofactor-badge is-on">' . esc_html__( '2FA on', 'secondseal' ) . '</span>'
					: '<span class="twofactor-badge">' . esc_html__( '2FA off', 'secondseal' ) . '</span>';
				?>
			</p>
			<?php if ( $on ) : ?>
				<p class="twofactor-muted"><?php echo esc_html( implode( ', ', $labels ) ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<?php Manager::render_methods( $target, 'admin' ); ?>

	<?php Admin::render_donate(); ?>
</div>
