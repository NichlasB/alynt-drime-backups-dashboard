<?php
/**
 * Scheduled poll presentation in the Diagnostics recent outcomes table.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/diagnostics-test-bootstrap.php';
require_once __DIR__ . '/support/admin-page-diagnostics-overview-test-harness.php';

/**
 * Verifies the display without changing Support Copy's stored evidence.
 */
class DiagnosticsScheduledPollPresentationTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Test_Fixtures;

	/**
	 * Tests the actual Diagnostics projection and table.
	 *
	 * @dataProvider states
	 *
	 * @param array  $overrides Fixture overrides.
	 * @param string $expected Expected value or time-element prefix.
	 * @return void
	 */
	public function test_recent_outcomes_show_scheduled_poll_state( array $overrides, $expected ) {
		$attempt  = '2026-01-02 03:04:05';
		$site     = $this->site( 42, $overrides + array( 'last_poll_attempt_at' => $attempt ) );
		$result   = $this->collect_diagnostics( array( $site ) );
		$html     = ( new Alynt_Drime_Backups_Dashboard_Diagnostics_Overview_Test_Harness() )->overview_html( $result );
		$expected_export = array(
			'site_id'              => 42,
			'enrollment_status'    => $site['enrollment_status'],
			'overall_status'       => 'working',
			'last_poll_attempt_at' => $attempt,
			'next_poll_at'         => $site['next_poll_at'] ?? '',
			'consecutive_failures' => 0,
			'last_error_code'      => '',
		);

		$this->assertSame( array( $expected_export ), $result['support']['recent_safe'] );
		$this->assertStringNotContainsString( 'pk_example_', wp_json_encode( $result['recent'] ) );
		$this->assertStringNotContainsString( 'adbv1.ciphertext', wp_json_encode( $result['recent'] ) );
		$this->assertSame( 1, preg_match( '~<tr><td>Client 42</td><td>' . $attempt . '</td><td>-</td><td>(.*?)</td>~s', $html, $cells ) );
		$this->assertStringStartsWith( $expected, $cells[1] );
	}

	/**
	 * Supplies credential-safe, ineligible, due and malformed states.
	 *
	 * @return array<string,array{array,string}>
	 */
	public static function states() {
		return array(
			'eligible with no stored time' => array( array( 'next_poll_at' => null ), 'Due for scheduled polling' ),
			'eligible after stored time'  => array( array( 'next_poll_at' => '2001-01-01 10:00:00' ), 'Due for scheduled polling' ),
			'eligible with future time'  => array( array(), '<time datetime="2099-01-01T00:00:00+00:00">' ),
			'unreadable relative time'   => array( array( 'next_poll_at' => 'tomorrow' ), '<span aria-label="Not available">-</span>' ),
			'empty is not explicit null' => array( array( 'next_poll_at' => '' ), '<span aria-label="Not available">-</span>' ),
			'paused despite future time' => array( array( 'paused_at' => '2026-01-03 00:00:00' ), 'Paused locally' ),
			'archived takes precedence'  => array( array( 'archived_at' => '2026-01-03 00:00:00', 'enrollment_status' => 'revoked' ), 'Archived locally' ),
			'revoked despite future time' => array( array( 'enrollment_status' => 'revoked' ), 'Unavailable until re-enrolled' ),
			'waiting for opt-in'         => array( array( 'enrollment_status' => 'pending' ), 'Waiting for client opt-in' ),
			'credentials missing'        => array( array( 'polling_key_id' => '', 'next_poll_at' => null ), 'Credentials missing' ),
			'redacted credentials'       => array( array( 'polling_secret_ciphertext' => '', 'has_polling_secret' => true, 'next_poll_at' => null ), 'Due for scheduled polling' ),
			'unknown enrollment'         => array( array( 'enrollment_status' => 'other' ), 'Not eligible for scheduled polling' ),
		);
	}
}
