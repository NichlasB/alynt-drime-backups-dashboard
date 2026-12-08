<?php
/**
 * Isolated regression for the Dashboard's normal conditional-save entry.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

final class SourcePolicyApplicationBoundaryTest extends TestCase {
	/**
	 * Exercise the real factory and entry, with RAM-only collaborators.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_application_entry_guards_delegation_and_preserves_revision() {
		require_once __DIR__ . '/support/admin-page-actions-wordpress-shims.php';

		function current_user_can( $capability ) {
			return 'manage_options' === $capability && $GLOBALS['adb_application_boundary_capable'];
		}

		$policy = new Alynt_Drime_Backups_Dashboard_Source_Policy();
		$entry  = $policy->application_entry();
		$this->assertInstanceOf( Alynt_Drime_Backups_Dashboard_Source_Policy_Guarded_Entry::class, $entry );

		$revision = str_repeat( 'ab012345', 8 );
		$sites    = new class() {
			public $id = 42;
			public $reads = array();

			public function get( $id ) {
				$this->reads[] = $id;
				return array( 'id' => $this->id );
			}
		};
		$writer = new class( $revision ) {
			public $result = 'saved';
			public $views = array();
			public $saves = array();
			private $revision;

			public function __construct( $revision ) {
				$this->revision = $revision;
			}

			public function view_source_mode( ...$args ) {
				$this->views[] = $args;
				return array( 'mode' => 'required', 'revision' => $this->revision );
			}

			public function save_source_mode_if_current( ...$args ) {
				$this->saves[] = $args;
				return $this->result;
			}
		};
		// Check real construction before swapping only the downstream collaborators.
		foreach ( array(
			'sites' => array( Alynt_Drime_Backups_Dashboard_Site_Repository::class, $sites ),
			'owner' => array( Alynt_Drime_Backups_Dashboard_Source_Policy_Application_Writer::class, $writer ),
		) as $name => list( $expected_class, $fixture ) ) {
			$property = new ReflectionProperty( $entry, $name );
			if ( PHP_VERSION_ID < 80100 ) {
				$property->setAccessible( true );
			}
			$this->assertInstanceOf( $expected_class, $property->getValue( $entry ) );
			$property->setValue( $entry, $fixture );
		}

		$request = array(
			'_wpnonce'               => 'fixture-nonce',
			'dashboard_site_id'      => '42',
			'source_key'             => 'wpvivid',
			'source_mode'            => 'external_optional',
			'source_policy_revision' => $revision,
		);
		$GLOBALS['adb_application_boundary_capable'] = false;
		$GLOBALS['alynt_drime_backups_dashboard_test_nonce_value']  = 'fixture-nonce';
		$GLOBALS['alynt_drime_backups_dashboard_test_nonce_action'] = 'alynt_drime_backups_dashboard_update_source_policy';
		$this->assertSame( 'source_policy_forbidden', $entry->submit( $request )->get_error_code() );
		$this->assertSame( 'source_policy_forbidden', $entry->view( '42', 'wpvivid' )->get_error_code() );
		$this->assertSame( array(), $sites->reads );
		$this->assertSame( array(), $writer->views );
		$this->assertSame( array(), $writer->saves );

		$GLOBALS['adb_application_boundary_capable'] = true;
		$GLOBALS['alynt_drime_backups_dashboard_test_nonce_action'] = 'wrong-action';
		$this->assertSame( 'source_policy_invalid', $entry->submit( $request )->get_error_code() );
		$this->assertSame( array(), $sites->reads );
		$this->assertSame( array(), $writer->saves );
		$GLOBALS['alynt_drime_backups_dashboard_test_nonce_action'] = 'alynt_drime_backups_dashboard_update_source_policy';
		$malformed = array_replace( $request, array( 'source_policy_revision' => strtoupper( $revision ) ) );
		$this->assertSame( 'source_policy_invalid', $entry->submit( $malformed )->get_error_code() );
		$this->assertSame( array(), $sites->reads );
		$this->assertSame( array(), $writer->saves );

		$sites->id = '41';
		$this->assertSame( 'source_policy_unavailable', $entry->view( '42', 'wpvivid' )->get_error_code() );
		$this->assertSame( 'source_policy_unavailable', $entry->submit( $request )->get_error_code() );
		$this->assertSame( array( 42, 42 ), $sites->reads );
		$this->assertSame( array(), $writer->views );
		$this->assertSame( array(), $writer->saves );

		$sites->id = 42;
		$view      = $entry->view( '42', 'wpvivid' );
		$this->assertSame( array( 'mode' => 'required', 'revision' => $revision ), $view );
		$this->assertSame( array( array( 42, 'wpvivid' ) ), $writer->views );
		$request['source_policy_revision'] = $view['revision'];
		$expected = array( $revision, 42, 'wpvivid', 'external_optional' );
		$this->assertSame( 'saved', $entry->submit( $request ) );
		$this->assertSame( array( $expected ), $writer->saves );

		$private_error  = new WP_Error( 'source_policy_conflict', 'private collaborator message', array( 'private' => 'collaborator data' ) );
		$writer->result = $private_error;
		$conflict       = $entry->submit( $request );
		$this->assertInstanceOf( WP_Error::class, $conflict );
		$this->assertNotSame( $private_error, $conflict );
		$this->assertSame( 'source_policy_conflict', $conflict->get_error_code() );
		$this->assertSame( '', $conflict->get_error_message() );
		$this->assertNull( $conflict->get_error_data() );
		$this->assertSame( array( $expected, $expected ), $writer->saves, 'A conflict does not trigger a retry.' );
		$this->assertSame( array( 42, 42, 42, 42, 42 ), $sites->reads );
	}
}
