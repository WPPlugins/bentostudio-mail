<?php
/**
 * Mail Log Database
 *
 * Manages the custom wp_bentostudiomail_mail_log table.
 * Provides table creation, insert, paginated reads, single-record lookup
 * and aggregate statistics for the Statistik module.
 *
 * @package BentostudioMail
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BentostudioMail_Log_DB
 *
 * Singleton-style static class – never instantiated.
 */
final class BentostudioMail_Log_DB {

	/**
	 * Schema version stored in wp_options.
	 * Bump this constant whenever the table structure changes.
	 */
	const TABLE_VERSION = '3';

	/**
	 * wp_options key used to persist the installed schema version.
	 */
	const OPTION_KEY = 'bentostudiomail_mail_log_db_version';

	// -------------------------------------------------------------------------
	// Table Name
	// -------------------------------------------------------------------------

	/**
	 * Return the fully-qualified, prefixed table name.
	 *
	 * @return string e.g. 'wp_bentostudiomail_mail_log'
	 */
	public static function get_table_name(): string {
		global $wpdb;
		return $wpdb->base_prefix . 'bentostudiomail_mail_log';
	}

	// -------------------------------------------------------------------------
	// Schema Management
	// -------------------------------------------------------------------------

	/**
	 * Run CREATE TABLE only when the stored schema version is outdated.
	 *
	 * Safe to call on every page load; skips the dbDelta when up to date.
	 *
	 * @return void
	 */
	public static function maybe_create_table(): void {
		$stored_version = is_multisite() ? get_site_option( self::OPTION_KEY ) : get_option( self::OPTION_KEY );
		if ( (string) $stored_version === self::TABLE_VERSION ) {
			return;
		}
		self::create_table();
	}

	/**
	 * Create or upgrade the table via dbDelta, then persist the schema version.
	 *
	 * Called from the plugin activation hook and from maybe_create_table().
	 *
	 * @return void
	 */
	public static function create_table(): void {
		global $wpdb;

		$table           = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		// Two spaces before PRIMARY KEY are required by dbDelta.
		$sql = "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			blog_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 1,
			sent_at DATETIME NOT NULL,
			recipient TEXT NOT NULL,
			subject VARCHAR(255) NOT NULL DEFAULT '',
			body LONGTEXT NOT NULL,
			headers TEXT NOT NULL,
			sending_method VARCHAR(100) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT 'success',
			error_message TEXT NOT NULL,
			source_label VARCHAR(100) NOT NULL DEFAULT 'unknown',
			PRIMARY KEY  (id),
			KEY idx_blog_sent_at (blog_id, sent_at),
			KEY idx_blog_status (blog_id, status)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		if ( is_multisite() ) {
			update_site_option( self::OPTION_KEY, self::TABLE_VERSION );
		} else {
			update_option( self::OPTION_KEY, self::TABLE_VERSION );
		}
	}

	// -------------------------------------------------------------------------
	// Write
	// -------------------------------------------------------------------------

	/**
	 * Insert a new mail log entry.
	 *
	 * Before writing, checks whether the table has reached the configured
	 * entry cap (bentostudiomail_statistik_max_entries, default 10 000).  When the cap
	 * is reached the oldest row is deleted first, so the table never exceeds
	 * the limit regardless of mail volume.
	 *
	 * @param array<string,mixed> $data {
	 *     @type string $recipient      Comma-separated recipient addresses.
	 *     @type string $subject        E-mail subject line.
	 *     @type string $body           Raw e-mail body (HTML or plain text).
	 *     @type string $headers        Normalised header block (one per line).
	 *     @type string $sending_method Human-readable sending-route label.
	 *     @type string $status         'success' or 'failed'.
	 *     @type string $error_message  Error text (empty string on success).
	 *     @type string $source_label   Detected source label.
	 * }
	 * @return int|false Inserted row ID, or false on DB failure.
	 */
	public static function insert( array $data ): int|false {
		global $wpdb;

		$table   = self::get_table_name();
		$blog_id = is_multisite() ? get_current_blog_id() : 1;

		// ── Pre-insert: enforce entry-count cap ───────────────────────────────
		$max_entries = (int) get_option( 'bentostudiomail_statistik_max_entries', 0 );
		if ( $max_entries <= 0 ) {
			$max_entries = 10000; // hard default when option is empty or zero
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE blog_id = %d", $table, $blog_id ) );

		if ( $total >= $max_entries ) {
			// Delete one oldest row to make room for the new entry.
			$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE blog_id = %d ORDER BY sent_at ASC, id ASC LIMIT 1", $table, $blog_id ) );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// ── Write ─────────────────────────────────────────────────────────────
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert(
			$table,
			[
				'blog_id'        => $blog_id,
				'sent_at'        => current_time( 'mysql' ),
				'recipient'      => $data['recipient']      ?? '',
				'subject'        => $data['subject']        ?? '',
				'body'           => $data['body']           ?? '',
				'headers'        => $data['headers']        ?? '',
				'sending_method' => $data['sending_method'] ?? '',
				'status'         => $data['status']         ?? 'success',
				'error_message'  => $data['error_message']  ?? '',
				'source_label'   => $data['source_label']   ?? 'unknown',
			],
			[ '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
		);

		return false === $result ? false : (int) $wpdb->insert_id;
	}

	// -------------------------------------------------------------------------
	// Read
	// -------------------------------------------------------------------------

	/**
	 * Retrieve paginated log entries.
	 *
	 * Only fetches lightweight columns (no body/headers) to keep the list fast.
	 * The full record is loaded on demand via get_single().
	 *
	 * @param int $page     1-indexed page number.
	 * @param int $per_page Rows per page.
	 * @return array{items:list<object>,total:int,pages:int}
	 */
	public static function get_logs( int $page = 1, int $per_page = 25 ): array {
		global $wpdb;

		$table   = self::get_table_name();
		$blog_id = is_multisite() ? get_current_blog_id() : 1;
		$page    = max( 1, $page );
		$offset  = ( $page - 1 ) * $per_page;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, sent_at, recipient, subject, sending_method, status, source_label
				 FROM %i
				 WHERE blog_id = %d
				 ORDER BY sent_at DESC
				 LIMIT %d OFFSET %d",
				$table,
				$blog_id,
				$per_page,
				$offset
			)
		);

		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE blog_id = %d", $table, $blog_id ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return [
			'items' => $items ?: [],
			'total' => $total,
			'pages' => max( 1, (int) ceil( $total / $per_page ) ),
		];
	}

	/**
	 * Retrieve a single full log record by primary key.
	 *
	 * Used by the AJAX detail handler; includes body and headers columns.
	 *
	 * @param int $id Row ID.
	 * @return object|null Row object or null when not found.
	 */
	public static function get_single( int $id ): ?object {
		global $wpdb;

		$table   = self::get_table_name();
		$blog_id = is_multisite() ? get_current_blog_id() : 1;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM %i WHERE id = %d AND blog_id = %d LIMIT 1", $table, $id, $blog_id )
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $row ?: null;
	}

	// -------------------------------------------------------------------------
	// Aggregate Statistics
	// -------------------------------------------------------------------------

	/**
	 * Return aggregate counts and success rate for the dashboard cards.
	 *
	 * @return array{total:int,success:int,failed:int,rate:float}
	 */
	public static function get_stats(): array {
		global $wpdb;

		$table   = self::get_table_name();
		$blog_id = is_multisite() ? get_current_blog_id() : 1;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE blog_id = %d", $table, $blog_id ) );
		$failed = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE blog_id = %d AND status = 'failed'", $table, $blog_id ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$success = $total - $failed;
		$rate    = $total > 0 ? round( ( $success / $total ) * 100, 1 ) : 0.0;

		return [
			'total'   => $total,
			'success' => $success,
			'failed'  => $failed,
			'rate'    => $rate,
		];
	}

	// -------------------------------------------------------------------------
	// Delete & Maintenance
	// -------------------------------------------------------------------------

	/**
	 * Delete all rows from the log table.
	 *
	 * Called by the admin-post handler when the admin clicks "Alle Einträge löschen".
	 *
	 * @return int Number of deleted rows, or 0 on failure.
	 */
	public static function delete_all(): int {
		global $wpdb;

		$table   = self::get_table_name();
		$blog_id = is_multisite() ? get_current_blog_id() : 1;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->delete( $table, [ 'blog_id' => $blog_id ], [ '%d' ] );

		return false === $result ? 0 : (int) $result;
	}

	/**
	 * Prune log entries older than the configured max-days limit.
	 *
	 * Reads bentostudiomail_statistik_max_days from wp_options (0 = fallback default of 14 days).
	 * Called daily via WP-Cron, on settings change, or manually.
	 * The entry-count cap is enforced synchronously inside insert().
	 *
	 * @return void
	 */
	public static function enforce_limits(): void {
		global $wpdb;

		$table    = self::get_table_name();
		$max_days = (int) get_option( 'bentostudiomail_statistik_max_days', 0 );
		$blog_id  = is_multisite() ? get_current_blog_id() : 1;

		if ( $max_days <= 0 ) {
			$max_days = 14; // hard default when option is empty or zero
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE blog_id = %d AND sent_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
				$table,
				$blog_id,
				$max_days
			)
		);
	}

	// -------------------------------------------------------------------------
	// Prevent instantiation
	// -------------------------------------------------------------------------

	/** @codeCoverageIgnore */
	private function __construct() {}

	/** @codeCoverageIgnore */
	private function __clone() {}
}