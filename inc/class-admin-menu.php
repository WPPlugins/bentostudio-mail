<?php
/**
 * Admin Menu
 *
 * Registers the top-level menu page and all submenu pages for
 * Bentostudio Mail. Each page delegates rendering to its module view.
 *
 * @package BentostudioMail
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BentostudioMail_Admin_Menu
 *
 * Static admin-menu registration and page rendering.
 */
class BentostudioMail_Admin_Menu {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', [ self::class, 'add_admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue_modern_styles' ] );
	}

	/**
	 * Register the top-level menu page and all submenu pages.
	 *
	 * @return void
	 */
	public static function add_admin_menu() {
		add_menu_page(
			'Bentostudio Mail',
			'Bentostudio Mail',
			'bentostudiomail_access_dashboard',
			'bentostudio-mail',
			[ self::class, 'render_dashboard_page' ],
			'dashicons-email-alt',
			80
		);

		add_submenu_page(
			'bentostudio-mail',
			'Overview',
			esc_html__( 'Overview', 'bentostudio-mail' ),
			'bentostudiomail_access_dashboard',
			'bentostudio-mail',
			[ self::class, 'render_dashboard_page' ]
		);

		add_submenu_page(
			'bentostudio-mail',
			'Statistics',
			esc_html__( 'Statistics', 'bentostudio-mail' ),
			'bentostudiomail_access_statistik',
			'bentostudio-mail-statistik',
			[ self::class, 'render_statistics_page' ]
		);

		add_submenu_page(
			'bentostudio-mail',
			'SMTP Settings',
			esc_html__( 'SMTP Settings', 'bentostudio-mail' ),
			'bentostudiomail_access_smtp',
			'bentostudio-mail-smtp',
			[ self::class, 'render_smtp_page' ]
		);

		add_submenu_page(
			'bentostudio-mail',
			'Plugin Setup',
			'Plugin Setup',
			'bentostudiomail_access_settings',
			'bentostudio-mail-settings',
			[ self::class, 'render_settings_page' ]
		);
	}

	/**
	 * Enqueue admin styles and scripts on plugin pages.
	 *
	 * @param string $hook The current admin page hook suffix.
	 * @return void
	 */
	public static function enqueue_modern_styles( $hook ) {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( ! $screen || strpos( $screen->id, 'bentostudio-mail' ) === false ) {
			return;
		}

		wp_enqueue_style(
			'bentostudio-mail-modern',
			plugins_url( '../assets/css/admin-modern.css', __FILE__ ),
			array(),
			BENTOSTUDIOMAIL_VERSION
		);

		wp_enqueue_script(
			'bentostudio-mail-views',
			plugins_url( '../assets/js/admin-views.js', __FILE__ ),
			array(),
			BENTOSTUDIOMAIL_VERSION,
			true
		);

		wp_localize_script(
			'bentostudio-mail-views',
			'bentostudiomailAdmin',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'bentostudiomail_mail_detail' ),
				'i18n'    => [
					'noSubject' => __( '(no subject)', 'bentostudio-mail' ),
					'noContent' => __( '(no content)', 'bentostudio-mail' ),
					'sent'      => __( 'Sent', 'bentostudio-mail' ),
					'failed'    => __( 'Failed', 'bentostudio-mail' ),
					'loadError' => __( 'Error loading details.', 'bentostudio-mail' ),
				],
			]
		);
	}

	/**
	 * Render the Dashboard/Overview (top-level) page.
	 *
	 * @return void
	 */
	public static function render_dashboard_page() {
		$module = BentostudioMail_Module_Loader::get_module( 'general' );

		$out = '<div class="wrap bentostudiomail-wrap wp-material-dashboard">';
		$out .= '<h1>' . esc_html__( 'Bentostudio Mail Overview', 'bentostudio-mail' ) . '</h1>';

		
		//settings_errors( 'bentostudio-mail' );
		
		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( $module && ! empty( $module['view'] ) && file_exists( $module['view'] ) ) {
			
			include $module['view'];

			if ( function_exists( 'bentostudiomail_render_module_general' ) ) {
				bentostudiomail_render_module_general();
			}
			
			
		}
		

		$out = '</div>';

		self::render_detail_modal();

		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Render the Statistik (top-level) page.
	 *
	 * @return void
	 */
	private static function render_detail_modal() {
		// Only render once per page load
		static $rendered = false;
		if ( $rendered ) {
			return;
		}
		$rendered = true;

		$out  = '<div id="bentostudiomail-detail-overlay" class="bentostudiomail-detail-overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="bentostudiomail-detail-title">';
		$out .= '  <div class="bentostudiomail-detail-modal">';

		// Modal Header
		$out .= '    <div class="bentostudiomail-detail-modal-header">';
		$out .= '      <span class="dashicons dashicons-email-alt bentostudiomail-detail-header-icon"></span>';
		$out .= '      <h3 id="bentostudiomail-detail-title" class="bentostudiomail-detail-modal-title"></h3>';
		$out .= '      <button type="button" class="bentostudiomail-detail-close" aria-label="' . esc_attr__( 'Close', 'bentostudio-mail' ) . '">';
		$out .= '        <span class="dashicons dashicons-no-alt"></span>';
		$out .= '      </button>';
		$out .= '    </div>';

		// Modal Body
		$out .= '    <div class="bentostudiomail-detail-modal-body">';

		// Loading state
		$out .= '      <div class="bentostudiomail-detail-loading">';
		$out .= '        <span class="spinner is-active" style="float:none;margin:0;"></span>';
		$out .= '        <span>' . esc_html__( 'Loading details…', 'bentostudio-mail' ) . '</span>';
		$out .= '      </div>';

		// Content (hidden until AJAX returns)
		$out .= '      <div class="bentostudiomail-detail-content" style="display:none;">';

		// Meta grid (timestamps, recipient, source, method, status)
		$out .= '        <dl class="bentostudiomail-detail-meta"></dl>';

		// Error box (only visible on failed mails)
		$out .= '        <div class="bentostudiomail-detail-error-box" style="display:none;">';
		$out .= '          <span class="dashicons dashicons-warning"></span> ';
		$out .= '          <span class="bentostudiomail-detail-error-text"></span>';
		$out .= '        </div>';

		// Headers section
		$out .= '        <div class="bentostudiomail-detail-section">';
		$out .= '          <h4 class="bentostudiomail-detail-section-title">' . esc_html__( 'Email headers', 'bentostudio-mail' ) . '</h4>';
		$out .= '          <pre class="bentostudiomail-detail-headers"></pre>';
		$out .= '        </div>';

		// Body section (sandboxed iframe)
		$out .= '        <div class="bentostudiomail-detail-section">';
		$out .= '          <h4 class="bentostudiomail-detail-section-title">' . esc_html__( 'Email content (body)', 'bentostudio-mail' ) . '</h4>';
		$out .= '          <iframe class="bentostudiomail-detail-iframe" sandbox="allow-same-origin" title="' . esc_attr__( 'Email content', 'bentostudio-mail' ) . '"></iframe>';
		$out .= '        </div>';

		$out .= '      </div>'; // .bentostudiomail-detail-content
		$out .= '    </div>'; // .bentostudiomail-detail-modal-body
		$out .= '  </div>'; // .bentostudiomail-detail-modal
		$out .= '</div>'; // #bentostudiomail-detail-overlay

		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Render the Statistics (top-level) page.
	 *
	 * @return void
	 */
	public static function render_statistics_page() {
		$module = BentostudioMail_Module_Loader::get_module( 'statistik' );

		$out = '<div class="wrap bentostudiomail-wrap wp-material-dashboard">';
		$out .= '<h1>' . esc_html__( 'Statistics', 'bentostudio-mail' ) . '</h1>';

		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		
		/*settings_errors( 'bentostudio-mail' );
		$out .= ob_get_clean();*/

		if ( $module && ! empty( $module['view'] ) && file_exists( $module['view'] ) ) {
			
			include $module['view'];
			
			if ( function_exists( 'bentostudiomail_render_module_statistik' ) ) {
			 	bentostudiomail_render_module_statistik();
			}
		}

		$out = '</div>';

		self::render_detail_modal();

		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Render the SMTP Settings submenu page.
	 *
	 * @return void
	 */
	public static function render_smtp_page() {
		$module = BentostudioMail_Module_Loader::get_module( 'mail-settings' );

		$out = '<div class="wrap bentostudiomail-wrap wp-material-dashboard">';
		$out .= '<h1>' . esc_html__( 'SMTP Settings', 'bentostudio-mail' ) . '</h1>';

		echo wp_kses_post( $out );
		
		settings_errors();
		
		
		if ( $module && ! empty( $module['view'] ) && file_exists( $module['view'] ) ) {
			
			include $module['view'];
			if ( function_exists( 'bentostudiomail_render_module_mailsettings' ) ) {
				bentostudiomail_render_module_mailsettings();
			}
			
		}

		$out = '</div>';

		self::render_detail_modal();

		echo wp_kses_post( $out ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Render the Plugin Settings submenu page with internal tab navigation.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		$module = BentostudioMail_Module_Loader::get_module( 'plugin-settings' );

		$tabs = [
			'statistik-settings'  => __( 'Statistics settings', 'bentostudio-mail' ),
			'roles'               => __( 'Role assignment', 'bentostudio-mail' ),
		];

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reines Auslesen des Tabs für die UI-Anzeige, keine datenverändernde Aktion.
		$raw_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		$active_tab = array_key_exists( $raw_tab, $tabs ) ? $raw_tab : array_key_first( $tabs );

		$out = '<div class="wrap bentostudiomail-wrap wp-material-dashboard">';
		$out .= '<h1>' . esc_html__( 'Plugin Setup', 'bentostudio-mail' ) . '</h1>';

		echo wp_kses_post( $out );
		
		settings_errors();
	
		$out = '<nav class="nav-tab-wrapper bentostudiomail-nav-tab-wrapper" aria-label="Module navigation">';
		foreach ( $tabs as $slug => $label ) {
			$class   = ( $slug === $active_tab ) ? 'nav-tab-active' : '';
			$tab_url = add_query_arg( 'tab', $slug, menu_page_url( 'bentostudio-mail-settings', false ) );

			$out .= '<a href="' . esc_url( $tab_url ) . '" class="nav-tab ' . esc_attr( $class ) . '">';
			$out .= esc_html( $label );
			$out .= '</a>';
		}
		$out .= '</nav>';

		$out .= '<div class="bentostudiomail-module-panel" id="bentostudiomail-module-plugin-settings">';

		echo wp_kses_post( $out );

		if ( $module && ! empty( $module['view'] ) && file_exists( $module['view'] ) ) {
			
			include $module['view'];
			
			if ( function_exists( 'bentostudiomail_render_module_pluginsettings' ) ) {
				bentostudiomail_render_module_pluginsettings();
			}

		}

		$out = '</div>';
		$out .= '</div>';

		self::render_detail_modal();

		echo wp_kses_post( $out ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
