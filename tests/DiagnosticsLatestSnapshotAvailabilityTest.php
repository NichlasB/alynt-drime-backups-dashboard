<?php
/**
 * Latest-snapshot availability across Diagnostics and Support Copy.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-latest-snapshot-test-fixtures.php';
require_once __DIR__ . '/support/count-batch-wpdb-double.php';

class DiagnosticsLatestSnapshotAvailabilityTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Latest_Snapshot_Test_Fixtures;

	private const NOTICE = 'The dashboard could not read its latest snapshot evidence. Refresh Diagnostics to try again.';
	private const PRIVATE_ERROR = 'Private synthetic SQL error from <internal-path>';
	private const SNAPSHOT_COUNTS = array( 'statuses', 'backup_sources', 'schedule_management', 'cleanup_preview', 'restore_readiness' );

	private $had_wpdb;
	private $previous;
	private $db;
	private $diagnostics;

	protected function setUp(): void {
		$this->had_wpdb   = array_key_exists( 'wpdb', $GLOBALS );
		$this->previous   = $GLOBALS['wpdb'] ?? null;
		$this->db         = new Alynt_Drime_Backups_Dashboard_Test_Count_Batch_WPDB();
		$GLOBALS['wpdb']  = $this->db;
		$actions          = $this->createMock( Alynt_Drime_Backups_Dashboard_Remote_Action_Repository::class );
		$logging          = $this->createMock( Alynt_Drime_Backups_Dashboard_Event_Log::class );
		$actions->method( 'support_summary' )->willReturn( array( 'total' => 3 ) );
		$logging->method( 'summary' )->willReturn( array( 'total' => 2 ) );
		$this->diagnostics = new Alynt_Drime_Backups_Dashboard_Diagnostics(
			new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Site_Repository(
				array( $this->site( 42, array( 'last_poll_attempt_at' => '2026-01-02 03:04:05' ) ) )
			),
			new Alynt_Drime_Backups_Dashboard_Snapshot_Repository(),
			new Alynt_Drime_Backups_Dashboard_Status_Classifier(),
			$logging,
			$actions
		);
	}

	protected function tearDown(): void {
		if ( $this->had_wpdb ) {
			$GLOBALS['wpdb'] = $this->previous;
		} else {
			unset( $GLOBALS['wpdb'] );
		}
	}

	/** @dataProvider failed_reads */
	public function test_failed_reads_withhold_only_latest_snapshot_evidence( $shape, $error ) {
		$latest                    = 'partial' === $shape ? $this->latest_rows() : ( 'missing' === $shape ? array() : null );
		$this->db->responses       = array( $latest, $this->history_rows(), $latest, $this->history_rows() );
		$this->db->response_errors = array( $error, '', $error, '' );

		$result = $this->diagnostics->collect();
		$direct = $this->diagnostics->support_summary();

		$this->assert_read_sequence( 2 );
		$this->assertSame( '', $this->db->last_error, 'The independent history read replaces the database error state.' );
		$this->assertCount( 1, $result['recent'] );
		$this->assertSame( 42, $result['recent'][0]['site_id'] );

		foreach ( array( $result, $result['support'], $direct ) as $projection ) {
			foreach ( self::SNAPSHOT_COUNTS as $key ) {
				$this->assertArrayNotHasKey( $key, $projection['counts'] );
			}
			$this->assertFalse( $projection['latest_snapshot_data_available'] ?? true );
			$this->assertSame( 1, $projection['counts']['total_sites'] );
			$this->assertSame( 1, $projection['counts']['polling_ready'] );
			$this->assertSame( 1, $projection['counts']['attention_history']['records_with_history'] );
			$this->assertSame( 1, $projection['counts']['attention_history']['recently_recovered_records'] );
		}
		foreach ( array( $result['support'], $direct ) as $support ) {
			$this->assertSame( 42, $support['recent_safe'][0]['site_id'] );
			$this->assertSame( 30, $support['scheduler']['retention_days'] );
			$this->assertArrayHasKey( 'poll_schedule_state', $support['scheduler'] );
			$this->assertSame( 2, $support['logging']['event_count'] );
			$this->assertSame( 3, $support['actions']['total'] );
			$this->assertStringNotContainsString( 'Client 42', wp_json_encode( $support ) );
			$this->assertStringNotContainsString( 'internal-path', wp_json_encode( $support ) );
		}

		$html = $this->overview_html( $result );
		$this->assertSame( 1, substr_count( $html, self::NOTICE ) );
		$this->assertStringContainsString( 'role="alert"><p>' . self::NOTICE, $html );
		$this->assertStringNotContainsString( 'Status Distribution', $html );
		$this->assertStringNotContainsString( 'Restore Readiness Evidence', $html );
		$this->assertStringContainsString( 'Total dashboard records</th><td>1</td>', $html );
		$this->assertStringContainsString( 'Records with retained history</th><td>1</td>', $html );
		$this->assertStringContainsString( 'Recent poll outcomes', $html );
		$this->assertStringContainsString( 'Scheduler diagnostics', $html );
		$this->assertStringContainsString( 'History retention diagnostics', $html );
		$this->assertSame( $result['support'], $this->export_from( $html ) );
		$this->assertStringNotContainsString( 'internal-path', $html );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, wp_json_encode( $result ) );
	}

	public static function failed_reads() {
		return array(
			'non-array result' => array( 'invalid', '' ),
			'empty with error' => array( 'missing', self::PRIVATE_ERROR ),
			'rows with error'  => array( 'partial', self::PRIVATE_ERROR ),
		);
	}

	public function test_real_empty_and_recovered_reads_keep_normal_output() {
		$history                   = $this->history_rows();
		$this->db->responses       = array( array(), $history, $this->latest_rows(), $history, $this->latest_rows(), $history );
		$this->db->response_errors = array( '', '', self::PRIVATE_ERROR, '', '', '' );

		$empty     = $this->diagnostics->collect();
		$failed    = $this->diagnostics->collect();
		$recovered = $this->diagnostics->collect();
		$this->assert_read_sequence( 3 );

		$this->assertSame( array( 'not_reporting' => 1 ), $empty['support']['counts']['statuses'] );
		$this->assertSame( 0, $empty['support']['counts']['restore_readiness']['reporting_sites'] );
		$this->assertSame( array( 'working' => 1 ), $recovered['support']['counts']['statuses'] );
		$this->assertSame( 1, $recovered['support']['counts']['restore_readiness']['reporting_sites'] );
		foreach ( array( $empty, $recovered ) as $successful ) {
			$this->assertArrayNotHasKey( 'latest_snapshot_data_available', $successful['support'] );
			$html = $this->overview_html( $successful );
			$this->assertStringNotContainsString( self::NOTICE, $html );
			$this->assertStringContainsString( 'Status distribution diagnostics', $html );
			$this->assertStringContainsString( 'Restore readiness evidence diagnostics', $html );
			$this->assertSame( $successful['support'], $this->export_from( $html ) );
		}
		$this->assertFalse( $failed['latest_snapshot_data_available'] ?? true );
		$this->assertStringContainsString( self::NOTICE, $this->overview_html( $failed ) );
	}

	private function assert_read_sequence( $runs ) {
		$this->assertCount( 2 * $runs, $this->db->queries );
		foreach ( array_chunk( $this->db->queries, 2 ) as list( $latest, $history ) ) {
			$this->assertStringContainsString( 'MAX(id) AS latest_id', $latest );
			$this->assertStringContainsString( 'ORDER BY observed_at DESC, id DESC', $history );
		}
	}
}
