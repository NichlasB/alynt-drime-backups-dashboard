<?php
/**
 * Fleet history reporting regressions using the released single-site reader.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-test-bootstrap.php';
require_once __DIR__ . '/support/admin-page-diagnostics-overview-test-harness.php';
require_once __DIR__ . '/support/site-repository-wordpress-shims.php';
require_once __DIR__ . '/support/site-detail-snapshot-history-wpdb.php';

class DiagnosticsHistoryAvailabilityTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Test_Fixtures;

	private const PRIVATE_ERROR = 'Synthetic private fleet history SQL error';
	private const NOTICE = 'The dashboard could not read its attention and recovery history. Refresh Diagnostics to try again.';

	/**
	 * @dataProvider invalid_first_reads
	 */
	public function test_failed_site_read_withholds_the_aggregate_even_after_a_later_success( $rows, $error ) {
		$db = new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Snapshot_History_WPDB(
			array( array( $rows, $error ), array( $this->recovery_history(), '' ) )
		);
		$diagnostics = $this->fleet_diagnostics();
		$result      = $this->with_database( $db, static function () use ( $diagnostics ) {
			return $diagnostics->collect();
		} );

		$this->assert_history_queries( $db, array( array( 7, 10 ), array( 12, 10 ) ) );
		$this->assertSame( '', $db->last_error );
		$this->assertArrayNotHasKey( 'attention_history', $result['counts'], 'Partial evidence must not appear as a complete fleet count.' );
		$this->assertArrayNotHasKey( 'attention_history', $result['support']['counts'] );
		$this->assertSame( 'unavailable', $result['support']['summaries']['attention_history']['code'] );
		$this->assertSame( 2, $result['support']['counts']['total_sites'] );
		$this->assertSame( 30, $result['support']['scheduler']['retention_days'] );
		$this->assertArrayHasKey( 'logging', $result['support'] );
		$this->assertArrayHasKey( 'actions', $result['support'] );
		$this->assertArrayHasKey( 'recent_safe', $result['support'] );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, wp_json_encode( $result ) );

		$html = ( new Alynt_Drime_Backups_Dashboard_Diagnostics_Overview_Test_Harness() )->overview_html( $result );
		$this->assertStringContainsString( 'Attention / Recovery History</h3>', $html );
		$this->assertStringContainsString( 'role="alert"><p>' . self::NOTICE, $html );
		$this->assertSame( 1, substr_count( $html, self::NOTICE ) );
		$this->assertStringNotContainsString( 'No retained history yet', $html );
		$this->assertStringNotContainsString( 'Records with retained history', $html );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, $html );
		$this->assertStringContainsString( 'Site polling summary diagnostics', $html );
		$this->assertStringContainsString( 'Scheduler diagnostics', $html );
		$this->assertStringContainsString( 'History retention diagnostics', $html );
		$this->assertStringContainsString( 'Restore readiness evidence diagnostics', $html );
	}

	public static function invalid_first_reads() {
		return array(
			'non-array result' => array( false, '' ),
			'empty with error' => array( array(), self::PRIVATE_ERROR ),
			'rows with error'  => array( array( array( 'overall_status' => 'needs_attention' ), array( 'overall_status' => 'working' ) ), self::PRIVATE_ERROR ),
		);
	}

	public function test_genuine_empty_and_recovered_reads_keep_normal_output() {
		$history = $this->recovery_history();
		$db      = new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Snapshot_History_WPDB(
			array( array( array(), '' ), array( array(), '' ), array( array(), self::PRIVATE_ERROR ), array( $history, '' ), array( $history, '' ) )
		);
		$diagnostics = $this->fleet_diagnostics();

		list( $empty, $failure, $no_sites, $recovered ) = $this->with_database( $db, static function () use ( $diagnostics ) {
			return array(
				$diagnostics->collect(),
				$diagnostics->support_summary( array( array( 'id' => 7 ) ), array() ),
				$diagnostics->support_summary( array(), array() ),
				$diagnostics->collect(),
			);
		} );

		$this->assert_history_queries( $db, array( array( 7, 10 ), array( 12, 10 ), array( 7, 10 ), array( 7, 10 ), array( 12, 10 ) ) );
		$this->assertSame( 0, $empty['support']['counts']['attention_history']['records_with_history'] );
		$this->assertSame( 'no_retained_history', $empty['support']['summaries']['attention_history']['code'] );
		$this->assertSame( 'unavailable', $failure['summaries']['attention_history']['code'] );
		$this->assertArrayNotHasKey( 'attention_history', $failure['counts'] );
		$this->assertSame( 'no_retained_history', $no_sites['summaries']['attention_history']['code'] );
		$this->assertSame( 2, $recovered['support']['counts']['attention_history']['records_with_history'] );
		$this->assertSame( 2, $recovered['support']['counts']['attention_history']['recently_recovered_records'] );
		$this->assertSame( 'recent_recoveries_seen', $recovered['support']['summaries']['attention_history']['code'] );

		$harness = new Alynt_Drime_Backups_Dashboard_Diagnostics_Overview_Test_Harness();
		$this->assertStringContainsString( 'No retained history yet', $harness->overview_html( $empty ) );
		$html = $harness->overview_html( $recovered );
		$this->assertStringContainsString( 'Records with retained history</th><td>2</td>', $html );
		$this->assertStringNotContainsString( self::NOTICE, $html );
	}

	private function fleet_diagnostics() {
		$snapshots = $this->getMockBuilder( Alynt_Drime_Backups_Dashboard_Snapshot_Repository::class )->onlyMethods( array( 'latest_by_site_ids' ) )->getMock();
		$snapshots->method( 'latest_by_site_ids' )->willReturn( array() );
		return new Alynt_Drime_Backups_Dashboard_Diagnostics(
			new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Site_Repository( array( $this->site( 7 ), $this->site( 12 ) ) ),
			$snapshots,
			new Alynt_Drime_Backups_Dashboard_Status_Classifier(),
			null,
			new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Remote_Action_Repository()
		);
	}

	private function assert_history_queries( $db, array $expected_args ) {
		$this->assertSame( $expected_args, array_column( $db->history_queries, 1 ) );
		$this->assertSame( array_fill( 0, count( $expected_args ), ARRAY_A ), $db->history_formats );
		foreach ( $db->history_queries as $capture ) {
			$this->assertStringContainsString( 'WHERE dashboard_site_id = %d', $capture[0] );
			$this->assertStringContainsString( 'ORDER BY observed_at DESC, id DESC', $capture[0] );
			$this->assertStringEndsWith( 'LIMIT %d', $capture[0] );
		}
	}

	private function recovery_history() {
		return array( array( 'overall_status' => 'working' ), array( 'overall_status' => 'needs_attention' ) );
	}

	private function with_database( $database, $callback ) {
		$had_wpdb        = array_key_exists( 'wpdb', $GLOBALS );
		$previous        = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb'] = $database;
		try {
			return $callback();
		} finally {
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}
}
