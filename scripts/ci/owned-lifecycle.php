<?php
/**
 * One isolated WordPress lifecycle check. Never installed as plugin source.
 */

declare(strict_types=1);

const ADB_SLUG    = 'alynt-drime-backups-dashboard/alynt-drime-backups-dashboard.php';
const ADB_POLL    = 'alynt_drime_backups_dashboard_poll_sites';
const ADB_CLEANUP = 'alynt_drime_backups_dashboard_cleanup_snapshots';
const ADB_OTHER   = 'adb_owned_unrelated_cron';

function need( $ok, string $reason ): void {
	if ( ! $ok ) {
		fwrite( STDERR, 'Owned WordPress lifecycle refused: ' . $reason . "\n" );
		exit( 1 );
	}
}

function receipt( string $payload ): void {
	ob_end_clean();
	fwrite( STDOUT, 'ADB-LIFECYCLE:' . $payload . "\n" );
	exit( 0 );
}

function schedule_fingerprint( bool $active ): string {
	$expected = array(
		ADB_POLL    => array( 'alynt_drime_backups_dashboard_15_minutes', 900 ),
		ADB_CLEANUP => array( 'daily', 86400 ),
	);
	$found = array( ADB_POLL => array(), ADB_CLEANUP => array() );
	foreach ( _get_cron_array() as $time => $hooks ) {
		foreach ( $expected as $hook => $shape ) {
			foreach ( $hooks[ $hook ] ?? array() as $event ) {
				need( array( $event['schedule'], $event['interval'] ) === $shape && array() === $event['args'], 'schedule-shape' );
				$found[ $hook ][] = (int) $time;
			}
		}
	}
	foreach ( $found as $times ) {
		need( count( $times ) === ( $active ? 1 : 0 ), 'schedule-count' );
	}
	return hash( 'sha256', serialize( $found ) );
}

function fixture_tables(): array {
	global $wpdb;
	return array(
		'sites'     => $wpdb->prefix . 'alynt_drime_dashboard_sites',
		'snapshots' => $wpdb->prefix . 'alynt_drime_dashboard_snapshots',
		'actions'   => $wpdb->prefix . 'alynt_drime_dashboard_actions',
	);
}

function seed_data(): void {
	global $wpdb;
	$tables = fixture_tables();
	$date   = '2026-10-01 00:00:00';
	$uuid   = '00000000-0000-4000-8000-000000000007';
	need(
		1 === $wpdb->insert(
			$tables['sites'],
			array( 'id' => 7, 'public_id' => $uuid, 'site_label' => 'Owned lifecycle site', 'expected_origin' => 'https://fixture.invalid', 'created_at' => $date, 'updated_at' => $date )
		),
		'seed-site'
	);
	need(
		1 === $wpdb->insert(
			$tables['snapshots'],
			array( 'id' => 7, 'dashboard_site_id' => 7, 'observed_at' => $date, 'payload_fingerprint' => str_repeat( 'a', 64 ), 'payload_json' => '{"fixture":"snapshot"}' )
		),
		'seed-snapshot'
	);
	need(
		1 === $wpdb->insert(
			$tables['actions'],
			array( 'id' => 7, 'public_id' => $uuid, 'dashboard_site_id' => 7, 'requested_at' => $date, 'expires_at' => $date, 'redacted_context_json' => '{"fixture":"action"}', 'created_at' => $date, 'updated_at' => $date )
		),
		'seed-action'
	);
	need( update_option( 'alynt_drime_backups_dashboard_source_policies', array( 7 => array( 'wpvivid' => 'required' ) ), false ), 'seed-policy' );
	need( update_option( 'alynt_drime_backups_dashboard_diagnostics_settings', array( 'enabled' => false ), false ), 'seed-settings' );
	need( update_option( 'adb_owned_unrelated', 'leave-present', false ), 'seed-unrelated-option' );
	need( true === wp_schedule_single_event( time() + HOUR_IN_SECONDS, ADB_OTHER, array(), true ), 'seed-unrelated-cron' );
}

function data_fingerprint(): string {
	global $wpdb;
	$state = array();
	foreach ( fixture_tables() as $key => $table ) {
		$rows = $wpdb->get_results( "SELECT * FROM `{$table}` ORDER BY id LIMIT 2", ARRAY_A );
		need( '' === $wpdb->last_error && is_array( $rows ) && 1 === count( $rows ) && 7 === (int) $rows[0]['id'], 'preserve-' . $key );
		$state[ $key ] = $rows[0];
	}
	foreach ( array( 'alynt_drime_backups_dashboard_schema_version', 'alynt_drime_backups_dashboard_source_policies', 'alynt_drime_backups_dashboard_diagnostics_settings', 'adb_owned_unrelated' ) as $option ) {
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT option_value, autoload FROM `{$wpdb->options}` WHERE option_name = %s", $option ), ARRAY_A );
		need( '' === $wpdb->last_error && is_array( $row ), 'preserve-option' );
		$state[ $option ] = $row;
	}
	$state['unrelated-cron'] = wp_next_scheduled( ADB_OTHER );
	need( is_int( $state['unrelated-cron'] ) && $state['unrelated-cron'] > 0, 'preserve-unrelated-cron' );
	return hash( 'sha256', serialize( $state ) );
}

need( 'cli' === PHP_SAPI && 4 === count( $argv ) && '/adb-lifecycle.php' === __FILE__, 'cli-scope' );
[ , $prefix, $version, $phase ] = $argv;
need(
	in_array( $prefix, array( 'adb_fresh_', 'adb_upgrade_' ), true ) &&
	( '0.1.105' === $version || ( 'adb_upgrade_' === $prefix && '0.1.104' === $version ) ) &&
	in_array( $phase, array( 'setup', 'activate', 'seed', 'verify', 'deactivate', 'default-uninstall' ), true ) &&
	( '0.1.105' === $version || in_array( $phase, array( 'setup', 'activate', 'seed' ), true ) ) &&
	$prefix === getenv( 'WORDPRESS_TABLE_PREFIX' ) &&
	'adb_owned' === getenv( 'WORDPRESS_DB_NAME' ) && 'adb_owned' === getenv( 'WORDPRESS_DB_USER' ) &&
	'localhost:/run/mysqld/mysqld.sock' === getenv( 'WORDPRESS_DB_HOST' ),
	'fixture-identity'
);
need( '8.5.12' === PHP_VERSION, 'php-version' );
require '/var/www/html/wp-includes/version.php';
need( '7.1.4' === $wp_version, 'wordpress-version' );

ob_start();
try {
	if ( 'setup' === $phase ) {
		define( 'WP_INSTALLING', true );
	}
	$_SERVER['HTTP_HOST'] = 'adb-lifecycle.invalid';
	require '/var/www/html/wp-load.php';
	need(
		'/var/www/html/' === ABSPATH && '/var/www/html/wp-content/plugins' === WP_PLUGIN_DIR &&
		'adb_owned' === DB_NAME && 'adb_owned' === DB_USER && $prefix === $wpdb->prefix &&
		DISABLE_WP_CRON && WP_HTTP_BLOCK_EXTERNAL && ! is_multisite(),
		'booted-fixture-identity'
	);
	$wpdb->suppress_errors();
	need( 'adb_owned' === $wpdb->get_var( 'SELECT DATABASE()' ), 'selected-database' );
	need( 1 === preg_match( '/^10\.11\.18-MariaDB(?:-|$)/', (string) $wpdb->get_var( 'SELECT VERSION()' ) ), 'database-version' );
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$plugin = WP_PLUGIN_DIR . '/' . ADB_SLUG;
	need( $plugin === realpath( $plugin ) && $version === get_plugin_data( $plugin, false, false )['Version'], 'staged-version' );

	if ( 'setup' === $phase ) {
		need( ! is_blog_installed(), 'preexisting-installation' );
		$password = getenv( 'ADB_FIXTURE_ADMIN_PASSWORD' );
		need( is_string( $password ) && 1 === preg_match( '/^[a-f0-9]{48}$/D', $password ), 'fixture-admin-password' );
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		// Isolate installation mail; core install and plugin lifecycle APIs are not stubbed.
		add_filter( 'pre_wp_mail', static function () { return true; } );
		$installed = wp_install( 'Owned lifecycle fixture', 'owned-fixture-admin', 'fixture@example.invalid', false, '', $password );
		need( ! empty( $installed['user_id'] ) && is_blog_installed() && array() === get_option( 'active_plugins' ), 'stock-install' );
		receipt( 'ok' );
	}

	need( is_blog_installed(), 'installed-fixture-required' );
	if ( 'activate' === $phase ) {
		need( ! is_plugin_active( ADB_SLUG ), 'activation-precondition' );
		need( null === activate_plugin( ADB_SLUG ) && is_plugin_active( ADB_SLUG ), 'core-activation' );
		need( '8' === (string) get_option( 'alynt_drime_backups_dashboard_schema_version' ), 'activation-schema-marker' );
		schedule_fingerprint( true );
		receipt( 'ok' );
	}

	if ( 'default-uninstall' === $phase ) {
		need( ! is_plugin_active( ADB_SLUG ) && ! defined( 'ALYNT_DRIME_BACKUPS_DASHBOARD_PURGE_DATA_ON_UNINSTALL' ) &&
			is_file( dirname( $plugin ) . '/uninstall.php' ) && is_uninstallable_plugin( ADB_SLUG ), 'default-uninstall-precondition' );
		$lock = 'alynt_drime_backups_dashboard_poll_site_lock_7';
		need( set_transient( $lock, 'owned-uninstall-witness', 600 ), 'seed-uninstall-witness' );
		$lock_option = '_transient_' . $lock;
		$lock_expiry = '_transient_timeout_' . $lock;
		$lock_count = static function () use ( $wpdb, $lock_option, $lock_expiry ): int {
			$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$wpdb->options}` WHERE option_name IN (%s, %s)", $lock_option, $lock_expiry ) );
			need( '' === $wpdb->last_error && is_numeric( $count ), 'uninstall-witness-read' );
			return (int) $count;
		};
		need( 2 === $lock_count(), 'uninstall-witness-present' );
		need( true === uninstall_plugin( ADB_SLUG ), 'core-default-uninstall' );
		need( 0 === $lock_count() && ! is_plugin_active( ADB_SLUG ), 'uninstall-witness-cleared' );
		schedule_fingerprint( false );
		receipt( data_fingerprint() . ':-' );
	}

	need( is_plugin_active( ADB_SLUG ) && defined( 'ALYNT_DRIME_BACKUPS_DASHBOARD_VERSION' ) &&
		$version === ALYNT_DRIME_BACKUPS_DASHBOARD_VERSION && '8' === (string) get_option( 'alynt_drime_backups_dashboard_schema_version' ), 'active-version-and-schema' );
	need( false !== has_action( ADB_POLL ) && false !== has_action( ADB_CLEANUP ), 'plugin-runtime-hooks' );
	if ( 'deactivate' === $phase ) {
		deactivate_plugins( ADB_SLUG );
		need( ! is_plugin_active( ADB_SLUG ), 'core-deactivation' );
		schedule_fingerprint( false );
		receipt( data_fingerprint() . ':-' );
	}
	if ( 'seed' === $phase ) {
		seed_data();
	}
	receipt( data_fingerprint() . ':' . schedule_fingerprint( true ) );
} catch ( Throwable $error ) {
	// Never emit raw exceptions, SQL, response output, or fixture secrets into CI logs.
	need( false, 'stock-wordpress-or-fixture-exception' );
}
