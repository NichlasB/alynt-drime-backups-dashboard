<?php
/**
 * Retained diagnostics event totals across reporting surfaces.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/event-log-test-harness.php';
require_once __DIR__ . '/support/diagnostics-test-bootstrap.php';

/**
 * The aggregate is not limited by the recent table or export.
 */
class DiagnosticsRetainedEventTotalsTest extends TestCase {
	/**
	 * Counts the retained buffer without increasing display or export limits.
	 *
	 * @dataProvider retained_counts
	 *
	 * @param int $count Number of retained fixture events.
	 * @return void
	 */
	public function test_retained_totals_include_events_beyond_the_export_window( $count ) {
		$key       = 'alynt_drime_backups_dashboard_test_options';
		$had_value = array_key_exists( $key, $GLOBALS );
		$previous  = $GLOBALS[ $key ] ?? null;
		$recent    = array(
			'timestamp' => gmdate( 'c', time() - 3600 ),
			'level'     => 'warning',
			'category'  => 'cron',
			'message'   => 'Fixture-only event detail',
		);
		$events    = array_fill( 0, $count, $recent );

		if ( $count > 200 ) {
			$events[ $count - 1 ] = array(
				'timestamp' => gmdate( 'c', time() - 7200 ),
				'level'     => 'error',
				'category'  => 'rest',
			);
		}
		if ( $count < 1000 ) {
			$events[] = array(
				'timestamp' => gmdate( 'c', time() - 15 * 86400 ),
				'level'     => 'critical',
				'category'  => 'expired',
			);
		}

		$GLOBALS[ $key ] = array(
			Alynt_Drime_Backups_Dashboard_Event_Log::OPTION_SETTINGS => array(
				'enabled'        => true,
				'retention_days' => 14,
				'max_events'     => 1000,
			),
			Alynt_Drime_Backups_Dashboard_Event_Log::OPTION_EVENTS   => $events,
		);

		try {
			$log         = new Alynt_Drime_Backups_Dashboard_Event_Log();
			$diagnostics = new Alynt_Drime_Backups_Dashboard_Diagnostics(
				new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Site_Repository( array() ),
				new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Snapshot_Repository( array() ),
				null,
				$log,
				new Alynt_Drime_Backups_Dashboard_Test_Diagnostics_Remote_Action_Repository()
			);

			$result  = $diagnostics->collect();
			$support = $diagnostics->support_summary();
			$summary = $result['logging']['summary'];

			$this->assertCount( min( 25, $count ), $result['logging']['events'] );
			$this->assertCount( min( 200, $count ), $log->recent_events( 200 ) );
			$this->assertCount( min( 200, $count ), $log->recent_events( 1000 ) );
			$this->assertSame( $count, $summary['total'] );
			$this->assertSame( $count, $result['support']['logging']['event_count'] );
			$this->assertSame( $result['support']['logging'], $support['logging'] );
			$this->assertSame( $count ? $recent['timestamp'] : '', $summary['last_event_at'] );
			$this->assertArrayNotHasKey( 'expired', $summary['categories'] );
			$this->assertStringNotContainsString( 'Fixture-only event detail', wp_json_encode( $support ) );

			if ( $count > 200 ) {
				$this->assertSame( array( 'error' => 1, 'warning' => $count - 1 ), $summary['levels'] );
				$this->assertSame( array( 'cron' => $count - 1, 'rest' => 1 ), $summary['categories'] );
			}
		} finally {
			if ( $had_value ) {
				$GLOBALS[ $key ] = $previous;
			} else {
				unset( $GLOBALS[ $key ] );
			}
		}
	}

	/**
	 * Covers an empty buffer, the export limit and the storage limit.
	 *
	 * @return array<string,array{int}>
	 */
	public static function retained_counts() {
		return array(
			'only expired' => array( 0 ),
			'export limit' => array( 200 ),
			'above export' => array( 201 ),
			'full buffer'  => array( 1000 ),
		);
	}
}
