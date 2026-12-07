<?php
/**
 * Quiet "support the plugin" bar for the plugin's own admin screens.
 *
 * @package SecondSeal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="twofactor-donate-bar">
	<span class="twofactor-donate-text">
		<?php esc_html_e( 'SecondSeal is free — no pro version, no locked features. If it saved you some time, you can chip in.', 'secondseal' ); ?>
	</span>
	<a class="twofactor-donate-button" href="<?php echo esc_url( admin_url( 'admin.php?page=secondseal-donate' ) ); ?>">
		<?php esc_html_e( 'Donate', 'secondseal' ); ?>
	</a>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="twofactor-dismiss">
		<input type="hidden" name="action" value="twofactor_donate_dismiss" />
		<?php wp_nonce_field( 'twofactor_donate_dismiss' ); ?>
		<button type="submit" class="button-link twofactor-dismiss-button" title="<?php esc_attr_e( 'Hide for 90 days', 'secondseal' ); ?>">
			<span aria-hidden="true">&times;</span>
			<span class="screen-reader-text"><?php esc_html_e( 'Hide for 90 days', 'secondseal' ); ?></span>
		</button>
	</form>
</div>
