<?php
/**
 * Module Functions: Statistik (Mail History & Analytics)
 *
 * All WordPress hooks, AJAX handlers, and business logic for the Statistik module.
 * Loaded by BentostudioMail_Module_Loader after all modules have been registered.
 *
 * Naming conventions
 * ──────────────────
 * - All public functions are prefixed with `bentostudiomail_statistik_`.
 * - No HTML is output from this file; rendering lives in view.php.
 * - DB interactions go through BentostudioMail_Log_DB exclusively.
 *
 * @package BentostudioMail\Modules\Statistik
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// -------------------------------------------------------------------------
// DB – ensure the log table exists for existing installations
// -------------------------------------------------------------------------

add_action( 'plugins_loaded', 'bentostudiomail_statistik_maybe_install_db', 20 );

/**
 * Trigger dbDelta if the schema version option is missing or outdated.
 * The activation hook handles fresh installs; this covers upgrades.
 *
 * @return void
 */
function bentostudiomail_statistik_maybe_install_db(): void {
	BentostudioMail_Log_DB::maybe_create_table();
}

// -------------------------------------------------------------------------
// Cron & Retention Limits
// -------------------------------------------------------------------------

add_action( 'bentostudiomail_statistik_daily_cleanup', 'bentostudiomail_statistik_enforce_limits' );
add_action( 'update_option_bentostudiomail_statistik_max_days', 'bentostudiomail_statistik_enforce_limits' );
add_action( 'add_option_bentostudiomail_statistik_max_days', 'bentostudiomail_statistik_enforce_limits' );

if ( ! wp_next_scheduled( 'bentostudiomail_statistik_daily_cleanup' ) ) {
	wp_schedule_event( time(), 'daily', 'bentostudiomail_statistik_daily_cleanup' );
}

/**
 * Prune log entries that exceed the configured max-days limit.
 *
 * Executed daily via WP-Cron and immediately when the max_days setting is updated.
 *
 * @return void
 */
function bentostudiomail_statistik_enforce_limits(): void {
	BentostudioMail_Log_DB::enforce_limits();
}

// -------------------------------------------------------------------------
// Mail Logging Hooks
// -------------------------------------------------------------------------

add_action( 'wp_mail_succeeded', 'bentostudiomail_statistik_log_success' );
add_action( 'wp_mail_failed',    'bentostudiomail_statistik_log_failure' );

/**
 * Log a successfully dispatched e-mail.
 *
 * Respects 'bentostudiomail_statistik_enabled' and 'bentostudiomail_statistik_log_types' settings.
 *
 * Fired by the `wp_mail_succeeded` action (WordPress 5.9+).
 *
 * @param array<string,mixed> $mail_data {
 *     Arguments that were passed to wp_mail().
 *     @type string|string[] $to          Recipient address(es).
 *     @type string          $subject     Subject line.
 *     @type string          $message     Body content.
 *     @type string|string[] $headers     Additional headers.
 *     @type string[]        $attachments Attachment paths (not logged).
 * }
 * @return void
 */
function bentostudiomail_statistik_log_success( array $mail_data ): void {
	if ( ! bentostudiomail_statistik_should_log( 'success' ) ) {
		return;
	}

	$headers_raw = $mail_data['headers'] ?? [];
	$recipient   = bentostudiomail_statistik_normalise_recipients( $mail_data['to'] ?? '' );
	$subject     = (string) ( $mail_data['subject'] ?? '' );
	$body        = get_option( 'bentostudiomail_statistik_privacy_mode', 0 )
		? __( 'Due to the plugin settings (Settings - Privacy Mode), this content was not saved.', 'bentostudio-mail' )
		: (string) ( $mail_data['message'] ?? '' );
	$headers_str = bentostudiomail_statistik_normalise_headers( $headers_raw );

	$source_label = bentostudiomail_statistik_detect_source( $subject, $headers_raw, $recipient );
	$origin       = bentostudiomail_statistik_detect_origin();

	BentostudioMail_Log_DB::insert(
		[
			'recipient'      => $recipient,
			'subject'        => $subject,
			'body'           => $body,
			'headers'        => $headers_str,
			'sending_method' => bentostudiomail_statistik_get_sending_method(),
			'status'         => 'success',
			'error_message'  => '',
			'source_label'   => $source_label,
			'origin_post_id' => $origin['post_id'],
			'origin_title'   => $origin['title'],
		]
	);
}

/**
 * Log a failed mail attempt.
 *
 * Respects 'bentostudiomail_statistik_enabled' and 'bentostudiomail_statistik_log_types' settings.
 *
 * Fired by the `wp_mail_failed` action (WordPress 4.4+).
 * The WP_Error data payload carries the original wp_mail() arguments.
 *
 * @param WP_Error $error Error object; error data contains the mail arguments array.
 * @return void
 */
function bentostudiomail_statistik_log_failure( WP_Error $error ): void {
	if ( ! bentostudiomail_statistik_should_log( 'failed' ) ) {
		return;
	}

	$mail_data = $error->get_error_data();

	if ( ! is_array( $mail_data ) ) {
		$mail_data = [];
	}

	$headers_raw = $mail_data['headers'] ?? [];
	$recipient   = bentostudiomail_statistik_normalise_recipients( $mail_data['to'] ?? '' );
	$subject     = (string) ( $mail_data['subject'] ?? '' );
	$body        = get_option( 'bentostudiomail_statistik_privacy_mode', 0 )
		? __( 'Due to the plugin settings (Settings - Privacy Mode), this content was not saved.', 'bentostudio-mail' )
		: (string) ( $mail_data['message'] ?? '' );
	$headers_str = bentostudiomail_statistik_normalise_headers( $headers_raw );
	$origin      = bentostudiomail_statistik_detect_origin();

	BentostudioMail_Log_DB::insert(
		[
			'recipient'      => $recipient,
			'subject'        => $subject,
			'body'           => $body,
			'headers'        => $headers_str,
			'sending_method' => bentostudiomail_statistik_get_sending_method(),
			'status'         => 'failed',
			'error_message'  => $error->get_error_message(),
			'source_label'   => bentostudiomail_statistik_detect_source( $subject, $headers_raw, $recipient ),
			'origin_post_id' => $origin['post_id'],
			'origin_title'   => $origin['title'],
		]
	);
}

// -------------------------------------------------------------------------
// Logging Guard
// -------------------------------------------------------------------------

/**
 * Determine whether a given mail status should be logged.
 *
 * Checks:
 *   1. bentostudiomail_statistik_enabled  – global on/off switch.
 *   2. bentostudiomail_statistik_log_types – which statuses to record.
 *
 * @param string $status 'success' or 'failed'.
 * @return bool True when the entry should be written to the DB.
 */
function bentostudiomail_statistik_should_log( string $status ): bool {
	if ( ! get_option( 'bentostudiomail_statistik_enabled', 1 ) ) {
		return false;
	}

	$log_types = (array) get_option( 'bentostudiomail_statistik_log_types', [ 'success', 'failed' ] );

	return in_array( $status, $log_types, true );
}

// -------------------------------------------------------------------------
// Bulk Actions: Log Table
// -------------------------------------------------------------------------

// Priority 1 ensures the handler runs before any admin-menu callback outputs HTML,
// so wp_safe_redirect() can be called without "headers already sent" warnings.
add_action( 'admin_init', 'bentostudiomail_statistik_handle_bulk_actions', 1 );

/**
 * Process bulk actions submitted from the Statistik log table.
 *
 * Mirrors the WordPress core pattern used in wp-admin/edit.php: the handler
 * runs on admin_init (priority 1), verifies nonce and capability, performs
 * the action, then redirects — before any HTML output. Preserves active
 * filters on redirect if matching records still exist in the database.
 *
 * Supported actions: delete.
 *
 * @since 1.0.0
 * @return void
 */
function bentostudiomail_statistik_handle_bulk_actions(): void {
	// Bail early: only process requests for the Statistik admin page.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $_GET['page'] ) || 'bentostudio-mail-statistik' !== $_GET['page'] ) {
		return;
	}

	// Resolve which bulk-action select triggered the submit (top or bottom).
	$action = '';
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['action'] ) && '-1' !== $_GET['action'] ) {
		$action = sanitize_key( wp_unslash( $_GET['action'] ) );
	} elseif ( isset( $_GET['action2'] ) && '-1' !== $_GET['action2'] ) {
		$action = sanitize_key( wp_unslash( $_GET['action2'] ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( 'delete' !== $action ) {
		return;
	}

	// Capability check: restrict bulk deletion to site administrators.
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to perform this action.', 'bentostudio-mail' ) );
	}

	// Nonce verification: matches the nonce printed by wp_nonce_field() in view.php.
	check_admin_referer( 'bulk-bentostudiomail-logs' );

	// Read and sanitize any active filters sent with the bulk action form.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$filter_recipient = isset( $_GET['filter_recipient'] ) ? trim( wp_strip_all_tags( wp_unslash( (string) $_GET['filter_recipient'] ) ) ) : '';
	$filter_subject   = isset( $_GET['filter_subject'] )   ? trim( wp_strip_all_tags( wp_unslash( (string) $_GET['filter_subject'] ) ) )   : '';
	$filter_source    = isset( $_GET['filter_source'] )    ? sanitize_text_field( wp_unslash( $_GET['filter_source'] ) )                   : '';
	$filter_status    = isset( $_GET['filter_status'] )    ? sanitize_key( wp_unslash( $_GET['filter_status'] ) )                          : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$initial_filter_args = array_filter(
		[
			'filter_recipient' => $filter_recipient,
			'filter_subject'   => $filter_subject,
			'filter_source'    => $filter_source,
			'filter_status'    => $filter_status,
		]
	);

	// Fetch input array, unslash it to satisfy WPCS, and cast to array.
	// Sanitization happens safely inside delete_by_ids() via absint().
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$raw_ids = isset( $_GET['log'] ) ? (array) wp_unslash( $_GET['log'] ) : [];

	// If no items were selected, redirect back retaining the current filters.
	if ( empty( $raw_ids ) ) {
		$fallback_url = add_query_arg(
			array_merge( [ 'page' => 'bentostudio-mail-statistik' ], $initial_filter_args ),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $fallback_url );
		exit;
	}

	$deleted = BentostudioMail_Log_DB::delete_by_ids( $raw_ids );

	// Determine which filters are still valid/present in the database after deletion.
	$retained_filters = [];

	if ( ! empty( $initial_filter_args ) ) {
		$filter_options = BentostudioMail_Log_DB::get_filter_options();
		$stats          = BentostudioMail_Log_DB::get_stats();

		// Check if individual filter values still exist in the database options.
		if ( '' !== $filter_recipient && in_array( $filter_recipient, $filter_options['recipients'], true ) ) {
			$retained_filters['filter_recipient'] = $filter_recipient;
		}

		if ( '' !== $filter_subject && in_array( $filter_subject, $filter_options['subjects'], true ) ) {
			$retained_filters['filter_subject'] = $filter_subject;
		}

		if ( '' !== $filter_source && in_array( $filter_source, $filter_options['sources'], true ) ) {
			$retained_filters['filter_source'] = $filter_source;
		}

		if ( '' !== $filter_status ) {
			if ( ( 'success' === $filter_status && $stats['success'] > 0 ) || ( 'failed' === $filter_status && $stats['failed'] > 0 ) ) {
				$retained_filters['filter_status'] = $filter_status;
			}
		}

		// Check if the remaining filter combination still yields at least one entry.
		// If 0 entries remain for this filter combination, drop them so the user is not left on an empty view.
		if ( ! empty( $retained_filters ) ) {
			$active_check = array_filter(
				[
					'recipient' => $retained_filters['filter_recipient'] ?? '',
					'subject'   => $retained_filters['filter_subject']   ?? '',
					'source'    => $retained_filters['filter_source']    ?? '',
					'status'    => $retained_filters['filter_status']    ?? '',
				]
			);

			$check_results = BentostudioMail_Log_DB::get_logs( 1, 1, $active_check );
			if ( 0 === $check_results['total'] ) {
				$retained_filters = [];
			}
		}
	}

	// Redirect back with deletion notice and preserved filters (if still present).
	$redirect_url = add_query_arg(
		array_merge(
			[
				'page'    => 'bentostudio-mail-statistik',
				'deleted' => $deleted,
			],
			$retained_filters
		),
		admin_url( 'admin.php' )
	);

	wp_safe_redirect( $redirect_url );
	exit;
}

// -------------------------------------------------------------------------
// AJAX: Mail Detail
// -------------------------------------------------------------------------

add_action( 'wp_ajax_bentostudiomail_get_mail_detail', 'bentostudiomail_statistik_ajax_mail_detail' );

/**
 * Return the full detail record for a single log entry as JSON.
 *
 * GET parameters:
 *   id    (int)    – Primary key of the wp_bentostudiomail_mail_log row.
 *   nonce (string) – wp_nonce for 'bentostudiomail_mail_detail'.
 *
 * @return void  Outputs JSON and exits.
 */
function bentostudiomail_statistik_ajax_mail_detail(): void {
	check_ajax_referer( 'bentostudiomail_mail_detail', 'nonce' );

	if ( ! current_user_can( 'bentostudiomail_access_statistik' ) ) {
		wp_send_json_error(
			[ 'message' => __( 'No permission.', 'bentostudio-mail' ) ],
			403
		);
	}

	// Fetch input and unslash before parsing as integer.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
	$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;

	if ( ! $id ) {
		wp_send_json_error(
			[ 'message' => __( 'Invalid ID.', 'bentostudio-mail' ) ],
			400
		);
	}

	$record = BentostudioMail_Log_DB::get_single( $id );

	if ( ! $record ) {
		wp_send_json_error(
			[ 'message' => __( 'Entry not found.', 'bentostudio-mail' ) ],
			404
		);
	}

	wp_send_json_success(
		[
			'id'             => (int) $record->id,
			'sent_at'        => esc_html( $record->sent_at ),
			'recipient'      => esc_html( $record->recipient ),
			'subject'        => esc_html( $record->subject ),
			'body'           => $record->body,          // raw – rendered in sandboxed iframe clientside
			'headers'        => esc_html( $record->headers ),
			'sending_method' => esc_html( $record->sending_method ),
			'status'         => esc_html( $record->status ),
			'error_message'  => esc_html( $record->error_message ),
			'source_label'   => esc_html( $record->source_label ),
			'origin_post_id' => (int) $record->origin_post_id,
			'origin_title'   => $record->origin_title,
		]
	);
}

// -------------------------------------------------------------------------
// Source Detection
// -------------------------------------------------------------------------

/**
 * Identify the mail source by running the detection-rules ruleset.
 *
 * @param string            $subject     E-mail subject line.
 * @param string|string[]   $headers_raw Raw headers as received by wp_mail() (unused, kept for BC).
 * @param string            $recipient   Normalised recipient string.
 * @return string                        Matched source label, or 'unknown'.
 */
function bentostudiomail_statistik_detect_source( string $subject, $headers_raw, string $recipient ): string {
	$rules_file = __DIR__ . '/structure/detection-rules.php';

	if ( ! file_exists( $rules_file ) ) {
		return 'unknown';
	}

	$rules = require $rules_file; // phpcs:ignore WordPressVIPMinimum.Files.IncludingNonPHPFile.IncludingNonPHPFile

	if ( ! is_array( $rules ) ) {
		return 'unknown';
	}

	$subject_lower   = mb_strtolower( $subject, 'UTF-8' );
	$recipient_lower = mb_strtolower( $recipient, 'UTF-8' );

	foreach ( $rules as $rule ) {
		if ( empty( $rule['match_rules'] ) || ! is_array( $rule['match_rules'] ) ) {
			continue;
		}

		$mode    = strtoupper( (string) ( $rule['match_mode'] ?? 'OR' ) );
		$matches = [];

		foreach ( $rule['match_rules'] as $condition ) {
			$type  = (string) ( $condition['type']  ?? '' );
			$value = (string) ( $condition['value'] ?? '' );

			switch ( $type ) {
				case 'post_exists':
					// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Keine eigene Nonce möglich, da hier die Payloads von Formularen wie CF7/Gravity Forms analysiert werden.
					$matches[] = isset( $_POST[ sanitize_key( wp_unslash( $value ) ) ] );
					break;

				case 'subject_contains':
					$matches[] = str_contains( $subject_lower, mb_strtolower( $value, 'UTF-8' ) );
					break;

				case 'subject_core_string':
					// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText, WordPress.WP.I18n.LowLevelTranslationFunction, WordPress.WP.I18n.TextDomainMismatch -- Dynamic core string translation from rules array using the default text domain.
					$translated = translate( $value, 'default' );
					$regex = preg_quote( $translated, '/' );
					$regex = preg_replace( '/%(\d+\\\$)?([dfs])/', '.*', $regex );
					$matches[] = (bool) preg_match( '/' . $regex . '/i', $subject );
					break;
					
				case 'to_contains':
					$matches[] = str_contains( $recipient_lower, mb_strtolower( $value, 'UTF-8' ) );
					break;

				case 'from_contains':
					$from      = (string) ( $headers_raw['from'] ?? '' );
					if ( is_array( $headers_raw ) && isset( $headers_raw['from'] ) ) {
						$from = $headers_raw['from'];
					} elseif ( is_string( $headers_raw ) ) {
						// Parse from string headers
						$from = '';
					}
					$matches[] = str_contains( strtolower( $from ), strtolower( $value ) );
					break;

				default:
					$matches[] = false;
			}
		}

		$hit = ( 'AND' === $mode )
			? ! in_array( false, $matches, true )   // ALL must be true
			: in_array( true, $matches, true );      // ANY must be true

		if ( $hit ) {
			return (string) ( $rule['label'] ?? 'unknown' );
		}
	}

	return 'unknown';
}

// -------------------------------------------------------------------------
// Helpers
// -------------------------------------------------------------------------

/**
 * Detect the page (post ID + title) from which the current mail was triggered.
 *
 * Best effort: exact for CF7, referer-based for other AJAX/REST form plugins.
 * Returns empty values for cron, CLI and admin-originated mails.
 *
 * @since 2.0.7
 * @return array{post_id:int,title:string}
 */
function bentostudiomail_statistik_detect_origin(): array {
	$post_id = 0;

	// CF7 sends the embedding page's ID with every submission (REST request).
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Third-party form payload, no own nonce possible.
	if ( isset( $_POST['_wpcf7_container_post'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post_id = absint( wp_unslash( $_POST['_wpcf7_container_post'] ) );
	}

	// Plain front-end request (no REST/AJAX/cron): the queried singular object is the page.
	if ( ! $post_id && ! is_admin() && ! wp_doing_ajax() && ! wp_doing_cron() && ! defined( 'REST_REQUEST' ) && is_singular() ) {
		$post_id = (int) get_queried_object_id();
	}

	// Fallback for other AJAX/REST form plugins: same-site referer only.
	if ( ! $post_id && ! empty( $_SERVER['HTTP_REFERER'] ) ) {
		$referer = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
		if ( $referer && 0 === strpos( $referer, home_url() ) ) {
			$post_id = (int) url_to_postid( $referer );
		}
	}

	return [
		'post_id' => $post_id,
		'title'   => $post_id ? wp_strip_all_tags( get_the_title( $post_id ) ) : '',
	];
}

/**
 * Build a human-readable sending-method label from the current SMTP settings.
 *
 * Examples:
 *   "SMTP (TLS · smtp.example.com:587)"
 *   "WordPress Standard (PHP Mail)"
 *
 * @return string
 */
function bentostudiomail_statistik_get_sending_method(): string {
	if ( ! get_option( 'bentostudiomail_smtp_enabled' ) ) {
		return 'WordPress Standard';
	}

	$host   = (string) get_option( 'bentostudiomail_smtp_host', '' );
	$port   = (int)    get_option( 'bentostudiomail_smtp_port', 587 );
	$secure = strtoupper( (string) get_option( 'bentostudiomail_smtp_secure', 'tls' ) );

	if ( empty( $host ) ) {
		return 'SMTP';
	}

	return sprintf( 'SMTP (%s · %s:%d)', $secure, $host, $port );
}

/**
 * Normalise recipient(s) to a single comma-separated string safe for DB storage.
 *
 * @param string|string[] $to
 * @return string
 */
function bentostudiomail_statistik_normalise_recipients( $to ): string {
	if ( is_array( $to ) ) {
		return implode( ', ', array_map( 'sanitize_text_field', $to ) );
	}
	return sanitize_text_field( (string) $to );
}

/**
 * Normalise raw headers to a multi-line string for DB storage.
 *
 * @param string|string[] $headers
 * @return string
 */
function bentostudiomail_statistik_normalise_headers( $headers ): string {
	if ( is_array( $headers ) ) {
		return implode( "\n", array_map( 'sanitize_text_field', $headers ) );
	}
	return sanitize_textarea_field( (string) $headers );
}