<?php
/**
 * Socket-free wpdb double for Site Detail action-history reads.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

final class Alynt_Drime_Backups_Dashboard_Test_Site_Detail_Action_History_WPDB {
	public $prefix = 'tenant_42_';
	public $last_error = '';
	public $later_error = '';
	public $later_reads = 0;
	public $history_queries = array();
	public $history_formats = array();
	private $history_reads;

	public function __construct( array $history_reads ) {
		$this->history_reads = $history_reads;
	}

	public function prepare( $query, ...$args ) {
		if ( false !== strpos( $query, 'ORDER BY requested_at DESC' ) ) {
			$this->history_queries[] = array( $query, $args );
		}
		return $query;
	}

	public function get_row( $query, $format ) {
		if ( 'later_local_read' === $query ) {
			++$this->later_reads;
			$this->last_error = $this->later_error;
			return null;
		}
		if ( false !== strpos( $query, 'tenant_42_alynt_drime_dashboard_sites' ) ) {
			$this->last_error = '';
			return array(
				'id' => 42,
				'site_label' => 'Fixture site',
				'enrollment_status' => 'active',
				'polling_key_id' => 'fixture-key',
				'polling_secret_ciphertext' => 'synthetic ciphertext',
			);
		}
		throw new LogicException( 'Unexpected single-row lookup.' );
	}

	public function get_results( $query, $format ) {
		if ( empty( $this->history_reads ) || false === strpos( $query, 'ORDER BY requested_at DESC' ) ) {
			throw new LogicException( 'Unexpected action-history lookup.' );
		}
		$this->history_formats[] = $format;
		list( $rows, $this->last_error ) = array_shift( $this->history_reads );
		return $rows;
	}
}
