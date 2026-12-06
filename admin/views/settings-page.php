<?php
/**
 * Settings page markup.
 *
 * @package Kuba2FA
 */

use Kuba2FA\Admin\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
		<?php
		settings_fields( 'twofactor_wp' );
		do_settings_sections( 'twofactor-wp-settings' );
		submit_button();
		?>
	</form>

	<hr />

	<p class="description">
		<?php
		echo wp_kses_post(
			sprintf(
				/* translators: %s: link to the users screen of this plugin. */
				__( 'Per-user setup lives in <a href="%s">Kuba\'s 2FA → Users</a>; everyone can also manage their own account in Profile.', 'kuba-2fa' ),
				esc_url( admin_url( 'admin.php?page=twofactor-wp' ) )
			)
		);
		?>
	</p>

	<?php Admin::render_donate(); ?>
</div>
