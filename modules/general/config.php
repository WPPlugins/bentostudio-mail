<?php
/**
 * Module Config: General (Dashboard Overview)
 *
 * Self-registers with the core module loader.
 * Loaded automatically by BentostudioMail_Module_Loader::discover_modules().
 *
 * @package BentostudioMail\Modules\General
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

BentostudioMail_Module_Loader::register_module(
	'general',
	[
		'title'    => 'Overview',
		'priority' => 10,
		'view'     => __DIR__ . '/view.php',
		'dir'      => __DIR__,
	]
);
