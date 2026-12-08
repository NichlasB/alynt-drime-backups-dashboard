<?php
/**
 * Snapshot display availability regressions.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/includes/traits/trait-admin-page-basic-detail-helpers.php';
require_once dirname( __DIR__ ) . '/includes/traits/trait-admin-page-sites-table.php';
require_once __DIR__ . '/support/admin-page-sites-list-wordpress-shims.php';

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
}

/** Uses the actual consumers and decoder; stubs unrelated shell helpers only. */
class Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness {
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Basic_Detail_Helpers;
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Sites_Table;

	const MENU_SLUG = 'test';

	/**
	 * Renders one summary without repositories or actions.
	 *
	 * @param string $view View.
	 * @param array  $snapshot Snapshot.
	 * @return string
	 */
	public function html( $view, array $snapshot ) {
		ob_start();
		if ( 'detail' === $view ) {
			$this->render_latest_snapshot_summary( $snapshot );
		} else {
			$this->render_sites_table( array( array( 'id' => 1 ) ), array( 1 => $snapshot ), array( 1 => array() ) );
		}
		return (string) ob_get_clean();
	}

	/**
	 * Excludes unrelated labels, hints and action forms from this render proof.
	 *
	 * @param string $name Helper.
	 * @param array  $arguments Arguments.
	 * @return string
	 */
	public function __call( $name, array $arguments ) {
		return '';
	}
}
