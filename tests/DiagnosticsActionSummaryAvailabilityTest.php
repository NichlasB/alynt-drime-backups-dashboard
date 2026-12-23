<?php
/**
 * Fleet action aggregate availability across Diagnostics and Support Copy.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-latest-snapshot-test-fixtures.php';

class DiagnosticsActionSummaryAvailabilityTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Latest_Snapshot_Test_Fixtures;

	private const NOTICE = 'The dashboard could not read its remote action totals. Refresh Diagnostics to try again.';
	private const ERROR = 'Private synthetic SQL error from <internal-path>';
	private const BOUNDARY = array(
		'signed_client_actions_only'         => true,
		'requires_explicit_client_opt_in'    => true,
		'requires_latest_client_capability'  => true,
		'dashboard_stores_drime_credentials' => false,
	);

	private $had_wpdb;
	private $previous;
	private $db;
	private $diagnostics;

	protected function setUp(): void {
		$this->had_wpdb  = array_key_exists( 'wpdb', $GLOBALS );
		$this->previous  = $GLOBALS['wpdb'] ?? null;
		$this->db        = new class() {
			public $prefix = 'wp_';
			public $last_error = '';
			public $next_error = '';
			public $row;
			public $queries = array();

			public function get_row( $sql, $format ) {
				$this->queries[]  = array( $sql, $format );
				$this->last_error = $this->next_error;
				return $this->row;
			}
		};
		$GLOBALS['wpdb'] = $this->db;
		$logging         = $this->createMock( Alynt_Drime_Backups_Dashboard_Event_Log::class );
		$logging->method( 'summary' )->willReturn( array( 'total' => 2 ) );
		$this->diagnostics = new Alynt_Drime_Backups_Dashboard_Diagnostics(
			new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Site_Repository(
				array( $this->site( 42, array( 'last_poll_attempt_at' => '2026-01-02 03:04:05' ) ) )
			),
			new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Snapshot_Repository( array() ),
			null,
			$logging
		);
	}

	protected function tearDown(): void {
		if ( $this->had_wpdb ) {
			$GLOBALS['wpdb'] = $this->previous;
		} else {
			unset( $GLOBALS['wpdb'] );
		}
	}

	public function test_verified_empty_aggregate_keeps_success_shape() {
		$empty = array( 'total' => 0, 'client_reconciled' => 0, 'stale' => 0, 'awaiting_confirmation' => 0, 'schedule_apply' => 0, 'schedule_rollback_preview' => 0, 'cleanup_preview' => 0, 'rollback_metadata' => 0, 'latest_updated_at' => '' );
		$this->assert_surfaces( array( 'total' => '0', 'awaiting_confirmation' => null, 'latest_updated_at' => null ), '', $empty );
	}

	/** @dataProvider failed_reads */
	public function test_failed_aggregate_and_recovery( $row, $error ) {
		$this->assert_surfaces( $row, $error, array( 'available' => false ) );
		$this->assert_surfaces(
			array( 'total' => '7', 'client_reconciled' => '5', 'stale' => '2', 'awaiting_confirmation' => '1', 'schedule_apply' => '3', 'schedule_rollback_preview' => '2', 'cleanup_preview' => '1', 'rollback_metadata_captured' => '1', 'latest_updated_at' => '2026-01-02 03:04:05' ),
			'',
			array( 'total' => 7, 'client_reconciled' => 5, 'stale' => 2, 'awaiting_confirmation' => 1, 'schedule_apply' => 3, 'schedule_rollback_preview' => 2, 'cleanup_preview' => 1, 'rollback_metadata' => 1, 'latest_updated_at' => '2026-01-02 03:04:05' )
		);
	}

	public static function failed_reads() {
		return array(
			'failed read'             => array( null, self::ERROR ),
			'row returned with error' => array( array( 'total' => '73', 'stale' => '19', 'awaiting_confirmation' => '29', 'latest_updated_at' => '2099-01-01 02:03:04' ), self::ERROR ),
			'missing aggregate row'   => array( null, '' ),
			'empty row without total' => array( array(), '' ),
		);
	}

	public function test_repository_keeps_array_contract_and_captures_read_outcome() {
		$repo          = new Alynt_Drime_Backups_Dashboard_Remote_Action_Repository();
		$this->db->row = array( 'total' => '0' );
		$empty         = $repo->support_summary();
		$this->assertFalse( $repo->last_support_summary_read_failed() );

		$this->db->row        = array( 'total' => '73' );
		$this->db->next_error = self::ERROR;
		$this->assertSame( $empty, $repo->support_summary() );
		$this->db->last_error = '';
		$this->assertTrue( $repo->last_support_summary_read_failed() );
	}

	private function assert_surfaces( $row, $error, array $expected ) {
		$this->db->row        = $row;
		$this->db->next_error = $error;
		$this->db->queries    = array();
		$result              = $this->diagnostics->collect();
		$html                = $this->overview_html( $result );
		$export              = $this->export_from( $html );
		$direct              = $this->diagnostics->support_summary();

		$this->assertCount( 2, $this->db->queries, 'One aggregate read per entry point; rendering adds none.' );
		$this->assertSame( $this->db->queries[0], $this->db->queries[1] );
		$this->assertStringContainsString( 'SELECT COUNT(*) AS total', $this->db->queries[0][0] );
		$this->assertStringContainsString( 'FROM wp_alynt_drime_dashboard_actions', $this->db->queries[0][0] );
		$this->assertSame( ARRAY_A, $this->db->queries[0][1] );
		$this->assertSame( $result['support'], $export );

		foreach ( array( $export, $direct ) as $support ) {
			$this->assertSame( $expected + array( 'boundary' => self::BOUNDARY ), $support['actions'] );
			$this->assertSame( 1, $support['counts']['total_sites'] );
			$this->assertSame( 42, $support['recent_safe'][0]['site_id'] );
			$this->assertSame( 30, $support['scheduler']['retention_days'] );
			$this->assertSame( 2, $support['logging']['event_count'] );
			$this->assertStringNotContainsString( 'internal-path', wp_json_encode( $support ) );
		}

		if ( isset( $expected['available'] ) ) {
			$this->assertSame( 1, substr_count( $html, self::NOTICE ) );
			$this->assertStringContainsString( 'role="alert"><p>' . self::NOTICE, $html );
		} else {
			$this->assertStringNotContainsString( self::NOTICE, $html );
		}
		$this->assertStringContainsString( 'Copy Support Summary', $html );
		$this->assertStringContainsString( 'Download Support Summary', $html );
		$this->assertStringNotContainsString( 'internal-path', $html );
	}
}
