<?php
/**
 * Mail Source Detection Rules
 *
 * Returns a prioritised list of rule sets used to identify the originating
 * source of every outgoing WordPress e-mail.
 *
 * Matching algorithm
 * ──────────────────
 * Rules are evaluated top-to-bottom. The first rule whose conditions are
 * satisfied wins; the search stops immediately. Mails that match no rule
 * receive the label "unknown".
 *
 * Rule structure
 * ──────────────
 * [
 *   'label'       => string   – Display name shown in the log table.
 *   'match_mode'  => 'OR'     – At least one condition must be true.
 *                  | 'AND'    – Every condition must be true.
 *   'match_rules' => array    – One or more condition arrays:
 *     [
 *       'type'  => 'post_exists'       – POST field exists in the request.
 *                | 'subject_contains'  – Case-insensitive substring of the subject.
 *                | 'to_contains'       – Sub-string of the recipient string.
 *                | 'from_contains'     – Sub-string of the From header value.
 *       'value' => string              – Value to test against.
 *     ]
 * ]
 *
 * @package BentostudioMail\Modules\Statistik
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

	return [

		// -----------------------------------------------------------------------
		// Contact Form 7 (high priority – _wpcf7 is the most reliable indicator)
		// -----------------------------------------------------------------------
		[
			'label'       => 'Contact Form 7',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'post_exists', 'value' => '_wpcf7' ],
				[ 'type' => 'post_exists', 'value' => '_wpcf7_version' ],
			],
		],

		// -----------------------------------------------------------------------
		// Gravity Forms
		// -----------------------------------------------------------------------
		[
			'label'       => 'Gravity Forms',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'post_exists', 'value' => 'gform_post_id' ],
				[ 'type' => 'post_exists', 'value' => '_gform_unique_id' ],
			],
		],

		// -----------------------------------------------------------------------
		// WooCommerce
		// -----------------------------------------------------------------------
		[
			'label'       => 'WooCommerce',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'post_exists', 'value' => 'woocommerce-process-checkout' ],
				[ 'type' => 'post_exists', 'value' => 'wc-ajax' ],
				[ 'type' => 'subject_contains', 'value' => 'Your order' ],
				[ 'type' => 'subject_contains', 'value' => 'Order #' ],
				[ 'type' => 'subject_contains', 'value' => 'New order' ],
				[ 'type' => 'subject_contains', 'value' => 'has been shipped' ],
				[ 'type' => 'subject_contains', 'value' => 'Payment received' ],
			],
		],

		// -----------------------------------------------------------------------
		// Ninja Forms
		// -----------------------------------------------------------------------
		[
			'label'       => 'Ninja Forms',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'post_exists', 'value' => '_nf_submit' ],
				[ 'type' => 'post_exists', 'value' => 'nf_form_id' ],
			],
		],

		// -----------------------------------------------------------------------
		// Formidable Forms
		// -----------------------------------------------------------------------
		[
			'label'       => 'Formidable Forms',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'post_exists', 'value' => 'form_id' ],
				[ 'type' => 'post_exists', 'value' => 'frm_submit' ],
			],
		],

		// -----------------------------------------------------------------------
		// Bentostudio Mail – own test send
		// -----------------------------------------------------------------------
		[
			'label'       => 'Bentostudio Mail – Test',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'post_exists', 'value' => 'bentostudiomail_test_email' ],
				[ 'type' => 'subject_contains', 'value' => 'Bentostudio Mail Test' ],
			],
		],

		// -----------------------------------------------------------------------
		// WordPress Core – password reset
		// -----------------------------------------------------------------------
		[
			'label'       => 'System – Password Reset',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'post_exists', 'value' => 'user_login' ],
				[ 'type' => 'subject_core_string', 'value' => '[%s] Password Reset' ],
				[ 'type' => 'subject_core_string', 'value' => '[%s] Password Changed' ],
				[ 'type' => 'subject_core_string', 'value' => '[%s] Your new password' ],
			],
		],

		// -----------------------------------------------------------------------
		// WordPress Core – new user registration
		// -----------------------------------------------------------------------
		[
			'label'       => 'System – New Registration',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'subject_core_string', 'value' => '[%s] New User Registration' ],
				[ 'type' => 'subject_core_string', 'value' => '[%s] Your username and password info' ],
			],
		],

		// -----------------------------------------------------------------------
		// WordPress Core – welcome email for new users
		// -----------------------------------------------------------------------
		[
			'label'       => 'System – Welcome Email',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'subject_core_string', 'value' => 'Welcome to %s!' ],
				[ 'type' => 'subject_core_string', 'value' => '[%s] Welcome to WordPress' ],
			],
		],

		// -----------------------------------------------------------------------
		// WordPress Core – update notifications
		// -----------------------------------------------------------------------
		[
			'label'       => 'System – Update Notification',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'subject_core_string', 'value' => '[%1$s] Your site has updated to WordPress %2$s' ],
				[ 'type' => 'subject_core_string', 'value' => '[%s] Some plugins were automatically updated' ],
				[ 'type' => 'subject_core_string', 'value' => '[%s] Some themes were automatically updated' ],
				[ 'type' => 'subject_core_string', 'value' => '[%s] Some plugins and themes have automatically updated' ],
			],
		],

		// -----------------------------------------------------------------------
		// Newsletter (generic)
		// -----------------------------------------------------------------------
		[
			'label'       => 'Newsletter',
			'match_mode'  => 'OR',
			'match_rules' => [
				[ 'type' => 'subject_contains', 'value' => 'Newsletter' ],
			],
		],

	];
