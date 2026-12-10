<?php
/**
 * Diagnostics site-list availability tests.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-test-bootstrap.php';
require_once __DIR__ . '/support/admin-page-diagnostics-overview-test-harness.php';
require_once __DIR__ . '/support/site-list-read-wpdb.php';

class DiagnosticsSiteListAvailabilityTest extends TestCase {

	use Alynt_Drime_Backups_Dashboard_Diagnostics_Test_Fixtures;

	private const PRIVATE_ERROR = 'Synthetic private site-list SQL error';
	private const RETRY_NOTICE = 'The dashboard could not read its site records. Refresh Diagnostics to try again.';

	/**
	 * @dataProvider failed_lists
	 */
	public function test_failure_keeps_independent_diagnostics_without_site_measurements( $rows ) {
		$db            = new Alynt_Drime_Backups_Dashboard_Test_Site_List_Read_WPDB();
		$db->responses = array( array( $rows, self::PRIVATE_ERROR ), array( $rows, self::PRIVATE_ERROR ) );
		$snapshots     = $this->createMock( Alynt_Drime_Backups_Dashboard_Snapshot_Repository::class );
		$classifier    = $this->createMock( Alynt_Drime_Backups_Dashboard_Status_Classifier::class );
		$snapshots->expects( $this->never() )->method( 'latest_by_site_ids' );
		$snapshots->expects( $this->never() )->method( 'recent_by_site_ids' );
		$classifier->expects( $this->never() )->method( 'classify' );
		$diagnostics = $this->diagnostics( $snapshots, $classifier );

		list( $result, $direct_support ) = $this->with_database(
			$db,
			static function () use ( $diagnostics ) {
				return array( $diagnostics->collect(), $diagnostics->support_summary() );
			}
		);

		$this->assertFalse( $result['site_data_available'] ?? true );
		$this->assertArrayNotHasKey( 'counts', $result );
		$this->assertArrayNotHasKey( 'recent', $result );
		$this->assertArrayNotHasKey( 'summaries', $result );
		foreach ( array( $result['support'], $direct_support ) as $support ) {
			$this->assertFalse( $support['site_data_available'] ?? true );
			$this->assertArrayNotHasKey( 'counts', $support );
			$this->assertArrayNotHasKey( 'recent_safe', $support );
			$this->assertArrayNotHasKey( 'summaries', $support );
			$this->assertSame( 30, $support['scheduler']['retention_days'] );
			$this->assertArrayHasKey( 'poll_schedule_state', $support['scheduler'] );
			$this->assertArrayHasKey( 'logging', $support );
			$this->assertArrayHasKey( 'actions', $support );
			$this->assertStringNotContainsString( self::PRIVATE_ERROR, wp_json_encode( $support ) );
		}
		$this->assertCount( 2, $db->queries );

		$html = ( new Alynt_Drime_Backups_Dashboard_Diagnostics_Overview_Test_Harness() )->overview_html( $result );
		$this->assertStringContainsString( 'role="alert"><p>' . self::RETRY_NOTICE, $html );
		$this->assertStringContainsString( 'Scheduler diagnostics', $html );
		$this->assertStringContainsString( 'History retention diagnostics', $html );
		$this->assertStringNotContainsString( 'Total dashboard records', $html );
		$this->assertStringNotContainsString( 'Attention / Recovery History', $html );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, $html );
	}

	public static function failed_lists() {
		return array(
			'empty with error'     => array( array() ),
			'populated with error' => array( array( array( 'id' => 42 ) ) ),
		);
	}

	public function test_successful_empty_and_recovered_populated_reads_keep_their_counts() {
		$db            = new Alynt_Drime_Backups_Dashboard_Test_Site_List_Read_WPDB();
		$db->responses = array(
			array( array(), '' ),
			array( array(), self::PRIVATE_ERROR ),
			array( array( $this->site( 42 ) ), '' ),
		);
		$diagnostics   = $this->diagnostics( new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Snapshot_Repository( array(), array() ) );

		list( $empty, $failure, $supplied, $recovered ) = $this->with_database(
			$db,
			static function () use ( $diagnostics ) {
				return array( $diagnostics->collect(), $diagnostics->support_summary(), $diagnostics->support_summary( array() ), $diagnostics->collect() );
			}
		);

		$this->assertSame( 0, $empty['support']['counts']['total_sites'] );
		$this->assertSame( 'no_retained_history', $empty['support']['summaries']['attention_history']['code'] );
		$this->assertFalse( $failure['site_data_available'] ?? true );
		$this->assertSame( $empty['support']['counts'], $supplied['counts'] );
		$this->assertSame( 1, $recovered['counts']['total_sites'] );
		$this->assertSame( 1, $recovered['support']['counts']['total_sites'] );
		$this->assertCount( 3, $db->queries );

		$harness = new Alynt_Drime_Backups_Dashboard_Diagnostics_Overview_Test_Harness();
		foreach ( array( $empty, $recovered ) as $result ) {
			$this->assertArrayNotHasKey( 'site_data_available', $result['support'] );
			$html = $harness->overview_html( $result );
			$this->assertStringContainsString( 'Total dashboard records</th><td>' . $result['counts']['total_sites'] . '</td>', $html );
			$this->assertStringNotContainsString( self::RETRY_NOTICE, $html );
		}
	}

	private function diagnostics( $snapshots, $classifier = null ) {
		return new Alynt_Drime_Backups_Dashboard_Diagnostics(
			new Alynt_Drime_Backups_Dashboard_Site_Repository(),
			$snapshots,
			$classifier,
			null,
			new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Remote_Action_Repository()
		);
	}

	private function with_database( $database, $callback ) {
		global $wpdb;
		$had_wpdb = array_key_exists( 'wpdb', $GLOBALS );
		$previous = $wpdb ?? null;
		$wpdb     = $database;
		try {
			return $callback();
		} finally {
			if ( $had_wpdb ) {
				$wpdb = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}
}
