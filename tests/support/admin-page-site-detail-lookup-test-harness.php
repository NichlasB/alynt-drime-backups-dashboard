<?php
/**
 * Isolated Site Detail shell harness.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

final class Alynt_Drime_Backups_Dashboard_Site_Detail_Lookup_Test_Harness {
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Site_Detail;
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Status_History_Detail_Helpers;

	const MENU_SLUG = 'alynt-drime-backups-dashboard';
	public $calls = array();
	private $sites;
	private $snapshots;
	private $remote_actions;
	private $classifier;
	private $request_backup_panel;

	public function __construct( $snapshots, $actions, $classifier, ?callable $request_backup_panel = null ) {
		$this->sites          = new Alynt_Drime_Backups_Dashboard_Site_Repository();
		$this->snapshots      = $snapshots;
		$this->remote_actions = $actions;
		$this->classifier     = $classifier;
		$this->request_backup_panel = $request_backup_panel;
	}

	public function render( $id, $db, array $query = array() ) {
		$this->calls = array();
		$previous_get = $_GET;
		$had_wpdb     = array_key_exists( 'wpdb', $GLOBALS );
		$previous     = $GLOBALS['wpdb'] ?? null;
		$_GET         = $id > 0 ? array( 'site_id' => (string) $id ) + $query : $query;
		$GLOBALS['wpdb'] = $db;
		ob_start();
		try {
			$this->render_site_detail_shell();
			return (string) ob_get_contents();
		} finally {
			ob_end_clean();
			$_GET = $previous_get;
			if ( $had_wpdb ) {
				$GLOBALS['wpdb'] = $previous;
			} else {
				unset( $GLOBALS['wpdb'] );
			}
		}
	}

	public function __call( $method, array $args ) {
		$this->calls[ $method ][] = $args;
		switch ( $method ) {
			case 'site_name':
				return $args[0]['site_label'];
			case 'status_notice_tone':
				return 'info';
			case 'next_poll_presentation':
				return array( 'html' => '', 'muted' => false );
			case 'render_check_status_form':
				echo '<form data-test-check-status></form>';
				return;
			case 'render_request_backup_now_panel':
				if ( null !== $this->request_backup_panel ) {
					echo ( $this->request_backup_panel )( ...$args );
				}
				return;
		}

		$unrelated = array(
			'status_badge', 'environment_label', 'status_guidance', 'render_detail_item',
			'enrollment_label', 'credential_state', 'time_html', 'safe_error_label',
			'render_action_opt_in_token_panel', 'render_polling_pause_panel',
			'render_schedule_management_panel',
			'render_cleanup_preview_panel', 'render_restore_readiness_panel',
			'render_source_policy_panel', 'render_latest_snapshot_summary',
			'render_archive_record_panel', 'render_retained_record_removal_preview_panel',
			'render_revoked_record_guidance',
		);
		if ( in_array( $method, $unrelated, true ) ) {
			return '';
		}
		throw new LogicException( 'Unexpected Site Detail collaborator: ' . $method );
	}
}
