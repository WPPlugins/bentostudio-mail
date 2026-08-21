<?php
/**
 * Access Manager
 *
 * Grants the custom capability 'bentostudiomail_access_smtp' to users whose role
 * is listed in the 'bentostudiomail_allowed_roles_smtp' option. No DB writes –
 * the capability is injected at runtime via the 'user_has_cap' filter.
 *
 * @package BentostudioMail
 * @since   1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class BentostudioMail_Access_Manager
 *
 * Runtime capability provider for role-based SMTP access.
 */
final class BentostudioMail_Access_Manager {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'user_has_cap', [ __CLASS__, 'grant_smtp_cap' ], 10, 4 );
	}

	/**
	 * Return the roles that are allowed to access SMTP settings.
	 *
	 * @return string[]
	 */
	public static function get_allowed_roles(): array {
		$roles = get_option( 'bentostudiomail_allowed_roles_smtp', [ 'administrator' ] );

		return is_array( $roles ) ? $roles : [ 'administrator' ];
	}

	/**
	 * Grant custom capabilities if the user holds a whitelisted role.
	 *
	 * @param bool[]   $allcaps All capabilities of the user.
	 * @param string[] $caps    Required primitive capabilities for the requested check.
	 * @param array    $args    Arguments passed to has_cap (0 = requested cap, 1 = user ID).
	 * @param WP_User  $user    The user object.
	 * @return bool[]
	 */
	public static function grant_smtp_cap( array $allcaps, array $caps, array $args, \WP_User $user ): array {
		$bentostudiomail_caps = [
			'bentostudiomail_access_dashboard',
			'bentostudiomail_access_statistik',
			'bentostudiomail_access_smtp',
			'bentostudiomail_access_settings',
		];

		$requested_caps = array_intersect( $bentostudiomail_caps, $caps );
		if ( empty( $requested_caps ) ) {
			return $allcaps;
		}

		// Administrators always have full access.
		if ( in_array( 'administrator', $user->roles, true ) ) {
			foreach ( $requested_caps as $cap ) {
				$allcaps[ $cap ] = true;
			}
			return $allcaps;
		}

		foreach ( $requested_caps as $cap ) {
			$allowed_roles = [];
			if ( 'bentostudiomail_access_dashboard' === $cap ) {
				$allowed_roles = get_option( 'bentostudiomail_allowed_roles_dashboard', [] );
			} elseif ( 'bentostudiomail_access_statistik' === $cap ) {
				$allowed_roles = get_option( 'bentostudiomail_allowed_roles_statistik', [] );
			} elseif ( 'bentostudiomail_access_smtp' === $cap ) {
				$allowed_roles = get_option( 'bentostudiomail_allowed_roles_smtp', [] );
			} elseif ( 'bentostudiomail_access_settings' === $cap ) {
				$allowed_roles = get_option( 'bentostudiomail_allowed_roles_settings', [] );
			}

			if ( ! is_array( $allowed_roles ) ) {
				$allowed_roles = [];
			}

			foreach ( $user->roles as $role ) {
				if ( in_array( $role, $allowed_roles, true ) ) {
					$allcaps[ $cap ] = true;
					break;
				}
			}
		}

		return $allcaps;
	}

	/** @codeCoverageIgnore */
	private function __construct() {}

	/** @codeCoverageIgnore */
	private function __clone() {}
}
