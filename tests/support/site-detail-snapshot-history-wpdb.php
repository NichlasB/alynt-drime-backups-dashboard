<?php
/**
 * Socket-free wpdb double for Site Detail snapshot-history reads.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

final class Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Snapshot_History_WPDB {
	public $prefix = 'tenant_42_';
	public $last_error = '';
	public $history_queries = array();
	public $history_formats = array();
	private $history_reads;

	public function __construct( array $history_reads ) {
		$this->history_reads = $history_reads;
	}

	public function prepare( $query, ...$args ) {
		if ( false !== strpos( $query, 'ORDER BY observed_at DESC' ) ) {
			$this->history_queries[] = array( $query, $args );
		}
		return $query;
	}

	public function get_row( $query, $format ) {
		$this->last_error = '';
		if ( false !== strpos( $query, 'tenant_42_alynt_drime_dashboard_sites' ) ) {
			return array( 'id' => 42, 'site_label' => 'Probe site', 'enrollment_status' => 'revoked' );
		}
		if ( false !== strpos( $query, 'tenant_42_alynt_drime_dashboard_snapshots' ) && false !== strpos( $query, 'ORDER BY id DESC LIMIT 1' ) ) {
			return null;
		}
		throw new LogicException( 'Unexpected single-row lookup.' );
	}

	public function get_results( $query, $format ) {
		if ( empty( $this->history_reads ) || false === strpos( $query, 'ORDER BY observed_at DESC' ) ) {
			throw new LogicException( 'Unexpected snapshot-history lookup.' );
		}
		$this->history_formats[] = $format;
		list( $rows, $this->last_error ) = array_shift( $this->history_reads );
		return $rows;
	}
}
