<?php
/**
 * Private context/source admission shared only by the fixed definition owner.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

/** Independent admission for the genuine-definition owner, not the API owner. */
trait ADBP_Definition_Context {
	/**
	 * Original monotonic phase origin; never a supplied virtual clock.
	 *
	 * @var int
	 */
	private $started;
	/**
	 * Private source, helper and runtime binding, no exported file handles.
	 *
	 * @var array
	 */
	private $binding;
	/**
	 * Scalar job identity.
	 *
	 * @var array
	 */
	private $job;

	/**
	 * Fail before loading core; never repair a hostile ambient context.
	 *
	 * @throws RuntimeException Closed context refused.
	 */
	private function admit_context() {
		$this->started = hrtime( true );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- CLI interpreter filename is compared to one exact private entry, not treated as a request path.
		if ( 'cli' !== PHP_SAPI || str_replace( '\\', '/', realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) ) !== str_replace( '\\', '/', __DIR__ ) . '/source-policy-ppa-definition-worker.php'
			|| array( '--definition-fixtures' ) !== array_slice( $GLOBALS['argv'] ?? array(), 1 )
			|| php_ini_loaded_file() || php_ini_scanned_files() || ini_get( 'auto_prepend_file' ) || ini_get( 'auto_append_file' )
			|| extension_loaded( 'mysqli' ) || extension_loaded( 'pdo_mysql' ) || spl_autoload_functions() || '128M' !== ini_get( 'memory_limit' )
			|| defined( 'ABSPATH' ) || defined( 'WPINC' ) || defined( 'MULTISITE' ) ) {
			throw new RuntimeException( 'definition-context' );
		}
		foreach ( array( 'SUBDOMAIN_INSTALL', 'VHOST', 'SUNRISE', 'DOMAIN_CURRENT_SITE', 'PATH_CURRENT_SITE', 'SITE_ID_CURRENT_SITE', 'BLOG_ID_CURRENT_SITE' ) as $selector ) {
			if ( defined( $selector ) ) {
				throw new RuntimeException( 'definition-multisite-selector' );
			}
		}
		foreach ( array( 'wp_filter', 'wp_actions', 'wp_filters', 'wp_current_filter', 'wp_object_cache', 'wpdb' ) as $key ) {
			if ( array_key_exists( $key, $GLOBALS ) ) {
				throw new RuntimeException( 'definition-registry' );
			}
		}
		foreach ( get_declared_classes() as $name ) {
			if ( ! ( new ReflectionClass( $name ) )->isInternal() && ! in_array( $name, array( 'ADBP_Definition_Catalog', 'ADBP_Genuine_Definition_Owner' ), true ) ) {
				throw new RuntimeException( 'definition-symbol' );
			}
		}
		if ( get_defined_functions()['user'] ) {
			throw new RuntimeException( 'definition-function' );
		}
		$included = array_map(
			static function ( $file ) {
				return str_replace( '\\', '/', $file );
			},
			get_included_files()
		);
		$expected = array_map(
			static function ( $part ) {
				return str_replace( '\\', '/', __DIR__ ) . '/source-policy-ppa-' . $part . '.php';
			},
			ADBP_Definition_Catalog::helpers()
		);
		sort( $included );
		sort( $expected );
		if ( $included !== $expected ) {
			throw new RuntimeException( 'definition-prior-includes' );
		}
		foreach ( array(
			'GITHUB_ACTIONS'     => 'true',
			'GITHUB_REPOSITORY'  => 'NichlasB/alynt-drime-backups-dashboard',
			'GITHUB_JOB'         => 'definitions',
			'GITHUB_REF'         => 'refs/heads/master',
			'GITHUB_ACTOR'       => 'NichlasB',
			'GITHUB_RUN_ATTEMPT' => '1',
		) as $key => $value ) {
			if ( getenv( $key ) !== $value ) {
				throw new RuntimeException( 'definition-job' );
			}
		}
		$head = getenv( 'GITHUB_SHA' );
		$run  = getenv( 'GITHUB_RUN_ID' );
		if ( ! is_string( $head ) || 1 !== preg_match( '/\A[a-f0-9]{40}\z/D', $head ) || getenv( 'ADBP_EXPECTED_HEAD' ) !== $head || ! is_string( $run ) || 1 !== preg_match( '/\A[1-9][0-9]{0,19}\z/D', $run ) ) {
			throw new RuntimeException( 'definition-head' );
		}
		$this->job     = array(
			'run'  => $run,
			'head' => $head,
		);
		$this->binding = $this->sealed_sources();
	}

	/**
	 * Revalidate all fixed files before any include and before every capture.
	 *
	 * @throws RuntimeException Fixed source or helper identity refused.
	 */
	private function sealed_sources() {
		$root = str_replace( '\\', '/', dirname( __DIR__, 3 ) );
		foreach ( array( $root, $root . '/core', $root . '/core/wp-includes', $root . '/proof', $root . '/proof/scripts', str_replace( '\\', '/', __DIR__ ) ) as $path ) {
			if ( is_link( $path ) || ! is_dir( $path ) || str_replace( '\\', '/', realpath( $path ) ) !== $path ) {
				throw new RuntimeException( 'definition-root' );
			}
		}
		$marker   = $root . '/.definition-owner';
		$identity = array();
		foreach ( ADBP_Definition_Catalog::helpers() as $part ) {
			$file = __DIR__ . '/source-policy-ppa-' . $part . '.php';
			if ( is_link( $file ) || ! is_file( $file ) || filesize( $file ) > 65536 ) {
				throw new RuntimeException( 'definition-helper' );
			}
			$identity[] = hash_file( 'sha256', $file );
		}
		$helper   = hash( 'sha256', implode( "\n", $identity ) );
		$runtime  = hash_file( 'sha256', PHP_BINARY );
		$expected = "genuine-core-definitions-hosttest-v1\n" . $this->job['run'] . "\n" . $this->job['head'] . "\n" . $runtime . "\n" . $helper . "\n";
		if ( is_link( $marker ) || ! is_file( $marker ) || filesize( $marker ) > 512 || file_get_contents( $marker ) !== $expected || getenv( 'ADBP_HELPER_IDENTITY' ) !== $helper || getenv( 'ADBP_RUNTIME_HASH' ) !== $runtime ) {
			throw new RuntimeException( 'definition-seal' );
		}
		$base  = $root . '/core/wp-includes/';
		$names = array_keys( ADBP_Definition_Catalog::rows() );
		$found = array();
		foreach ( new DirectoryIterator( $base ) as $entry ) {
			if ( ! $entry->isDot() ) {
				$found[] = $entry->getFilename();
				if ( count( $found ) > 9 ) {
					throw new RuntimeException( 'definition-member-limit' );
				}
			}
		}
		sort( $names );
		sort( $found );
		if ( $names !== $found ) {
			throw new RuntimeException( 'definition-members' );
		}
		$sources = array();
		foreach ( ADBP_Definition_Catalog::rows() as $name => $pin ) {
			$file = $base . $name;
			if ( is_link( $file ) || ! is_file( $file ) || filesize( $file ) !== $pin[0] || hash_file( 'sha256', $file ) !== $pin[1] ) {
				throw new RuntimeException( 'definition-source' );
			}
			$sources[ $name ] = str_replace( '\\', '/', realpath( $file ) );
		}
		return array(
			'sources' => $sources,
			'helper'  => $helper,
			'runtime' => $runtime,
		);
	}

	/**
	 * Shared original 60s phase, two captures do not receive fresh credit.
	 *
	 * @throws RuntimeException Original deadline or identity changed.
	 */
	private function current_binding() {
		if ( hrtime( true ) - $this->started >= 60000000000 || $this->binding !== $this->sealed_sources() ) {
			throw new RuntimeException( 'definition-expired-or-drift' );
		}
	}
}
