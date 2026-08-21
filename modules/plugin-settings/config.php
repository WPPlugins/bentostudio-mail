<?php
/**
 * Module Config: Plugin Settings (Role Management & Plugin Configuration)
 *
 * Self-registers with the core module loader.
 * Loaded automatically by BentostudioMail_Module_Loader::discover_modules().
 *
 * @package BentostudioMail\Modules\PluginSettings
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

BentostudioMail_Module_Loader::register_module(
	'plugin-settings',
	[
		'title'      => 'Plugin-Settings',
		'priority'   => 40,
		'capability' => 'manage_options',
		'view'       => __DIR__ . '/view.php',
		'dir'        => __DIR__,
	]
);
