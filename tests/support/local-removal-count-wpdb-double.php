<?php
/**
 * Socket-free wpdb double for local-removal scalar counts.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

/**
 * Records the released scalar queries and supplies values with independent errors.
 */
final class Alynt_Drime_Backups_Dashboard_Test_Local_Removal_Count_WPDB {
	public $prefix = 'fixture_';
	public $last_error = '';
	public $prepared = array();
	public $scalar_values = array();
	public $scalar_errors = array();
	public $scalar_queries = array();

	public function prepare( $query, ...$args ) {
		$this->prepared[] = array( 'sql' => $query, 'args' => $args );
		return $query;
	}

	public function get_var( $query ) {
		if ( empty( $this->scalar_values ) ) {
			throw new LogicException( 'Unexpected additional scalar read.' );
		}
		$this->scalar_queries[] = $query;
		$this->last_error       = array_shift( $this->scalar_errors ) ?? '';
		return array_shift( $this->scalar_values );
	}
}
