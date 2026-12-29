<?php
/**
 * Per-site scheduled-poll presentation regressions.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/admin-page-polling-state-rendering-bootstrap.php';
require_once __DIR__ . '/support/admin-page-scheduled-poll-test-harness.php';

/**
 * Exercises the Sites next-poll line and the real Site Detail field.
 */
class AdminPageScheduledPollPresentationTest extends TestCase {
	/**
	 * Per-site poll evidence distinguishes readiness from a historical timestamp.
	 *
	 * @dataProvider polling_cases
	 * @param array  $changes Changed fields.
	 * @param string $needle Expected text or markup.
	 * @param bool   $has_time Whether a time element is expected.
	 * @return void
	 */
	public function test_both_surfaces_explain_the_scheduled_poll_state( array $changes, $needle, $has_time ) {
		$site = $changes + array(
			'id'                 => 7,
			'enrollment_status'  => 'active',
			'polling_key_id'     => 'public-poll-key',
			'has_polling_secret' => '1',
			'next_poll_at'       => '2000-01-02 03:04:05',
		);

		$harness = new Alynt_Drime_Backups_Dashboard_Scheduled_Poll_Test_Harness();
		foreach ( $harness->render_values( $site ) as $view => $html ) {
			$this->assertStringContainsString( $needle, $html, $view );
			$this->assertSame( $has_time, strpos( $html, '<time datetime=' ) !== false, $view );
			$this->assertStringNotContainsString( 'public-poll-key', $html, $view );
		}
	}

	/**
	 * Covers eligible, blocked and unavailable schedule evidence.
	 *
	 * @return array<string,array{array,string,bool}>
	 */
	public static function polling_cases() {
		return array(
			'past eligibility'      => array( array(), 'Due for scheduled polling', false ),
			'first poll with null'  => array( array( 'enrollment_status' => 'awaiting_first_poll', 'next_poll_at' => null ), 'Due for scheduled polling', false ),
			'future eligibility'   => array( array( 'next_poll_at' => '2099-01-02 03:04:05' ), 'datetime="2099-01-02T03:04:05+00:00"', true ),
			'paused'               => array( array( 'paused_at' => '2026-09-10 00:00:00' ), 'Paused locally', false ),
			'archived and paused'  => array( array( 'archived_at' => '2026-09-11 00:00:00', 'paused_at' => '2026-09-10 00:00:00' ), 'Archived locally', false ),
			'revoked'              => array( array( 'enrollment_status' => 'revoked' ), 'Unavailable until re-enrolled', false ),
			'pending'              => array( array( 'enrollment_status' => 'pending' ), 'Waiting for client opt-in', false ),
			'credentials missing'  => array( array( 'has_polling_secret' => '0' ), 'Credentials missing', false ),
			'unknown enrollment'   => array( array( 'enrollment_status' => 'other' ), 'Not eligible for scheduled polling', false ),
			'malformed timestamp'  => array( array( 'next_poll_at' => 'tomorrow' ), 'aria-label="Not available"', false ),
		);
	}
}
