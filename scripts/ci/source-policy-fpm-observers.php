<?php
/**
 * Disposable fixture observers: no action route or replacement persistence.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

if ( ! defined( 'ABSPATH' ) || 'adb_owned' !== DB_NAME || 'adb_owned' !== DB_USER || ! is_dir( '/adb-evidence' ) ) {
	exit;
}

add_action(
	'admin_init',
	static function () {
		header( sprintf( 'X-Adb-Fixture-Profile: %s/%s/%s', get_bloginfo( 'version' ), PHP_VERSION, PHP_SAPI ) );
		if ( current_user_can( 'manage_options' ) ) {
			header( 'X-Adb-Fixture-Wrong-Action: ' . wp_create_nonce( 'adb-fixture-different-action' ) );
		}
	}
);

foreach ( array( 'add_option', 'update_option' ) as $adb_fixture_hook ) {
	add_action(
		$adb_fixture_hook,
		static function ( $name ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact literal comparison, not application authority.
			$phase = wp_unslash( $_SERVER['HTTP_X_ADB_FIXTURE_PHASE'] ?? '' );
			if ( 'alynt_drime_backups_dashboard_source_policies' !== $name || ! in_array( $phase, array( 'create', 'same', 'cross' ), true ) ) {
				return;
			}
			$path = '/adb-evidence/' . $phase;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Owned ephemeral fixture only.
			file_put_contents( $path, "ready\n", FILE_APPEND | LOCK_EX );
			$end = hrtime( true ) + 2000000000;
			do {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded owned two-request fixture rendezvous.
				if ( "ready\nready\n" === file_get_contents( $path, false, null, 0, 13 ) ) {
					return;
				}
				usleep( 10000 );
			} while ( hrtime( true ) < $end );
			throw new RuntimeException( 'Owned fixture rendezvous expired' );
		}
	);
}

foreach ( array( 'added_option', 'updated_option' ) as $adb_fixture_hook ) {
	add_action(
		$adb_fixture_hook,
		static function ( $name, $first, $second = null ) {
			if ( 'alynt_drime_backups_dashboard_source_policies' !== $name ) {
				return;
			}
			$expected = 'added_option' === current_filter() ? $first : $second;
			if ( get_option( $name ) !== $expected ) {
				throw new RuntimeException( 'Owned policy cache failed post-commit read' );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Owned callback receipt, contains no request or storage payload.
			file_put_contents( '/adb-evidence/commits', "once\n", FILE_APPEND | LOCK_EX );
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact literal comparison in the disposable environment.
			if ( 'uncertain' === wp_unslash( $_SERVER['HTTP_X_ADB_FIXTURE_PHASE'] ?? '' ) ) {
				throw new RuntimeException( 'Owned post-acknowledgement failure' );
			}
		},
		10,
		3
	);
}
