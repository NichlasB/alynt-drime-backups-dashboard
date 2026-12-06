<?php
/**
 * Application conditional save on the existing dashboard-owned policy option.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-source-policy-hook-fingerprint.php';
require_once __DIR__ . '/class-source-policy-stored-map.php';
require_once __DIR__ . '/traits/trait-source-policy-application-session.php';

/**
 * Result-only application owner. The guarded entry checks HTTP intent and record
 * identity before construction. No connection or persisted data is returned.
 */
final class Alynt_Drime_Backups_Dashboard_Source_Policy_Application_Writer {
	use Alynt_Drime_Backups_Dashboard_Source_Policy_Application_Session;

	/** Reject reentry from hooks and cache collaborators.
	 *
	 * @var bool
	 */
	private static $busy = false;

	/**
	 * Reads one same-observation form view.
	 *
	 * @param int    $site Site identity.
	 * @param string $source Admitted source.
	 * @return array|WP_Error
	 */
	public function view_source_mode( $site, $source ) {
		return $this->run( $site, $source, null, null );
	}

	/**
	 * Saves against an exact observation.
	 *
	 * @param string $revision Observed consistency revision.
	 * @param int    $site Site identity.
	 * @param string $source Admitted source.
	 * @param string $mode Desired mode.
	 * @return string|WP_Error
	 */
	public function save_source_mode_if_current( $revision, $site, $source, $mode ) {
		return $this->run( $site, $source, $mode, $revision );
	}

	/**
	 * Runs one bounded view, conditional save, or trusted PHP setter operation.
	 *
	 * @param int         $site Site identity.
	 * @param string      $source Admitted source.
	 * @param string|null $mode Null for view.
	 * @param string|null $revision Null for the PHP setter's fresh observation.
	 * @return array|string|WP_Error
	 */
	private function run( $site, $source, $mode, $revision ) {
		$result = self::refuse();
		if ( self::$busy || ! current_user_can( 'manage_options' ) ) {
			return $result;
		}
		self::$busy = true;
		$submitted  = false;
		try {
			$hooks = $this->context();
			if ( null === $hooks ) {
				return $result;
			}
			$this->open_session();
			$before = $this->observe();
			$result = $before instanceof WP_Error ? $before : $this->deliver( $hooks, $before, $site, $source, $mode, $revision, $submitted );
		} catch ( Throwable $error ) {
			$result = self::refuse( $submitted ? 'write_uncertain' : 'unavailable' );
		} finally {
			try {
				if ( ! $this->close() ) {
					$result = self::refuse( $submitted ? 'write_uncertain' : 'unavailable' );
				}
			} catch ( Throwable $error ) {
				$result = self::refuse( $submitted ? 'write_uncertain' : 'unavailable' );
			} finally {
				self::$busy = false;
			}
		}
		return $result;
	}

	/**
	 * Applies the same planner to the form and PHP setter. Cache or callback
	 * uncertainty after a committed statement is reported as uncertainty.
	 *
	 * @param array       $hooks Initial hook/cache identity.
	 * @param array       $before Decoded authoritative row.
	 * @param int         $site Site identity.
	 * @param string      $source Admitted source.
	 * @param string|null $mode Desired mode or null for view.
	 * @param string|null $revision Expected revision.
	 * @param bool        $submitted Whether mutation has started.
	 * @return array|string|WP_Error
	 */
	private function deliver( array $hooks, array $before, $site, $source, $mode, $revision, &$submitted ) {
		if ( $hooks !== $this->context() || ! $this->context_valid() ) {
			return self::refuse();
		}
		if ( null === $mode ) {
			$policy = new Alynt_Drime_Backups_Dashboard_Source_Policy( $before['map'] );
			return array(
				'mode'     => $policy->source_mode( array( 'id' => $site ), $source ),
				'revision' => $before['model']->revision(),
			);
		}
		$plan = $before['model']->plan( $revision ?? $before['model']->revision(), $site, $source, $mode );
		if ( $plan instanceof WP_Error ) {
			return $plan;
		}
		if ( 'noop' === $plan['operation'] ) {
			return 'unchanged';
		}
		$name   = Alynt_Drime_Backups_Dashboard_Source_Policy::OPTION_SOURCE_POLICIES;
		$insert = 'insert' === $plan['operation'];
		$value  = sanitize_option( $name, $plan['policies'] );
		if ( ! $insert ) {
			$value = apply_filters( "pre_update_option_$name", $value, $before['map'], $name );
			$value = apply_filters( 'pre_update_option', $value, $name, $before['map'] );
		}
		if ( $value !== $plan['policies'] || $hooks !== $this->context() ) {
			return self::refuse();
		}
		if ( $insert ) {
			do_action( 'add_option', $name, $value );
		} else {
			do_action( 'update_option', $name, $before['map'], $value );
		}
		if ( $hooks !== $this->context() || ! $this->context_valid() ) {
			return self::refuse();
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Existing option format; planner admits only primitive policy DATA.
		$bytes = serialize( $value );
		if ( strlen( $bytes ) > 16384 ) {
			return self::refuse( 'invalid' );
		}
		$submitted = true;
		$count     = $this->mutate( $before['row'], $bytes );
		if ( 'duplicate' === $count || ( ! $insert && 0 === $count ) ) {
			return self::refuse( 'conflict' );
		}
		if ( 'lock-failed' === $count ) {
			return self::refuse( 'storage_error' );
		}
		if ( 1 !== $count || $hooks !== $this->context() || ! $this->context_valid() || ! $this->invalidate( $name ) ) {
			return self::refuse( 'write_uncertain' );
		}
		if ( $insert ) {
			do_action( "add_option_$name", $name, $value );
			do_action( 'added_option', $name, $value );
		} else {
			do_action( "update_option_$name", $before['map'], $value, $name );
			do_action( 'updated_option', $name, $before['map'], $value );
		}
		return $hooks === $this->context() && $this->context_valid() ? 'saved' : self::refuse( 'write_uncertain' );
	}

	/**
	 * A filtered read cannot supply authoritative form state; a foreign or
	 * external cache requires its own coherent invalidation evidence.
	 *
	 * @return array|null Hook topology and stock cache object, not a handle.
	 */
	private function context() {
		$cache = $GLOBALS['wp_object_cache'] ?? null;
		$name  = Alynt_Drime_Backups_Dashboard_Source_Policy::OPTION_SOURCE_POLICIES;
		if ( ! is_object( $cache ) || 'WP_Object_Cache' !== get_class( $cache ) || wp_using_ext_object_cache() ) {
			return null;
		}
		foreach ( array( 'all', 'sanitize_key', 'pre_option', "pre_option_$name", "option_$name", "default_option_$name", 'alloptions', 'pre_cache_alloptions', 'pre_wp_load_alloptions', 'wp_autoload_values_to_autoload' ) as $tag ) {
			if ( has_filter( $tag ) ) {
				return null;
			}
		}
		$shape = Alynt_Drime_Backups_Dashboard_Source_Policy_Hook_Fingerprint::fingerprint();
		return is_string( $shape ) ? array( $cache, $shape ) : null;
	}

	/**
	 * Clears only relevant option cache keys and confirms stock-cache absence.
	 *
	 * @param string $name Fixed policy option name.
	 * @return bool
	 */
	private function invalidate( $name ) {
		foreach ( array( $name, 'alloptions', 'notoptions' ) as $key ) {
			wp_cache_delete( $key, 'options' );
			$found = null;
			wp_cache_get( $key, 'options', false, $found );
			if ( false !== $found ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Projects fixed support-safe outcome codes.
	 *
	 * @param string $code Fixed outcome suffix.
	 * @return WP_Error
	 */
	private static function refuse( $code = 'unavailable' ) {
		return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_' . $code );
	}
}
