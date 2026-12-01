<?php
/**
 * Dormant fixed programme; no public ready/facts/provider constructor.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

// Definitions only. Fixed worker admission still precedes every core include.
require_once __DIR__ . '/source-policy-ppa-boundary-source.php';
require_once __DIR__ . '/source-policy-ppa-boundary-fields.php';
require_once __DIR__ . '/source-policy-ppa-definition-catalog.php';
require_once __DIR__ . '/source-policy-ppa-definition-context.php';

/** Distinct private owner, admitted only inside its fixed direct worker. */
final class ADBP_Genuine_Definition_Owner {
	use ADBP_Boundary_Source;
	use ADBP_Boundary_Fields;
	use ADBP_Definition_Context;

	/** No supplied authority, root, object, clock or function selector. */
	private function __construct() {
		$this->admit_context();
	}

	/** Distinct nine-file admission; old six-row source owner is unchanged. */
	private function source_rows() {
		return ADBP_Definition_Catalog::rows();
	}

	/** Only the fixed directly invoked worker can construct this owner. */
	public static function run() {
		$owner = new self();
		return $owner->programme();
	}

	/**
	 * Fixed root order, exact induced include delta, no dynamic caller paths.
	 *
	 * @throws RuntimeException Include or registry contract refused.
	 */
	private function load_definitions() {
		$before = get_included_files();
		$base   = dirname( __DIR__, 3 ) . '/core/';
		define( 'ABSPATH', $base );
		define( 'WPINC', 'wp-includes' );
		define( 'MULTISITE', false );
		foreach ( array( 'load.php', 'plugin.php', 'formatting.php', 'functions.php', 'cache.php' ) as $name ) {
			require $base . 'wp-includes/' . $name;
		}
		$delta = array_map(
			static function ( $file ) {
				return str_replace( '\\', '/', $file );
			},
			array_values( array_diff( get_included_files(), $before ) )
		);
		if ( array_values( $this->binding['sources'] ) !== $delta ) {
			throw new RuntimeException( 'definition-include-delta' );
		}
		foreach ( array( 'wp_filter', 'wp_actions', 'wp_filters', 'wp_current_filter' ) as $key ) {
			if ( ! array_key_exists( $key, $GLOBALS ) || array() !== $GLOBALS[ $key ] ) {
				throw new RuntimeException( 'definition-loaded-registry' );
			}
		}
		$this->current_binding();
	}

	/**
	 * Exactly two normal registrations, one init, three literal scalar/array sets.
	 *
	 * @throws RuntimeException Fixture programme refused.
	 */
	private function programme() {
		$this->load_definitions();
		add_filter( 'option_blog_charset', '_wp_specialchars', 10, 1 );
		add_filter( 'option_blog_charset', '_canonical_charset', 10, 1 );
		wp_cache_init();
		$empty = $this->capture( 'empty-fixture-prepared' );
		if ( true !== wp_cache_set( 'alloptions', array( 'blog_charset' => 'UTF-8' ), 'options' )
			|| true !== wp_cache_set( 'notoptions', array(), 'options' )
			|| true !== wp_cache_set( 'blog_charset', 'UTF-8', 'options' ) ) {
			throw new RuntimeException( 'definition-fixture' );
		}
		$warm = $this->capture( 'warm-fixture-prepared' );
		if ( array(
			'alloptions'      => null,
			'options'         => null,
			'notoptions'      => false,
			'protected_cache' => false,
		) !== $empty['cache']
			|| array(
				'alloptions'      => 'UTF-8',
				'options'         => 'UTF-8',
				'notoptions'      => false,
				'protected_cache' => false,
			) !== $warm['cache'] ) {
			throw new RuntimeException( 'definition-fixture-projection' );
		}
		return array(
			'model'                          => 'ppa-definition-worker-v1',
			'evidence_kind'                  => 'genuine-core-definitions-hosttest-v1',
			'job'                            => $this->job,
			'helper'                         => $this->binding['helper'],
			'runtime'                        => $this->binding['runtime'],
			'core'                           => hash( 'sha256', implode( "\n", array_column( $this->source_rows(), 1 ) ) ),
			'points'                         => array( $empty, $warm ),
			'elapsed_ns'                     => hrtime( true ) - $this->started,
			'physical_boundary_verified'     => false,
			'registration_lifetime_verified' => false,
			'effective_charset_observed'     => false,
			'consumer_closure_verified'      => false,
			'dependency_closure_verified'    => false,
			'native_execution_enabled'       => false,
			'production_eligible'            => false,
		);
	}

	/**
	 * Private captures cannot be replayed or selected by an outside caller.
	 *
	 * @param string $phase One of two internally fixed fixture points.
	 * @return array
	 */
	private function capture( $phase ) {
		$this->current_binding();
		$fields = $this->capture_fields( $this->binding['sources'] );
		$this->current_binding();
		return array(
			'phase' => $phase,
			'cache' => $fields['cache'],
			'hooks' => $fields['hooks'],
		);
	}
}
