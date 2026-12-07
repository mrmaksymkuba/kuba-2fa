<?php
/**
 * Donation page: two buttons, nothing else.
 *
 * @package SecondSeal
 */

use SecondSeal\Donate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$links = Donate::active();

$labels = array(
	'card'   => __( 'Card', 'secondseal' ),
	'crypto' => __( 'Crypto', 'secondseal' ),
);
?>
<div class="wrap twofactor-donate-page">
	<h1><?php esc_html_e( 'Support SecondSeal', 'secondseal' ); ?></h1>

	<p class="twofactor-lead">
		<?php esc_html_e( 'The plugin is free: no pro version, no locked features. If it saved you some time, you can chip in.', 'secondseal' ); ?>
	</p>

	<?php if ( ! $links ) : ?>
		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'No payment links configured yet. Add a Whop and a Paymento link in includes/class-donate.php.', 'secondseal' ); ?></p>
		</div>
	<?php else : ?>
		<p class="twofactor-donate-actions">
			<?php foreach ( $links as $link ) : ?>
				<a class="twofactor-donate-button" href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html( $labels[ $link['group'] ] ?? $link['label'] ); ?>
				</a>
			<?php endforeach; ?>
		</p>
	<?php endif; ?>

	<p class="description">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=secondseal' ) ); ?>">
			<?php esc_html_e( 'Back to SecondSeal', 'secondseal' ); ?>
		</a>
	</p>
</div>
