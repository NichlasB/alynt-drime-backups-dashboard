<?php
/**
 * Fixed transport selection for the application policy owner.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** No request-controlled connections or plaintext fallback. */
trait Alynt_Drime_Backups_Dashboard_Source_Policy_Application_Transport {
	/**
	 * Resolves the core-configured endpoint.
	 *
	 * @return array Internal transport settings.
	 * @throws RuntimeException Unsupported transport.
	 */
	private function endpoint() {
		$flags = defined( 'MYSQL_CLIENT_FLAGS' ) ? MYSQL_CLIENT_FLAGS : 0;
		if ( ! is_string( DB_HOST ) || strlen( DB_HOST ) > 255 || ! in_array( $flags, array( 0, MYSQLI_CLIENT_SSL ), true ) ) {
			throw new RuntimeException( 'Policy transport unavailable' );
		}
		$target = $this->ambient->parse_db_host( DB_HOST );
		if ( ! is_array( $target ) || 4 !== count( $target ) ) {
			throw new RuntimeException( 'Policy endpoint unavailable' );
		}
		list( $host, $port, $socket, $ipv6 ) = $target;
		if ( 0 === $flags && ! $ipv6 && 'localhost' === $host && null === $port
			&& ( ( null === $socket && DB_HOST === 'localhost' )
			|| ( is_string( $socket ) && preg_match( '#\A/[A-Za-z0-9_./-]{1,104}\z#', $socket )
				&& false === strpos( $socket, '..' ) && DB_HOST === 'localhost:' . $socket ) ) ) {
			return array( $host, null, $socket, 0 );
		}
		if ( null === $socket && ! $ipv6 && preg_match( '/\A[A-Za-z0-9][A-Za-z0-9.-]*\z/', $host )
			&& 'localhost' !== strtolower( $host ) && ( '127.0.0.1' === $host || MYSQLI_CLIENT_SSL === $flags )
			&& ( null === $port || ( $port > 0 && $port <= 65535 ) )
			&& DB_HOST === $host . ( null === $port ? '' : ':' . $port ) ) {
			return array( $host, $port, null, $flags );
		}
		throw new RuntimeException( 'Policy endpoint unavailable' );
	}

	/**
	 * Binds a CA; CLIENT_SSL alone is not peer verification.
	 *
	 * @param int $flags Validated client flags.
	 * @return bool
	 */
	private function configure_tls( $flags ) {
		if ( 0 === $flags ) {
			return true;
		}
		$ca = ini_get( 'openssl.cafile' );
		return extension_loaded( 'openssl' ) && is_string( $ca ) && is_file( $ca ) && is_readable( $ca )
			// phpcs:ignore WordPress.DB.RestrictedFunctions.mysql_mysqli_ssl_set -- Private CA binding before the one native connection.
			&& mysqli_ssl_set( $this->handle, null, null, $ca, null, null );
	}
}
