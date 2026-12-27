<?php
/**
 * Site Detail lookup availability with the real repository and render trait.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/site-repository-wordpress-shims.php';
require_once __DIR__ . '/support/admin-page-site-detail-lookup-test-harness.php';

class AdminPageSiteDetailLookupAvailabilityTest extends TestCase {
	private const UNAVAILABLE = 'The dashboard could not read this site record. Reload this page to try again.';
	private const MISSING = 'No dashboard site record was found.';
	private const PRIVATE_ERROR = 'Synthetic private SQL failure';

	/**
	 * @dataProvider failed_lookups
	 */
	public function test_failed_lookup_shows_unavailable_and_refuses_downstream_work( $row ) {
		$db   = $this->database( array( array( $row, self::PRIVATE_ERROR ) ) );
		$html = $this->harness( 0 )->render( 42, $db );

		$this->assertStringContainsString( 'role="alert"', $html );
		$this->assertStringContainsString( 'href="https://example.org/wp-admin/tools.php?page=alynt-drime-backups-dashboard&amp;tab=sites">&larr; Back to Sites</a>', $html );
		$this->assertStringNotContainsString( 'Back to Archived Local Records', $html );
		$this->assertStringContainsString( self::UNAVAILABLE, $html );
		$this->assertStringNotContainsString( self::MISSING, $html );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, $html );
		$this->assertStringNotContainsString( 'Probe site', $html );
		$this->assertStringNotContainsString( '<form', $html );
		$this->assertSame( array( array( 'SELECT * FROM tenant_42_alynt_drime_dashboard_sites WHERE id = %d', 42 ) ), $db->prepared );
		$this->assertSame( array( ARRAY_A ), $db->formats );
	}

	public static function failed_lookups() {
		return array(
			'no row with error' => array( null ),
			'archived row with error'  => array( self::site() + array( 'archived_at' => '2026-09-19 18:30:00' ) ),
		);
	}

	public function test_genuine_miss_and_absent_id_keep_not_found_notice() {
		$db      = $this->database( array( array( null, self::PRIVATE_ERROR ), array( null, '' ) ) );
		$harness = $this->harness( 0 );
		$this->assertStringContainsString( self::UNAVAILABLE, $harness->render( 42, $db ) );

		foreach ( array( 0, 42 ) as $id ) {
			$html = $harness->render( $id, $db );
			$this->assertStringContainsString( self::MISSING, $html );
			$this->assertStringNotContainsString( self::UNAVAILABLE, $html );
			$this->assertStringNotContainsString( '<form', $html );
		}
		$this->assertCount( 2, $db->formats );
	}

	public function test_later_success_renders_site_and_existing_control() {
		$db      = $this->database( array( array( null, self::PRIVATE_ERROR ), array( self::site(), '' ) ) );
		$harness = $this->harness( 1 );
		$this->assertStringContainsString( self::UNAVAILABLE, $harness->render( 42, $db ) );
		$html = $harness->render( 42, $db, array( 'archived' => '1' ) );

		$this->assertStringContainsString( 'Probe site', $html );
		$this->assertStringContainsString( 'href="https://example.org/wp-admin/tools.php?page=alynt-drime-backups-dashboard&amp;tab=sites">&larr; Back to Sites</a>', $html );
		$this->assertStringNotContainsString( 'Back to Archived Local Records', $html );
		$this->assertStringContainsString( 'data-test-check-status', $html );
		$this->assertStringNotContainsString( self::UNAVAILABLE, $html );
		$this->assertStringNotContainsString( self::MISSING, $html );
		$this->assertCount( 2, $db->formats );
	}

	public function test_verified_archived_detail_links_back_to_archived_local_records() {
		$site = self::site() + array( 'archived_at' => '2026-09-19 18:30:00' );
		$db   = $this->database( array( array( $site, '' ) ) );
		$html = $this->harness( 1, $site )->render( 42, $db );

		$this->assertStringContainsString( 'href="https://example.org/wp-admin/tools.php?page=alynt-drime-backups-dashboard&amp;tab=sites&amp;archived=1">&larr; Back to Archived Local Records</a>', $html );
		$this->assertStringNotContainsString( '&larr; Back to Sites</a>', $html );
		$this->assertCount( 1, $db->formats );
	}

	public function test_repository_preserves_return_values_and_captures_error_per_lookup() {
		$repository = new Alynt_Drime_Backups_Dashboard_Site_Repository();
		$db         = $this->database( array( array( self::site(), self::PRIVATE_ERROR ), array( null, '' ) ) );
		$had_wpdb   = array_key_exists( 'wpdb', $GLOBALS );
		$previous   = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb'] = $db;
		try {
			$this->assertSame( self::site(), $repository->get( 42 ) );
			$db->last_error = '';
			$this->assertTrue( $repository->last_site_lookup_failed() );
			$this->assertNull( $repository->get( 42 ) );
			$db->last_error = 'unrelated later query';
			$this->assertFalse( $repository->last_site_lookup_failed() );
		} finally {
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}

	private static function site() {
		return array( 'id' => 42, 'site_label' => 'Probe site', 'enrollment_status' => 'revoked' );
	}

	private function database( array $rows ) {
		return new class( $rows ) {
			public $prefix = 'tenant_42_';
			public $last_error = '';
			public $prepared = array();
			public $formats = array();
			private $rows;

			public function __construct( array $rows ) {
				$this->rows = $rows;
			}

			public function prepare( $query, $id ) {
				$this->prepared[] = array( $query, $id );
				return $query;
			}

			public function get_row( $query, $format ) {
				$this->formats[] = $format;
				if ( empty( $this->rows ) ) {
					throw new LogicException( 'Unexpected lookup.' );
				}
				list( $row, $this->last_error ) = array_shift( $this->rows );
				return $row;
			}
		};
	}

	private function harness( $expected_successes, ?array $expected_site = null ) {
		$snapshots = $this->createMock( Alynt_Drime_Backups_Dashboard_Snapshot_Repository::class );
		$snapshots->expects( $this->exactly( $expected_successes ) )->method( 'latest_for_site' )->with( 42 )->willReturn( null );
		$snapshots->expects( $this->exactly( $expected_successes ) )->method( 'recent_for_site' )->with( 42, 10 )->willReturn( array() );
		$actions = $this->createMock( Alynt_Drime_Backups_Dashboard_Remote_Action_Repository::class );
		$actions->expects( $this->exactly( $expected_successes ) )->method( 'recent_for_site' )->with( 42, 10 )->willReturn( array() );
		$classifier = $this->createMock( Alynt_Drime_Backups_Dashboard_Status_Classifier::class );
		$classifier->expects( $this->exactly( $expected_successes ) )->method( 'classify' )->with( $expected_site ?? self::site(), null )->willReturn( array( 'message' => 'Record loaded', 'category' => 'revoked' ) );

		return new Alynt_Drime_Backups_Dashboard_Site_Detail_Lookup_Test_Harness( $snapshots, $actions, $classifier );
	}
}
