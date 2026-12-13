<?php
/**
 * Fleet history reporting regressions using an in-memory wpdb collaborator.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-test-bootstrap.php';
require_once __DIR__ . '/support/admin-page-diagnostics-overview-test-harness.php';
require_once __DIR__ . '/support/count-batch-wpdb-double.php';

class DiagnosticsHistoryAvailabilityTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Test_Fixtures;

	private const PRIVATE_ERROR = 'Synthetic private fleet history SQL error';
	private const NOTICE = 'The dashboard could not read its attention and recovery history. Refresh Diagnostics to try again.';

	/**
	 * @dataProvider invalid_first_batches
	 */
	public function test_failed_first_batch_is_unavailable_even_when_the_tail_succeeds( $first_batch, $error ) {
		$db                  = new Alynt_Drime_Backups_Dashboard_Test_Count_Batch_WPDB();
		$tail                = $this->recovery_history( 51 );
		$db->responses       = array( array(), $first_batch, $tail );
		$db->response_errors = array( '', $error, '' );
		$diagnostics         = $this->fleet_diagnostics();

		$result = $this->with_database( $db, static function () use ( $diagnostics ) {
			return $diagnostics->collect();
		} );

		$this->assertCount( 3, $db->queries ); // One latest query and two history queries, including the tail.
		$this->assertCount( 100, $db->prepared[1]['args'] );
		$this->assertSame( array( 51, 10 ), $db->prepared[2]['args'] );
		$this->assertSame( '', $db->last_error );
		$this->assertArrayNotHasKey( 'attention_history', $result['counts'], 'Partial evidence must not appear as a complete fleet count.' );
		$this->assertSame( 51, $result['counts']['total_sites'] );
		$this->assertArrayNotHasKey( 'attention_history', $result['support']['counts'] );
		$this->assertSame( 'unavailable', $result['support']['summaries']['attention_history']['code'] );
		$this->assertSame( 51, $result['support']['counts']['total_sites'] );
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

	public static function invalid_first_batches() {
		return array(
			'non-array result' => array( false, '' ),
			'empty with error' => array( array(), self::PRIVATE_ERROR ),
			'rows with error'  => array(
				array(
					array( 'dashboard_site_id' => 1, 'overall_status' => 'needs_attention' ),
					array( 'dashboard_site_id' => 1, 'overall_status' => 'working' ),
				),
				self::PRIVATE_ERROR,
			),
		);
	}

	public function test_genuine_empty_and_recovered_reads_keep_normal_output() {
		$db                  = new Alynt_Drime_Backups_Dashboard_Test_Count_Batch_WPDB();
		$db->responses       = array( array(), array(), array(), array(), array(), $this->recovery_history( 1 ), $this->recovery_history( 51 ) );
		$db->response_errors = array( '', '', '', self::PRIVATE_ERROR, '', '', '' );
		$diagnostics         = $this->fleet_diagnostics();

		list( $empty, $failure, $no_sites, $recovered ) = $this->with_database( $db, static function () use ( $diagnostics ) {
			return array(
				$diagnostics->collect(),
				$diagnostics->support_summary( array( array( 'id' => 1 ) ), array() ),
				$diagnostics->support_summary( array(), array() ),
				$diagnostics->collect(),
			);
		} );

		$this->assertCount( 7, $db->queries );
		$this->assertSame( 0, $empty['support']['counts']['attention_history']['records_with_history'] );
		$this->assertSame( 'no_retained_history', $empty['support']['summaries']['attention_history']['code'] );
		$this->assertSame( 'unavailable', $failure['summaries']['attention_history']['code'] );
		$this->assertArrayNotHasKey( 'attention_history', $failure['counts'] );
		$this->assertSame( $empty['support']['counts']['attention_history'], $no_sites['counts']['attention_history'] );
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
		$sites = array();
		foreach ( range( 1, 51 ) as $id ) {
			$sites[] = $this->site( $id );
		}
		return new Alynt_Drime_Backups_Dashboard_Diagnostics(
			new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Site_Repository( $sites ),
			new Alynt_Drime_Backups_Dashboard_Snapshot_Repository(),
			new Alynt_Drime_Backups_Dashboard_Status_Classifier(),
			null,
			new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Remote_Action_Repository()
		);
	}

	private function recovery_history( $site_id ) {
		return array(
			array( 'dashboard_site_id' => $site_id, 'overall_status' => 'working' ),
			array( 'dashboard_site_id' => $site_id, 'overall_status' => 'needs_attention' ),
		);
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
