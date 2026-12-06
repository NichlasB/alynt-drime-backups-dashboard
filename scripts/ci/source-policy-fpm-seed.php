<?php
/**
 * Empty disposable installation and inert dashboard records; not acceptance.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

if ( 'cli' !== PHP_SAPI || false === getenv( 'ADB_ADMIN_PASSWORD' ) || ! is_dir( '/adb-evidence' ) ) {
	exit( 2 );
}
define( 'WP_INSTALLING', true );
$_SERVER['HTTP_HOST'] = '127.0.0.1:18777';
require '/var/www/html/wp-load.php';
if ( 'adb_owned' !== DB_NAME || 'adb_owned' !== DB_USER || 'wp_' !== $wpdb->prefix || is_blog_installed() ) {
	exit( 3 );
}
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
wp_install( 'Owned fixture', 'fixture-admin', 'fixture@example.invalid', false, '', getenv( 'ADB_ADMIN_PASSWORD' ) );
$second = wp_insert_user(
	array(
		'user_login' => 'fixture-second',
		'user_pass'  => getenv( 'ADB_ADMIN_PASSWORD' ),
		'role'       => 'administrator',
	)
);
$viewer = wp_insert_user(
	array(
		'user_login' => 'fixture-viewer',
		'user_pass'  => getenv( 'ADB_ADMIN_PASSWORD' ),
		'role'       => 'subscriber',
	)
);
$result = activate_plugin( 'alynt-drime-backups-dashboard/alynt-drime-backups-dashboard.php' );
if ( is_wp_error( $second ) || is_wp_error( $viewer ) || is_wp_error( $result ) ) {
	exit( 4 );
}
foreach ( array( 1, 2, 3 ) as $fixture_site_id ) {
	$recent = gmdate( 'Y-m-d H:i:s' );
	$site   = array(
		'id'              => $fixture_site_id,
		'public_id'       => sprintf( '00000000-0000-4000-8000-%012d', $fixture_site_id ),
		'site_label'      => 'Owned fixture',
		'expected_origin' => 'https://test.example.invalid',
		'created_at'      => $recent,
		'updated_at'      => $recent,
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Owned database only.
	if ( 1 !== $wpdb->insert( 'wp_alynt_drime_dashboard_sites', $site ) ) {
		exit( 5 );
	}
	$snapshot = array(
		'dashboard_site_id'   => $fixture_site_id,
		'observed_at'         => $recent,
		'payload_fingerprint' => str_repeat( 'a', 64 ),
		'payload_json'        => '{"backup_sources":{"wpvivid":{"state":"unknown"}}}',
	);
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Owned database only.
	if ( 1 !== $wpdb->insert( 'wp_alynt_drime_dashboard_snapshots', $snapshot ) ) {
		exit( 6 );
	}
}
fwrite( STDOUT, "owned fixtures ready\n" );
