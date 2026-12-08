<?php
/**
 * Isolated regression for the application writer's default hook fingerprint.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

/** Declares the exact hook class name only in the fingerprint test process. */
function alynt_dashboard_define_application_fingerprint_hook_fixture() {
	class WP_Hook {
		public $callbacks = array();
	}
}

final class SourcePolicyApplicationFingerprintTest extends TestCase {
	/**
	 * Lock down the default fingerprint, including query-hook metadata.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_default_fingerprint_frames_callback_order_and_caps_metadata() {
		alynt_dashboard_define_application_fingerprint_hook_fixture();
		require_once dirname( __DIR__ ) . '/includes/class-source-policy-native-profile.php';
		$profile = Alynt_Drime_Backups_Dashboard_Source_Policy_Native_Profile::class;
		$option  = 'alynt_drime_backups_dashboard_source_policies';
		$names   = array(
			'sanitize_key', 'pre_option', "pre_option_$option", "option_$option", "default_option_$option",
			"sanitize_option_$option", "pre_update_option_$option", 'pre_update_option', 'update_option',
			"update_option_$option", 'updated_option', 'add_option', "add_option_$option", 'added_option',
			'alloptions', 'pre_cache_alloptions', 'pre_wp_load_alloptions', 'wp_autoload_values_to_autoload',
			'all', 'incompatible_sql_modes', 'query',
		);
		$this->assertSame( $names, $profile::hook_names() );
		$first  = array( 'function' => 'adb_fixture_unregistered_callback', 'accepted_args' => 4 );
		$second = array( 'function' => array( 'AdbFixtureUndefinedClass', 'handle' ), 'accepted_args' => 2 );
		$hook   = new WP_Hook();
		$GLOBALS['wp_filter'] = array( 'query' => $hook );
		$frame = static function ( $value ) {
			return strlen( $value ) . ':' . $value;
		};
		$base     = implode( '', array_map( $frame, $names ) );
		$first_id = $frame( '10:4:function:adb_fixture_unregistered_callback' );
		$next_id  = $frame( '10:2:method:AdbFixtureUndefinedClass:handle' );
		$hook->callbacks = array( 10 => array( $first, $second ) );
		$this->assertSame( hash( 'sha256', $base . $first_id . $next_id ), $profile::fingerprint() );
		$hook->callbacks[10] = array( $second, $first );
		$this->assertSame( hash( 'sha256', $base . $next_id . $first_id ), $profile::fingerprint() );

		$hook->callbacks[10] = array_fill( 0, 64, $first );
		$this->assertSame( hash( 'sha256', $base . str_repeat( $first_id, 64 ) ), $profile::fingerprint() );
		$hook->callbacks[10][] = $first;
		$this->assertSame( 'source_policy_unavailable', $profile::fingerprint()->get_error_code() );

		$hook->callbacks = array_fill( 0, 32, array( $first ) );
		$this->assertIsString( $profile::fingerprint() );
		$hook->callbacks[] = array( $first );
		$this->assertSame( 'source_policy_unavailable', $profile::fingerprint()->get_error_code() );
		$hook->callbacks = array( 10 => array( array_replace( $first, array( 'accepted_args' => 5 ) ) ) );
		$this->assertSame( 'source_policy_unavailable', $profile::fingerprint()->get_error_code() );
	}
}
