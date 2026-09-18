<?php
/**
 * Module Functions: Plugin Settings (Role Management & Plugin Configuration)
 *
 * Registers Settings API entries for the plugin-settings module.
 * Loaded by BentostudioMail_Module_Loader after all modules have been registered.
 *
 * @package BentostudioMail\Modules\PluginSettings
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// -------------------------------------------------------------------------
// Settings API Registration
// -------------------------------------------------------------------------

add_action( 'admin_init', 'bentostudiomail_plugin_settings_register' );

/**
 * Register plugin-level settings with the WordPress Settings API.
 *
 * @return void
 */
function bentostudiomail_plugin_settings_register(): void {
	register_setting(
		'bentostudiomail_plugin_settings',
		'bentostudiomail_allowed_roles_dashboard',
		[
			'type'              => 'array',
			'default'           => [],
			'sanitize_callback' => 'bentostudiomail_settings_sanitize_roles',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);

	register_setting(
		'bentostudiomail_plugin_settings',
		'bentostudiomail_allowed_roles_statistik',
		[
			'type'              => 'array',
			'default'           => [],
			'sanitize_callback' => 'bentostudiomail_settings_sanitize_roles',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);

	register_setting(
		'bentostudiomail_plugin_settings',
		'bentostudiomail_allowed_roles_smtp',
		[
			'type'              => 'array',
			'default'           => [],
			'sanitize_callback' => 'bentostudiomail_settings_sanitize_roles',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);

	register_setting(
		'bentostudiomail_plugin_settings',
		'bentostudiomail_allowed_roles_settings',
		[
			'type'              => 'array',
			'default'           => [],
			'sanitize_callback' => 'bentostudiomail_settings_sanitize_roles',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);

	// ── Statistics settings ───────────────────────────────────────────────────

	register_setting(
		'bentostudiomail_statistik_config',
		'bentostudiomail_statistik_enabled',
		[
			'type'              => 'integer',
			'default'           => 1,
			'sanitize_callback' => 'absint',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);

	register_setting(
		'bentostudiomail_statistik_config',
		'bentostudiomail_statistik_log_types',
		[
			'type'              => 'array',
			'default'           => [ 'success', 'failed' ],
			'sanitize_callback' => 'bentostudiomail_statistik_sanitize_log_types',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);

	register_setting(
		'bentostudiomail_statistik_config',
		'bentostudiomail_statistik_max_days',
		[
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);

	register_setting(
		'bentostudiomail_statistik_config',
		'bentostudiomail_statistik_max_entries',
		[
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);

	register_setting(
		'bentostudiomail_statistik_config',
		'bentostudiomail_statistik_privacy_mode',
		[
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'capability'        => 'bentostudiomail_access_settings',
		]
	);
}

/**
 * Sanitize the submitted roles array.
 *
 * Ensures the value is an array and every entry is a valid WordPress role slug.
 *
 * @param mixed $input Raw input from the settings form.
 * @return string[] Cleaned array of role slugs.
 */
function bentostudiomail_settings_sanitize_roles( $input ): array {
	if ( ! is_array( $input ) ) {
		return [];
	}

	$valid_roles = array_keys( wp_roles()->get_names() );
	$clean       = [];

	foreach ( $input as $role ) {
		$role = sanitize_key( $role );
		if ( 'administrator' !== $role && in_array( $role, $valid_roles, true ) ) {
			$clean[] = $role;
		}
	}

	return $clean;
}

/**
 * Sanitize the log-types array.
 *
 * Only 'success' and 'failed' are accepted values.
 *
 * @param mixed $input Raw input from the settings form.
 * @return string[] Cleaned array of log-type slugs.
 */
function bentostudiomail_statistik_sanitize_log_types( $input ): array {
	if ( ! is_array( $input ) ) {
		return [];
	}

	$allowed = [ 'success', 'failed' ];
	$clean   = [];

	foreach ( $input as $type ) {
		$type = sanitize_key( $type );
		if ( in_array( $type, $allowed, true ) ) {
			$clean[] = $type;
		}
	}

	return $clean;
}

// -------------------------------------------------------------------------
// admin-post: Delete all log entries
// -------------------------------------------------------------------------

add_action( 'admin_post_bentostudiomail_delete_all_logs', 'bentostudiomail_handle_delete_all_logs' );

/**
 * Handle the "Delete all entries" form submission.
 *
 * Verifies nonce and capability, then truncates the log table.
 * Redirects back to the statistik-settings tab with a query-string notice.
 *
 * @return void
 */
function bentostudiomail_handle_delete_all_logs(): void {
	if ( ! current_user_can( 'bentostudiomail_access_settings' ) ) {
		wp_die( esc_html__( 'No permission.', 'bentostudio-mail' ), 403 );
	}

	check_admin_referer( 'bentostudiomail_delete_all_logs' );

	BentostudioMail_Log_DB::delete_all();

	$redirect = add_query_arg(
		[
			'page'    => 'bentostudio-mail-settings',
			'tab'     => 'statistik-settings',
			'deleted' => '1',
		],
		admin_url( 'admin.php' )
	);

	wp_safe_redirect( $redirect );
	exit;
}
