<?php
/**
 * Fixed source admission for the dormant private boundary adapter.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

/** Fixed metadata only; never loads core or autoloads a class. */
trait ADBP_Boundary_Source {

	/**
	 * Fixed core bytes, separate from the old DATA catalog.
	 *
	 * @return array
	 */
	private function source_rows() {
		return array(
			'class-wp-object-cache.php' => array( 17524, '1857b774bd9cfbafbd50a1b1424f7df637d202cf3f2253cda9798d4ad56f3cf0' ),
			'cache.php'                 => array( 13486, 'a219c2b57cc9990b560c6b497c877db443b7e29239645a6a79b2d76839c46e19' ),
			'load.php'                  => array( 56475, '3efd0934bd8a454a8d7076fbbd21504ea097a753125a48e64b8a1dad380d357a' ),
			'class-wp-hook.php'         => array( 17584, 'b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e' ),
			'formatting.php'            => array( 357678, '350f6b32303915df970bb0e3ea360fcd54bb0b8a7ecc3d504c3d860ab9468d32' ),
			'functions.php'             => array( 295481, 'cac8a17e293df99f0683a88debd3ba5e5cce274183a4e9fd3c9f18375747f41c' ),
		);
	}

	/**
	 * Admit fixed files and record helper identity; no caller-selected path.
	 *
	 * @return array
	 * @throws RuntimeException Refused identity.
	 */
	private function admit_sources() {
		$base = dirname( __DIR__, 3 ) . '/core/wp-includes/';
		$rows = array();
		foreach ( $this->source_rows() as $name => $pin ) {
			$file = $base . $name;
			if ( is_link( $file ) || ! is_file( $file ) || filesize( $file ) !== $pin[0] || hash_file( 'sha256', $file ) !== $pin[1] ) {
				throw new RuntimeException( 'boundary-source' );
			}
			$rows[ $name ] = str_replace( '\\', '/', realpath( $file ) );
		}
		foreach ( array( 'source', 'fields', 'projection' ) as $part ) {
			$file = __DIR__ . '/source-policy-ppa-boundary-' . $part . '.php';
			// A local ceiling, not extra job/memory credit or an authenticating manifest.
			if ( is_link( $file ) || ! is_file( $file ) || filesize( $file ) > 65536 ) {
				throw new RuntimeException( 'boundary-owner' );
			}
			$rows[ $part ] = hash_file( 'sha256', $file );
		}
		return $rows;
	}

	/**
	 * Require a declared, public, non-static property before accessing it.
	 *
	 * @param ReflectionClass $reflection Exact already admitted class.
	 * @param string          $name Fixed internal selector.
	 * @return bool
	 */
	private function public_property( $reflection, $name ) {
		if ( ! $reflection->hasProperty( $name ) ) {
			return false;
		}
		$property = $reflection->getProperty( $name );
		return $property->isPublic() && ! $property->isStatic() && $property->getDeclaringClass()->getName() === $reflection->getName();
	}

	/**
	 * Admit exact defining class/getter and public counters before any getter.
	 *
	 * @param mixed $cache Captured global, not supplied by a caller.
	 * @param array $sources Admitted fixed paths.
	 * @return bool
	 */
	private function cache_class( $cache, array $sources ) {
		if ( ! is_object( $cache ) || 'WP_Object_Cache' !== get_class( $cache ) ) {
			return false;
		}
		$class = new ReflectionClass( 'WP_Object_Cache' );
		if ( str_replace( '\\', '/', $class->getFileName() ) !== $sources['class-wp-object-cache.php'] || ! $class->hasMethod( '__get' ) ) {
			return false;
		}
		$getter = $class->getMethod( '__get' );
		return $getter->isPublic() && ! $getter->isStatic() && ! $getter->returnsReference()
			&& 'WP_Object_Cache' === $getter->getDeclaringClass()->getName()
			&& str_replace( '\\', '/', $getter->getFileName() ) === $sources['class-wp-object-cache.php']
			&& 1 === $getter->getNumberOfParameters() && 1 === $getter->getNumberOfRequiredParameters()
			&& $this->public_property( $class, 'cache_hits' ) && $this->public_property( $class, 'cache_misses' )
			&& $class->getProperty( 'cache_hits' )->isInitialized( $cache ) && $class->getProperty( 'cache_misses' )->isInitialized( $cache );
	}
}
