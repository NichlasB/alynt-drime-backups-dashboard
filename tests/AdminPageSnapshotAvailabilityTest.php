<?php
/**
 * Snapshot display availability regressions.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/admin-page-snapshot-availability-harness.php';

/** Tests the real payload decoder and both summary consumers. */
class AdminPageSnapshotAvailabilityTest extends TestCase {
	/**
	 * Unreadable payloads must not masquerade as a healthy zero-count report.
	 *
	 * @dataProvider unreadable_summaries
	 */
	public function test_unreadable_payloads_are_unavailable_in_both_views( $view, $json, $zero_markup ) {
		$harness = new Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness();
		$html    = $harness->html( $view, array( 'payload_json' => $json ) );
		$this->assertStringNotContainsString( $zero_markup, $html, 'An unreadable snapshot must not be rendered as an explicit zero queue count.' );
		$this->assertStringContainsString( 'Stored snapshot summary is unavailable', $html );
		$this->assertStringNotContainsString( '<strong>0</strong>', $html );
		$this->assertStringNotContainsString( '<dt>Active upload</dt>', $html );
	}

	public static function unreadable_summaries() {
		$cases = array();
		foreach ( array( 'malformed' => '{broken', 'null' => 'null', 'scalar' => '"scalar"', 'empty array' => '[]', 'empty object' => '{}' ) as $label => $json ) {
			$cases[ "detail: $label" ] = array( 'detail', $json, '<dt>Queue</dt><dd>0</dd>' );
			$cases[ "table: $label" ]  = array( 'table', $json, 'Queue <strong>0</strong>' );
		}
		return $cases;
	}

	/**
	 * Genuine zero counts remain visible for raw and pre-decoded reports.
	 *
	 * @return void
	 */
	public function test_valid_zero_report_remains_visible() {
		$harness = new Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness();
		foreach ( array( array( 'payload_json' => '{"queue_count":0}' ), array( 'decoded_payload' => array( 'queue_count' => 0 ) ) ) as $snapshot ) {
			$this->assertStringContainsString( '<dt>Queue</dt><dd>0</dd>', $harness->html( 'detail', $snapshot ) );
			$this->assertStringContainsString( 'Queue <strong>0</strong>', $harness->html( 'table', $snapshot ) );
		}
	}

	/**
	 * Partial and malformed evidence does not fabricate counts.
	 *
	 * @dataProvider snapshot_views
	 * @param string $view Snapshot view.
	 * @return void
	 */
	public function test_partial_reports_expose_only_confirmed_counts( $view ) {
		$harness = new Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness();
		$payload = array( 'queue_count' => 0, 'uploaded_count' => 7, 'failed_count' => 'unknown', 'warning_count' => -2 );

		$markup = 'detail' === $view ? '<dt>%s</dt><dd>%s</dd>' : '%s <strong>%s</strong>';
		foreach ( array( array( 'payload_json' => wp_json_encode( $payload ) ), array( 'decoded_payload' => $payload ) ) as $snapshot ) {
			$html = $harness->html( $view, $snapshot );
			foreach ( array( 'Queue' => '0', 'Uploaded' => '7', 'Failed' => 'Unavailable', 'Warnings' => 'Unavailable' ) as $label => $value ) {
				$this->assertStringContainsString( sprintf( $markup, $label, $value ), $html );
			}
		}
		$this->assertStringContainsString( sprintf( $markup, 'Uploaded', 'Unavailable' ), $harness->html( $view, array( 'decoded_payload' => array( 'queue_count' => 0 ) ) ) );
	}

	/** @return array<string,array{string}> */
	public function snapshot_views() {
		return array( 'Site Detail' => array( 'detail' ), 'Sites' => array( 'table' ) );
	}

	/**
	 * Upload activity requires a Boolean flag, including an explicit false.
	 *
	 * @return void
	 */
	public function test_missing_upload_activity_is_not_reported_as_no() {
		$harness = new Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness();
		$this->assertStringContainsString( '<dt>Active upload</dt><dd>Unavailable</dd>', $harness->html( 'detail', array( 'decoded_payload' => array( 'queue_count' => 0 ) ) ) );
		foreach ( array( false, true, 'unknown', null ) as $activity ) {
			$snapshot = array( 'decoded_payload' => array( 'queue_count' => 0, 'active_upload' => $activity ) );
			$expected = is_bool( $activity ) ? ( $activity ? 'Yes' : 'No' ) : 'Unavailable';
			$this->assertStringContainsString( '<dt>Active upload</dt><dd>' . $expected . '</dd>', $harness->html( 'detail', $snapshot ) );
		}
	}
	/**
	 * A missing report on a paused site must not imply initial setup is pending.
	 *
	 * @dataProvider snapshot_views
	 * @param string $view Snapshot view.
	 * @return void
	 */
	public function test_paused_records_explain_missing_evidence( $view ) {
		$harness = new Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness();
		$site    = array( 'enrollment_status' => 'active', 'paused_at' => '2026-09-19 18:30:00' );
		$missing = $harness->html( $view, array(), $site );
		$this->assertStringContainsString( 'No validated snapshot is stored. Scheduled polling is paused.', $missing );
		$this->assertStringNotContainsString( 'the first valid report is pending', $missing );
		$valid = array( 'decoded_payload' => array( 'queue_count' => 0 ) );
		$zero  = 'detail' === $view ? '<dt>Queue</dt><dd>0</dd>' : 'Queue <strong>0</strong>';
		$this->assertStringContainsString( $zero, $harness->html( $view, $valid, $site ) );
	}

	/**
	 * A paused site has no upcoming scheduled report to replace unreadable evidence.
	 *
	 * @dataProvider snapshot_views
	 * @param string $view Snapshot view.
	 * @return void
	 */
	public function test_paused_records_explain_unreadable_evidence( $view ) {
		$harness  = new Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness();
		$site     = array( 'enrollment_status' => 'active', 'paused_at' => '2026-09-19 18:30:00' );
		$snapshot = array( 'payload_json' => '{broken' );
		$html     = $harness->html( $view, $snapshot, $site );
		$this->assertStringContainsString( 'Stored snapshot summary is unavailable. Scheduled polling is paused; missing evidence is not a zero count.', $html );
		$this->assertStringNotContainsString( 'the next scheduled report', $html );
		$site['paused_at'] = null;
		$this->assertStringContainsString( 'the next scheduled report', $harness->html( $view, $snapshot, $site ) );
	}

	/** @dataProvider retained_snapshot_cases */
	public function test_retained_records_do_not_promise_fresh_reports( $view, $snapshot, $expected ) {
		$harness = new Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness();
		foreach ( array( array( 'enrollment_status' => 'revoked' ), array( 'archived_at' => '2026-09-19 18:30:00' ) ) as $site ) {
			foreach ( array( null, '2026-09-19 18:30:00' ) as $paused_at ) {
				$html = $harness->html( $view, $snapshot, $site + array( 'paused_at' => $paused_at ) );
				$this->assertStringContainsString( $expected, $html );
				$this->assertStringNotContainsString( 'the next scheduled report', $html );
				$this->assertStringNotContainsString( 'the first valid report is pending', $html );
			}
		}
	}

	public static function retained_snapshot_cases() {
		$missing     = 'No validated snapshot is currently retained. This record is not polled.';
		$unavailable = 'Stored snapshot summary is unavailable. This record is not polled; missing evidence is not a zero count.';
		return array(
			'missing in Site Detail'    => array( 'detail', array(), $missing ),
			'missing in Sites'          => array( 'table', array(), $missing ),
			'unreadable in Site Detail' => array( 'detail', array( 'payload_json' => '{broken' ), $unavailable ),
			'unreadable in Sites'       => array( 'table', array( 'payload_json' => '{broken' ), $unavailable ),
		);
	}
}
