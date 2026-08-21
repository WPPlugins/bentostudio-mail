<?php

/**
 * Uninstall Bentostudio Mail
 *
 * Fired when the user clicks "Delete" in the WordPress plugin list.
 * Removes all plugin data: the custom DB table and all wp_options rows.
 *
 * @package BentostudioMail
 * @since   1.0.18
 */

// Bail if not called by WordPress uninstall mechanism.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Den Code in eine anonyme Funktion kapseln, um globale Variablen zu vermeiden
( static function (): void {
    global $wpdb;

    // -------------------------------------------------------------------------
    // Drop the mail-log table
    // -------------------------------------------------------------------------

    $table = $wpdb->prefix . 'bentostudiomail_mail_log';

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
    $wpdb->query( $wpdb->prepare( "DROP TABLE IF EXISTS %i", $table ) );

    // -------------------------------------------------------------------------
    // Remove all plugin options
    // -------------------------------------------------------------------------

    $options = [
        // DB schema version
        'bentostudiomail_mail_log_db_version',

        // SMTP settings
        'bentostudiomail_smtp_enabled',
        'bentostudiomail_smtp_host',
        'bentostudiomail_smtp_port',
        'bentostudiomail_smtp_secure',
        'bentostudiomail_smtp_auth',
        'bentostudiomail_smtp_username',
        'bentostudiomail_smtp_password',
        'bentostudiomail_smtp_from_email',
        'bentostudiomail_smtp_from_name',

        // Role assignments
        'bentostudiomail_allowed_roles_dashboard',
        'bentostudiomail_allowed_roles_statistik',
        'bentostudiomail_allowed_roles_smtp',
        'bentostudiomail_allowed_roles_settings',

        // Statistics / logging settings
        'bentostudiomail_statistik_enabled',
        'bentostudiomail_statistik_log_types',
        'bentostudiomail_statistik_max_days',
        'bentostudiomail_statistik_max_entries',
    ];

    foreach ( $options as $option ) {
        delete_option( $option );
    }

    // -------------------------------------------------------------------------
    // Remove any remaining transients
    // -------------------------------------------------------------------------

    delete_transient( 'bentostudiomail_smtp_test_result' );
} )();