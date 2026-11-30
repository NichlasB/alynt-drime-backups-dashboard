<?php
/**
 * Dormant private named-boundary adapter; no bootstrap or native entry point.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

// Definitions only; neither helper loads or instantiates core.
require_once __DIR__ . '/source-policy-ppa-boundary-source.php';
require_once __DIR__ . '/source-policy-ppa-boundary-fields.php';

/** API-only evidence; never a physical admission or old DATA receipt. */
final class ADBP_Fixed_Boundary_Projection {
	use ADBP_Boundary_Source;
	use ADBP_Boundary_Fields;

	/**
	 * Scalar origin DATA only.
	 *
	 * @var array
	 */
	private $origin;
	/**
	 * Two single-use named points; -1 is poisoned.
	 *
	 * @var int
	 */
	private $point = 0;
	/**
	 * Last virtual timestamp, not a physical clock.
	 *
	 * @var int
	 */
	private $last;
	/**
	 * Fixed admitted source identity, never an exported handle.
	 *
	 * @var array|null
	 */
	private $sources;

	/**
	 * No supplied getter, object, path, selector, provider or grant.
	 *
	 * @param array $origin Closed scalar API-test origin.
	 * @throws RuntimeException Invalid origin.
	 */
	public function __construct( array $origin ) {
		if ( array( 'model', 'run', 'head', 'expected_head', 'image', 'role', 'exchange', 'start', 'deadline' ) !== array_keys( $origin )
			|| 'ppa-boundary-api-origin-v1' !== $origin['model']
			|| ! is_string( $origin['run'] ) || 1 !== preg_match( '/\A[a-z0-9-]{1,64}\z/D', $origin['run'] )
			|| ! is_string( $origin['head'] ) || 1 !== preg_match( '/\A[a-f0-9]{40}\z/D', $origin['head'] ) || $origin['head'] !== $origin['expected_head']
			|| ! is_string( $origin['image'] ) || 1 !== preg_match( '/\A[a-f0-9]{64}\z/D', $origin['image'] )
			|| ! in_array( $origin['role'], array( 'installer', 'initializer', 'server' ), true )
			|| ! is_int( $origin['exchange'] ) || ( 'server' === $origin['role'] ? ( $origin['exchange'] < 1 || $origin['exchange'] > 25 ) : 0 !== $origin['exchange'] )
			|| ! is_int( $origin['start'] ) || ! is_int( $origin['deadline'] ) || $origin['start'] < 0 || $origin['deadline'] <= $origin['start'] || $origin['deadline'] - $origin['start'] > 60000 || $origin['deadline'] > 570000 ) {
			throw new RuntimeException( 'boundary-origin' );
		}
		foreach ( $origin as $key => $unused ) {
			if ( ! $this->plain_entry( $origin, $key ) ) {
				throw new RuntimeException( 'boundary-origin-alias' );
			}
		}
		$this->origin = $origin;
		$this->last   = $origin['start'];
	}

	/**
	 * Snapshots are virtual/API evidence only, not continuous lifetime proof.
	 *
	 * @param string $phase Exact named boundary.
	 * @param int    $at Virtual elapsed job milliseconds.
	 * @return array Scalar projection or a fixed privacy-safe refusal.
	 * @throws RuntimeException Internally caught and poisoned; never exported.
	 */
	public function snapshot( $phase, $at ) {
		try {
			if ( $this->point < 0 || $this->point > 1 || ! is_int( $at ) || $at < $this->last || $at >= $this->origin['deadline'] || ( 0 === $this->point ? $this->first_point() : 'after-stock-shutdown' ) !== $phase ) {
				throw new RuntimeException( 'boundary-point' );
			}
			// Definitions only: actual WordPress/application admission is separately gated.
			if ( defined( 'ABSPATH' ) || class_exists( 'wpdb', false ) ) {
				throw new RuntimeException( 'boundary-api-only' );
			}
			$sources = $this->admit_sources();
			if ( null !== $this->sources && $this->sources !== $sources ) {
				throw new RuntimeException( 'boundary-source-drift' );
			}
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
			$this->sources = $sources;
			$this->last    = $at;
			++$this->point;
			return array(
				'model'                          => 'ppa-private-boundary-api-v1',
				'evidence_kind'                  => 'isolated-api',
				'origin'                         => $this->origin,
				'phase'                          => $phase,
				'at'                             => $at,
				'source_identity'                => hash( 'sha256', "ppa-fixed-boundary-source-api-v1\0" . implode( "\0", $sources ) ),
				'cache'                          => $cache_fields,
				'hooks'                          => $hooks,
				'physical_boundary_verified'     => false,
				'registration_lifetime_verified' => false,
				'effective_charset_observed'     => false,
				'consumer_closure_verified'      => false,
				'dependency_closure_verified'    => false,
				'native_execution_enabled'       => false,
				'production_eligible'            => false,
			);
		} catch ( Throwable $error ) {
			$this->point = -1;
			return array(
				'model'         => 'ppa-private-boundary-api-v1',
				'evidence_kind' => 'isolated-api',
				'unavailable'   => true,
			);
		}
	}

	/**
	 * Exact first point for the fixed role.
	 *
	 * @return string
	 */
	private function first_point() {
		return 'installer' === $this->origin['role'] ? 'after-install-seeding' : 'after-bootstrap-before-owner';
	}
}
