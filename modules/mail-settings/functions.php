<?php
/**
 * Module Functions: Mail Settings (SMTP Connection Management & Check Tools)
 *
 * Place all WordPress hooks, actions, and filters for the Mail Settings module here.
 * Loaded by BentostudioMail_Module_Loader after all modules have been registered.
 *
 * Conventions
 * ───────────
 * - All hook callbacks must be prefixed with `bentostudiomail_mail_settings_`.
 * - Never output HTML directly from this file; rendering belongs in view.php.
 * - SMTP credential helpers and connection tests live here, not in view.php.
 * - Always validate and sanitize incoming $_POST data; verify nonces before use.
 *
 * @package BentostudioMail\Modules\MailSettings
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// -------------------------------------------------------------------------
// Hooks & Filters
// -------------------------------------------------------------------------

/**
 * Override the global WordPress PHPMailer instance with stored SMTP credentials
 * whenever SMTP routing is enabled in the plugin settings.
 */
add_action( 'phpmailer_init', 'bentostudiomail_mail_settings_phpmailer_init', 99 );

/**
 * Admin-POST handler: run an SMTP socket + handshake connection test.
 */
add_action( 'admin_post_bentostudiomail_test_smtp_connection', 'bentostudiomail_mail_settings_handle_test' );

/**
 * Admin-POST handler: toggle SMTP on or off from the status card.
 */
add_action( 'admin_post_bentostudiomail_toggle_smtp', 'bentostudiomail_mail_settings_handle_toggle' );

/**
 * Admin-POST handler: dispatch a live test e-mail to a user-specified address.
 */
add_action( 'admin_post_bentostudiomail_send_test_email', 'bentostudiomail_mail_settings_handle_send_test' );



// -------------------------------------------------------------------------
// PHPMailer Init – global SMTP override
// -------------------------------------------------------------------------

/**
 * Configure the WordPress PHPMailer instance with stored SMTP credentials.
 *
 * Fired by the `phpmailer_init` action hook. Only active when the option
 * `bentostudiomail_smtp_enabled` is truthy and a host has been configured.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer The global PHPMailer instance (passed by reference).
 * @return void
 */
function bentostudiomail_mail_settings_phpmailer_init( PHPMailer\PHPMailer\PHPMailer $phpmailer ): void {
	if ( ! get_option( 'bentostudiomail_smtp_enabled' ) ) {
		return;
	}

	$host       = (string) get_option( 'bentostudiomail_smtp_host', '' );
	$port       = (int) get_option( 'bentostudiomail_smtp_port', 587 );
	$secure     = (string) get_option( 'bentostudiomail_smtp_secure', 'tls' );
	$auth       = (bool) get_option( 'bentostudiomail_smtp_auth', true );
	$username   = (string) get_option( 'bentostudiomail_smtp_username', '' );
	$password   = (string) get_option( 'bentostudiomail_smtp_password', '' );
	$from_email = (string) get_option( 'bentostudiomail_smtp_from_email', '' );
	$from_name  = (string) get_option( 'bentostudiomail_smtp_from_name', '' );

	if ( empty( $host ) ) {
		return;
	}

	$phpmailer->isSMTP();
	$phpmailer->Host     = $host;
	$phpmailer->Port     = $port;
	$phpmailer->SMTPAuth = $auth;
	$phpmailer->Username = $username;
	$phpmailer->Password = $password;

	if ( 'ssl' === $secure ) {
		$phpmailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
	} elseif ( 'tls' === $secure ) {
		$phpmailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
	} else {
		$phpmailer->SMTPSecure  = '';
		$phpmailer->SMTPAutoTLS = false;
	}

	if ( ! empty( $from_email ) ) {
		$phpmailer->From     = $from_email;
		$phpmailer->FromName = ! empty( $from_name ) ? $from_name : (string) get_bloginfo( 'name' );
	}
}

// -------------------------------------------------------------------------
// Settings API Registration
// -------------------------------------------------------------------------

add_action( 'admin_init', 'bentostudiomail_mail_settings_register' );

/**
 * Register SMTP settings with the WordPress Settings API under the common 'bentostudio-mail' group.
 *
 * @return void
 */
function bentostudiomail_mail_settings_register(): void {
	register_setting(
		'bentostudiomail_smtp_settings',
		'bentostudiomail_smtp_host',
		[
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'capability'        => 'bentostudiomail_access_smtp',
		]
	);

	register_setting(
		'bentostudiomail_smtp_settings',
		'bentostudiomail_smtp_port',
		[
			'type'              => 'integer',
			'default'           => 587,
			'sanitize_callback' => 'absint',
			'capability'        => 'bentostudiomail_access_smtp',
		]
	);

	register_setting(
		'bentostudiomail_smtp_settings',
		'bentostudiomail_smtp_secure',
		[
			'type'              => 'string',
			'default'           => 'tls',
			'sanitize_callback' => 'bentostudiomail_sanitize_smtp_secure',
			'capability'        => 'bentostudiomail_access_smtp',
		]
	);

	register_setting(
		'bentostudiomail_smtp_settings',
		'bentostudiomail_smtp_auth',
		[
			'type'              => 'integer',
			'default'           => 1,
			'sanitize_callback' => 'absint',
			'capability'        => 'bentostudiomail_access_smtp',
		]
	);

	register_setting(
		'bentostudiomail_smtp_settings',
		'bentostudiomail_smtp_username',
		[
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'capability'        => 'bentostudiomail_access_smtp',
		]
	);

	register_setting(
		'bentostudiomail_smtp_settings',
		'bentostudiomail_smtp_password',
		[
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'bentostudiomail_sanitize_smtp_password',
			'capability'        => 'bentostudiomail_access_smtp',
		]
	);

	register_setting(
		'bentostudiomail_smtp_settings',
		'bentostudiomail_smtp_from_email',
		[
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_email',
			'capability'        => 'bentostudiomail_access_smtp',
		]
	);

	register_setting(
		'bentostudiomail_smtp_settings',
		'bentostudiomail_smtp_from_name',
		[
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'capability'        => 'bentostudiomail_access_smtp',
		]
	);
}

/**
 * Sanitize SMTP secure parameter against whitelist.
 *
 * @param mixed $input Raw input.
 * @return string
 */
function bentostudiomail_sanitize_smtp_secure( $input ): string {
	$input   = sanitize_key( $input );
	$allowed = [ 'none', 'tls', 'ssl' ];
	return in_array( $input, $allowed, true ) ? $input : 'tls';
}

/**
 * Sanitize SMTP password.
 * Keeping existing if empty or placeheld.
 *
 * @param mixed $input Raw input.
 * @return string
 */
function bentostudiomail_sanitize_smtp_password( $input ): string {
	$input = (string) $input;
	if ( '' === $input || '********' === $input ) {
		return (string) get_option( 'bentostudiomail_smtp_password', '' );
	}
	return $input;
}

// -------------------------------------------------------------------------
// Admin-POST Callback: Toggle SMTP Enabled / Disabled
// -------------------------------------------------------------------------

/**
 * Flip the bentostudiomail_smtp_enabled option without touching any other credential.
 *
 * Nonce:    bentostudiomail_toggle_smtp / bentostudiomail_nonce_toggle
 * Redirect: back to the mail-settings tab with a flash notice.
 *
 * @return void
 */
function bentostudiomail_mail_settings_handle_toggle(): void {
	check_admin_referer( 'bentostudiomail_toggle_smtp', 'bentostudiomail_nonce_toggle' );

	if ( ! current_user_can( 'bentostudiomail_access_smtp' ) ) {
		wp_die( esc_html__( 'You do not have permission to perform this action.', 'bentostudio-mail' ) );
	}

	// The form sends smtp_enable=1 (activate) or smtp_enable=0 (deactivate).
	$new_state = isset( $_POST['smtp_enable'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated

	update_option( 'bentostudiomail_smtp_enabled', $new_state );

	bentostudiomail_mail_settings_set_notice(
		'updated',
		$new_state
			? __( 'SMTP has been enabled.', 'bentostudio-mail' )
			: __( 'SMTP has been disabled.', 'bentostudio-mail' )
	);

	wp_safe_redirect( bentostudiomail_mail_settings_page_url() );
	exit;
}

// -------------------------------------------------------------------------
// Admin-POST Callback: SMTP Connection Test
// -------------------------------------------------------------------------

/**
 * Test connectivity to the configured SMTP server.
 *
 * Steps:
 *   1. Probe the port with fsockopen() (5-second timeout).
 *   2. If the socket opens, perform a full PHPMailer SMTP handshake with
 *      SMTPDebug = 3 and capture the raw conversation transcript.
 *   3. Persist the result (success flag + raw log) in a 60-second transient.
 *   4. Redirect back to the settings page.
 *
 * Nonce: bentostudiomail_test_smtp_connection / bentostudiomail_nonce_test
 *
 * @return void
 */
function bentostudiomail_mail_settings_handle_test(): void {
	check_admin_referer( 'bentostudiomail_test_smtp_connection', 'bentostudiomail_nonce_test' );

	if ( ! current_user_can( 'bentostudiomail_access_smtp' ) ) {
		wp_die( esc_html__( 'You do not have permission to perform this action.', 'bentostudio-mail' ) );
	}

	$host = (string) get_option( 'bentostudiomail_smtp_host', '' );
	$port = (int) get_option( 'bentostudiomail_smtp_port', 587 );

	// Guard: host must be set before we can test anything.
	if ( empty( $host ) ) {
		set_transient(
			'bentostudiomail_smtp_test_result',
			[
				'success' => false,
				'log'     => __( 'No SMTP host configured. Please save your settings first.', 'bentostudio-mail' ),
			],
			60
		);

		wp_safe_redirect( bentostudiomail_mail_settings_page_url() );
		exit;
	}

	// Step 1 – raw socket probe.
	$errno  = 0;
	$errstr = '';
	
	// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fsockopen
	$socket = @fsockopen( $host, $port, $errno, $errstr, 5 );

	if ( false === $socket ) {
		set_transient(
			'bentostudiomail_smtp_test_result',
			[
				'success' => false,
				'log'     => sprintf(
					/* translators: 1: SMTP host, 2: port number, 3: OS error string */
					__( "Socket connection failed.\nHost: %1\$s\nPort: %2\$d\nError: %3\$s", 'bentostudio-mail' ),
					$host,
					$port,
					$errstr
				),
			],
			60
		);

		wp_safe_redirect( bentostudiomail_mail_settings_page_url() );
		exit;
	}
	
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	fclose( $socket );

	// Step 2 – PHPMailer SMTP handshake with full debug capture.
	if ( ! class_exists( PHPMailer\PHPMailer\PHPMailer::class ) ) {
		require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
		require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
		require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
	}

	$mailer = new PHPMailer\PHPMailer\PHPMailer( true );

	$mailer->isSMTP();
	$mailer->Host     = $host;
	$mailer->Port     = $port;
	$mailer->SMTPAuth = (bool) get_option( 'bentostudiomail_smtp_auth', true );
	$mailer->Username = (string) get_option( 'bentostudiomail_smtp_username', '' );
	$mailer->Password = (string) get_option( 'bentostudiomail_smtp_password', '' );

	$secure = (string) get_option( 'bentostudiomail_smtp_secure', 'tls' );
	if ( 'ssl' === $secure ) {
		$mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
	} elseif ( 'tls' === $secure ) {
		$mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
	} else {
		$mailer->SMTPSecure  = '';
		$mailer->SMTPAutoTLS = false;
	}

	// SMTPDebug = 3 outputs CLIENT commands AND SERVER responses.
	$mailer->SMTPDebug = 3;

	// Capture debug output into a string instead of echoing it.
	$debug_transcript = '';
	$mailer->Debugoutput = static function ( string $str, int $level ) use ( &$debug_transcript ): void {
		$debug_transcript .= $str;
	};

	$success = false;

	// Wrap the handshake in output buffering as a belt-and-suspenders safety net.
	ob_start();

	try {
		$mailer->SmtpConnect();
		$success = true;
		$mailer->SmtpClose();
	} catch ( PHPMailer\PHPMailer\Exception $e ) {
		$debug_transcript .= 'PHPMailer Exception: ' . $e->getMessage() . "\n";
	}

	// Drain the output buffer (the Debugoutput closure should have captured
	// everything, but guard against any stray output).
	$ob_output = ob_get_clean();
	if ( ! empty( $ob_output ) ) {
		$debug_transcript .= $ob_output;
	}

	if ( $success ) {
		$debug_transcript = sprintf(
			/* translators: 1: SMTP host 2: port */
			__( "Connection successful to %1\$s:%2\$d\n\n", 'bentostudio-mail' ),
			$host,
			$port
		) . $debug_transcript;
	}

	set_transient(
		'bentostudiomail_smtp_test_result',
		[
			'success' => $success,
			'log'     => $debug_transcript,
		],
		60
	);

	wp_safe_redirect( bentostudiomail_mail_settings_page_url() );
	exit;
}

// -------------------------------------------------------------------------
// Admin-POST Callback: Send Test E-Mail
// -------------------------------------------------------------------------

/**
 * Send a standardised test e-mail to an admin-supplied recipient address.
 *
 * Uses wp_mail() so the call travels through the phpmailer_init filter, which
 * means it exercises exactly the live SMTP configuration.
 *
 * Nonce: bentostudiomail_send_test_email / bentostudiomail_nonce_send_test
 *
 * @return void
 */
function bentostudiomail_mail_settings_handle_send_test(): void {
	check_admin_referer( 'bentostudiomail_send_test_email', 'bentostudiomail_nonce_send_test' );

	if ( ! current_user_can( 'bentostudiomail_access_smtp' ) ) {
		wp_die( esc_html__( 'You do not have permission to perform this action.', 'bentostudio-mail' ) );
	}

	$recipient = sanitize_email( wp_unslash( $_POST['test_email_recipient'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated

	if ( empty( $recipient ) || ! is_email( $recipient ) ) {
		bentostudiomail_mail_settings_set_notice(
			'error',
			__( 'Please enter a valid recipient e-mail address before sending a test.', 'bentostudio-mail' )
		);

		wp_safe_redirect( bentostudiomail_mail_settings_page_url() );
		exit;
	}

	$subject = __( 'Bentostudio Mail Test Success', 'bentostudio-mail' );
	$body    = sprintf(
		/* translators: %s: site URL */
		__(
			"This is an automated test e-mail dispatched by Bentostudio Mail.\n\nSite: %s\n\nIf you received this message, your SMTP configuration is working correctly.",
			'bentostudio-mail'
		),
		get_site_url()
	);

	$sent = wp_mail( $recipient, $subject, $body );

	if ( $sent ) {
		bentostudiomail_mail_settings_set_notice(
			'updated',
			sprintf(
				/* translators: %s: recipient e-mail address */
				__( 'Test e-mail sent successfully to %s.', 'bentostudio-mail' ),
				$recipient
			)
		);
	} else {
		bentostudiomail_mail_settings_set_notice(
			'error',
			__( 'Test e-mail could not be sent. Please verify your SMTP credentials and connection.', 'bentostudio-mail' )
		);
	}

	wp_safe_redirect( bentostudiomail_mail_settings_page_url() );
	exit;
}

// -------------------------------------------------------------------------
// Notice System – flash notices persisted across POST→Redirect→GET
// -------------------------------------------------------------------------

/**
 * Bridge: read the flash-notice transient and register it with add_settings_error()
 * so that settings_errors( 'bentostudio-mail' ) can display it on the next page load.
 *
 * Hooked on admin_init (priority 1) to run before the page callback renders.
 *
 * @return void
 */
add_action( 'admin_init', 'bentostudiomail_mail_settings_register_flash_notice', 1 );

function bentostudiomail_mail_settings_register_flash_notice(): void {
	$transient_key = 'bentostudiomail_flash_notice_' . get_current_user_id();
	$notice        = get_transient( $transient_key );

	if ( false === $notice ) {
		return;
	}

	delete_transient( $transient_key );

	// Map stored type to WP settings-error type.
	$wp_type = ( 'error' === $notice['type'] ) ? 'error' : 'success';

	add_settings_error(
		'bentostudio-mail',
		'bentostudiomail_flash_notice',
		$notice['message'],
		$wp_type
	);
}

/**
 * Persist a flash notice to be displayed after the next POST→redirect cycle.
 *
 * @param string $type    WordPress notice type: 'updated' | 'error' | 'warning' | 'info'.
 * @param string $message Human-readable notice text (will be escaped on output).
 * @return void
 */
function bentostudiomail_mail_settings_set_notice( string $type, string $message ): void {
	set_transient(
		'bentostudiomail_flash_notice_' . get_current_user_id(),
		[
			'type'    => $type,
			'message' => $message,
		],
		60
	);
}

// -------------------------------------------------------------------------
// Utility
// -------------------------------------------------------------------------

/**
 * Build the canonical URL for the SMTP settings page.
 *
 * @return string Absolute admin URL.
 */
function bentostudiomail_mail_settings_page_url(): string {
	return add_query_arg(
		[
			'page' => 'bentostudio-mail-smtp',
		],
		admin_url( 'admin.php' )
	);
}

// -------------------------------------------------------------------------
// Mail Detector – Detect active WordPress mail method
// -------------------------------------------------------------------------

/**
 * Class Mail_Detector
 *
 * Detects the currently active mail method by directly instantiating PHPMailer
 * and firing the phpmailer_init action – without sending any actual email.
 *
 * WHY NOT wp_mail() + pre_wp_mail:
 *   pre_wp_mail short-circuits wp_mail() BEFORE phpmailer_init fires, so the
 *   PHPMailer object is never configured. Direct instantiation avoids this.
 *
 * No caching – runs fresh on every call. The admin settings page is rarely
 * loaded, and PHPMailer instantiation without a network connection is cheap.
 *
 * @package BentostudioMail\Modules\MailSettings
 * @since   2.0.0
 */
final class Mail_Detector {

	/**
	 * Detect the active WordPress mail method.
	 *
	 * Instantiates PHPMailer directly and fires do_action_ref_array('phpmailer_init')
	 * so that every registered hook (own plugin + third-party SMTP plugins) can
	 * configure the object. Reads Mailer, Host, Port, etc. afterwards.
	 * Runs fresh on every call; no caching.
	 *
	 * @return array {
	 *     @type string $method   'smtp' | 'sendmail' | 'qmail' | 'mail' | 'unknown'.
	 *     @type string $status   'success'.
	 *     @type string $message  Human-readable summary.
	 *     @type array  $details  Method-specific key/value pairs.
	 * }
	 */
	public static function detect(): array {
		if ( ! class_exists( PHPMailer\PHPMailer\PHPMailer::class ) ) {
			require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
			require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
			require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
		}

		$phpmailer = new PHPMailer\PHPMailer\PHPMailer( true );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		do_action_ref_array( 'phpmailer_init', [ &$phpmailer ] );

		$method  = $phpmailer->Mailer;
		$details = [];

		switch ( $method ) {
			case 'smtp':
				$details = [
					'host'        => $phpmailer->Host ?: '',
					'port'        => (int) $phpmailer->Port,
					'smtp_secure' => $phpmailer->SMTPSecure ?: 'none',
					'smtp_auth'   => (int) $phpmailer->SMTPAuth,
					'username'    => $phpmailer->Username ?: '',
				];
				break;

			case 'sendmail':
				$details = [
					'sendmail_path' => $phpmailer->Sendmail ?: '/usr/sbin/sendmail',
				];
				break;

			case 'qmail':
			case 'mail':
				// No additional configuration to capture.
				$details = [];
				break;

			default:
				$details = [
					'mailer' => $method,
				];
				break;
		}

		return [
			'method'  => $method,
			'status'  => 'success',
			'message' => self::build_status_message( $method, $details ),
			'details' => $details,
		];
	}

	/**
	 * Build a human-readable status message based on detected method.
	 *
	 * @param string $method  Detected mailer method.
	 * @param array  $details Method-specific details.
	 * @return string
	 */
	private static function build_status_message( string $method, array $details ): string {
		switch ( $method ) {
			case 'smtp':
				return __( 'Other mail settings detected.', 'bentostudio-mail' );

			case 'sendmail':
				return sprintf(
					/* translators: %s: sendmail path */
					__( 'Sendmail detected. Path: %s', 'bentostudio-mail' ),
					$details['sendmail_path']
				);

			case 'qmail':
				return __( 'Qmail detected.', 'bentostudio-mail' );

			case 'mail':
				return __( 'PHP mail() detected.', 'bentostudio-mail' );

			default:
				return sprintf(
					/* translators: %s: unknown mailer method name */
					__( 'Unknown mailer method: %s', 'bentostudio-mail' ),
					$method
				);
		}
	}
}
