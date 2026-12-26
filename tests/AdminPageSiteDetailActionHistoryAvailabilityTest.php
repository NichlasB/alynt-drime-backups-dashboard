<?php
/**
 * Site Detail remote-action history availability through the real reader and renderer.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/site-repository-wordpress-shims.php';
require_once __DIR__ . '/support/admin-page-polling-state-rendering-bootstrap.php';
require_once __DIR__ . '/support/admin-page-site-detail-lookup-test-harness.php';
require_once __DIR__ . '/support/site-detail-action-history-wpdb.php';

class AdminPageSiteDetailActionHistoryAvailabilityTest extends TestCase {
	private const UNAVAILABLE = 'The dashboard could not read this site’s remote action history. Reload this page to try again.';
	private const EMPTY_HISTORY = 'No V2 remote action requests are stored for this site yet.';
	private const NO_MATCH = 'No remote action requests match the current filters.';
	private const PRIVATE_ERROR = 'Synthetic private action-history SQL error';
	private const ROW = 'Verified scan result';

	/**
	 * @dataProvider failed_history_reads
	 */
	public function test_failed_reads_do_not_look_empty_or_render_rows( $rows, $error, $filter, $later_error ) {
		$db              = new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Action_History_WPDB( array( array( $rows, $error ) ) );
		$db->later_error = $later_error;
		$html            = $this->harness( $db )->render( 42, $db, $filter );

		$this->assertStringContainsString( '<h4 id="adbd-remote-action-history">Remote Action History</h4>', $html );
		$this->assertSame( 1, substr_count( $html, 'role="alert"><p>' . self::UNAVAILABLE ) );
		$this->assertStringNotContainsString( self::EMPTY_HISTORY, $html );
		$this->assertStringNotContainsString( self::NO_MATCH, $html );
		$this->assertStringNotContainsString( self::ROW, $html );
		$this->assertStringNotContainsString( 'Filter History', $html );
		$this->assertStringNotContainsString( '<tbody>', $html );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, $html );
		$this->assertStringContainsString( 'value="generate_action_opt_in_token"', $html );
		$this->assertSame( 1, $db->later_reads );
		$this->assertSame( $later_error, $db->last_error );
		$this->assertHistoryQueries( $db, array( array( 42, 10 ) ) );
	}

	public static function failed_history_reads() {
		return array(
			'empty result with error' => array( array(), self::PRIVATE_ERROR, array(), '' ),
			'null result with error'  => array( null, self::PRIVATE_ERROR, array(), '' ),
			'rows with error'         => array( self::history(), self::PRIVATE_ERROR, array(), '' ),
			'active no-match filter'  => array( self::history(), self::PRIVATE_ERROR, array( 'adbd_history_state' => 'failed' ), '' ),
			'non-array result'        => array( false, '', array(), 'unrelated later query' ),
		);
	}

	public function test_empty_populated_and_filtered_no_match_are_not_failures_and_recover() {
		$db = new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Action_History_WPDB(
			array( array( array(), '' ), array( null, self::PRIVATE_ERROR ), array( self::history(), '' ), array( self::history(), '' ) )
		);
		$harness = $this->harness( $db );

		$db->later_error = 'unrelated later query';
		$empty           = $harness->render( 42, $db );
		$this->assertStringContainsString( self::EMPTY_HISTORY, $empty );
		$this->assertStringNotContainsString( self::UNAVAILABLE, $empty );

		$this->assertStringContainsString( self::UNAVAILABLE, $harness->render( 42, $db ) );

		$populated = $harness->render( 42, $db );
		$this->assertStringContainsString( self::ROW, $populated );
		$this->assertStringNotContainsString( self::EMPTY_HISTORY, $populated );
		$this->assertStringNotContainsString( self::UNAVAILABLE, $populated );

		$no_match = $harness->render( 42, $db, array( 'adbd_history_state' => 'failed' ) );
		$this->assertStringContainsString( self::NO_MATCH, $no_match );
		$this->assertStringContainsString( 'Showing 0 of 1 remote action requests.', $no_match );
		$this->assertStringNotContainsString( self::ROW, $no_match );
		$this->assertStringNotContainsString( self::UNAVAILABLE, $no_match );
		$this->assertSame( 4, $db->later_reads );
		$this->assertHistoryQueries( $db, array_fill( 0, 4, array( 42, 10 ) ) );
	}

	public function test_repository_preserves_return_values_limits_and_query_local_failure() {
		$db = new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Action_History_WPDB(
			array( array( self::history(), self::PRIVATE_ERROR ), array( array(), '' ) )
		);
		$repository = new Alynt_Drime_Backups_Dashboard_Remote_Action_Repository();
		$had_wpdb    = array_key_exists( 'wpdb', $GLOBALS );
		$previous    = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb'] = $db;
		try {
			$this->assertSame( self::history(), $repository->recent_for_site( 42, 500 ) );
			$db->get_row( 'later_local_read', ARRAY_A );
			$this->assertTrue( $repository->last_recent_history_read_failed() );
			$this->assertSame( array(), $repository->recent_for_site( 0 ) );
			$this->assertFalse( $repository->last_recent_history_read_failed() );
			$this->assertSame( array(), $repository->recent_for_site( 42, 0 ) );
			$db->later_error = 'unrelated later query';
			$db->get_row( 'later_local_read', ARRAY_A );
			$this->assertFalse( $repository->last_recent_history_read_failed() );
			$this->assertHistoryQueries( $db, array( array( 42, 50 ), array( 42, 1 ) ) );
		} finally {
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}

	private function assertHistoryQueries( $db, array $expected_args ) {
		$this->assertSame( $expected_args, array_column( $db->history_queries, 1 ) );
		$this->assertSame( array_fill( 0, count( $expected_args ), ARRAY_A ), $db->history_formats );
		foreach ( $db->history_queries as list( $sql ) ) {
			$this->assertStringContainsString( 'FROM tenant_42_alynt_drime_dashboard_actions', $sql );
			$this->assertStringContainsString( 'WHERE dashboard_site_id = %d', $sql );
			$this->assertStringContainsString( 'ORDER BY requested_at DESC, id DESC', $sql );
			$this->assertStringContainsString( 'LIMIT %d', $sql );
		}
	}

	private static function history() {
		return array( array( 'id' => 51, 'action_type' => 'scan_upload_now', 'state' => 'succeeded', 'client_result_summary' => self::ROW ) );
	}

	private function harness( $db ) {
		$classifier = $this->createMock( Alynt_Drime_Backups_Dashboard_Status_Classifier::class );
		$classifier->method( 'classify' )->willReturn( array( 'message' => 'Record loaded', 'category' => 'working' ) );
		$renderer  = new Alynt_Drime_Backups_Dashboard_Polling_State_Rendering_Test_Harness();
		$snapshots = $this->createMock( Alynt_Drime_Backups_Dashboard_Snapshot_Repository::class );
		$snapshots->method( 'recent_for_site' )->willReturn( array() );

		return new Alynt_Drime_Backups_Dashboard_Site_Detail_Lookup_Test_Harness(
			$snapshots,
			new Alynt_Drime_Backups_Dashboard_Remote_Action_Repository(),
			$classifier,
			static function ( ...$args ) use ( $db, $renderer ) {
				$db->get_row( 'later_local_read', ARRAY_A );
				return $renderer->request_backup_panel_html( ...$args );
			}
		);
	}
}
