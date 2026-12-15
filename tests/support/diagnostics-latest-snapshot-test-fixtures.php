<?php
/**
 * Fixtures and rendering helpers for Diagnostics latest-snapshot tests.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

require_once __DIR__ . '/diagnostics-test-bootstrap.php';
require_once __DIR__ . '/admin-page-diagnostics-overview-test-harness.php';

trait Alynt_Drime_Backups_Dashboard_Diagnostics_Latest_Snapshot_Test_Fixtures {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Test_Fixtures;

	private function latest_rows() {
		$snapshot = $this->snapshot( array( 'restore_readiness' => array( 'overall_state' => 'evidence_available' ) ) );
		return array(
			array(
				'id'                => 100,
				'dashboard_site_id' => 42,
				'schema_version'    => $snapshot['schema_version'],
				'observed_at'       => $snapshot['observed_at'],
				'payload_json'      => wp_json_encode( $snapshot['decoded_payload'] ),
			),
		);
	}

	private function history_rows() {
		return array(
			array( 'dashboard_site_id' => 42, 'overall_status' => 'working' ),
			array( 'dashboard_site_id' => 42, 'overall_status' => 'needs_attention' ),
		);
	}

	private function assert_read_sequence( $runs ) {
		$this->assertCount( 2 * $runs, $this->db->queries );
		foreach ( array_chunk( $this->db->queries, 2 ) as list( $latest, $history ) ) {
			$this->assertStringContainsString( 'MAX(id) AS latest_id', $latest );
			$this->assertStringContainsString( 'WHERE dashboard_site_id = %d', $history );
			$this->assertStringContainsString( 'ORDER BY observed_at DESC, id DESC', $history );
		}
	}

	private function overview_html( array $result ) {
		return ( new Alynt_Drime_Backups_Dashboard_Diagnostics_Overview_Test_Harness() )->overview_html( $result );
	}

	private function export_from( $html ) {
		$this->assertSame( 1, preg_match( '/<textarea id="adbd-support-copy"[^>]*>(.*?)<\/textarea>/s', $html, $matches ) );
		return json_decode( html_entity_decode( $matches[1], ENT_QUOTES, 'UTF-8' ), true, 512, JSON_THROW_ON_ERROR );
	}
}
