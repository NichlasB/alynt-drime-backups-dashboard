<?php
/**
 * Captures the real Site Detail scheduled-poll field and Sites next-poll line.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

class Alynt_Drime_Backups_Dashboard_Scheduled_Poll_Test_Harness {
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Polling_Detail_Helpers;
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Time_Formatters;
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Site_Detail;

	const MENU_SLUG = 'alynt-drime-backups-dashboard';
	private $sites;
	private $snapshots;
	private $remote_actions;
	private $detail_poll;

	/**
	 * Renders the field with isolated repositories and unrelated UI helpers.
	 *
	 * @param array $site Site row.
	 * @return array<string,string>
	 */
	public function render_values( array $site ) {
		$this->sites = new class( $site ) {
			private $row;

			public function __construct( $row ) {
				$this->row = $row;
			}

			public function get( $id ) {
				return $this->row;
			}

			public function last_site_lookup_failed() {
				return false;
			}
		};
		$this->snapshots = new class() {
			public function latest_for_site( $id ) {
				return null;
			}

			public function last_single_latest_read_failed() {
				return true;
			}

			public function recent_for_site( $id, $limit ) {
				return array();
			}

			public function last_recent_history_read_failed() {
				return true;
			}
		};
		$this->remote_actions = $this->snapshots;
		$old_get = $_GET;
		$_GET    = array( 'site_id' => '7' );
		ob_start();
		try {
			$this->render_site_detail_shell();
		} finally {
			ob_end_clean();
			$_GET = $old_get;
		}

		return array( 'Sites' => $this->next_poll_html( $site ), 'Site Detail' => $this->detail_poll );
	}

	/**
	 * Captures the value passed by the real Site Detail renderer.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param bool   $value_is_html Whether value is safe markup.
	 * @return void
	 */
	private function render_detail_item( $label, $value, $value_is_html = false ) {
		if ( 'Next scheduled poll' === $label ) {
			$this->detail_poll = $value_is_html ? $value : esc_html( $value );
		}
	}

	private function render_check_status_form( array $site, $id, $primary ) {}

	private function render_polling_pause_panel( array $site ) {}

	public function __call( $method, array $args ) {
		return '';
	}
}
