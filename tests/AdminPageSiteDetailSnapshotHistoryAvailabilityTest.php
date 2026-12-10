<?php
/**
 * Site Detail snapshot-history availability through the real reader and panels.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/site-repository-wordpress-shims.php';
require_once __DIR__ . '/support/admin-page-polling-state-rendering-wordpress-shims.php';
require_once __DIR__ . '/support/admin-page-site-detail-lookup-test-harness.php';
require_once __DIR__ . '/support/site-detail-snapshot-history-wpdb.php';

class AdminPageSiteDetailSnapshotHistoryAvailabilityTest extends TestCase {
	private const UNAVAILABLE = 'The dashboard could not read this site’s snapshot history. Reload this page to try again.';
	private const EMPTY_HISTORY = 'No status history is available yet.';
	private const EMPTY_TRANSITIONS = 'No recent attention or recovery transitions are available in the retained snapshot window.';
	private const PRIVATE_ERROR = 'Synthetic private snapshot-history SQL failure';

	/**
	 * @dataProvider failed_history_reads
	 */
	public function test_failed_read_shows_one_notice_instead_of_either_history_panel( $rows, $error ) {
		$db   = new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Snapshot_History_WPDB( array( array( $rows, $error ) ) );
		$html = $this->harness( $db, 1 )->render( 42, $db );

		$this->assertSame( 1, substr_count( $html, 'role="alert"><p>' . self::UNAVAILABLE ) );
		$this->assertStringNotContainsString( self::EMPTY_HISTORY, $html );
		$this->assertStringNotContainsString( self::EMPTY_TRANSITIONS, $html );
		$this->assertStringNotContainsString( 'Queue 901', $html );
		$this->assertStringNotContainsString( 'Recent Status History', $html );
		$this->assertStringNotContainsString( 'Attention / Recovery History', $html );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, $html );
		$this->assertStringContainsString( 'Probe site', $html );
		$this->assertStringContainsString( 'data-test-check-status', $html );
		$this->assertSame( '', $db->last_error );
		$this->assertHistoryQueries( $db, 1 );
	}

	public static function failed_history_reads() {
		return array(
			'empty result with error'     => array( array(), self::PRIVATE_ERROR ),
			'null result with error'      => array( null, self::PRIVATE_ERROR ),
			'populated result with error' => array( self::history(), self::PRIVATE_ERROR ),
			'non-array result'            => array( false, '' ),
		);
	}

	public function test_genuine_empty_and_later_populated_reads_keep_their_normal_panels() {
		$db = new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Snapshot_History_WPDB(
			array(
				array( array(), '' ),
				array( array(), self::PRIVATE_ERROR ),
				array( self::history(), '' ),
			)
		);
		$harness = $this->harness( $db, 3 );

		$empty = $harness->render( 42, $db );
		$this->assertStringContainsString( self::EMPTY_HISTORY, $empty );
		$this->assertStringContainsString( self::EMPTY_TRANSITIONS, $empty );
		$this->assertStringNotContainsString( self::UNAVAILABLE, $empty );

		$this->assertStringContainsString( self::UNAVAILABLE, $harness->render( 42, $db ) );

		$recovered = $harness->render( 42, $db );
		$this->assertStringNotContainsString( self::UNAVAILABLE, $recovered );
		$this->assertStringNotContainsString( self::EMPTY_HISTORY, $recovered );
		$this->assertStringNotContainsString( self::EMPTY_TRANSITIONS, $recovered );
		$this->assertStringContainsString( 'Recent Status History', $recovered );
		$this->assertStringContainsString( 'Attention / Recovery History', $recovered );
		$this->assertStringContainsString( 'Recovered from Needs attention to Working.', $recovered );
		$this->assertStringContainsString( 'Queue 901', $recovered );
		$this->assertHistoryQueries( $db, 3 );
	}

	public function test_reader_keeps_array_return_limits_and_its_own_last_read_state() {
		$repository = new Alynt_Drime_Backups_Dashboard_Snapshot_Repository();
		$db = new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Snapshot_History_WPDB(
			array(
				array( self::history(), self::PRIVATE_ERROR ),
				array( array(), '' ),
			)
		);
		$had_wpdb = array_key_exists( 'wpdb', $GLOBALS );
		$previous = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb'] = $db;
		try {
			$this->assertSame( self::history(), $repository->recent_for_site( 42, 500 ) );
			$db->last_error = '';
			$this->assertTrue( $repository->last_recent_history_read_failed() );
			$this->assertSame( array(), $repository->recent_for_site( 0 ) );
			$this->assertFalse( $repository->last_recent_history_read_failed() );
			$this->assertSame( array(), $repository->recent_for_site( 42, 0 ) );
			$db->last_error = 'unrelated later query';
			$this->assertFalse( $repository->last_recent_history_read_failed() );
			$this->assertSame( array( array( 42, 50 ), array( 42, 1 ) ), array_column( $db->history_queries, 1 ) );
		} finally {
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}

	private function assertHistoryQueries( $db, $count ) {
		$this->assertCount( $count, $db->history_queries );
		$this->assertSame( array_fill( 0, $count, ARRAY_A ), $db->history_formats );
		foreach ( $db->history_queries as list( $sql, $args ) ) {
			$this->assertStringContainsString( 'FROM tenant_42_alynt_drime_dashboard_snapshots', $sql );
			$this->assertStringContainsString( 'WHERE dashboard_site_id = %d', $sql );
			$this->assertStringContainsString( 'ORDER BY observed_at DESC, id DESC', $sql );
			$this->assertStringContainsString( 'LIMIT %d', $sql );
			$this->assertSame( array( 42, 10 ), $args );
		}
	}

	private static function history() {
		return array(
			array( 'id' => 51, 'observed_at' => '2026-10-13 12:00:00', 'overall_status' => 'working', 'queue_count' => 901 ),
			array( 'id' => 50, 'observed_at' => '2026-10-13 11:45:00', 'overall_status' => 'needs_attention' ),
		);
	}

	private function harness( $db, $renders ) {
		$actions = $this->createMock( Alynt_Drime_Backups_Dashboard_Remote_Action_Repository::class );
		$actions->expects( $this->exactly( $renders ) )->method( 'recent_for_site' )->with( 42, 10 )->willReturnCallback(
			static function () use ( $db ) {
				$db->last_error = '';
				return array();
			}
		);
		$classifier = $this->createMock( Alynt_Drime_Backups_Dashboard_Status_Classifier::class );
		$classifier->method( 'classify' )->willReturn( array( 'message' => 'Record loaded', 'category' => 'revoked' ) );
		$classifier->method( 'label' )->willReturnMap( array( array( 'working', 'Working' ), array( 'needs_attention', 'Needs attention' ) ) );

		return new Alynt_Drime_Backups_Dashboard_Site_Detail_Lookup_Test_Harness(
			new Alynt_Drime_Backups_Dashboard_Snapshot_Repository(),
			$actions,
			$classifier
		);
	}
}
