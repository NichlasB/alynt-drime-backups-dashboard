<?php
/**
 * Bounded hook metadata for conditional source-policy saves.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-source-policy-error.php';

/** Observes callback identities without invoking them. */
final class Alynt_Drime_Backups_Dashboard_Source_Policy_Hook_Fingerprint {
	/**
	 * Inspects bounded hook metadata without invoking callbacks or autoloaders.
	 *
	 * @return string|WP_Error Consistency DATA only; matching it is NOT qualification.
	 */
	public static function fingerprint() {
		global $wp_filter;
		$hooks = self::hook_names();
		if ( isset( $wp_filter ) && ! is_array( $wp_filter ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_unavailable' );
		}
		$frames = '';
		foreach ( $hooks as $hook ) {
			$frames .= strlen( $hook ) . ':' . $hook;
			if ( ! isset( $wp_filter[ $hook ] ) ) {
				continue;
			}
			$registry = $wp_filter[ $hook ];
			if ( ! is_object( $registry ) || 'WP_Hook' !== get_class( $registry ) || ! is_array( $registry->callbacks ) || count( $registry->callbacks ) > 32 ) {
				return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_unavailable' );
			}
			$count = 0;
			foreach ( $registry->callbacks as $priority => $entries ) {
				if ( ! is_int( $priority ) || ! is_array( $entries ) ) {
					return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_unavailable' );
				}
				foreach ( $entries as $entry ) {
					if ( ++$count > 64 || ! is_array( $entry ) || ! isset( $entry['function'], $entry['accepted_args'] ) || ! is_int( $entry['accepted_args'] ) || $entry['accepted_args'] < 0 || $entry['accepted_args'] > 4 ) {
						return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_unavailable' );
					}
					$identity = self::callback_identity( $entry['function'] );
					if ( null === $identity ) {
						return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_unavailable' );
					}
					$part    = $priority . ':' . $entry['accepted_args'] . ':' . $identity;
					$frames .= strlen( $part ) . ':' . $part;
				}
			}
		}
		return hash( 'sha256', $frames );
	}

	/** Relevant hook-name DATA, not callback qualification.
	 *
	 * @return array
	 */
	public static function hook_names() {
		$name = Alynt_Drime_Backups_Dashboard_Source_Policy::OPTION_SOURCE_POLICIES;
		return array( 'sanitize_key', 'pre_option', "pre_option_$name", "option_$name", "default_option_$name", "sanitize_option_$name", "pre_update_option_$name", 'pre_update_option', 'update_option', "update_option_$name", 'updated_option', 'add_option', "add_option_$name", 'added_option', 'alloptions', 'pre_cache_alloptions', 'pre_wp_load_alloptions', 'wp_autoload_values_to_autoload', 'all', 'incompatible_sql_modes', 'query' );
	}

	/**
	 * Identifies a callable's metadata; never calls is_callable/autoload/__toString.
	 *
	 * @param mixed $callback Metadata slot.
	 * @return string|null
	 */
	private static function callback_identity( $callback ) {
		if ( is_string( $callback ) && strlen( $callback ) <= 191 ) {
			return 'function:' . $callback;
		}
		if ( is_object( $callback ) ) {
			return 'object:' . get_class( $callback ) . ':' . spl_object_hash( $callback );
		}
		if ( is_array( $callback ) && array( 0, 1 ) === array_keys( $callback ) && is_string( $callback[1] ) && strlen( $callback[1] ) <= 191 ) {
			$target = is_object( $callback[0] ) ? get_class( $callback[0] ) . ':' . spl_object_hash( $callback[0] ) : ( is_string( $callback[0] ) ? $callback[0] : null );
			return null === $target || strlen( $target ) > 256 ? null : 'method:' . $target . ':' . $callback[1];
		}
		return null;
	}
}
