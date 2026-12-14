<?php
/**
 * Fleet latest-snapshot read availability in Sites and Attention.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/admin-page-sites-list-test-harness.php';
require_once __DIR__ . '/support/site-list-read-wpdb.php';

class AdminPageLatestSnapshotReadAvailabilityTest extends TestCase {
	private const NOTICE = 'Latest snapshot evidence is unavailable. Reload this page to try again.';
	private const ERROR = 'synthetic private SQL with <private-path>';

	private $previous;
	private $had_wpdb;
	private $previous_get;
	private $db;
	private $snapshots;

	protected function setUp(): void {
		$this->had_wpdb     = array_key_exists( 'wpdb', $GLOBALS );
		$this->previous     = $GLOBALS['wpdb'] ?? null;
		$this->previous_get = $_GET;
		$this->db           = new Alynt_Drime_Backups_Dashboard_Test_Site_List_Read_WPDB();
		$GLOBALS['wpdb']    = $this->db;
		$this->snapshots    = new Alynt_Drime_Backups_Dashboard_Snapshot_Repository();
		$_GET               = array();
	}

	protected function tearDown(): void {
		if ( $this->had_wpdb ) {
			$GLOBALS['wpdb'] = $this->previous;
		} else {
			unset( $GLOBALS['wpdb'] );
		}
		$_GET = $this->previous_get;
	}

	/** @dataProvider failed_reads */
	public function test_failed_reads_keep_sites_visible_without_fabricating_health( $rows, $error ) {
		$this->db->responses = array( array( $rows, $error ) );
		$harness             = $this->harness();
		$this->assert_failed_view( $harness );
		$this->assertTrue( $this->snapshots->last_latest_read_failed() );
		$this->assertCount( 1, $this->db->queries );
		$this->assertStringContainsString( 'MAX(id) AS latest_id', $this->db->queries[0] );
	}

	public static function failed_reads() {
		return array(
			'empty-with-error'   => array( array(), self::ERROR ),
			'partial-with-error' => array( array( self::snapshot_row() ), self::ERROR ),
			'non-array'          => array( null, '' ),
		);
	}

	public function test_failure_stays_in_its_view_when_the_repository_recovers() {
		$this->db->responses = array( array( array(), self::ERROR ), array( array( self::snapshot_row() ), '' ), array( array(), '' ) );
		$failed              = $this->harness();
		$failed->context_for( 'visible' );

		$populated = $this->harness()->context_for( 'visible' );
		$this->assertSame( 119, $populated['snapshots'][42]['id'] );
		$this->assertSame( 0, $populated['snapshots'][42]['decoded_payload']['queue_count'] );
		$this->assertFalse( $this->snapshots->last_latest_read_failed() );
		$this->assert_failed_view( $failed );

		$empty = $this->harness();
		$this->assertStringContainsString( 'No validated snapshot is stored yet.', $empty->sites_html() );
		$this->assertStringContainsString( 'No status snapshot has been received yet.', $empty->attention_html() );
		$this->assertStringNotContainsString( self::NOTICE, $empty->sites_html() );
		$this->assertSame( 1, $empty->attention_count_for_test() );
		$this->assertStringContainsString( 'adbd-tab-count', $empty->tabs_html() );
		$this->assertCount( 3, $this->db->queries );
	}

	public function test_empty_request_clears_the_flag_without_querying_or_changing_the_array_contract() {
		$this->db->responses = array( array( array( self::snapshot_row() ), self::ERROR ) );
		$rows = $this->snapshots->latest_by_site_ids( array( 42 ) );
		$this->assertSame( array( 42 ), array_keys( $rows ) );
		$this->assertTrue( $this->snapshots->last_latest_read_failed() );
		$this->assertSame( array(), $this->snapshots->latest_by_site_ids( array() ) );
		$this->assertFalse( $this->snapshots->last_latest_read_failed() );
		$this->assertCount( 1, $this->db->queries );
	}

	private function assert_failed_view( $harness ) {
		$this->assertSame( array(), $harness->context_for( 'visible' )['snapshots'] );
		$sites     = $harness->sites_html();
		$attention = $harness->attention_html();
		foreach ( array( $sites, $attention ) as $html ) {
			$this->assertSame( 1, substr_count( $html, self::NOTICE ) );
			$this->assertStringContainsString( 'role="alert"', $html );
			$this->assertStringNotContainsString( 'private SQL', $html );
			$this->assertStringNotContainsString( 'private-path', $html );
			$this->assertStringNotContainsString( 'No validated snapshot is stored yet.', $html );
			$this->assertStringNotContainsString( 'No status snapshot has been received yet.', $html );
			$this->assertStringNotContainsString( 'No active sites currently need attention', $html );
			$this->assertStringNotContainsString( 'adbd-metrics', $html );
		}
		$this->assertStringContainsString( 'Synthetic Site', $sites );
		$this->assertStringContainsString( 'site_id=42', $sites );
		$this->assertStringContainsString( 'adbd-check-now-stub', $sites );
		$this->assertStringNotContainsString( 'adbd-attention-list', $attention );
		$this->assertSame( array(), $harness->context_for( 'visible' )['statuses'] );
		$this->assertNull( $harness->attention_count_for_test() );
		$this->assertStringNotContainsString( 'adbd-tab-count', $harness->tabs_html() );
	}

	private function harness() {
		$harness = new Alynt_Drime_Backups_Dashboard_Admin_Page_Sites_List_Test_Harness();
		$harness->sites->visible_rows = array(
			array(
				'id'                => 42,
				'site_label'        => 'Synthetic Site',
				'enrollment_status' => 'active',
				'overall_status'    => 'working',
				'expected_origin'   => 'https://synthetic.example.test',
			),
		);
		$harness->sites->archived_rows = array();
		$harness->snapshots            = $this->snapshots;
		$harness->classifier           = new Alynt_Drime_Backups_Dashboard_Status_Classifier();
		return $harness;
	}

	private static function snapshot_row() {
		return array(
			'id'                => 119,
			'dashboard_site_id' => 42,
			'observed_at'       => gmdate( 'Y-m-d H:i:s' ),
			'payload_json'      => '{"schema_version":1,"queue_count":0}',
		);
	}
}
