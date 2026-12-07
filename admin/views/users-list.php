<?php
/**
 * Users list with search.
 *
 * @package SecondSeal
 *
 * @var \WP_User[] $users
 * @var int        $total
 * @var int        $paged
 * @var string     $search
 * @var int        $per_page
 */

use SecondSeal\Admin\Admin;
use SecondSeal\Providers;
use SecondSeal\User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$total_pages = max( 1, (int) ceil( $total / max( 1, $per_page ) ) );
?>
<div class="wrap twofactor-users">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Two-factor authentication', 'secondseal' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=secondseal-settings' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Settings', 'secondseal' ); ?>
	</a>

	<hr class="wp-header-end" />

	<?php Admin::render_donate(); ?>

	<form method="get" class="twofactor-search">
		<input type="hidden" name="page" value="secondseal" />
		<p class="search-box">
			<label class="screen-reader-text" for="twofactor-user-search"><?php esc_html_e( 'Search users', 'secondseal' ); ?></label>
			<input type="search" id="twofactor-user-search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Login, email, name', 'secondseal' ); ?>" />
			<input type="submit" class="button" value="<?php esc_attr_e( 'Search', 'secondseal' ); ?>" />
		</p>
	</form>

	<p class="description twofactor-count">
		<?php
		printf(
			/* translators: %d: number of users. */
			esc_html( _n( '%d user', '%d users', $total, 'secondseal' ) ),
			(int) $total
		);
		?>
	</p>

	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'User', 'secondseal' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Role', 'secondseal' ); ?></th>
				<th scope="col"><?php esc_html_e( '2FA', 'secondseal' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Backup codes', 'secondseal' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Actions', 'secondseal' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( array() === $users ) : ?>
				<tr>
					<td colspan="5"><?php esc_html_e( 'No users found.', 'secondseal' ); ?></td>
				</tr>
			<?php endif; ?>

			<?php foreach ( $users as $row_user ) : ?>
				<?php
				$labels    = Providers::labels_for( (int) $row_user->ID );
				$remaining = User::remaining_backup_codes( (int) $row_user->ID );
				$manage    = add_query_arg(
					array(
						'page' => 'secondseal',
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
							<span class="twofactor-badge"><?php esc_html_e( 'Off', 'secondseal' ); ?></span>
						<?php else : ?>
							<span class="twofactor-badge is-on"><?php esc_html_e( 'On', 'secondseal' ); ?></span>
							<div class="twofactor-muted"><?php echo esc_html( implode( ', ', $labels ) ); ?></div>
						<?php endif; ?>
					</td>
					<td><?php echo (int) $remaining; ?></td>
					<td>
						<a class="button button-small" href="<?php echo esc_url( $manage ); ?>"><?php esc_html_e( 'Manage', 'secondseal' ); ?></a>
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
									'page'  => 'secondseal',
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
