<?php
/**
 * Module View: Mail Settings (SMTP Connection Management & Check Tools)
 *
 * Isolated UI/HTML template. Loaded by BentostudioMail_Admin_Menu::render_module_view().
 *
 * Rules
 * ─────
 * - Never execute business logic here; only read pre-computed data.
 * - Always escape all output with esc_html(), esc_attr(), esc_url(), etc.
 * - Never call wp_die() or redirect from a view file.
 * - All forms must include wp_nonce_field() before submission.
 *
 * @package BentostudioMail\Modules\MailSettings
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bentostudiomail_render_module_mailsettings() {

	// -------------------------------------------------------------------------
	// Live data – fetched from wp_options (replaces former mock variables)
	// -------------------------------------------------------------------------

	$smtp_enabled    = (bool) get_option( 'bentostudiomail_smtp_enabled', false );
	$smtp_host       = (string) get_option( 'bentostudiomail_smtp_host', '' );
	$smtp_port       = (int) get_option( 'bentostudiomail_smtp_port', 587 );
	$smtp_secure     = (string) get_option( 'bentostudiomail_smtp_secure', 'tls' );
	$smtp_auth       = (bool) get_option( 'bentostudiomail_smtp_auth', true );
	$smtp_username   = (string) get_option( 'bentostudiomail_smtp_username', '' );
	$smtp_from_email = (string) get_option( 'bentostudiomail_smtp_from_email', '' );
	$smtp_from_name  = (string) get_option( 'bentostudiomail_smtp_from_name', '' );

	// SMTP connection-test result (written by bentostudiomail_mail_settings_handle_test).
	// The transient lives for 60 s; we consume it on first page load after the test.
	$smtp_test_result = get_transient( 'bentostudiomail_smtp_test_result' );
	if ( false !== $smtp_test_result ) {
		delete_transient( 'bentostudiomail_smtp_test_result' );
	}

	// -------------------------------------------------------------------------
	// Conflict detection – known third-party SMTP plugins
	// -------------------------------------------------------------------------

	$bentostudiomail_known_smtp_plugins = [
		'wp-mail-smtp/wp_mail_smtp.php'                 => 'WP Mail SMTP',
		'post-smtp/postman-smtp.php'                    => 'Post SMTP',
		'easy-wp-smtp/easy-wp-smtp.php'                 => 'Easy WP SMTP',
		'fluent-smtp/fluent-smtp.php'                   => 'FluentSMTP',
		'smtp-mailer/main.php'                          => 'SMTP Mailer',
		'civicrm-wp-mail-sync/civicrm-wp-mail-sync.php' => 'CiviCRM WP Mail Sync',
		'bws-smtp/bws-smtp.php'                         => 'SMTP by BestWebSoft',
		'gmail-smtp/main.php'                           => 'Gmail SMTP',
		'sar-friendly-smtp/sar-friendly-smtp.php'       => 'SAR Friendly SMTP',
		'wp-sendgrid-smtp/wp-sendgrid-smtp.php'         => 'WP SendGrid SMTP',
	];

	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$bentostudiomail_active_conflicts = [];
	foreach ( $bentostudiomail_known_smtp_plugins as $plugin_file => $plugin_name ) {
		if ( is_plugin_active( $plugin_file ) ) {
			$bentostudiomail_active_conflicts[] = $plugin_name;
		}
	}

	// Stored password is never rendered back; only a masked placeholder if one exists.
	$smtp_password_stored = (string) get_option( 'bentostudiomail_smtp_password', '' );
	$smtp_password_value  = '' !== $smtp_password_stored ? '********' : '';
	?>

	<p>
		<?php esc_html_e( 'Configure SMTP connections and test email settings. These settings override the standard PHP mail function.', 'bentostudio-mail' ); ?>
	</p>

	<?php if ( ! empty( $bentostudiomail_active_conflicts ) ) : ?>
		<div class="bentostudiomail-conflict-notice">
			<p class="bentostudiomail-conflict-notice__headline">
				<span class="dashicons dashicons-warning"></span>
				<?php esc_html_e( 'Possible conflicts detected', 'bentostudio-mail' ); ?>
			</p>
			<p class="bentostudiomail-conflict-notice__text">
				<?php esc_html_e( 'The following active SMTP plugins may interfere with Bentostudio Mail email sending. Deactivate these plugins to avoid conflicts:', 'bentostudio-mail' ); ?>
			</p>
			<ul class="bentostudiomail-conflict-notice__list">
				<?php foreach ( $bentostudiomail_active_conflicts as $conflict_name ) : ?>
					<li><?php echo esc_html( $conflict_name ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="md-grid">

		<!-- SMTP Connection card -->
		<div class="md-card">
			<div class="md-card-content">
				<h2>
					<span class="dashicons dashicons-email-alt"></span>
					<?php esc_html_e( 'SMTP Connection', 'bentostudio-mail' ); ?>
				</h2>
				<p><?php esc_html_e( 'Configure your SMTP connection data for reliable email sending.', 'bentostudio-mail' ); ?></p>

				<div>
					<?php if ( $smtp_enabled ) : ?>
						<span class="md-status active"><?php esc_html_e( 'Enabled', 'bentostudio-mail' ); ?></span>
					<?php else : ?>
						<span class="md-status inactive"><?php esc_html_e( 'Disabled', 'bentostudio-mail' ); ?></span>
					<?php endif; ?>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'bentostudiomail_toggle_smtp', 'bentostudiomail_nonce_toggle' ); ?>
					<input type="hidden" name="action" value="bentostudiomail_toggle_smtp">

					<?php if ( $smtp_enabled ) : ?>
						<div class="md-card-actions">
							<button type="submit" class="button button-secondary"><?php esc_html_e( 'Disable SMTP', 'bentostudio-mail' ); ?></button>
							<a href="#bentostudiomail-smtp-config" class="button button-secondary"><?php esc_html_e( 'Settings', 'bentostudio-mail' ); ?></a>
						</div>
					<?php else : ?>
						<input type="hidden" name="smtp_enable" value="1">
						<div class="md-card-actions">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Enable SMTP', 'bentostudio-mail' ); ?></button>
							<a href="#bentostudiomail-smtp-config" class="button button-secondary"><?php esc_html_e( 'Settings', 'bentostudio-mail' ); ?></a>
						</div>
					<?php endif; ?>
				</form>
			</div>
		</div>

		<!-- SMTP Diagnosis card -->
		<div class="md-card">
			<div class="md-card-content">
				<h2>
					<span class="dashicons dashicons-chart-line"></span>
					<?php esc_html_e( 'SMTP Diagnosis', 'bentostudio-mail' ); ?>
				</h2>
				<p><?php esc_html_e( 'Check the SMTP connection and identify issues.', 'bentostudio-mail' ); ?></p>

				<div>
					<?php if ( false !== $smtp_test_result ) : ?>
						<?php if ( $smtp_test_result['success'] ) : ?>
							<span class="md-status active"><?php esc_html_e( 'Last test: Successful', 'bentostudio-mail' ); ?></span>
						<?php else : ?>
							<span class="md-status inactive"><?php esc_html_e( 'Last test: Failed', 'bentostudio-mail' ); ?></span>
						<?php endif; ?>
					<?php else : ?>
						<span class="md-status active"><?php esc_html_e( 'Ready for testing', 'bentostudio-mail' ); ?></span>
					<?php endif; ?>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'bentostudiomail_test_smtp_connection', 'bentostudiomail_nonce_test' ); ?>
					<input type="hidden" name="action" value="bentostudiomail_test_smtp_connection">

					<div class="md-card-actions">
						<button type="submit" class="button button-secondary"><?php esc_html_e( 'Check now', 'bentostudio-mail' ); ?></button>
					</div>
				</form>
			</div>
		</div>

		<!-- Test Email card -->
		<div class="md-card">
			<div class="md-card-content">
				<h2>
					<span class="dashicons dashicons-testimonial"></span>
					<?php esc_html_e( 'Test Email', 'bentostudio-mail' ); ?>
				</h2>
				<p><?php esc_html_e( 'Send a test email to your address to verify the configuration.', 'bentostudio-mail' ); ?></p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'bentostudiomail_send_test_email', 'bentostudiomail_nonce_send_test' ); ?>
					<input type="hidden" name="action" value="bentostudiomail_send_test_email">

					<div>
						<label for="test_email_recipient"><?php esc_html_e( 'Recipient address', 'bentostudio-mail' ); ?></label>
						<input
							type="email"
							id="test_email_recipient"
							name="test_email_recipient"
							value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>"
							class="regular-text"
							placeholder="example@domain.com"
							required
						>
					</div>

					<div class="md-card-actions-direct">
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Send test', 'bentostudio-mail' ); ?></button>
					</div>
				</form>
			</div>
		</div>

	</div><!-- .md-grid -->

	<?php if ( false !== $smtp_test_result ) : ?>
		<div class="md-header">
			<h2><?php esc_html_e( 'SMTP Connection Test – Log', 'bentostudio-mail' ); ?></h2>
		</div>

		<div class="bentostudiomail-module-panel">
			<?php if ( $smtp_test_result['success'] ) : ?>
				<div class="notice notice-success inline">
					<p><?php esc_html_e( 'Connection established successfully.', 'bentostudio-mail' ); ?></p>
				</div>
			<?php else : ?>
				<div class="notice notice-error inline">
					<p><?php esc_html_e( 'Connection failed.', 'bentostudio-mail' ); ?></p>
				</div>
			<?php endif; ?>
			<pre><?php echo esc_html( $smtp_test_result['log'] ); ?></pre>
		</div>
	<?php endif; ?>

	<div class="md-grid" style="grid-template-columns: 1fr 1fr; align-items: start;">

		<div>
			<div class="md-header" id="bentostudiomail-smtp-config">
				<h2><?php esc_html_e( 'SMTP Configuration', 'bentostudio-mail' ); ?></h2>
			</div>

			<div class="bentostudiomail-module-panel">
				<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( 'bentostudiomail_smtp_settings' ); ?>

			<table class="form-table" role="presentation">

				<tr>
					<th scope="row"><label for="smtp_host"><?php esc_html_e( 'SMTP Host', 'bentostudio-mail' ); ?></label></th>
					<td><input type="text" id="smtp_host" name="bentostudiomail_smtp_host" value="<?php echo esc_attr( $smtp_host ); ?>" class="regular-text"></td>
				</tr>

				<tr>
					<th scope="row"><label for="smtp_port"><?php esc_html_e( 'SMTP Port', 'bentostudio-mail' ); ?></label></th>
					<td><input type="number" id="smtp_port" name="bentostudiomail_smtp_port" value="<?php echo esc_attr( $smtp_port ); ?>" class="small-text"></td>
				</tr>

				<tr>
					<th scope="row"><label for="smtp_secure"><?php esc_html_e( 'Encryption', 'bentostudio-mail' ); ?></label></th>
					<td>
						<select id="smtp_secure" name="bentostudiomail_smtp_secure">
							<option value="none" <?php selected( $smtp_secure, 'none' ); ?>><?php esc_html_e( 'None', 'bentostudio-mail' ); ?></option>
							<option value="tls" <?php selected( $smtp_secure, 'tls' ); ?>><?php esc_html_e( 'TLS', 'bentostudio-mail' ); ?></option>
							<option value="ssl" <?php selected( $smtp_secure, 'ssl' ); ?>><?php esc_html_e( 'SSL', 'bentostudio-mail' ); ?></option>
						</select>
					</td>
				</tr>

				<tr>
					<th scope="row"><label for="smtp_auth"><?php esc_html_e( 'SMTP Authentication', 'bentostudio-mail' ); ?></label></th>
					<td>
						<input type="checkbox" id="smtp_auth" name="bentostudiomail_smtp_auth" value="1" <?php checked( $smtp_auth ); ?>>
						<p class="description"><?php esc_html_e( 'Authentication required for SMTP.', 'bentostudio-mail' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row"><label for="smtp_username"><?php esc_html_e( 'SMTP Username', 'bentostudio-mail' ); ?></label></th>
					<td><input type="text" id="smtp_username" name="bentostudiomail_smtp_username" value="<?php echo esc_attr( $smtp_username ); ?>" class="regular-text"></td>
				</tr>

				<tr>
					<th scope="row"><label for="smtp_password"><?php esc_html_e( 'SMTP Password', 'bentostudio-mail' ); ?></label></th>
					<td>
						<input type="password" id="smtp_password" name="bentostudiomail_smtp_password" value="<?php echo esc_attr( $smtp_password_value ); ?>" class="regular-text" autocomplete="new-password">
					</td>
				</tr>

				<tr>
					<th scope="row"><label for="smtp_from_email"><?php esc_html_e( 'Sender Email', 'bentostudio-mail' ); ?></label></th>
					<td><input type="email" id="smtp_from_email" name="bentostudiomail_smtp_from_email" value="<?php echo esc_attr( $smtp_from_email ); ?>" class="regular-text"></td>
				</tr>

				<tr>
					<th scope="row"><label for="smtp_from_name"><?php esc_html_e( 'Sender Name', 'bentostudio-mail' ); ?></label></th>
					<td><input type="text" id="smtp_from_name" name="bentostudiomail_smtp_from_name" value="<?php echo esc_attr( $smtp_from_name ); ?>" class="regular-text"></td>
				</tr>

			</table>

			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'bentostudio-mail' ); ?></button>
			</p>
		</form>
			</div><!-- .bentostudiomail-module-panel -->
		</div><!-- SMTP Configuration column -->

		<div>
			<div class="md-header">
				<h2>
					<span class="dashicons dashicons-admin-site-alt3"></span>
					<?php esc_html_e( 'Current WordPress Settings', 'bentostudio-mail' ); ?>
				</h2>
			</div>

			<div class="bentostudiomail-module-panel">
			<?php
			$detector_result = Mail_Detector::detect();

			// Determine display case.
			// Case 1: own SMTP active and detected settings match own settings.
			// Case 2: own SMTP active but detected settings differ.
			// Case 3: own SMTP not active.
			$detected_host = isset( $detector_result['details']['host'] ) ? $detector_result['details']['host'] : '';
			$detected_port = isset( $detector_result['details']['port'] ) ? (int) $detector_result['details']['port'] : 0;

			$settings_match = $smtp_enabled
				&& 'smtp' === $detector_result['method']
				&& $detected_host === $smtp_host
				&& $detected_port === $smtp_port;

			if ( $smtp_enabled && $settings_match ) :
			?>
				<!-- Case 1: own SMTP active, settings match -->
				<div class="notice notice-success inline">
					<p><?php esc_html_e( 'Current mail settings detected and active.', 'bentostudio-mail' ); ?></p>
				</div>

			<?php elseif ( $smtp_enabled && ! $settings_match ) : ?>
				<!-- Case 2: own SMTP active, but detected settings differ -->
				<div class="notice notice-warning inline" style="border-left-color: #d97706;">
					<p><?php esc_html_e( 'Current Mailsettings different.', 'bentostudio-mail' ); ?></p>
				</div>

				<?php if ( ! empty( $detector_result['details'] ) ) : ?>
					<table class="form-table" role="presentation">
						<?php foreach ( $detector_result['details'] as $key => $value ) : ?>
							<tr>
								<th scope="row">
									<?php
									switch ( $key ) {
										case 'host':
											$label = __( 'SMTP Host', 'bentostudio-mail' );
											break;
										case 'port':
											$label = __( 'SMTP Port', 'bentostudio-mail' );
											break;
										case 'smtp_secure':
											$label = __( 'Encryption', 'bentostudio-mail' );
											break;
										case 'smtp_auth':
											$label = __( 'SMTP Authentication', 'bentostudio-mail' );
											break;
										case 'username':
											$label = __( 'SMTP Username', 'bentostudio-mail' );
											break;
										case 'sendmail_path':
											$label = __( 'Sendmail Path', 'bentostudio-mail' );
											break;
										default:
											$label = ucfirst( str_replace( '_', ' ', $key ) );
											break;
									}
									echo esc_html( $label );
									?>
								</th>
								<td>
									<?php
									if ( 'smtp_auth' === $key ) {
										echo $value ? esc_html__( 'Enabled', 'bentostudio-mail' ) : esc_html__( 'Disabled', 'bentostudio-mail' );
									} elseif ( 'smtp_secure' === $key && 'none' === $value ) {
										echo esc_html__( 'None', 'bentostudio-mail' );
									} else {
										echo esc_html( $value );
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>

			<?php else : ?>
				<!-- Case 3: own SMTP not active – show detected settings as-is -->
				<div class="notice inline" style="border-left-color: #b0b0b0 !important; background-color: #f5f5f5 !important;">
					<p><?php echo esc_html( $detector_result['message'] ); ?></p>
				</div>

				<?php if ( ! empty( $detector_result['details'] ) ) : ?>
					<table class="form-table" role="presentation">
						<?php foreach ( $detector_result['details'] as $key => $value ) : ?>
							<tr>
								<th scope="row">
									<?php
									switch ( $key ) {
										case 'host':
											$label = __( 'SMTP Host', 'bentostudio-mail' );
											break;
										case 'port':
											$label = __( 'SMTP Port', 'bentostudio-mail' );
											break;
										case 'smtp_secure':
											$label = __( 'Encryption', 'bentostudio-mail' );
											break;
										case 'smtp_auth':
											$label = __( 'SMTP Authentication', 'bentostudio-mail' );
											break;
										case 'username':
											$label = __( 'SMTP Username', 'bentostudio-mail' );
											break;
										case 'sendmail_path':
											$label = __( 'Sendmail Path', 'bentostudio-mail' );
											break;
										default:
											$label = ucfirst( str_replace( '_', ' ', $key ) );
											break;
									}
									echo esc_html( $label );
									?>
								</th>
								<td>
									<?php
									if ( 'smtp_auth' === $key ) {
										echo $value ? esc_html__( 'Enabled', 'bentostudio-mail' ) : esc_html__( 'Disabled', 'bentostudio-mail' );
									} elseif ( 'smtp_secure' === $key && 'none' === $value ) {
										echo esc_html__( 'None', 'bentostudio-mail' );
									} else {
										echo esc_html( $value );
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php else : ?>
					<p>
						<?php esc_html_e( 'No additional configuration details available.', 'bentostudio-mail' ); ?>
					</p>
				<?php endif; ?>

			<?php endif; ?>

			</div>
		</div><!-- Current WordPress Settings column -->

	</div><!-- .md-grid -->
	<?php
}