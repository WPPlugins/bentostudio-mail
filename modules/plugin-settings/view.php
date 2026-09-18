<?php
/**
 * Module View: Plugin Settings (Role Management & Plugin Configuration)
 *
 * Isolated UI/HTML template. Loaded by BentostudioMail_Admin_Menu::render_settings_page().
 *
 * Development Rules:
 * - Never execute business logic here; only read pre-computed data.
 * - Always escape all output with esc_html(), esc_attr(), esc_url(), etc.
 * - Never call wp_die() or redirect from a view file.
 * - All forms must include wp_nonce_field() before submission.
 *
 * @package BentostudioMail\Modules\PluginSettings
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the plugin settings and role management page.
 *
 * @since 1.1.0
 *
 * @return void
 */
function bentostudiomail_render_module_pluginsettings() {

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection for UI navigation.
	$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'statistik-settings';

	// Retrieve all available roles and exclude the administrator role.
	$all_roles = wp_roles()->get_names();
	if ( isset( $all_roles['administrator'] ) ) {
		unset( $all_roles['administrator'] );
	}

	// Fetch allowed roles for the navigation menu items.
	$allowed_dashboard = (array) get_option( 'bentostudiomail_allowed_roles_dashboard', [] );
	$allowed_statistik = (array) get_option( 'bentostudiomail_allowed_roles_statistik', [] );
	$allowed_smtp      = (array) get_option( 'bentostudiomail_allowed_roles_smtp', [] );
	$allowed_settings  = (array) get_option( 'bentostudiomail_allowed_roles_settings', [] );

	// Retrieve statistics settings if the corresponding tab is active.
	if ( 'statistik-settings' === $active_tab ) {
		$stat_enabled  = (bool) get_option( 'bentostudiomail_statistik_enabled', 1 );
		$log_types     = (array) get_option( 'bentostudiomail_statistik_log_types', [ 'success', 'failed' ] );
		$max_days      = (int) get_option( 'bentostudiomail_statistik_max_days', 0 );
		$max_entries   = (int) get_option( 'bentostudiomail_statistik_max_entries', 0 );
		$privacy_mode  = (bool) get_option( 'bentostudiomail_statistik_privacy_mode', 0 );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice display.
		$show_deleted_notice = isset( $_GET['deleted'] ) && '1' === $_GET['deleted'];
	}
	?>

	<?php if ( 'statistik-settings' === $active_tab ) : ?>

		<?php if ( ! empty( $show_deleted_notice ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'All log entries have been deleted.', 'bentostudio-mail' ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( 'bentostudiomail_statistik_config' ); ?>

			<table class="form-table" role="presentation">

				<?php // Field: Enable or disable statistics. ?>
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Statistics', 'bentostudio-mail' ); ?>
					</th>
					<td>
						<label>
							<input
								type="checkbox"
								name="bentostudiomail_statistik_enabled"
								id="bentostudiomail_statistik_enabled"
								value="1"
								<?php checked( $stat_enabled ); ?>
							>
							<?php esc_html_e( 'Enable statistics', 'bentostudio-mail' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When disabled, no emails will be stored in the log anymore (existing entries will be preserved).', 'bentostudio-mail' ); ?>
						</p>
					</td>
				</tr>

				<?php // Field: Select log types to store. ?>
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Types to store', 'bentostudio-mail' ); ?>
					</th>
					<td>
						<fieldset>
							<legend class="screen-reader-text">
								<?php esc_html_e( 'Types to store', 'bentostudio-mail' ); ?>
							</legend>
							<label>
								<input
									type="checkbox"
									name="bentostudiomail_statistik_log_types[]"
									value="success"
									<?php checked( in_array( 'success', $log_types, true ) ); ?>
								>
								<?php esc_html_e( 'Delivered (Success)', 'bentostudio-mail' ); ?>
							</label>
							<br>
							<label>
								<input
									type="checkbox"
									name="bentostudiomail_statistik_log_types[]"
									value="failed"
									<?php checked( in_array( 'failed', $log_types, true ) ); ?>
								>
								<?php esc_html_e( 'Not delivered (Failed)', 'bentostudio-mail' ); ?>
							</label>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Select at least one type to get a meaningful log.', 'bentostudio-mail' ); ?>
						</p>
					</td>
				</tr>

				<?php // Field: Maximum storage duration in days. ?>
				<tr>
					<th scope="row">
						<label for="bentostudiomail_statistik_max_days">
							<?php esc_html_e( 'Max. storage duration', 'bentostudio-mail' ); ?>
						</label>
					</th>
					<td>
						<input
							type="number"
							name="bentostudiomail_statistik_max_days"
							id="bentostudiomail_statistik_max_days"
							value="<?php echo esc_attr( $max_days > 0 ? (string) $max_days : '' ); ?>"
							min="1"
							step="1"
							placeholder="14"
							style="width:100px"
						>
						<?php esc_html_e( 'days', 'bentostudio-mail' ); ?>
						<p class="description">
							<?php esc_html_e( 'Entries older than N days will be automatically deleted. Leave empty for the default limit of 14 days.', 'bentostudio-mail' ); ?>
						</p>
					</td>
				</tr>

				<?php // Field: Maximum number of log entries. ?>
				<tr>
					<th scope="row">
						<label for="bentostudiomail_statistik_max_entries">
							<?php esc_html_e( 'Max. number of entries', 'bentostudio-mail' ); ?>
						</label>
					</th>
					<td>
						<input
							type="number"
							name="bentostudiomail_statistik_max_entries"
							id="bentostudiomail_statistik_max_entries"
							value="<?php echo esc_attr( $max_entries > 0 ? (string) $max_entries : '' ); ?>"
							min="1"
							step="1"
							placeholder="10000"
							style="width:100px"
						>
						<p class="description">
							<?php esc_html_e( 'If more entries exist, the oldest ones will be automatically removed. Leave empty for the default limit of 10,000 entries.', 'bentostudio-mail' ); ?>
						</p>
					</td>
				</tr>

				<?php // Field: Privacy mode setting. ?>
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Privacy Mode', 'bentostudio-mail' ); ?>
					</th>
					<td>
						<label>
							<input
								type="checkbox"
								name="bentostudiomail_statistik_privacy_mode"
								id="bentostudiomail_statistik_privacy_mode"
								value="1"
								<?php checked( $privacy_mode ); ?>
							>
							<?php esc_html_e( 'Do not save message body', 'bentostudio-mail' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When enabled, the content of emails will not be stored and will no longer be accessible in the log.', 'bentostudio-mail' ); ?>
						</p>
					</td>
				</tr>

			</table>

			<?php submit_button(); ?>
		</form>

		<hr style="margin: 30px 0;">

		<?php // Section: Delete all log entries. ?>
		<h3><?php esc_html_e( 'Delete log', 'bentostudio-mail' ); ?></h3>
		<p>
			<?php esc_html_e( 'Permanently deletes all stored email log entries. The settings will be preserved.', 'bentostudio-mail' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bentostudiomail_delete_all_logs">
			<?php wp_nonce_field( 'bentostudiomail_delete_all_logs' ); ?>
			<p>
				<button
					type="submit"
					class="button button-secondary"
					onclick="return window.confirm('<?php echo esc_js( __( 'Really delete all log entries? This action cannot be undone.', 'bentostudio-mail' ) ); ?>')"
				>
					<span class="dashicons dashicons-trash" style="vertical-align:middle; margin-top:-20px;"></span>
					<?php esc_html_e( 'Delete all entries', 'bentostudio-mail' ); ?>
				</button>
			</p>
		</form>

	<?php else : ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
			<?php settings_fields( 'bentostudiomail_plugin_settings' ); ?>
			<p>
				<?php esc_html_e( 'Here you can configure the roles for the plugin navigation elements.', 'bentostudio-mail' ); ?>
				<br />
				<?php esc_html_e( 'Administrators always have access.', 'bentostudio-mail' ); ?>
			</p>
			<table class="form-table" role="presentation">

				<?php // Field: Allowed roles for the main dashboard item. ?>
				<tr>
					<th scope="row">
						<label for="bentostudiomail_allowed_roles_dashboard"><?php esc_html_e( 'Main item Bentostudio Mail', 'bentostudio-mail' ); ?></label>
					</th>
					<td>
						<select name="bentostudiomail_allowed_roles_dashboard[]" id="bentostudiomail_allowed_roles_dashboard" style="min-width: 250px;">
							<option value=""></option>
							<?php foreach ( $all_roles as $role_slug => $role_name ) : ?>
								<option value="<?php echo esc_attr( $role_slug ); ?>" <?php selected( in_array( $role_slug, $allowed_dashboard, true ) ); ?>>
									<?php echo esc_html( translate_user_role( $role_name ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>

				<?php // Field: Allowed roles for the Statistics subitem. ?>
				<tr>
					<th scope="row">
						<label for="bentostudiomail_allowed_roles_statistik"><?php esc_html_e( 'Subitem Statistics', 'bentostudio-mail' ); ?></label>
					</th>
					<td>
						<select name="bentostudiomail_allowed_roles_statistik[]" id="bentostudiomail_allowed_roles_statistik" style="min-width: 250px;">
							<option value=""></option>
							<?php foreach ( $all_roles as $role_slug => $role_name ) : ?>
								<option value="<?php echo esc_attr( $role_slug ); ?>" <?php selected( in_array( $role_slug, $allowed_statistik, true ) ); ?>>
									<?php echo esc_html( translate_user_role( $role_name ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>

				<?php // Field: Allowed roles for the SMTP Settings subitem. ?>
				<tr>
					<th scope="row">
						<label for="bentostudiomail_allowed_roles_smtp"><?php esc_html_e( 'Subitem SMTP Settings', 'bentostudio-mail' ); ?></label>
					</th>
					<td>
						<select name="bentostudiomail_allowed_roles_smtp[]" id="bentostudiomail_allowed_roles_smtp" style="min-width: 250px;">
							<option value=""></option>
							<?php foreach ( $all_roles as $role_slug => $role_name ) : ?>
								<option value="<?php echo esc_attr( $role_slug ); ?>" <?php selected( in_array( $role_slug, $allowed_smtp, true ) ); ?>>
									<?php echo esc_html( translate_user_role( $role_name ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>

				<?php // Field: Allowed roles for the Plugin Setup subitem. ?>
				<tr>
					<th scope="row">
						<label for="bentostudiomail_allowed_roles_settings"><?php esc_html_e( 'Subitem Plugin Setup', 'bentostudio-mail' ); ?></label>
					</th>
					<td>
						<select name="bentostudiomail_allowed_roles_settings[]" id="bentostudiomail_allowed_roles_settings" style="min-width: 250px;">
							<option value=""></option>
							<?php foreach ( $all_roles as $role_slug => $role_name ) : ?>
								<option value="<?php echo esc_attr( $role_slug ); ?>" <?php selected( in_array( $role_slug, $allowed_settings, true ) ); ?>>
									<?php echo esc_html( translate_user_role( $role_name ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>

			</table>
			<?php submit_button(); ?>
		</form>

	<?php endif; ?>
	<?php
}