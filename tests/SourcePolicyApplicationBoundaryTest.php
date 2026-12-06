<?php
/** Isolated application-entry, stored DATA and hook-metadata contracts. */
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/admin-page-actions-wordpress-shims.php';
require_once dirname( __DIR__ ) . '/includes/class-source-policy-guarded-entry.php';
require_once dirname( __DIR__ ) . '/includes/class-source-policy-stored-map.php';
require_once dirname( __DIR__ ) . '/includes/class-source-policy-hook-fingerprint.php';

function alynt_dashboard_define_policy_hook_fixture() {
	class WP_Hook {
		public $callbacks = array();
	}
}

class SourcePolicyApplicationBoundaryTest extends TestCase {
	/**
	 * Tests the actual guarded entry with recording RAM-only collaborators.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_application_entry_checks_capability_nonce_and_record_before_delegation() {
		function current_user_can( $capability ) {
			return 'manage_options' === $capability && $GLOBALS['adb_policy_fixture_allowed'];
		}

		$entry = Alynt_Drime_Backups_Dashboard_Source_Policy_Guarded_Entry::application();
		$record = new class() {
			public $id = '41';
			public $calls = array();
			public function get( $site ) {
				$this->calls[] = $site;
				return array( 'id' => $this->id );
			}
		};
		$revision = str_repeat( 'a', 64 );
		$owner = new class( $revision ) {
			private $revision;
			public $calls = array();
			public $result = 'saved';
			public function __construct( $revision ) {
				$this->revision = $revision;
			}
			public function view_source_mode( ...$args ) {
				$this->calls[] = $args;
				return array( 'mode' => 'required', 'revision' => $this->revision );
			}
			public function save_source_mode_if_current( ...$args ) {
				$this->calls[] = $args;
				return $this->result;
			}
		};
		foreach ( array( 'sites' => $record, 'owner' => $owner ) as $name => $fixture ) {
			$property = new ReflectionProperty( $entry, $name );
			if ( PHP_VERSION_ID < 80100 ) {
				$property->setAccessible( true );
			}
			$property->setValue( $entry, $fixture );
		}
		$request = array( '_wpnonce' => 'fixture-nonce', 'dashboard_site_id' => '42', 'source_key' => 'wpvivid', 'source_mode' => 'external_optional', 'source_policy_revision' => $revision );
		$GLOBALS['adb_policy_fixture_allowed'] = false;
		$GLOBALS['alynt_drime_backups_dashboard_test_nonce_value'] = 'fixture-nonce';
		$GLOBALS['alynt_drime_backups_dashboard_test_nonce_action'] = 'wrong-action';
		$this->assertSame( 'source_policy_forbidden', $entry->submit( $request )->get_error_code() );
		$this->assertSame( 'source_policy_forbidden', $entry->view( 42, 'wpvivid' )->get_error_code() );
		$GLOBALS['adb_policy_fixture_allowed'] = true;
		$this->assertSame( 'source_policy_invalid', $entry->submit( $request )->get_error_code() );
		$GLOBALS['alynt_drime_backups_dashboard_test_nonce_action'] = 'alynt_drime_backups_dashboard_update_source_policy';
		$this->assertSame( 'source_policy_invalid', $entry->submit( array_replace( $request, array( 'source_policy_revision' => 'ab' ) ) )->get_error_code() );
		$this->assertSame( 'source_policy_invalid', $entry->submit( array_replace( $request, array( 'dashboard_site_id' => '042' ) ) )->get_error_code() );
		$this->assertSame( array(), $record->calls );
		$this->assertSame( 'source_policy_unavailable', $entry->submit( $request )->get_error_code() );
		$this->assertSame( array( 42 ), $record->calls );
		$this->assertSame( array(), $owner->calls );

		$record->id = 42;
		$this->assertSame( array( 'mode' => 'required', 'revision' => $revision ), $entry->view( '42', 'wpvivid' ) );
		$this->assertSame( 'saved', $entry->submit( $request ) );
		$this->assertSame( array( array( 42, 'wpvivid' ), array( $revision, 42, 'wpvivid', 'external_optional' ) ), $owner->calls );
		$owner->result = new WP_Error( 'source_policy_conflict', 'private collaborator message' );
		$result = $entry->submit( $request );
		$this->assertSame( 'source_policy_conflict', $result->get_error_code() );
		$this->assertStringNotContainsString( 'private collaborator message', $result->get_error_message() );
		$this->expectException( RuntimeException::class );
		serialize( $entry );
	}

	public function test_stored_data_is_not_treated_as_an_absent_row_when_corrupt() {
		$absent = Alynt_Drime_Backups_Dashboard_Source_Policy_Stored_Map::decode( null, 'fixture', array( 'no' ) );
		$map = array( 42 => array( 'wpvivid' => 'external_optional' ) );
		$present = Alynt_Drime_Backups_Dashboard_Source_Policy_Stored_Map::decode( array( 'option_value' => serialize( $map ), 'autoload' => 'no' ), 'fixture', array( 'no' ) );
		$this->assertSame( $map, $present['map'] );
		$this->assertNotSame( $present['model']->revision(), $absent['model']->revision() );
		foreach ( array( 'not serialized', 'a:0:{}extra', serialize( array( new stdClass() ) ), str_repeat( 'x', 16385 ) ) as $bad ) {
			$refusal = Alynt_Drime_Backups_Dashboard_Source_Policy_Stored_Map::decode( array( 'option_value' => $bad, 'autoload' => 'no' ), 'fixture', array( 'no' ) );
			$this->assertSame( 'source_policy_invalid', $refusal->get_error_code() );
		}
		$refusal = Alynt_Drime_Backups_Dashboard_Source_Policy_Stored_Map::decode( array( 'option_value' => 'a:0:{}', 'autoload' => 'unknown' ), 'fixture', array( 'no' ) );
		$this->assertSame( 'source_policy_invalid', $refusal->get_error_code() );
	}

	/**
	 * Compares literal framing from the reviewed normal path, with no callbacks run.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_fingerprint_preserves_framing_order_limits_and_refusal() {
		alynt_dashboard_define_policy_hook_fixture();
		$hooks = Alynt_Drime_Backups_Dashboard_Source_Policy_Hook_Fingerprint::class;
		$option = 'alynt_drime_backups_dashboard_source_policies';
		$expected_names = array( 'sanitize_key', 'pre_option', "pre_option_$option", "option_$option", "default_option_$option", "sanitize_option_$option", "pre_update_option_$option", 'pre_update_option', 'update_option', "update_option_$option", 'updated_option', 'add_option', "add_option_$option", 'added_option', 'alloptions', 'pre_cache_alloptions', 'pre_wp_load_alloptions', 'wp_autoload_values_to_autoload', 'all', 'incompatible_sql_modes', 'query' );
		$this->assertSame( $expected_names, $hooks::hook_names() );
		$hook = new WP_Hook();
		$first = array( 'function' => 'fixture_does_not_exist', 'accepted_args' => 1 );
		$second = array( 'function' => array( 'FixtureUndefinedClass', 'handle' ), 'accepted_args' => 2 );
		$hook->callbacks = array( 10 => array( $first, $second ) );
		$GLOBALS['wp_filter'] = array( 'query' => $hook );
		$frame = static function ( $value ) { return strlen( $value ) . ':' . $value; };
		$expected = implode( '', array_map( $frame, $expected_names ) )
			. $frame( '10:1:function:fixture_does_not_exist' ) . $frame( '10:2:method:FixtureUndefinedClass:handle' );
		$this->assertSame( hash( 'sha256', $expected ), $hooks::fingerprint() );
		$hook->callbacks[10] = array( $second, $first );
		$this->assertNotSame( hash( 'sha256', $expected ), $hooks::fingerprint() );
		$hook->callbacks[10] = array_fill( 0, 64, $first );
		$this->assertIsString( $hooks::fingerprint() );
		$hook->callbacks[10][] = $first;
		$this->assertSame( 'source_policy_unavailable', $hooks::fingerprint()->get_error_code() );
		$hook->callbacks = array( 10 => array( array_replace( $first, array( 'accepted_args' => 5 ) ) ) );
		$this->assertSame( 'source_policy_unavailable', $hooks::fingerprint()->get_error_code() );
		$GLOBALS['wp_filter']['query'] = new stdClass();
		$this->assertSame( 'source_policy_unavailable', $hooks::fingerprint()->get_error_code() );
	}
}
