<?php
/**
 * Users list with search.
 *
 * @package Kuba2FA
 *
 * @var \WP_User[] $users
 * @var int        $total
 * @var int        $paged
 * @var string     $search
 * @var int        $per_page
 */

use Kuba2FA\Admin\Admin;
use Kuba2FA\Providers;
use Kuba2FA\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$total_pages = max( 1, (int) ceil( $total / max( 1, $per_page ) ) );
?>
<div class="wrap twofactor-users">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Two-factor authentication', 'kuba-2fa' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=twofactor-wp-settings' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Settings', 'kuba-2fa' ); ?>
	</a>

	<hr class="wp-header-end" />

	<?php Admin::render_donate(); ?>

	<form method="get" class="twofactor-search">
		<input type="hidden" name="page" value="twofactor-wp" />
		<p class="search-box">
			<label class="screen-reader-text" for="twofactor-user-search"><?php esc_html_e( 'Search users', 'kuba-2fa' ); ?></label>
			<input type="search" id="twofactor-user-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Login, email, name', 'kuba-2fa' ); ?>" />
			<input type="submit" class="button" value="<?php esc_attr_e( 'Search', 'kuba-2fa' ); ?>" />
		</p>
	</form>

	<p class="description twofactor-count">
		<?php
		printf(
			/* translators: %d: number of users. */
			esc_html( _n( '%d user', '%d users', $total, 'kuba-2fa' ) ),
			(int) $total
		);
		?>
	</p>

	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'User', 'kuba-2fa' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Role', 'kuba-2fa' ); ?></th>
				<th scope="col"><?php esc_html_e( '2FA', 'kuba-2fa' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Backup codes', 'kuba-2fa' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Actions', 'kuba-2fa' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( array() === $users ) : ?>
				<tr>
					<td colspan="5"><?php esc_html_e( 'No users found.', 'kuba-2fa' ); ?></td>
				</tr>
			<?php endif; ?>

			<?php foreach ( $users as $row_user ) : ?>
				<?php
				$labels    = Providers::labels_for( (int) $row_user->ID );
				$remaining = User::remaining_backup_codes( (int) $row_user->ID );
				$manage    = add_query_arg(
					array(
						'page' => 'twofactor-wp',
						'user' => (int) $row_user->ID,
					),
					admin_url( 'admin.php' )
				);
				?>
				<tr>
					<td>
						<strong><a href="<?php echo esc_url( $manage ); ?>"><?php echo esc_html( $row_user->display_name ); ?></a></strong>
						<div class="twofactor-muted"><?php echo esc_html( $row_user->user_login ); ?> · <?php echo esc_html( $row_user->user_email ); ?></div>
					</td>
					<td><?php echo esc_html( implode( ', ', (array) $row_user->roles ) ); ?></td>
					<td>
						<?php if ( array() === $labels ) : ?>
							<span class="twofactor-badge"><?php esc_html_e( 'Off', 'kuba-2fa' ); ?></span>
						<?php else : ?>
							<span class="twofactor-badge is-on"><?php esc_html_e( 'On', 'kuba-2fa' ); ?></span>
							<div class="twofactor-muted"><?php echo esc_html( implode( ', ', $labels ) ); ?></div>
						<?php endif; ?>
					</td>
					<td><?php echo (int) $remaining; ?></td>
					<td>
						<a class="button button-small" href="<?php echo esc_url( $manage ); ?>"><?php esc_html_e( 'Manage', 'kuba-2fa' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php if ( $total_pages > 1 ) : ?>
		<div class="tablenav">
			<div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => add_query_arg(
								array(
									'page'  => 'twofactor-wp',
									's'     => rawurlencode( $search ),
									'paged' => '%#%',
								),
								admin_url( 'admin.php' )
							),
							'format'    => '',
							'current'   => $paged,
							'total'     => $total_pages,
							'prev_text' => '&lsaquo;',
							'next_text' => '&rsaquo;',
						)
					)
				);
				?>
			</div>
		</div>
	<?php endif; ?>
</div>
