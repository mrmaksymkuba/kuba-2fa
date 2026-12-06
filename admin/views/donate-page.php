<?php
/**
 * Donation page: two buttons, nothing else.
 *
 * @package Kuba2FA
 */

use Kuba2FA\Donate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$links = Donate::active();

$labels = array(
	'card'   => __( 'Card', 'kuba-2fa' ),
	'crypto' => __( 'Crypto', 'kuba-2fa' ),
);
?>
<div class="wrap twofactor-donate-page">
	<h1><?php esc_html_e( 'Support Kuba\'s 2FA', 'kuba-2fa' ); ?></h1>

	<p class="twofactor-lead">
		<?php esc_html_e( 'The plugin is free: no pro version, no locked features. If it saved you some time, you can chip in.', 'kuba-2fa' ); ?>
	</p>

	<?php if ( ! $links ) : ?>
		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'No payment links configured yet. Add a Whop and a Paymento link in includes/class-donate.php.', 'kuba-2fa' ); ?></p>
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
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=twofactor-wp' ) ); ?>">
			<?php esc_html_e( 'Back to Kuba\'s 2FA', 'kuba-2fa' ); ?>
		</a>
	</p>
</div>
