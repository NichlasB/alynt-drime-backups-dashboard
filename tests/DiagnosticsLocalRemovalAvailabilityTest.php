<?php
/**
 * Local-removal count availability in Diagnostics and Support Copy.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-latest-snapshot-test-fixtures.php';
require_once __DIR__ . '/support/count-batch-wpdb-double.php';
require_once __DIR__ . '/support/diagnostics-local-removal-site-fixtures.php';

class DiagnosticsLocalRemovalAvailabilityTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Latest_Snapshot_Test_Fixtures;
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Local_Removal_Site_Fixtures;

	private const NOTICE = 'The dashboard could not read its local removal counts. Refresh Diagnostics to try again.';
	private const ERROR = 'Private synthetic count error from <internal-path>';

	/** @dataProvider failed_counts */
	public function test_failed_count_suppresses_partial_readiness_in_both_surfaces( $failed_count, $error ) {
		$db = new Alynt_Drime_Backups_Dashboard_Test_Count_Batch_WPDB();

		$this->with_collector(
			$db,
			function ( $collector ) use ( $db, $failed_count, $error ) {
				$db->responses = array( array(), array(), array(), array() );
				$db->responses[ $failed_count ] = array( array( 'dashboard_site_id' => 42, 'row_count' => '99' ) );
				$db->response_errors = array_fill( 0, 4, '' );
				$db->response_errors[ $failed_count ] = self::ERROR;
				// The first scalar fallback is unreadable, even with a value attached.
				// The later scalar and grouped reads must not clear that outcome.
				$db->fallback_values = array( '' === $error ? null : '23', '0' );
				$db->fallback_errors = array( $error, '' );
				$result = $collector->collect();

				$this->assertCount( 4, $db->queries );
				$this->assertCount( 2, $db->fallback_queries );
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

				$db->responses = array( array(), array(), array(), array() );
				$recovered = $collector->collect();
				$this->assertSame( 0, $recovered['counts']['local_removal']['retained_snapshot_rows'] );
				$this->assertSame( 2, $recovered['counts']['local_removal']['ready_records'] );
				$this->assertArrayNotHasKey( 'counts_available', $recovered['support']['counts']['local_removal'] );
				$this->assertStringNotContainsString( self::NOTICE, $this->overview_html( $recovered ) );
				$this->assertCount( 2, $db->fallback_queries, 'The healthy read does not add a fallback.' );
			}
		);
	}

	public static function failed_counts() {
		return array(
			'snapshot count' => array( 1, self::ERROR ),
			'retained action count' => array( 2, self::ERROR ),
			'non-terminal count' => array( 3, '' ),
		);
	}

	public function test_verified_existing_fallback_keeps_counts_available() {
		$db = new Alynt_Drime_Backups_Dashboard_Test_Count_Batch_WPDB();
		$db->responses = array( array(), array( array( 'dashboard_site_id' => 42, 'row_count' => '99' ) ), array(), array() );
		$db->response_errors = array( '', self::ERROR );
		$db->fallback_values = array( '2', '3' );
		$this->with_collector(
			$db,
			function ( $collector ) use ( $db ) {
				$result = $collector->collect();
				$this->assertSame( 5, $result['counts']['local_removal']['retained_snapshot_rows'] );
				$this->assertSame( 2, $result['counts']['local_removal']['ready_records'] );
				$this->assertCount( 4, $db->queries );
				$this->assertCount( 2, $db->fallback_queries );
				$this->assertStringNotContainsString( self::NOTICE, $this->overview_html( $result ) );
			}
		);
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
			$assertions( new Alynt_Drime_Backups_Dashboard_Diagnostics( $sites, null, null, $log, $actions ) );
		} finally {
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}
}
