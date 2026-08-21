<?php
/**
 * Module View: Statistik (Mail History & Analytics)
 *
 * Isolated UI/HTML template. Loaded by BentostudioMail_Admin_Menu::render_statistics_page().
 *
 * @package BentostudioMail\Modules\Statistik
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bentostudiomail_render_module_statistik() {

	// ── Data ────────────────────────────────────────────────────────────────

	$per_page = 25;

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reine Pagination beim Lesen des Logs, keine datenverändernde Aktion.
	$current_page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;

	$log_data = BentostudioMail_Log_DB::get_logs( $current_page, $per_page );
	$stats    = BentostudioMail_Log_DB::get_stats();

	$items       = $log_data['items'];
	$total_items = $log_data['total'];
	$total_pages = $log_data['pages'];

	$base_url = add_query_arg( 'page', 'bentostudio-mail-statistik', admin_url( 'admin.php' ) );

	$success_color = $stats['rate'] >= 90.0 ? 'success' : 'warning';

	/* translators: %d: total number of log entries */
	$entries_label = sprintf( _n( '%d entry', '%d entries', $total_items, 'bentostudio-mail' ), $total_items );
	?>

	<p class="bentostudiomail-dashboard-subtitle">
		<?php esc_html_e( 'Here you can see detailed statistics and the complete email log of the current WordPress system.', 'bentostudio-mail' ); ?>
	</p>

	<div class="md-grid">

		<div class="md-card">
			<div class="md-card-content">
				<h2>
					<span class="dashicons dashicons-email-alt"></span>
					<?php esc_html_e( 'Sent Emails', 'bentostudio-mail' ); ?>
				</h2>
				<div class="md-card-value"><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></div>
				<p><?php esc_html_e( 'Total number of emails sent through the system.', 'bentostudio-mail' ); ?></p>
			</div>
		</div>

		<div class="md-card">
			<div class="md-card-content">
				<h2>
					<span class="dashicons dashicons-yes"></span>
					<?php esc_html_e( 'Success Rate', 'bentostudio-mail' ); ?>
				</h2>
				<div class="md-card-value" data-color="<?php echo esc_attr( $success_color ); ?>">
					<?php echo esc_html( number_format( $stats['rate'], 1 ) ); ?> %
				</div>
				<p><?php esc_html_e( 'Share of successfully delivered emails.', 'bentostudio-mail' ); ?></p>
			</div>
		</div>

		<div class="md-card">
			<div class="md-card-content">
				<h2>
					<span class="dashicons dashicons-no"></span>
					<?php esc_html_e( 'Failed', 'bentostudio-mail' ); ?>
				</h2>
				<div class="md-card-value" data-color="error"><?php echo esc_html( number_format_i18n( $stats['failed'] ) ); ?></div>
				<p><?php esc_html_e( 'Number of failed email transmissions.', 'bentostudio-mail' ); ?></p>
			</div>
		</div>

	</div><!-- .md-grid -->

	<div class="md-header" style="margin-top:30px;margin-bottom:15px;">
		<h2>
			<span class="dashicons dashicons-format-aside"></span>
			<?php esc_html_e( 'Detailed Email Log', 'bentostudio-mail' ); ?>
		</h2>
	</div>

	<?php if ( empty( $items ) ) : ?>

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
				<?php foreach ( $items as $mail ) : ?>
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
						<td><span class="bentostudiomail-source-label"><?php echo esc_html( $mail->source_label ); ?></span></td>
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

		<div class="tablenav bottom" style="margin-top:15px;">
			<div class="tablenav-pages">

				<span class="displaying-num"><?php echo esc_html( $entries_label ); ?></span>

				<?php if ( $total_pages > 1 ) : ?>
					<span class="pagination-links">

						<?php if ( $current_page > 1 ) : ?>
							<a class="button first-page" href="<?php echo esc_url( add_query_arg( 'paged', 1, $base_url ) ); ?>">&laquo;</a>
							<a class="button prev-page" href="<?php echo esc_url( add_query_arg( 'paged', $current_page - 1, $base_url ) ); ?>">&lsaquo;</a>
						<?php else : ?>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>
						<?php endif; ?>

						<span class="paging-input">
							<?php echo esc_html( (string) $current_page ); ?> <?php esc_html_e( 'of', 'bentostudio-mail' ); ?>
							<span class="total-pages"><?php echo esc_html( (string) $total_pages ); ?></span>
						</span>

						<?php if ( $current_page < $total_pages ) : ?>
							<a class="button next-page" href="<?php echo esc_url( add_query_arg( 'paged', $current_page + 1, $base_url ) ); ?>">&rsaquo;</a>
							<a class="button last-page" href="<?php echo esc_url( add_query_arg( 'paged', $total_pages, $base_url ) ); ?>">&raquo;</a>
						<?php else : ?>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&rsaquo;</span>
							<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&raquo;</span>
						<?php endif; ?>

					</span><!-- .pagination-links -->
				<?php endif; ?>

			</div><!-- .tablenav-pages -->
		</div><!-- .tablenav.bottom -->

	<?php endif; ?>
	<?php
}