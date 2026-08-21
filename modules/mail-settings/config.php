<?php
/**
 * Module Config: Mail Settings (SMTP Connection Management)
 *
 * Self-registers with the core module loader.
 * Loaded automatically by BentostudioMail_Module_Loader::discover_modules().
 *
 * @package BentostudioMail\Modules\MailSettings
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

BentostudioMail_Module_Loader::register_module(
	'mail-settings',
	[
		'title'    => 'Mail Settings',
		'priority' => 30,
		'view'     => __DIR__ . '/view.php',
		'dir'      => __DIR__,
	]
);
