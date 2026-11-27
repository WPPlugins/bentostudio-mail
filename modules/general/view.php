<?php
/**
 * Module View: General (Dashboard Overview)
 *
 * Isolated UI/HTML template. Loaded by BentostudioMail_Admin_Menu::render_dashboard_page().
 *
 * @package BentostudioMail\Modules\General
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the general dashboard module overview page.
 *
 * @since 1.0.0
 *
 * @return void
 */
function bentostudiomail_render_module_general() {

	// Verify user permissions (administrators retain full access).
	$is_admin           = current_user_can( 'manage_options' );
	$can_view_statistik = $is_admin || current_user_can( 'bentostudiomail_access_statistik' );
	$can_view_smtp      = $is_admin || current_user_can( 'bentostudiomail_access_smtp' );
	$can_view_settings  = $is_admin || current_user_can( 'bentostudiomail_access_settings' );

	// Retrieve stored SMTP status.
	$smtp_enabled = (bool) get_option( 'bentostudiomail_smtp_enabled', false );
	$smtp_host    = (string) get_option( 'bentostudiomail_smtp_host', '' );

	// Build destination URLs for dashboard cards.
	$url_statistik = admin_url( 'admin.php?page=bentostudio-mail-statistik' );
	$url_smtp      = admin_url( 'admin.php?page=bentostudio-mail-smtp' );
	$url_settings  = admin_url( 'admin.php?page=bentostudio-mail-settings' );

	// Fetch statistics parameters if permissions allow viewing.
	if ( $can_view_statistik ) {
		$stats        = BentostudioMail_Log_DB::get_stats();
		$total_sent   = $stats['total'];
		$success_rate = $stats['rate'];

		$stat_enabled = (bool) get_option( 'bentostudiomail_statistik_enabled', 1 );
		$log_types    = (array) get_option( 'bentostudiomail_statistik_log_types', [ 'success', 'failed' ] );

		$type_labels = [
			'success' => esc_html__( 'Delivered (Success)', 'bentostudio-mail' ),
			'failed'  => esc_html__( 'Not delivered (Failed)', 'bentostudio-mail' ),
		];

		$display_types = array_intersect( $log_types, array_keys( $type_labels ) );
		$types_text    = ! empty( $display_types ) ? implode( ', ', array_values( $display_types ) ) : '';

		$success_color = $success_rate >= 90.0 ? 'success' : 'warning';

		$max_days        = (int) get_option( 'bentostudiomail_statistik_max_days', 0 );
		$max_entries     = (int) get_option( 'bentostudiomail_statistik_max_entries', 0 );
		$effective_days  = $max_days > 0 ? $max_days : 14;
		$effective_limit = $max_entries > 0 ? $max_entries : 10000;
		$privacy_mode    = (bool) get_option( 'bentostudiomail_statistik_privacy_mode', 0 );

		$storage_limit_text = sprintf(
			/* translators: 1: Number of days, 2: Number of entries. */
			esc_html__( 'Limit: %1$d days or %2$s entries', 'bentostudio-mail' ),
			$effective_days,
			number_format_i18n( $effective_limit )
		);
	}
	?>

	<p class="bentostudiomail-dashboard-subtitle">
		<?php esc_html_e( 'Welcome to the Bentostudio Mail dashboard. Here you will find an overview of all features, the current status of the SMTP connection, and a summary of email statistics.', 'bentostudio-mail' ); ?>
	</p>

	<div class="md-grid column-3">

		<?php if ( $can_view_statistik ) : ?>
			<?php // Card: Mail statistics overview. ?>
			<div class="md-card">
				<div class="md-card-content">
					<h2>
						<span class="dashicons dashicons-chart-bar"></span>
						<?php esc_html_e( 'Mail Statistics', 'bentostudio-mail' ); ?>
					</h2>
					<p><?php esc_html_e( 'Evaluation of email sending and delivery rates.', 'bentostudio-mail' ); ?></p>

					<div>
						<?php if ( $stat_enabled ) : ?>
							<div class="md-status active" style="margin-bottom: 20px;"><?php esc_html_e( 'Enabled', 'bentostudio-mail' ); ?></div>
							<div class="md-grid" style="grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 10px;">
								<div>
									<div style="color: var(--wp-text-secondary);"><?php esc_html_e( 'Limit:', 'bentostudio-mail' ); ?></div>
								</div>
								<div>
									<div style="color: var(--wp-text-secondary);">
										<b style="color: var(--wp-success-text);">
											<?php echo esc_html( number_format_i18n( $effective_days ) . ' ' . _x( 'days', 'settings field suffix', 'bentostudio-mail' ) ); ?>
										</b>
									</div>
								</div>
							</div>
							<div class="md-grid" style="grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 10px;">
								<div>
									<div style="color: var(--wp-text-secondary);"><?php esc_html_e( 'Privacy Mode', 'bentostudio-mail' ); ?></div>
								</div>
								<div>
									<?php if ( $privacy_mode ) : ?>
										<div style="color: var(--wp-text-secondary);">
											<b style="color: var(--wp-success-text);">
												<?php esc_html_e( 'Enabled', 'bentostudio-mail' ); ?>
											</b>
										</div>
									<?php else : ?>
										<div style="color: var(--wp-text-secondary);">
											<b style="color: var(--wp-text-dark);">
												<?php esc_html_e( 'Disabled', 'bentostudio-mail' ); ?>
											</b>
										</div>
									<?php endif; ?>
								</div>
							</div>
						<?php else : ?>
							<div class="md-status inactive" style="margin-bottom: 10px;"><?php esc_html_e( 'Disabled', 'bentostudio-mail' ); ?></div>
							<div style="display: block; margin-top: 8px; font-size: 13px; color: var(--wp-text-secondary);">
								<?php esc_html_e( 'No emails are being stored.', 'bentostudio-mail' ); ?>
							</div>
						<?php endif; ?>
					</div>

					<div class="md-grid" style="grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 0;">
						<div>
							<div class="md-card-value" style="font-size: 24px; margin-bottom: 2px; margin-top: 0px; padding-top: 10px;">
								<?php echo esc_html( number_format_i18n( $total_sent ) ); ?>
							</div>
							<div style="color: var(--wp-text-secondary);"><?php esc_html_e( 'Sent', 'bentostudio-mail' ); ?></div>
						</div>
						<div>
							<div class="md-card-value" data-color="<?php echo esc_attr( $success_color ); ?>" style="font-size: 24px; margin-bottom: 2px; margin-top: 0px; padding-top: 10px;">
								<?php echo esc_html( number_format( $success_rate, 1 ) ); ?> %
							</div>
							<div style="color: var(--wp-text-secondary);"><?php esc_html_e( 'Success Rate', 'bentostudio-mail' ); ?></div>
						</div>
					</div>

					<div class="md-card-actions">
						<a href="<?php echo esc_url( $url_statistik ); ?>" class="button button-secondary">
							<?php esc_html_e( 'View Statistics', 'bentostudio-mail' ); ?>
						</a>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $can_view_smtp ) : ?>
			<?php // Card: SMTP connection status. ?>
			<div class="md-card">
				<div class="md-card-content">
					<h2>
						<span class="dashicons dashicons-email-alt"></span>
						<?php esc_html_e( 'SMTP Connection', 'bentostudio-mail' ); ?>
					</h2>
					<p><?php esc_html_e( 'Status of the SMTP relay for your website email sending.', 'bentostudio-mail' ); ?></p>

					<div style="margin-bottom: 15px;">
						<?php if ( $smtp_enabled && ! empty( $smtp_host ) ) : ?>
							<div class="md-status active" style="margin-bottom: 15px;"><?php esc_html_e( 'Enabled', 'bentostudio-mail' ); ?></div>
							<span style="display: block; margin-top: 8px; font-size: 12px; color: var(--wp-text-secondary);">
								<?php echo esc_html__( 'Server:', 'bentostudio-mail' ) . ' ' . esc_html( $smtp_host ); ?>
							</span>
						<?php else : ?>
							<span class="md-status inactive"><?php esc_html_e( 'Inactive', 'bentostudio-mail' ); ?></span>
						<?php endif; ?>
					</div>

					<div class="md-card-actions">
						<a href="<?php echo esc_url( $url_smtp ); ?>" class="button button-secondary">
							<?php esc_html_e( 'Configure SMTP', 'bentostudio-mail' ); ?>
						</a>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $can_view_settings ) : ?>
			<?php // Card: Plugin setup and role permissions. ?>
			<div class="md-card">
				<div class="md-card-content">
					<h2>
						<span class="dashicons dashicons-admin-settings"></span>
						<?php esc_html_e( 'Plugin Setup', 'bentostudio-mail' ); ?>
					</h2>
					<p><?php esc_html_e( 'Security, role assignments, and statistics settings.', 'bentostudio-mail' ); ?></p>

					<div style="margin-bottom: 20px; font-size: 13px; color: var(--wp-text-secondary);">
						<span class="dashicons dashicons-shield" style="font-size: 16px; width: 16px; height: 16px; vertical-align: text-bottom; margin-right: 5px;"></span>
						<?php esc_html_e( 'Role access and statistics settings.', 'bentostudio-mail' ); ?>
					</div>

					<div class="md-card-actions">
						<a href="<?php echo esc_url( $url_settings ); ?>" class="button button-secondary">
							<?php esc_html_e( 'Manage Settings', 'bentostudio-mail' ); ?>
						</a>
					</div>
				</div>
			</div>
		<?php endif; ?>

	</div>

	<?php if ( $can_view_statistik ) : ?>

		<div class="md-header" style="margin-top:30px;margin-bottom:15px;">
			<h2>
				<span class="dashicons dashicons-format-aside"></span>
				<?php esc_html_e( 'Recent Activity (Summary)', 'bentostudio-mail' ); ?>
			</h2>
		</div>

		<?php
		// Fetch the latest 5 entries for the overview table.
		$recent_log    = BentostudioMail_Log_DB::get_logs( 1, 5 );
		$recent_emails = $recent_log['items'];
		?>

		<?php if ( empty( $recent_emails ) ) : ?>

			<div class="notice notice-info inline">
				<p><?php esc_html_e( 'No emails logged yet. Once WordPress sends an email, it will automatically appear here.', 'bentostudio-mail' ); ?></p>
			</div>

		<?php else : ?>

			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Timestamp', 'bentostudio-mail' ); ?></th>
						<th><?php esc_html_e( 'Recipient', 'bentostudio-mail' ); ?></th>
						<th><?php esc_html_e( 'Subject', 'bentostudio-mail' ); ?></th>
						<th><?php esc_html_e( 'Source', 'bentostudio-mail' ); ?></th>
						<th><?php esc_html_e( 'Sending Method', 'bentostudio-mail' ); ?></th>
						<th><?php esc_html_e( 'Status', 'bentostudio-mail' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $recent_emails as $mail ) : ?>
						<?php
						$row_class = ( 'failed' === $mail->status )
							? 'bentostudiomail-mail-log-row bentostudiomail-row-failed'
							: 'bentostudiomail-mail-log-row';
						?>
						<tr
							class="<?php echo esc_attr( $row_class ); ?>"
							data-mail-id="<?php echo esc_attr( (string) $mail->id ); ?>"
							tabindex="0"
							title="<?php esc_attr_e( 'Click for details', 'bentostudio-mail' ); ?>"
						>
							<td><span class="bentostudiomail-timestamp"><?php echo esc_html( $mail->sent_at ); ?></span></td>
							<td><strong><?php echo esc_html( $mail->recipient ); ?></strong></td>
							<td><?php echo esc_html( $mail->subject ); ?></td>
							<td>
								<span class="bentostudiomail-source-label"><?php echo esc_html( $mail->source_label ); ?></span>
								<?php if ( '' !== (string) $mail->origin_title ) : ?>
									<small class="bentostudiomail-origin"><?php echo esc_html( $mail->origin_title . ( $mail->origin_post_id ? ' (#' . (int) $mail->origin_post_id . ')' : '' ) ); ?></small>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $mail->sending_method ); ?></td>
							<td>
								<?php if ( 'success' === $mail->status ) : ?>
									<span style="color: var(--wp-success-text); font-weight: 600;">
										<span class="dashicons dashicons-yes" style="font-size: 18px; width: 18px; height: 18px; vertical-align: text-bottom;"></span>
										<?php esc_html_e( 'Successful', 'bentostudio-mail' ); ?>
									</span>
								<?php else : ?>
									<span style="color: var(--wp-error-text); font-weight: 600;">
										<span class="dashicons dashicons-no" style="font-size: 18px; width: 18px; height: 18px; vertical-align: text-bottom;"></span>
										<?php esc_html_e( 'Failed', 'bentostudio-mail' ); ?>
									</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<div style="margin-top: 15px; text-align: right;">
				<a href="<?php echo esc_url( $url_statistik ); ?>" class="button button-secondary">
					<?php esc_html_e( 'View complete email log', 'bentostudio-mail' ); ?> &rarr;
				</a>
			</div>

		<?php endif; ?>

	<?php endif; ?>
	<?php
}