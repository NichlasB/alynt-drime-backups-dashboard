<?php
/**
 * Retained-record rendering helpers for admin polling-state rendering tests.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

/**
 * Exposes retained-record setup helpers for polling-state harness tests.
 */
trait Alynt_Drime_Backups_Dashboard_Polling_State_Rendering_Retained_Record_Methods {
	/**
	 * Renders either preview surface using the current repositories.
	 *
	 * @param array<string,mixed> $site Site row.
	 * @param bool                $row_hint Whether to render the compact hint.
	 * @return string
	 */
	public function retained_removal_html_using_repositories( array $site, $row_hint ) {
		if ( $row_hint ) {
			return $this->retained_record_removal_row_hint( $site, $site['id'] );
		}

		ob_start();
		$this->render_retained_record_removal_preview_panel( $site, $site['id'] );
		return (string) ob_get_clean();
	}

	/**
	 * Configures counting repositories for retained-record removal rendering.
	 *
	 * @param int $snapshot_count Snapshot count.
	 * @param int $action_count Action history row count.
	 * @param int $non_terminal_action_count Non-terminal action row count.
	 * @return void
	 */
	private function configure_retained_record_counts( $snapshot_count, $action_count, $non_terminal_action_count ) {
		$this->snapshots      = new Alynt_Drime_Backups_Dashboard_Counting_Snapshot_Repository_Test_Double( $snapshot_count );
		$this->remote_actions = new Alynt_Drime_Backups_Dashboard_Counting_Remote_Action_Repository_Test_Double( $action_count, $non_terminal_action_count );
	}
}
