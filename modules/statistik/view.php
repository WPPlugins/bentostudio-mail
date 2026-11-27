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

/**
 * Renders the statistics and mail history admin page.
 *
 * @since 1.0.0
 *
 * @return void
 */
function bentostudiomail_render_module_statistik() {

	/* ==========================================================================
	   CONTROLLER / DATA LAYER
	   ========================================================================== */

	$per_page = 25;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$current_page  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$deleted_count = isset( $_GET['deleted'] ) ? absint( $_GET['deleted'] ) : 0;

	// Recipient and Subject preserve internal whitespace for exact DB matching.
	$filter_recipient = isset( $_GET['filter_recipient'] ) ? trim( wp_strip_all_tags( wp_unslash( (string) $_GET['filter_recipient'] ) ) ) : '';
	$filter_subject   = isset( $_GET['filter_subject'] )   ? trim( wp_strip_all_tags( wp_unslash( (string) $_GET['filter_subject'] ) ) )   : '';
	$filter_source    = isset( $_GET['filter_source'] )    ? sanitize_text_field( wp_unslash( $_GET['filter_source'] ) )                   : '';
	$filter_status    = isset( $_GET['filter_status'] )    ? sanitize_key( wp_unslash( $_GET['filter_status'] ) )                          : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$active_filters = array_filter(
		[
			'recipient' => $filter_recipient,
			'subject'   => $filter_subject,
			'source'    => $filter_source,
			'status'    => $filter_status,
		]
	);

	$log_data    = BentostudioMail_Log_DB::get_logs( $current_page, $per_page, $active_filters );
	$stats       = BentostudioMail_Log_DB::get_stats();
	$items       = $log_data['items'];
	$total_items = $log_data['total'];
	$total_pages = $log_data['pages'];

	$filter_query_args = array_filter(
		[
			'filter_recipient' => $filter_recipient,
			'filter_subject'   => $filter_subject,
			'filter_source'    => $filter_source,
			'filter_status'    => $filter_status,
		]
	);

	$base_url = add_query_arg(
		array_merge( [ 'page' => 'bentostudio-mail-statistik' ], $filter_query_args ),
		admin_url( 'admin.php' )
	);

	$success_color = $stats['rate'] >= 90.0 ? 'success' : 'warning';

	/* translators: %d: Total number of log entries. */
	$entries_label  = sprintf( _n( '%d entry', '%d entries', $total_items, 'bentostudio-mail' ), $total_items );
	$filter_options = BentostudioMail_Log_DB::get_filter_options();

	/* ==========================================================================
	   VIEW LAYER (HTML-Ausgabe)
	   ========================================================================== */
	?>

	<p class="bentostudiomail-dashboard-subtitle">
		<?php esc_html_e( 'Here you can see detailed statistics and the complete email log of the current WordPress system.', 'bentostudio-mail' ); ?>
	</p>

	<?php if ( $deleted_count > 0 ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				/* translators: %d: Number of deleted log entries. */
				$deleted_message = _n( '%d log entry deleted.', '%d log entries deleted.', $deleted_count, 'bentostudio-mail' );
				printf( esc_html( $deleted_message ), absint( $deleted_count ) );
				?>
			</p>
		</div>
	<?php endif; ?>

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

	</div>

	<div class="md-header" style="margin-top:30px;margin-bottom:15px;">
		<h2>
			<span class="dashicons dashicons-format-aside"></span>
			<?php esc_html_e( 'Detailed Email Log', 'bentostudio-mail' ); ?>
		</h2>
	</div>

	<?php if ( 0 === $stats['total'] && empty( $active_filters ) ) : ?>

		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'No emails logged yet. Once WordPress sends an email, it will automatically appear here.', 'bentostudio-mail' ); ?></p>
		</div>

	<?php else : ?>

		<form id="bentostudiomail-log-form" method="get">

			<input type="hidden" name="page" value="bentostudio-mail-statistik">

			<?php wp_nonce_field( 'bulk-bentostudiomail-logs' ); ?>

			<div class="tablenav top">

				<div class="alignleft actions bulkactions">
					<label for="bentostudiomail-bulk-action-top" class="screen-reader-text">
						<?php esc_html_e( 'Select bulk action', 'bentostudio-mail' ); ?>
					</label>
					<select name="action" id="bentostudiomail-bulk-action-top">
						<option value="-1"><?php esc_html_e( 'Bulk Actions', 'bentostudio-mail' ); ?></option>
						<option value="delete"><?php esc_html_e( 'Delete', 'bentostudio-mail' ); ?></option>
						<option value="export" disabled><?php esc_html_e( 'Export (coming soon)', 'bentostudio-mail' ); ?></option>
					</select>
					<input type="submit" id="bentostudiomail-doaction-top" class="button action" value="<?php esc_attr_e( 'Apply', 'bentostudio-mail' ); ?>">
				</div>

				<div class="alignleft actions">

					<label for="bentostudiomail-filter-recipient" class="screen-reader-text">
						<?php esc_html_e( 'Filter by Recipient', 'bentostudio-mail' ); ?>
					</label>
					<select name="filter_recipient" id="bentostudiomail-filter-recipient">
						<option value=""><?php esc_html_e( 'Recipient', 'bentostudio-mail' ); ?></option>
						<?php foreach ( $filter_options['recipients'] as $option_val ) : ?>
							<option value="<?php echo esc_attr( $option_val ); ?>" <?php selected( $filter_recipient, $option_val ); ?>>
								<?php echo esc_html( $option_val ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<label for="bentostudiomail-filter-subject" class="screen-reader-text">
						<?php esc_html_e( 'Filter by Subject', 'bentostudio-mail' ); ?>
					</label>
					<select name="filter_subject" id="bentostudiomail-filter-subject">
						<option value=""><?php esc_html_e( 'Subject', 'bentostudio-mail' ); ?></option>
						<?php foreach ( $filter_options['subjects'] as $option_val ) : ?>
							<option value="<?php echo esc_attr( $option_val ); ?>" <?php selected( $filter_subject, $option_val ); ?>>
								<?php echo esc_html( $option_val ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<label for="bentostudiomail-filter-source" class="screen-reader-text">
						<?php esc_html_e( 'Filter by Source', 'bentostudio-mail' ); ?>
					</label>
					<select name="filter_source" id="bentostudiomail-filter-source">
						<option value=""><?php esc_html_e( 'Source', 'bentostudio-mail' ); ?></option>
						<?php foreach ( $filter_options['sources'] as $option_val ) : ?>
							<option value="<?php echo esc_attr( $option_val ); ?>" <?php selected( $filter_source, $option_val ); ?>>
								<?php echo esc_html( $option_val ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<label for="bentostudiomail-filter-status" class="screen-reader-text">
						<?php esc_html_e( 'Filter by Status', 'bentostudio-mail' ); ?>
					</label>
					<select name="filter_status" id="bentostudiomail-filter-status">
						<option value=""><?php esc_html_e( 'Status', 'bentostudio-mail' ); ?></option>
						<option value="success" <?php selected( $filter_status, 'success' ); ?>><?php esc_html_e( 'Successful', 'bentostudio-mail' ); ?></option>
						<option value="failed"  <?php selected( $filter_status, 'failed' ); ?>><?php esc_html_e( 'Failed', 'bentostudio-mail' ); ?></option>
					</select>

					<input type="submit" id="bentostudiomail-filter-submit" class="button" value="<?php esc_attr_e( 'Filter', 'bentostudio-mail' ); ?>">

					<?php if ( ! empty( $active_filters ) ) : ?>
						<a
							href="<?php echo esc_url( add_query_arg( 'page', 'bentostudio-mail-statistik', admin_url( 'admin.php' ) ) ); ?>"
							class="button"
						><?php esc_html_e( 'Reset', 'bentostudio-mail' ); ?></a>
					<?php endif; ?>

				</div>

				<div class="tablenav-pages">
					<span class="displaying-num"><?php echo esc_html( $entries_label ); ?></span>

					<?php if ( $total_pages > 1 ) : ?>
						<span class="pagination-links">

							<?php if ( $current_page > 1 ) : ?>
								<a class="button first-page" href="<?php echo esc_url( add_query_arg( 'paged', 1, $base_url ) ); ?>">
									<span class="screen-reader-text"><?php esc_html_e( 'First page', 'bentostudio-mail' ); ?></span>
									<span aria-hidden="true">&laquo;</span>
								</a>
								<a class="button prev-page" href="<?php echo esc_url( add_query_arg( 'paged', $current_page - 1, $base_url ) ); ?>">
									<span class="screen-reader-text"><?php esc_html_e( 'Previous page', 'bentostudio-mail' ); ?></span>
									<span aria-hidden="true">&lsaquo;</span>
								</a>
							<?php else : ?>
								<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span>
								<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>
							<?php endif; ?>

							<span class="paging-input">
								<?php echo esc_html( (string) $current_page ); ?> <?php esc_html_e( 'of', 'bentostudio-mail' ); ?>
								<span class="total-pages"><?php echo esc_html( (string) $total_pages ); ?></span>
							</span>

							<?php if ( $current_page < $total_pages ) : ?>
								<a class="button next-page" href="<?php echo esc_url( add_query_arg( 'paged', $current_page + 1, $base_url ) ); ?>">
									<span class="screen-reader-text"><?php esc_html_e( 'Next page', 'bentostudio-mail' ); ?></span>
									<span aria-hidden="true">&rsaquo;</span>
								</a>
								<a class="button last-page" href="<?php echo esc_url( add_query_arg( 'paged', $total_pages, $base_url ) ); ?>">
									<span class="screen-reader-text"><?php esc_html_e( 'Last page', 'bentostudio-mail' ); ?></span>
									<span aria-hidden="true">&raquo;</span>
								</a>
							<?php else : ?>
								<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&rsaquo;</span>
								<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&raquo;</span>
							<?php endif; ?>

						</span>
					<?php endif; ?>

				</div>

				<br class="clear">
			</div>

			<table class="wp-list-table widefat fixed striped table-view-list">
				<thead>
					<tr>
						<th id="cb" class="manage-column column-cb check-column" scope="col">
							<label class="screen-reader-text" for="bentostudiomail-cb-select-all-1">
								<?php esc_html_e( 'Select All', 'bentostudio-mail' ); ?>
							</label>
							<input id="bentostudiomail-cb-select-all-1" type="checkbox">
						</th>
						<th class="manage-column column-primary"><?php esc_html_e( 'Timestamp', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Recipient', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Subject', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Source', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Sending Method', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Status', 'bentostudio-mail' ); ?></th>
					</tr>
				</thead>
				<tfoot>
					<tr>
						<th class="manage-column column-cb check-column" scope="col">
							<label class="screen-reader-text" for="bentostudiomail-cb-select-all-2">
								<?php esc_html_e( 'Select All', 'bentostudio-mail' ); ?>
							</label>
							<input id="bentostudiomail-cb-select-all-2" type="checkbox">
						</th>
						<th class="manage-column column-primary"><?php esc_html_e( 'Timestamp', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Recipient', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Subject', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Source', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Sending Method', 'bentostudio-mail' ); ?></th>
						<th class="manage-column"><?php esc_html_e( 'Status', 'bentostudio-mail' ); ?></th>
					</tr>
				</tfoot>
				<tbody id="the-list">
					<?php if ( empty( $items ) ) : ?>
						<tr>
							<td colspan="7">
								<p style="padding:8px 0;margin:0;">
									<?php esc_html_e( 'No entries match the selected filters.', 'bentostudio-mail' ); ?>
								</p>
							</td>
						</tr>
					<?php else : ?>
					<?php foreach ( $items as $mail ) : ?>
						<?php
						$row_class = ( 'failed' === $mail->status )
							? 'bentostudiomail-mail-log-row bentostudiomail-row-failed'
							: 'bentostudiomail-mail-log-row';
						?>
						<tr
							class="<?php echo esc_attr( $row_class ); ?>"
							data-mail-id="<?php echo esc_attr( (string) $mail->id ); ?>"
						>
							<th class="check-column" scope="row">
								<label class="screen-reader-text" for="<?php echo esc_attr( 'bentostudiomail-cb-select-' . $mail->id ); ?>">
									<?php
									/* translators: %s: Email subject used as row identifier. */
									printf( esc_html__( 'Select %s', 'bentostudio-mail' ), esc_html( $mail->subject ) );
									?>
								</label>
								<input
									id="<?php echo esc_attr( 'bentostudiomail-cb-select-' . $mail->id ); ?>"
									type="checkbox"
									name="log[]"
									value="<?php echo esc_attr( (string) $mail->id ); ?>"
								>
							</th>
							<td class="column-primary" data-colname="<?php esc_attr_e( 'Timestamp', 'bentostudio-mail' ); ?>">
								<span class="bentostudiomail-timestamp"><?php echo esc_html( $mail->sent_at ); ?></span>
							</td>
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
					<?php endif; ?>
				</tbody>
			</table>

			<div class="tablenav bottom">

				<div class="alignleft actions bulkactions">
					<label for="bentostudiomail-bulk-action-bottom" class="screen-reader-text">
						<?php esc_html_e( 'Select bulk action', 'bentostudio-mail' ); ?>
					</label>
					<select name="action2" id="bentostudiomail-bulk-action-bottom">
						<option value="-1"><?php esc_html_e( 'Bulk Actions', 'bentostudio-mail' ); ?></option>
						<option value="delete"><?php esc_html_e( 'Delete', 'bentostudio-mail' ); ?></option>
						<option value="export" disabled><?php esc_html_e( 'Export (coming soon)', 'bentostudio-mail' ); ?></option>
					</select>
					<input type="submit" id="bentostudiomail-doaction-bottom" class="button action" value="<?php esc_attr_e( 'Apply', 'bentostudio-mail' ); ?>">
				</div>

				<div class="tablenav-pages">
					<span class="displaying-num"><?php echo esc_html( $entries_label ); ?></span>

					<?php if ( $total_pages > 1 ) : ?>
						<span class="pagination-links">

							<?php if ( $current_page > 1 ) : ?>
								<a class="button first-page" href="<?php echo esc_url( add_query_arg( 'paged', 1, $base_url ) ); ?>">
									<span class="screen-reader-text"><?php esc_html_e( 'First page', 'bentostudio-mail' ); ?></span>
									<span aria-hidden="true">&laquo;</span>
								</a>
								<a class="button prev-page" href="<?php echo esc_url( add_query_arg( 'paged', $current_page - 1, $base_url ) ); ?>">
									<span class="screen-reader-text"><?php esc_html_e( 'Previous page', 'bentostudio-mail' ); ?></span>
									<span aria-hidden="true">&lsaquo;</span>
								</a>
							<?php else : ?>
								<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&laquo;</span>
								<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&lsaquo;</span>
							<?php endif; ?>

							<span class="paging-input">
								<?php echo esc_html( (string) $current_page ); ?> <?php esc_html_e( 'of', 'bentostudio-mail' ); ?>
								<span class="total-pages"><?php echo esc_html( (string) $total_pages ); ?></span>
							</span>

							<?php if ( $current_page < $total_pages ) : ?>
								<a class="button next-page" href="<?php echo esc_url( add_query_arg( 'paged', $current_page + 1, $base_url ) ); ?>">
									<span class="screen-reader-text"><?php esc_html_e( 'Next page', 'bentostudio-mail' ); ?></span>
									<span aria-hidden="true">&rsaquo;</span>
								</a>
								<a class="button last-page" href="<?php echo esc_url( add_query_arg( 'paged', $total_pages, $base_url ) ); ?>">
									<span class="screen-reader-text"><?php esc_html_e( 'Last page', 'bentostudio-mail' ); ?></span>
									<span aria-hidden="true">&raquo;</span>
								</a>
							<?php else : ?>
								<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&rsaquo;</span>
								<span class="tablenav-pages-navspan button disabled" aria-hidden="true">&raquo;</span>
							<?php endif; ?>

						</span>
					<?php endif; ?>

				</div>

				<br class="clear">
			</div>

		</form>

	<?php endif; ?>
	<?php
}