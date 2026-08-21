<?php
/**
 * Module Loader
 *
 * Discovers, registers, and initialises all self-contained plugin modules.
 * Each module opts in by calling BentostudioMail_Module_Loader::register_module()
 * from its own config.php file.
 *
 * Lifecycle
 * ─────────
 *   1. BentostudioMail_Module_Loader::init()            – hooked on `plugins_loaded`
 *   2. ::discover_modules()                              – requires every modules/{slug}/config.php
 *   3. Each config.php fires ::register_module()         – populates self::$modules[]
 *   4. ::sort_modules()                                  – orders by priority (ASC)
 *   5. ::load_module_functions()                         – requires every modules/{slug}/functions.php
 *
 * @package BentostudioMail
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BentostudioMail_Module_Loader
 *
 * Singleton-style static registry for all plugin modules.
 */
final class BentostudioMail_Module_Loader {

	// -------------------------------------------------------------------------
	// Registry
	// -------------------------------------------------------------------------

	/**
	 * Registered modules.
	 *
	 * Shape: [
	 *   'slug' => [
	 *     'slug'      => string,
	 *     'title'     => string,
	 *     'priority'  => int,
	 *     'view'      => string  (absolute path to view.php),
	 *     'dir'       => string  (absolute path to module directory),
	 *   ],
	 *   ...
	 * ]
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $modules = [];

	/**
	 * Whether the registry has been locked (post-loading phase).
	 *
	 * @var bool
	 */
	private static bool $locked = false;

	// -------------------------------------------------------------------------
	// Boot
	// -------------------------------------------------------------------------

	/**
	 * Attach the loader to the WordPress lifecycle.
	 *
	 * Called once from the main plugin file. Hooks module discovery onto
	 * `plugins_loaded` so modules may safely use WordPress functions.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'plugins_loaded', [ __CLASS__, 'boot' ], 5 );
	}

	/**
	 * Execute the full module boot sequence.
	 *
	 * Priority 5 on `plugins_loaded` ensures modules are available before
	 * the admin-menu class needs them (which hooks on priority 10).
	 *
	 * @internal Called by WordPress action hook.
	 * @return void
	 */
	public static function boot(): void {
		self::discover_modules();
		self::sort_modules();
		self::lock();
		self::load_module_functions();
	}

	// -------------------------------------------------------------------------
	// Discovery
	// -------------------------------------------------------------------------

	/**
	 * Scan the /modules/ directory and require each module's config.php.
	 *
	 * Config files are responsible for calling ::register_module(). Any module
	 * directory that does not contain a config.php is silently skipped.
	 *
	 * @return void
	 */
	private static function discover_modules(): void {
		$modules_dir = BENTOSTUDIOMAIL_PLUGIN_DIR . 'modules/';

		if ( ! is_dir( $modules_dir ) ) {
			return;
		}

		$entries = scandir( $modules_dir );

		if ( false === $entries ) {
			return;
		}

		foreach ( $entries as $entry ) {
			// Skip dot-entries and files.
			if ( in_array( $entry, [ '.', '..' ], true ) || ! is_dir( $modules_dir . $entry ) ) {
				continue;
			}

			$config_file = $modules_dir . $entry . '/config.php';

			if ( file_exists( $config_file ) ) {
				require_once $config_file;
			}
		}
	}

	// -------------------------------------------------------------------------
	// Registration API
	// -------------------------------------------------------------------------

	/**
	 * Register a module with the loader.
	 *
	 * Called from each module's config.php. Silently ignored if the registry
	 * has already been locked (prevents late registrations during the functions
	 * loading phase).
	 *
	 * @param string               $slug Unique module identifier (e.g. 'general').
	 * @param array<string, mixed> $args {
	 *     Module arguments.
	 *
	 *     @type string $title     Human-readable module title.       Required.
	 *     @type int    $priority  Load order (lower = earlier).      Default 10.
	 *     @type string $view      Absolute path to the view file.    Required.
	 *     @type string $dir       Absolute path to the module dir.   Required.
	 * }
	 * @return bool True on success, false if slug is already registered or registry is locked.
	 */
	public static function register_module( string $slug, array $args ): bool {
		if ( self::$locked ) {
			_doing_it_wrong(
				__METHOD__,
				esc_html(
					sprintf(
						/* translators: %s: module slug */
						__( 'Module "%s" attempted to register after the loader was locked. Call register_module() inside a config.php only.', 'bentostudio-mail' ),
						$slug
					)
				),
				'1.0.0'
			);
			return false;
		}

		$slug = sanitize_key( $slug );

		if ( empty( $slug ) ) {
			return false;
		}

		if ( isset( self::$modules[ $slug ] ) ) {
			return false;
		}

		$defaults = [
			'title'    => $slug,
			'priority' => 10,
			'view'     => '',
			'dir'      => '',
		];

		$args = wp_parse_args( $args, $defaults );

		// Validate required paths.
		if ( empty( $args['view'] ) || ! file_exists( $args['view'] ) ) {
			_doing_it_wrong(
				'bentostudiomail_register_module', 
				sprintf(
					/* translators: %s: module slug */
					esc_html__( 'Module "%s" registered without a valid view path.', 'bentostudio-mail' ),
					esc_html( $slug )
				),
				null
			);
		}

		self::$modules[ $slug ] = [
			'slug'     => $slug,
			'title'    => sanitize_text_field( $args['title'] ),
			'priority' => (int) $args['priority'],
			'view'     => $args['view'],
			'dir'      => $args['dir'],
		];

		return true;
	}

	// -------------------------------------------------------------------------
	// Getters
	// -------------------------------------------------------------------------

	/**
	 * Return a copy of the registered-modules registry.
	 *
	 * Modules are returned in priority order (ascending) after boot.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_modules(): array {
		return self::$modules;
	}

	/**
	 * Return a single module's data by slug, or null if not found.
	 *
	 * @param string $slug Module slug.
	 * @return array<string, mixed>|null
	 */
	public static function get_module( string $slug ): ?array {
		return self::$modules[ sanitize_key( $slug ) ] ?? null;
	}

	/**
	 * Return true if the given module slug is registered.
	 *
	 * @param string $slug Module slug.
	 * @return bool
	 */
	public static function module_exists( string $slug ): bool {
		return isset( self::$modules[ sanitize_key( $slug ) ] );
	}

	// -------------------------------------------------------------------------
	// Internals
	// -------------------------------------------------------------------------

	/**
	 * Sort the registry in ascending priority order.
	 *
	 * @return void
	 */
	private static function sort_modules(): void {
		uasort(
			self::$modules,
			static function ( array $a, array $b ): int {
				return $a['priority'] <=> $b['priority'];
			}
		);
	}

	/**
	 * Lock the registry to prevent further registrations.
	 *
	 * @return void
	 */
	private static function lock(): void {
		self::$locked = true;
	}

	/**
	 * Require the functions.php file for every registered module.
	 *
	 * This is performed after the registry is sorted and locked so that
	 * business-logic hooks always execute in priority order.
	 *
	 * @return void
	 */
	private static function load_module_functions(): void {
		foreach ( self::$modules as $module ) {
			if ( empty( $module['dir'] ) ) {
				continue;
			}

			$functions_file = trailingslashit( $module['dir'] ) . 'functions.php';

			if ( file_exists( $functions_file ) ) {
				require_once $functions_file;
			}
		}
	}

	// -------------------------------------------------------------------------
	// Prevent instantiation
	// -------------------------------------------------------------------------

	/** @codeCoverageIgnore */
	private function __construct() {}

	/** @codeCoverageIgnore */
	private function __clone() {}
}
