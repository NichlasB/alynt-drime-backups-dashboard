<?php
/**
 * Snapshot availability renderer harness.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

require_once dirname( __DIR__, 2 ) . '/includes/admin/traits/trait-admin-page-basic-detail-helpers.php';
require_once dirname( __DIR__, 2 ) . '/includes/admin/traits/trait-admin-page-time-formatters.php';
require_once dirname( __DIR__, 2 ) . '/includes/admin/traits/trait-admin-page-sites-table.php';
require_once __DIR__ . '/admin-page-sites-list-wordpress-shims.php';

/** Harness uses actual consumers/decoder, stubbing unrelated shell helpers only. */
class Alynt_Drime_Backups_Dashboard_Snapshot_Availability_Harness {
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Basic_Detail_Helpers;
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Time_Formatters;
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Sites_Table;

	const MENU_SLUG = 'test';

	/**
	 * Renders one summary without repositories or actions.
	 *
	 * @param string $view View.
	 * @param array  $snapshot Snapshot.
	 * @return string
	 */
	public function html( $view, array $snapshot, array $site = array() ) {
		ob_start();
		if ( 'detail' === $view ) {
			$this->render_latest_snapshot_summary( $snapshot, $site );
		} else {
			$this->render_sites_table( array( $site + array( 'id' => 1 ) ), array( 1 => $snapshot ), array( 1 => array() ) );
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
