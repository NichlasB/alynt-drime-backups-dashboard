<?php
/**
 * Local-removal count availability in Diagnostics and Support Copy.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-latest-snapshot-test-fixtures.php';
require_once __DIR__ . '/support/local-removal-count-wpdb-double.php';
require_once __DIR__ . '/support/diagnostics-local-removal-site-fixtures.php';

class DiagnosticsLocalRemovalAvailabilityTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Latest_Snapshot_Test_Fixtures;
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Local_Removal_Site_Fixtures;

	private const NOTICE = 'The dashboard could not read its local removal counts. Refresh Diagnostics to try again.';
	private const ERROR = 'Private synthetic count error from <internal-path>';

	/** @dataProvider failed_counts */
	public function test_failed_count_suppresses_partial_readiness_in_both_surfaces( $failed_count, $error ) {
		$db = new Alynt_Drime_Backups_Dashboard_Test_Local_Removal_Count_WPDB();

		$this->with_collector(
			$db,
			function ( $collector ) use ( $db, $failed_count, $error ) {
				$db->scalar_values = array_fill( 0, 6, '0' );
				$db->scalar_errors = array_fill( 0, 6, '' );
				$db->scalar_values[ $failed_count ] = '' === $error ? null : '23';
				$db->scalar_errors[ $failed_count ] = $error;
				$result = $collector->collect();

				$this->assert_reads( $db );
				$this->assertSame( '', $db->last_error );
				$this->assertSame( array( 'archived_records' => 2, 'counts_available' => false ), $result['counts']['local_removal'] );
				$this->assertSame( $result['counts']['local_removal'], $result['support']['counts']['local_removal'] );
				$this->assertSame( 2, $result['support']['counts']['total_sites'] );
				$this->assertArrayHasKey( 'attention_history', $result['support']['counts'] );
				$this->assertArrayHasKey( 'retention_days', $result['support']['scheduler'] );

				$html = $this->overview_html( $result );
				$this->assertStringContainsString( 'role="alert"><p>' . self::NOTICE, $html );
				$this->assertSame( 1, substr_count( $html, self::NOTICE ) );
				$this->assertStringContainsString( 'Archived records evaluated</th><td>2</td>', $html );
				$this->assertStringNotContainsString( 'Future-removal ready records', $html );
				$this->assertStringNotContainsString( 'Blocked retained records', $html );
				$this->assertStringNotContainsString( 'Retained snapshot rows', $html );
				$this->assertStringNotContainsString( 'internal-path', $html );
				$this->assertStringNotContainsString( 'internal-path', wp_json_encode( $result['support'] ) );
				$this->assertSame( $result['support'], $this->export_from( $html ) );

				$db->scalar_values = array_fill( 0, 6, '0' );
				$recovered = $collector->collect();
				$this->assertSame( 0, $recovered['counts']['local_removal']['retained_snapshot_rows'] );
				$this->assertSame( 2, $recovered['counts']['local_removal']['ready_records'] );
				$this->assertArrayNotHasKey( 'counts_available', $recovered['support']['counts']['local_removal'] );
				$this->assertStringNotContainsString( self::NOTICE, $this->overview_html( $recovered ) );
				$this->assertCount( 12, $db->scalar_queries );
			}
		);
	}

	public static function failed_counts() {
		return array(
			'snapshot count' => array( 0, self::ERROR ),
			'retained action count' => array( 1, self::ERROR ),
			'non-terminal count' => array( 2, '' ),
		);
	}

	public function test_verified_positive_counts_keep_readiness_available() {
		$db = new Alynt_Drime_Backups_Dashboard_Test_Local_Removal_Count_WPDB();
		$db->scalar_values = array( '2', '1', '0', '3', '4', '1' );
		$this->with_collector(
			$db,
			function ( $collector ) use ( $db ) {
				$result = $collector->collect();
				$this->assertSame( 5, $result['counts']['local_removal']['retained_snapshot_rows'] );
				$this->assertSame( 5, $result['counts']['local_removal']['retained_action_rows'] );
				$this->assertSame( 1, $result['counts']['local_removal']['ready_records'] );
				$this->assertSame( 1, $result['counts']['local_removal']['blocked_records'] );
				$this->assert_reads( $db );
				$this->assertStringNotContainsString( self::NOTICE, $this->overview_html( $result ) );
			}
		);
	}

	private function assert_reads( $db ) {
		$snapshots = $db->prefix . 'alynt_drime_dashboard_snapshots';
		$actions   = $db->prefix . 'alynt_drime_dashboard_actions';
		$reads     = array(
			"SELECT COUNT(*) FROM {$snapshots} WHERE dashboard_site_id = %d",
			"SELECT COUNT(*) FROM {$actions} WHERE dashboard_site_id = %d",
			"SELECT COUNT(*) FROM {$actions} WHERE dashboard_site_id = %d AND state IN ('queued_for_dispatch', 'accepted', 'running')",
		);
		$this->assertSame( array_merge( $reads, $reads ), $db->scalar_queries );
		$this->assertSame( array( array( 42 ), array( 42 ), array( 42 ), array( 43 ), array( 43 ), array( 43 ) ), array_column( $db->prepared, 'args' ) );
	}

	private function with_collector( $db, callable $assertions ) {
		$had_wpdb = array_key_exists( 'wpdb', $GLOBALS );
		$previous = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb'] = $db;
		try {
			$actions = $this->createPartialMock( Alynt_Drime_Backups_Dashboard_Remote_Action_Repository::class, array( 'support_summary' ) );
			$actions->method( 'support_summary' )->willReturn( array() );
			$log = $this->createMock( Alynt_Drime_Backups_Dashboard_Event_Log::class );
			$sites = new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Site_Repository(
				array( $this->archived_revoked_site( 42, '2026-09-19 18:30:00' ), $this->archived_revoked_site( 43, '2026-09-19 18:30:00' ) )
			);
			$snapshots = $this->createPartialMock( Alynt_Drime_Backups_Dashboard_Snapshot_Repository::class, array( 'latest_by_site_ids' ) );
			$snapshots->method( 'latest_by_site_ids' )->willReturn( array() );
			$assertions( new Alynt_Drime_Backups_Dashboard_Diagnostics( $sites, $snapshots, null, $log, $actions ) );
		} finally {
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}
}
