<?php
/**
 * Shared management UI for the profile screen and the admin user screen.
 *
 * @package SecondSeal
 *
 * @var array<string, \SecondSeal\Providers\Provider> $enabled
 * @var array<string, \SecondSeal\Providers\Provider> $all
 * @var \WP_User $target
 * @var string   $pending
 * @var int      $remaining
 * @var string[] $codes
 * @var string   $notice
 * @var string   $context
 */

use SecondSeal\Admin\Manager;
use SecondSeal\Auth;
use SecondSeal\Totp;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$descriptions = array(
	'totp'   => __( 'A 6-digit code from Google Authenticator, Aegis, 1Password, Bitwarden or any TOTP app. Changes every 30 seconds — the strongest option.', 'secondseal' ),
	'email'  => __( 'A 6-digit code sent to this email address. Works everywhere, but depends on email delivery.', 'secondseal' ),
	'static' => __( 'A second password set once. The weakest option — it can be phished and never expires — but needs no app and no email.', 'secondseal' ),
);

$messages = array(
	'enabled'        => array( 'success', __( 'Saved. The method works from the next sign-in.', 'secondseal' ) ),
	'disabled'       => array( 'success', __( 'Method turned off.', 'secondseal' ) ),
	'reset'          => array( 'success', __( 'All two-factor methods were removed for this user.', 'secondseal' ) ),
	'backup_ready'   => array( 'success', __( 'New backup codes generated. The old ones no longer work.', 'secondseal' ) ),
	'totp_setup'     => array( 'info', __( 'Add the key to an authenticator app, then confirm with a code it shows.', 'secondseal' ) ),
	'cancelled'      => array( 'info', __( 'Setup cancelled. Nothing was changed.', 'secondseal' ) ),
	'bad_code'       => array( 'error', __( 'That code did not match. Check the time on the phone and try again.', 'secondseal' ) ),
	'weak_password'  => array( 'error', __( 'The static password must be at least 8 characters.', 'secondseal' ) ),
	'no_email'       => array( 'error', __( 'This user has no valid email address.', 'secondseal' ) ),
	'expired'        => array( 'error', __( 'The setup key expired. Start again.', 'secondseal' ) ),
	'confirm_reset'  => array( 'error', __( 'Tick the confirmation box before removing everything.', 'secondseal' ) ),
	'device_forgotten' => array( 'success', __( 'This browser will be asked for a code on the next sign-in.', 'secondseal' ) ),
	'unknown'        => array( 'error', __( 'Unknown action.', 'secondseal' ) ),
);

$account = '' !== (string) $target->user_email ? (string) $target->user_email : (string) $target->user_login;
$issuer  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

if ( '' === $issuer ) {
	$issuer = 'WordPress';
}

$form = static function ( string $action, string $method = '' ) use ( $target, $context ): void {
	printf( '<form method="post" action="%s" class="twofactor-form">', esc_url( admin_url( 'admin-post.php' ) ) );
	wp_nonce_field( Manager::NONCE . '_' . $target->ID );
	echo '<input type="hidden" name="action" value="twofactor_manage" />';
	printf( '<input type="hidden" name="user_id" value="%d" />', (int) $target->ID );
	printf( '<input type="hidden" name="twofactor_context" value="%s" />', esc_attr( $context ) );
	printf( '<input type="hidden" name="twofactor_action" value="%s" />', esc_attr( $action ) );

	if ( '' !== $method ) {
		printf( '<input type="hidden" name="method" value="%s" />', esc_attr( $method ) );
	}
};

$badge = static function ( bool $on ): string {
	return $on
		? '<span class="twofactor-badge is-on">' . esc_html__( 'On', 'secondseal' ) . '</span>'
		: '<span class="twofactor-badge">' . esc_html__( 'Off', 'secondseal' ) . '</span>';
};
?>
<div class="secondseal" id="twofactor">
	<h2><?php esc_html_e( 'Two-factor authentication', 'secondseal' ); ?></h2>

	<?php if ( isset( $messages[ $notice ] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $messages[ $notice ][0] ); ?> inline">
			<p><?php echo esc_html( $messages[ $notice ][1] ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $codes ) : ?>
		<div class="notice notice-warning inline">
			<p><strong><?php esc_html_e( 'Backup codes', 'secondseal' ); ?></strong> — <?php esc_html_e( 'each works once, keep them offline. They are shown only now.', 'secondseal' ); ?></p>
			<p class="twofactor-codes">
				<?php foreach ( $codes as $code ) : ?>
					<code><?php echo esc_html( $code ); ?></code>
				<?php endforeach; ?>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( 'profile' === $context && Auth::is_trusted( $target ) ) : ?>
		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'This browser is trusted: it skips the code for 90 days after a successful check.', 'secondseal' ); ?></p>
			<?php $form( 'forget_device' ); ?>
			<?php submit_button( __( 'Forget this device', 'secondseal' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
	<?php endif; ?>

	<div class="twofactor-methods">
		<?php foreach ( $all as $slug => $provider ) : ?>
			<?php $is_on = isset( $enabled[ $slug ] ); ?>
			<div class="twofactor-method">
				<h2>
					<?php echo esc_html( $provider->label() ); ?>
					<?php echo $badge( $is_on ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</h2>
				<p class="description"><?php echo esc_html( $descriptions[ $slug ] ?? '' ); ?></p>

				<?php if ( 'totp' === $slug ) : ?>
					<?php if ( $is_on ) : ?>
						<?php $form( 'disable', 'totp' ); ?>
						<?php submit_button( __( 'Turn off', 'secondseal' ), 'secondary', 'submit', false ); ?>
						</form>
					<?php elseif ( '' !== $pending ) : ?>
						<?php
						$setup_uri = Totp::uri( $pending, $account, $issuer );

						// The encoder is 56 KB; load it only while a key is on screen.
						wp_enqueue_script( 'qrcode-generator', SECONDSEAL_URL . 'assets/vendor/qrcode.js', array(), '1.4.4', true );
						wp_enqueue_script( 'secondseal-qr', SECONDSEAL_URL . 'assets/qr.js', array( 'qrcode-generator' ), SECONDSEAL_VERSION, true );
						?>
						<div
							class="twofactor-qr"
							data-twofactor-qr="<?php echo esc_attr( $setup_uri ); ?>"
							data-alt="<?php esc_attr_e( 'QR code with the setup key', 'secondseal' ); ?>"
						></div>
						<p><?php esc_html_e( 'Scan it with the app, or enter the key manually:', 'secondseal' ); ?></p>
						<p><code class="twofactor-key"><?php echo esc_html( trim( chunk_split( $pending, 4, ' ' ) ) ); ?></code></p>
						<p>
							<a href="<?php echo esc_url( $setup_uri ); ?>">
								<?php esc_html_e( 'Open in authenticator app', 'secondseal' ); ?>
							</a>
						</p>
						<?php $form( 'confirm_totp', 'totp' ); ?>
						<p>
							<label for="twofactor-code" class="screen-reader-text"><?php esc_html_e( '6-digit code', 'secondseal' ); ?></label>
							<input type="text" name="twofactor_code" id="twofactor-code" class="regular-text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="<?php esc_attr_e( '6-digit code', 'secondseal' ); ?>" />
							<?php submit_button( __( 'Confirm', 'secondseal' ), 'primary', 'submit', false ); ?>
						</p>
						</form>
						<?php $form( 'cancel_totp', 'totp' ); ?>
						<?php submit_button( __( 'Cancel setup', 'secondseal' ), 'link-delete', 'submit', false ); ?>
						</form>
					<?php else : ?>
						<?php $form( 'enable', 'totp' ); ?>
						<?php submit_button( __( 'Set up authenticator app', 'secondseal' ), 'primary', 'submit', false ); ?>
						</form>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( 'email' === $slug ) : ?>
					<?php if ( $is_on ) : ?>
						<p>
							<?php
							printf(
								/* translators: %s: email address. */
								esc_html__( 'Codes go to %s.', 'secondseal' ),
								esc_html( (string) $target->user_email )
							);
							?>
						</p>
						<?php $form( 'disable', 'email' ); ?>
						<?php submit_button( __( 'Turn off', 'secondseal' ), 'secondary', 'submit', false ); ?>
						</form>
					<?php else : ?>
						<?php $form( 'enable', 'email' ); ?>
						<?php submit_button( __( 'Use email codes', 'secondseal' ), 'secondary', 'submit', false ); ?>
						</form>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( 'static' === $slug ) : ?>
					<?php $form( 'enable', 'static' ); ?>
					<p>
						<label for="twofactor-static"><?php esc_html_e( 'Static password', 'secondseal' ); ?></label><br />
						<input type="password" name="twofactor_static" id="twofactor-static" class="regular-text" autocomplete="new-password" minlength="8" />
					</p>
					<?php submit_button( $is_on ? __( 'Replace password', 'secondseal' ) : __( 'Use static password', 'secondseal' ), 'secondary', 'submit', false ); ?>
					</form>
					<?php if ( $is_on ) : ?>
						<?php $form( 'disable', 'static' ); ?>
						<?php submit_button( __( 'Turn off', 'secondseal' ), 'secondary', 'submit', false ); ?>
						</form>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<div class="twofactor-method">
			<h2><?php esc_html_e( 'Backup codes', 'secondseal' ); ?></h2>
			<p class="description">
				<?php
				printf(
					/* translators: %d: number of unused backup codes. */
					esc_html( _n( '%d code left.', '%d codes left.', $remaining, 'secondseal' ) ),
					(int) $remaining
				);
				?>
			</p>
			<?php $form( 'backup' ); ?>
			<?php submit_button( __( 'Generate new codes', 'secondseal' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>

		<?php if ( array() !== $enabled || $remaining > 0 ) : ?>
			<div class="twofactor-method twofactor-danger">
				<h2><?php esc_html_e( 'Remove everything', 'secondseal' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Turns 2FA off for this user and deletes backup codes. Use it when a phone is lost.', 'secondseal' ); ?></p>
				<?php $form( 'reset' ); ?>
				<p>
					<label>
						<input type="checkbox" name="twofactor_confirm" value="1" required />
						<?php esc_html_e( 'Yes, remove all methods', 'secondseal' ); ?>
					</label>
				</p>
				<?php submit_button( __( 'Turn off 2FA and clear data', 'secondseal' ), 'delete', 'submit', false ); ?>
				</form>
			</div>
		<?php endif; ?>
	</div>
</div>
