<?php
/**
 * Module Config: Statistik (Mail History & Analytics)
 *
 * Self-registers with the core module loader.
 * Loaded automatically by BentostudioMail_Module_Loader::discover_modules().
 *
 * @package BentostudioMail\Modules\Statistik
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

BentostudioMail_Module_Loader::register_module(
	'statistik',
	[
		'title'    => 'Statistics',
		'priority' => 20,
		'view'     => __DIR__ . '/view.php',
		'dir'      => __DIR__,
	]
);
