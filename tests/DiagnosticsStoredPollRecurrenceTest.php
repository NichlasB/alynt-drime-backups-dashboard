<?php
/**
 * Protects the distinction between configured and stored poll recurrence.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-test-bootstrap.php';
require_once __DIR__ . '/support/admin-page-diagnostics-overview-test-harness.php';

/**
 * Tests the actual Diagnostics projection, rendering and Support Copy.
 */
class DiagnosticsStoredPollRecurrenceTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Test_Fixtures;

	/**
	 * Displays a stored recurrence without substituting the configured interval.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @dataProvider events
	 *
	 * @param array|null $event    Stored event fields, or null for a missing event.
	 * @param array      $expected Expected support-safe recurrence.
	 * @param string     $label    Expected table cell.
	 * @return void
	 */
	public function test_stored_recurrence_is_not_the_configured_interval( $event, array $expected, $label ) {
		require __DIR__ . '/support/diagnostics-stored-poll-wordpress-shim.inc';

		$hook = Alynt_Drime_Backups_Dashboard_Poller::CRON_HOOK;
		$GLOBALS['adbd_test_stored_poll_event'] = null === $event ? false : (object) ( $event + array( 'hook' => $hook, 'args' => array(), 'timestamp' => 4102444800 ) );
		$GLOBALS['adbd_test_stored_poll_reads'] = array();

		$result = $this->collect_diagnostics( array() );
		$html   = ( new Alynt_Drime_Backups_Dashboard_Diagnostics_Overview_Test_Harness() )->overview_html( $result );

		$this->assertSame( 900, $result['support']['scheduler']['poll_interval'] );
		$this->assertSame( 'scheduled', $result['scheduler']['cleanup_state'] );
		$this->assertSame( null === $event ? 'unscheduled' : 'scheduled', $result['scheduler']['poll_schedule_state'] );
		$this->assertTrue( false !== strpos( $html, 'Stored poll recurrence</th><td>' . $label . '</td>' ), 'Stored poll recurrence cell should read: ' . $label );
		$this->assertStringContainsString( 'Configured poll interval</th><td>15 minutes</td>', $html );
		$this->assertSame( $expected, $result['scheduler']['stored_poll_recurrence'] );
		$this->assertSame( $expected, $result['support']['scheduler']['stored_poll_recurrence'] );
		$this->assertSame( array( $hook ), $GLOBALS['adbd_test_stored_poll_reads'] );
		$this->assertStringNotContainsString( 'internal-custom-cron', wp_json_encode( $result['support']['scheduler'] ) );
	}

	/**
	 * Covers expected, different, single, absent and unreadable events.
	 *
	 * @return array<string,array{array|null,array,string}>
	 */
	public static function events() {
		$recurrence = 'alynt_drime_backups_dashboard_15_minutes';
		return array(
			'one-time event'      => array( array( 'schedule' => false ), array( 'state' => 'one_time', 'interval_seconds' => null ), 'Single event (not recurring)' ),
			'expected interval'  => array( array( 'schedule' => $recurrence, 'interval' => 900 ), array( 'state' => 'expected', 'interval_seconds' => 900 ), 'Matches configuration (15 minutes)' ),
			'different interval' => array( array( 'schedule' => $recurrence, 'interval' => 600 ), array( 'state' => 'different', 'interval_seconds' => 600 ), 'Differs from configuration (10 minutes)' ),
			'different recurrence name' => array( array( 'schedule' => 'internal-custom-cron', 'interval' => 900 ), array( 'state' => 'different', 'interval_seconds' => 900 ), 'Differs from configuration (15 minutes)' ),
			'no event'             => array( null, array( 'state' => 'unscheduled', 'interval_seconds' => null ), 'No poll event scheduled' ),
			'unreadable interval' => array( array( 'schedule' => $recurrence, 'interval' => '900s' ), array( 'state' => 'unavailable', 'interval_seconds' => null ), 'Not available' ),
			'mismatched arguments' => array( array( 'schedule' => $recurrence, 'interval' => 900, 'args' => array( 7 ) ), array( 'state' => 'unavailable', 'interval_seconds' => null ), 'Not available' ),
		);
	}
}
