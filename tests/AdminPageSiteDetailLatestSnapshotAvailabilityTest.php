<?php
/**
 * Site Detail latest-snapshot availability through the real repository and render path.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/site-repository-wordpress-shims.php';
require_once __DIR__ . '/support/admin-page-polling-state-rendering-bootstrap.php';
require_once __DIR__ . '/support/admin-page-site-detail-lookup-test-harness.php';
require_once __DIR__ . '/support/admin-page-request-backup-rendering-fixtures.php';
require_once __DIR__ . '/support/site-detail-snapshot-history-wpdb.php';

class AdminPageSiteDetailLatestSnapshotAvailabilityTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Request_Backup_Rendering_Fixtures;

	private const NOTICE = 'Latest snapshot evidence is unavailable. Reload this page to try again.';
	private const PRIVATE_ERROR = 'Private latest snapshot query error';
	private const LATEST_SQL = 'SELECT * FROM tenant_42_alynt_drime_dashboard_snapshots WHERE dashboard_site_id = %d ORDER BY id DESC LIMIT 1';

	/** @dataProvider failed_latest_reads */
	public function test_failed_latest_read_withholds_only_dependent_output( $with_row ) {
		$row = $with_row ? $this->latest_row() : null;
		$db  = $this->db( array( array( $row, self::PRIVATE_ERROR ) ) );
		$classifier = $this->createMock( Alynt_Drime_Backups_Dashboard_Status_Classifier::class );
		$classifier->expects( $this->never() )->method( 'classify' );
		$classifier->method( 'label' )->willReturn( 'Historical status' );
		$harness = $this->harness( $classifier );
		$html    = $harness->render( 42, $db );

		$this->assertSame( 1, substr_count( $html, 'role="alert"><p>' . self::NOTICE ) );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, $html );
		$this->assertStringNotContainsString( 'adbd-status-summary', $html );
		$this->assertStringNotContainsString( 'value="request_backup_now"', $html );
		$this->assertStringNotContainsString( 'The latest client report does not advertise', $html );
		$this->assertStringNotContainsString( 'value="generate_action_opt_in_token"', $html );
		foreach ( array( 'Probe site', 'data-test-check-status', 'Polling and Credential State', 'Recent Status History', 'Remote Action History', 'Review Local Revocation' ) as $independent ) {
			$this->assertStringContainsString( $independent, $html );
		}
		$this->assertSame( array( array( array( 'category' => 'working', 'label' => 'Historical status' ) ) ), $harness->calls['status_badge'] );
		foreach ( array( 'render_schedule_management_panel', 'render_cleanup_preview_panel', 'render_restore_readiness_panel', 'render_latest_snapshot_summary' ) as $dependent ) {
			$this->assertArrayNotHasKey( $dependent, $harness->calls );
		}
		$this->assertArrayHasKey( 'render_archive_record_panel', $harness->calls );
		$this->assertArrayHasKey( 'render_polling_pause_panel', $harness->calls );
		$this->assertNull( $harness->calls['render_source_policy_panel'][0][1] );
		$this->assertTrue( $harness->calls['render_source_policy_panel'][0][2] );
		$this->assertSame( '', $db->last_error, 'Successful history read cleared the database error.' );
		$this->assertSame( array( array( self::LATEST_SQL, array( 42 ) ) ), $db->latest_queries );
		$this->assertCount( 1, $db->history_queries );
	}

	public static function failed_latest_reads() {
		return array( 'null with error' => array( false ), 'capable row with error' => array( true ) );
	}

	public function test_missing_and_recovered_latest_reads_keep_normal_output() {
		$row = $this->latest_row();
		$db  = $this->db( array( array( null, '' ), array( null, self::PRIVATE_ERROR ), array( $row, '' ) ) );
		$classifier = $this->createMock( Alynt_Drime_Backups_Dashboard_Status_Classifier::class );
		$classifier->expects( $this->exactly( 2 ) )->method( 'classify' )->willReturnCallback(
			static function ( $site, $snapshot ) {
				return array( 'category' => 'working', 'message' => null === $snapshot ? 'Genuine empty report' : 'Latest report loaded' );
			}
		);
		$harness = $this->harness( $classifier );
		$empty   = $harness->render( 42, $db );
		$this->assertStringContainsString( 'Genuine empty report', $empty );
		$this->assertStringContainsString( 'value="generate_action_opt_in_token"', $empty );
		$this->assertStringNotContainsString( self::NOTICE, $empty );
		$this->assertNull( $harness->calls['render_latest_snapshot_summary'][0][0] );

		$this->assertStringContainsString( self::NOTICE, $harness->render( 42, $db ) );

		$recovered = $harness->render( 42, $db );
		$this->assertStringContainsString( 'Latest report loaded', $recovered );
		$this->assertStringContainsString( 'value="request_backup_now"', $recovered );
		$this->assertStringNotContainsString( self::NOTICE, $recovered );
		$this->assertArrayHasKey( 'status_badge', $harness->calls );
		$this->assertSame( $row['id'], $harness->calls['render_latest_snapshot_summary'][0][0]['id'] );
		$this->assertSame( array_fill( 0, 3, array( self::LATEST_SQL, array( 42 ) ) ), $db->latest_queries );
		$this->assertCount( 3, $db->history_queries );
	}

	public function test_single_reader_preserves_its_return_and_isolates_outcomes() {
		$row        = $this->latest_row();
		$db         = $this->db( array( array( $row, self::PRIVATE_ERROR ), array( null, '' ) ) );
		$repository = new Alynt_Drime_Backups_Dashboard_Snapshot_Repository();
		$had_wpdb   = array_key_exists( 'wpdb', $GLOBALS );
		$previous   = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb'] = $db;
		try {
			$this->assertSame( $row['id'], $repository->latest_for_site( 42 )['id'] );
			$this->assertTrue( $repository->last_single_latest_read_failed() );
			$this->assertFalse( $repository->last_latest_read_failed() );
			$repository->recent_for_site( 42 );
			$this->assertFalse( $repository->last_recent_history_read_failed() );
			$this->assertTrue( $repository->last_single_latest_read_failed() );

			$db->fleet_error = self::PRIVATE_ERROR;
			$repository->latest_by_site_ids( array( 42 ) );
			$this->assertTrue( $repository->last_latest_read_failed() );
			$this->assertNull( $repository->latest_for_site( 42 ) );
			$this->assertFalse( $repository->last_single_latest_read_failed() );
			$this->assertTrue( $repository->last_latest_read_failed() );
		} finally {
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}

	private function latest_row() {
		$snapshot = $this->request_backup_snapshot();
		return array( 'id' => 51, 'payload_json' => wp_json_encode( $snapshot['decoded_payload'] ) );
	}

	private function db( array $latest ) {
		$site = $this->request_backup_site( array( 'id' => 42 ) );
		$history = array( array( 'id' => 50, 'observed_at' => '2026-10-13 12:00:00', 'overall_status' => 'working' ) );
		return new Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Snapshot_History_WPDB( array_fill( 0, count( $latest ), array( $history, '' ) ), $latest, $site );
	}

	private function harness( $classifier ) {
		$actions = $this->createMock( Alynt_Drime_Backups_Dashboard_Remote_Action_Repository::class );
		$actions->method( 'recent_for_site' )->willReturn( array( $this->request_backup_history_row() ) );
		$renderer = new Alynt_Drime_Backups_Dashboard_Polling_State_Rendering_Test_Harness();

		return new Alynt_Drime_Backups_Dashboard_Site_Detail_Lookup_Test_Harness(
			new Alynt_Drime_Backups_Dashboard_Snapshot_Repository(),
			$actions,
			$classifier,
			array( $renderer, 'request_backup_panel_html' )
		);
	}
}
