<?php
/**
 * Selected private fields only, never an exported aggregate or payload walk.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

/** Fixed cache and hook projections for the dormant adapter. */
trait ADBP_Boundary_Fields {

	/**
	 * Shared private mechanism; each owner must independently admit its sources.
	 *
	 * @param array $sources Admitted defining files, not a caller-owned accessor.
	 * @return array
	 * @throws RuntimeException Invalid metadata or observation drift.
	 */
	private function capture_fields( array $sources ) {
		$cache = $GLOBALS['wp_object_cache'] ?? null;
		if ( ! $this->cache_class( $cache, $sources ) ) {
			throw new RuntimeException( 'boundary-cache-class' );
		}
		$hits   = $cache->cache_hits;
		$misses = $cache->cache_misses;
		if ( ! is_int( $hits ) || ! is_int( $misses ) || $hits < 0 || $misses < 0 ) {
			throw new RuntimeException( 'boundary-counters' );
		}
		$hooks = $this->hook_fields( $sources );
		// The sole approved selector/invocation; backing aggregate stays in this call.
		$cache_fields = $this->cache_fields( $cache->__get( 'cache' ) );
		if ( ( $GLOBALS['wp_object_cache'] ?? null ) !== $cache || $cache->cache_hits !== $hits || $cache->cache_misses !== $misses ) {
			throw new RuntimeException( 'boundary-observation-drift' );
		}
		return array(
			'cache' => $cache_fields,
			'hooks' => $hooks,
		);
	}

	/**
	 * Reject selected aliases before indexing; absent is distinct from null.
	 *
	 * @param array  $map Selected container.
	 * @param string $key Fixed selector.
	 * @return bool
	 */
	private function plain_entry( array $map, $key ) {
		return null === ReflectionReference::fromArrayElement( $map, $key );
	}

	/**
	 * Read no unrelated key or protected value, including on refusal.
	 *
	 * @param mixed $backing Literal getter result, discarded by the immediate reader.
	 * @return array
	 * @throws RuntimeException Malformed or protected cache state.
	 */
	private function cache_fields( $backing ) {
		if ( ! is_array( $backing ) || ( array_key_exists( 'options', $backing ) && ( ! $this->plain_entry( $backing, 'options' ) || ! is_array( $backing['options'] ) ) ) ) {
			throw new RuntimeException( 'boundary-cache-shape' );
		}
		$options = $backing['options'] ?? array();
		foreach ( array( 'alloptions', 'notoptions' ) as $key ) {
			if ( array_key_exists( $key, $options ) && ( ! $this->plain_entry( $options, $key ) || ! is_array( $options[ $key ] ) ) ) {
				throw new RuntimeException( 'boundary-selected-shape' );
			}
		}
		$all = $options['alloptions'] ?? array();
		$not = $options['notoptions'] ?? array();
		foreach ( array( $options, $all, $not ) as $selected ) {
			foreach ( array( 'alynt_drime_backups_dashboard_source_policies', 'owned_non_target' ) as $key ) {
				if ( array_key_exists( $key, $selected ) ) {
					throw new RuntimeException( 'boundary-protected-membership' );
				}
			}
		}
		if ( array_key_exists( 'blog_charset', $not ) ) {
			throw new RuntimeException( 'boundary-notoptions-membership' );
		}
		$projection = array();
		foreach ( array(
			'alloptions' => $all,
			'options'    => $options,
		) as $name => $selected ) {
			$present = array_key_exists( 'blog_charset', $selected );
			if ( $present && ( ! $this->plain_entry( $selected, 'blog_charset' ) || 'UTF-8' !== $selected['blog_charset'] ) ) {
				throw new RuntimeException( 'boundary-charset' );
			}
			$projection[ $name ] = $present ? 'UTF-8' : null;
		}
		return $projection + array(
			'notoptions'      => false,
			'protected_cache' => false,
		);
	}

	/**
	 * Inspect only nine code-owned hook slots, never execute a callback.
	 *
	 * @param array $sources Admitted defining files.
	 * @return array
	 * @throws RuntimeException Unbound or malformed hook registry.
	 */
	private function hook_fields( array $sources ) {
		if ( ! isset( $GLOBALS['wp_filter'] ) || ! is_array( $GLOBALS['wp_filter'] ) || ! class_exists( 'WP_Hook', false ) ) {
			throw new RuntimeException( 'boundary-hook-registry' );
		}
		$class = new ReflectionClass( 'WP_Hook' );
		if ( ! $class->isFinal() || str_replace( '\\', '/', $class->getFileName() ) !== $sources['class-wp-hook.php'] || ! $this->public_property( $class, 'callbacks' ) ) {
			throw new RuntimeException( 'boundary-hook-class' );
		}
		$rows = array();
		foreach ( array( 'option_blog_charset', 'pre_option_blog_charset', 'pre_option', 'default_option_blog_charset', 'pre_wp_load_alloptions', 'pre_cache_alloptions', 'alloptions', 'all', 'wp_autoload_values_to_autoload' ) as $name ) {
			$present = array_key_exists( $name, $GLOBALS['wp_filter'] );
			$entries = array();
			if ( $present ) {
				$hook = $GLOBALS['wp_filter'][ $name ];
				if ( ! $this->plain_entry( $GLOBALS['wp_filter'], $name ) || ! is_object( $hook ) || 'WP_Hook' !== get_class( $hook ) || ! $class->getProperty( 'callbacks' )->isInitialized( $hook ) || ! is_array( $hook->callbacks ) ) {
					throw new RuntimeException( 'boundary-hook-slot' );
				}
				$entries = $hook->callbacks;
			}
			if ( 'option_blog_charset' === $name ) {
				$this->stock_callbacks( $entries, $sources );
			} elseif ( 0 !== count( $entries ) ) {
				throw new RuntimeException( 'boundary-hook-not-empty' );
			}
			$callbacks = array();
			if ( 'option_blog_charset' === $name ) {
				$pins = $this->source_rows();
				foreach ( array(
					'_wp_specialchars'   => 'formatting.php',
					'_canonical_charset' => 'functions.php',
				) as $callback => $file ) {
					$callbacks[] = array(
						'name'          => $callback,
						'priority'      => 10,
						'accepted_args' => 1,
						'source'        => 'core/wp-includes/' . $file,
						'digest'        => $pins[ $file ][1],
					);
				}
			}
			$rows[] = array(
				'name'      => $name,
				'callbacks' => $callbacks,
			);
		}
		return $rows;
	}

	/**
	 * Bound shape before traversing the two exact stock registrations.
	 *
	 * @param array $entries Selected hook map.
	 * @param array $sources Admitted defining files.
	 * @throws RuntimeException Unbound callback.
	 */
	private function stock_callbacks( array $entries, array $sources ) {
		if ( 1 !== count( $entries ) || ! array_key_exists( 10, $entries ) || ! $this->plain_entry( $entries, 10 ) || ! is_array( $entries[10] ) || 2 !== count( $entries[10] ) || array( '_wp_specialchars', '_canonical_charset' ) !== array_keys( $entries[10] ) ) {
			throw new RuntimeException( 'boundary-hook-priority' );
		}
		foreach ( array(
			'_wp_specialchars'   => 'formatting.php',
			'_canonical_charset' => 'functions.php',
		) as $name => $file ) {
			$entry = $entries[10][ $name ];
			if ( ! $this->plain_entry( $entries[10], $name ) || ! is_array( $entry ) || 2 !== count( $entry ) || array( 'function', 'accepted_args' ) !== array_keys( $entry ) || ! $this->plain_entry( $entry, 'function' ) || ! $this->plain_entry( $entry, 'accepted_args' ) || $name !== $entry['function'] || 1 !== $entry['accepted_args'] || ! function_exists( $name ) || str_replace( '\\', '/', ( new ReflectionFunction( $name ) )->getFileName() ) !== $sources[ $file ] ) {
				throw new RuntimeException( 'boundary-hook-callback' );
			}
		}
	}
}
