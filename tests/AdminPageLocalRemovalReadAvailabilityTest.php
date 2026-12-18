<?php
/**
 * Isolated Site Detail and archived-row count-read availability tests.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/admin-page-polling-state-rendering-bootstrap.php';
require_once __DIR__ . '/support/local-removal-count-wpdb-double.php';

/**
 * Exercises the real scalar repositories and both display-only renderers.
 */
class AdminPageLocalRemovalReadAvailabilityTest extends TestCase {
	const NOTICE = 'Local removal evidence is unavailable. Reload this page to try again.';
	const PRIVATE_ERROR = 'Private database error details.';

	/**
	 * @dataProvider count_reads
	 */
	public function test_local_removal_distinguishes_unavailable_counts( array $values, array $errors, array $shown, $blocked, $paused = false ) {
		$site = array( 'id' => 7, 'enrollment_status' => 'revoked', 'archived_at' => '2026-09-19 18:30:00' );
		if ( $paused ) {
			$site['paused_at'] = '2026-09-19 18:00:00';
		}

		$had_wpdb = array_key_exists( 'wpdb', $GLOBALS );
		$previous = $GLOBALS['wpdb'] ?? null;
		$db       = new Alynt_Drime_Backups_Dashboard_Test_Local_Removal_Count_WPDB();
		$harness  = new Alynt_Drime_Backups_Dashboard_Polling_State_Rendering_Test_Harness();
		$harness->snapshots      = new Alynt_Drime_Backups_Dashboard_Snapshot_Repository();
		$harness->remote_actions = new Alynt_Drime_Backups_Dashboard_Remote_Action_Repository();
		$GLOBALS['wpdb']         = $db;

		try {
			foreach ( array( false, true ) as $row_hint ) {
				$html = $this->render( $db, $harness, $site, $row_hint, $values, $errors );
				$this->assert_counts_and_state( $html, $row_hint, $shown, $blocked, $paused );

				// Repeat with the same repositories: healthy evidence must recover.
				$recovered = $this->render( $db, $harness, $site, $row_hint, array( '0', '0', '0' ), array() );
				$this->assert_counts_and_state( $recovered, $row_hint, array( '0', '0', '0' ), $paused, $paused );
			}
		} finally {
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}

	public static function count_reads() {
		$error = self::PRIVATE_ERROR;

		return array(
			'genuine zero' => array( array( '0', '0', '0' ), array(), array( '0', '0', '0' ), false ),
			'genuine positive counts' => array( array( '3', '2', '1' ), array(), array( '3', '2', '1' ), true ),
			'snapshot failure survives later reads' => array( array( null, '2', '0' ), array( $error ), array( 'Unavailable', '2', '0' ), false ),
			'action history value with error ignored' => array( array( '3', '99', '0' ), array( '', $error ), array( '3', 'Unavailable', '0' ), false ),
			'non-terminal failure is not zero' => array( array( '3', '2', null ), array( '', '', $error ), array( '3', '2', 'Unavailable' ), false ),
			'non-terminal value with error is not a blocker' => array( array( '3', '2', '99' ), array( '', '', $error ), array( '3', '2', 'Unavailable' ), false ),
			'missing count without error is not zero' => array( array( '3', null, '0' ), array(), array( '3', 'Unavailable', '0' ), false ),
			'known non-terminal blocker survives partial evidence' => array( array( null, '2', '1' ), array( $error ), array( 'Unavailable', '2', '1' ), true ),
			'known site-state blocker survives partial evidence' => array( array( '3', '2', null ), array( '', '', $error ), array( '3', '2', 'Unavailable' ), true, true ),
		);
	}

	private function render( $db, $harness, array $site, $row_hint, array $values, array $errors ) {
		$db->scalar_values  = $values;
		$db->scalar_errors  = $errors;
		$db->scalar_queries = array();
		$db->prepared         = array();
		$html                 = $harness->retained_removal_html_using_repositories( $site, $row_hint );

		$snapshots = $db->prefix . 'alynt_drime_dashboard_snapshots';
		$actions   = $db->prefix . 'alynt_drime_dashboard_actions';
		$this->assertSame(
			array(
				"SELECT COUNT(*) FROM {$snapshots} WHERE dashboard_site_id = %d",
				"SELECT COUNT(*) FROM {$actions} WHERE dashboard_site_id = %d",
				"SELECT COUNT(*) FROM {$actions} WHERE dashboard_site_id = %d AND state IN ('queued_for_dispatch', 'accepted', 'running')",
			),
			$db->scalar_queries
		);
		$this->assertSame( array_fill( 0, 3, array( 7 ) ), array_column( $db->prepared, 'args' ) );
		return $html;
	}

	private function assert_counts_and_state( $html, $row_hint, array $shown, $blocked, $paused ) {
		$unavailable = in_array( 'Unavailable', $shown, true );
		$ready       = $row_hint ? 'Local removal: ready for future gate' : 'Eligible for future removal';
		$block_label = $row_hint ? 'Local removal: blocked' : 'Not eligible yet';
		$this->assertSame( ! $blocked && ! $unavailable, false !== strpos( $html, $ready ) );
		$this->assertSame( $blocked, false !== strpos( $html, $block_label ) );
		$this->assertSame( $unavailable ? 1 : 0, substr_count( $html, self::NOTICE ) );
		$this->assertSame( $unavailable, false !== strpos( $html, 'role="alert">' . self::NOTICE ) );
		$this->assertStringNotContainsString( self::PRIVATE_ERROR, $html );
		$this->assertStringNotContainsString( '<form', $html );
		if ( $unavailable && ! $blocked ) {
			$this->assertStringContainsString( $row_hint ? 'Local removal: unavailable' : '<dt>Future removal eligibility</dt><dd>Unavailable</dd>', $html );
		}
		if ( $row_hint ) {
			$this->assertStringContainsString( sprintf( 'Snapshots %s · actions %s · non-terminal %s', ...$shown ), $html );
		} else {
			foreach ( array( 'Retained snapshots', 'Retained action history rows', 'Non-terminal action rows' ) as $index => $label ) {
				$this->assertMatchesRegularExpression( '/<dt>' . preg_quote( $label, '/' ) . '<\/dt>\s*<dd>' . $shown[ $index ] . '<\/dd>/', $html );
			}
		}
		if ( $blocked && ( ! $row_hint || $unavailable ) ) {
			$this->assertStringContainsString( $paused ? 'The record is paused' : 'One or more retained action rows are still non-terminal', $html );
		}
	}
}
