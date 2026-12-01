<?php
/**
 * Dormant direct CLI entry, never a plugin bootstrap include.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Fixed CLI interpreter entry comparison, not a WordPress request path.
if ( 'cli' === PHP_SAPI && realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) === __FILE__ && array( '--definition-fixtures' ) === array_slice( $argv ?? array(), 1 ) ) {
	require_once __DIR__ . '/source-policy-ppa-definition-owner.php';
	try {
		$packet = ADBP_Genuine_Definition_Owner::run();
		// Actual host-test profile is PHP8.3, where JSON is built in. No 7.4 INI fallback.
		if ( ! function_exists( 'json_encode' ) ) {
			throw new RuntimeException( 'definition-codec' );
		}
		$wire = json_encode( $packet, JSON_THROW_ON_ERROR );
		if ( strlen( $wire ) > 8192 ) {
			throw new RuntimeException( 'definition-output' );
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Bounded scalar JSON on a private CLI pipe, not HTML.
		echo $wire;
	} catch ( Throwable $error ) {
		// No raw exception/path, no partial packet, no success exit on refusal.
		fwrite( STDERR, 'definition-refused' );
		exit( 1 );
	}
}
