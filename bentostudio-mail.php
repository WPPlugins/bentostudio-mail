<?php

/**
 * Plugin Name:       Bentostudio Mail
 * Plugin URI:        https://www.bentostudio.de/plugins/bentostudio-mail/
 * Description:       A modular WordPress mail management plugin with SMTP diagnostics, mail logging, and statistics.
 * Version:           2.0.6
 * Tested up to: 	  7.1
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Author:            Bentostudio
 * Author URI:        https://www.bentostudio.de/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bentostudio-mail
 * Domain Path:       /languages
 *
 * @package BentostudioMail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// -------------------------------------------------------------------------
// Plugin Constants
// -------------------------------------------------------------------------

define( 'BENTOSTUDIOMAIL_VERSION',     '2.0.6' );
define( 'BENTOSTUDIOMAIL_PLUGIN_FILE', __FILE__ );
define( 'BENTOSTUDIOMAIL_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'BENTOSTUDIOMAIL_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'BENTOSTUDIOMAIL_PLUGIN_SLUG', 'bentostudio-mail' );


// -------------------------------------------------------------------------
// Core Bootstrap – Load Infrastructure Classes
// -------------------------------------------------------------------------

require_once BENTOSTUDIOMAIL_PLUGIN_DIR . 'inc/class-module-loader.php';
require_once BENTOSTUDIOMAIL_PLUGIN_DIR . 'inc/class-admin-menu.php';
require_once BENTOSTUDIOMAIL_PLUGIN_DIR . 'inc/class-access-manager.php';
require_once BENTOSTUDIOMAIL_PLUGIN_DIR . 'inc/class-mail-log-db.php';

// -------------------------------------------------------------------------
// Activation Hook – create DB table on first install / plugin re-activation
// -------------------------------------------------------------------------

register_activation_hook(
	BENTOSTUDIOMAIL_PLUGIN_FILE,
	static function (): void {
		BentostudioMail_Log_DB::create_table();
	}
);

// -------------------------------------------------------------------------
// Deactivation Hook – clean up scheduled cron jobs
// -------------------------------------------------------------------------

register_deactivation_hook(
	BENTOSTUDIOMAIL_PLUGIN_FILE,
	static function (): void {
		wp_clear_scheduled_hook( 'bentostudiomail_statistik_daily_cleanup' );
	}
);


// ------------------------------------------------------------------------
// Initialise
// -------------------------------------------------------------------------

BentostudioMail_Module_Loader::init();
BentostudioMail_Admin_Menu::init();
BentostudioMail_Access_Manager::init();
