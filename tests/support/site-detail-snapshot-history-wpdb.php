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
	public $latest_queries = array();
	public $fleet_error = '';
	private $history_reads;
	private $latest_reads;
	private $site;

	public function __construct( array $history_reads, array $latest_reads = array(), array $site = array() ) {
		$this->history_reads = $history_reads;
		$this->latest_reads  = $latest_reads;
		$this->site          = $site + array( 'id' => 42, 'site_label' => 'Probe site', 'enrollment_status' => 'revoked' );
	}

	public function prepare( $query, ...$args ) {
		if ( false !== strpos( $query, 'ORDER BY observed_at DESC' ) ) {
			$this->history_queries[] = array( $query, $args );
		}
		if ( false !== strpos( $query, 'ORDER BY id DESC LIMIT 1' ) ) {
			$this->latest_queries[] = array( $query, $args );
		}
		return $query;
	}

	public function get_row( $query, $format ) {
		$this->last_error = '';
		if ( false !== strpos( $query, 'tenant_42_alynt_drime_dashboard_sites' ) ) {
			return $this->site;
		}
		if ( false !== strpos( $query, 'tenant_42_alynt_drime_dashboard_snapshots' ) && false !== strpos( $query, 'ORDER BY id DESC LIMIT 1' ) ) {
			list( $row, $this->last_error ) = array_shift( $this->latest_reads ) ?? array( null, '' );
			return $row;
		}
		throw new LogicException( 'Unexpected single-row lookup.' );
	}

	public function get_results( $query, $format ) {
		if ( false !== strpos( $query, 'MAX(id) AS latest_id' ) ) {
			$this->last_error = $this->fleet_error;
			return array();
		}
		if ( empty( $this->history_reads ) || false === strpos( $query, 'ORDER BY observed_at DESC' ) ) {
			throw new LogicException( 'Unexpected snapshot-history lookup.' );
		}
		$this->history_formats[] = $format;
		list( $rows, $this->last_error ) = array_shift( $this->history_reads );
		return $rows;
	}
}
