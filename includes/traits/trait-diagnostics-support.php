<?php
/**
 * Diagnostics support summary helpers.
 *
 * @package Alynt_Drime_Backups_Dashboard
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds support-safe diagnostics summaries.
 *
 * @since 0.1.0
 */
trait Alynt_Drime_Backups_Dashboard_Diagnostics_Support {

	use Alynt_Drime_Backups_Dashboard_Diagnostics_Support_Sections;

	/**
	 * Builds a redacted support-copy summary.
	 *
	 * This intentionally omits site labels, domains, credentials, authorization
	 * headers, raw response bodies, raw payload JSON, and local paths.
	 *
	 * @since 0.1.0
	 *
	 * @param array<int,array<string,mixed>>|null $sites Sites, or null to read the site list.
	 * @param array<int,array<string,mixed>>|null $snapshots Snapshots keyed by site ID.
	 * @param int|null                            $now Current Unix timestamp.
	 * @return array<string,mixed>
	 */
	public function support_summary( $sites = null, $snapshots = null, $now = null ) {
		$inputs    = $this->diagnostic_site_inputs( $sites, $snapshots );
		$now       = null === $now ? time() : (int) $now;
		$scheduler = $this->scheduler_diagnostics( $now );
		$site_data = $this->site_diagnostics( $inputs, $now, 10 );
		$logging   = array(
			'settings' => $this->event_log->settings(),
			'summary'  => $this->event_log->summary(),
			'audit'    => array(
				'summary' => $this->event_log->audit_summary(),
			),
		);

		return $this->support_summary_from_diagnostics( $scheduler, $site_data, $logging, $now, $this->read_remote_action_summary() );
	}

	/**
	 * Reads action totals and captures their availability before using them.
	 *
	 * @return array<string,mixed>|null Null when the read failed.
	 */
	private function read_remote_action_summary() {
		$summary = $this->remote_actions->support_summary();

		return $this->remote_actions->last_support_summary_read_failed() ? null : $summary;
	}

	/**
	 * Builds support-safe diagnostics from already-collected sections.
	 *
	 * @param array<string,mixed>      $scheduler Scheduler diagnostics.
	 * @param array<string,mixed>      $site_data Site measurements or their unavailable marker.
	 * @param array<string,mixed>      $logging Logging diagnostics.
	 * @param int                      $now Current Unix timestamp.
	 * @param array<string,mixed>|null $remote_actions Remote action aggregate summary, or null if unavailable.
	 * @return array<string,mixed>
	 */
	private function support_summary_from_diagnostics( array $scheduler, array $site_data, array $logging, $now, ?array $remote_actions ) {
		$now = (int) $now;

		$support = array(
			'plugin'    => array(
				'name'    => 'Alynt Drime Backups Dashboard',
				'version' => defined( 'ALYNT_DRIME_BACKUPS_DASHBOARD_VERSION' ) ? ALYNT_DRIME_BACKUPS_DASHBOARD_VERSION : '',
			),
			'generated' => array(
				'current_utc' => gmdate( 'Y-m-d H:i:s', $now ),
			),
			'scheduler' => array(
				'poll_schedule_state' => $scheduler['poll_schedule_state'],
				'cleanup_state'       => $scheduler['cleanup_state'],
				'poll_interval'       => $scheduler['poll_interval_seconds'],
				'batch_size'          => $scheduler['poll_batch_size'],
				'retention_days'      => $scheduler['retention_days'],
				'global_lock_active'  => $scheduler['global_lock_active'],
			),
		);

		if ( isset( $scheduler['stored_poll_recurrence'] ) ) {
			$support['scheduler']['stored_poll_recurrence'] = $scheduler['stored_poll_recurrence'];
		}

		if ( isset( $site_data['site_data_available'] ) ) {
			$support['site_data_available'] = false;
		} else {
			$support['counts']    = $site_data['counts'];
			$support['summaries'] = $this->support_diagnostic_summaries( $site_data['summaries'] );
		}
		if ( false === ( $site_data['latest_snapshot_data_available'] ?? true ) ) {
			$support['latest_snapshot_data_available'] = false;
		}
		$support['logging'] = $this->support_logging_summary_from_diagnostics( $logging );
		$support['actions'] = $this->support_remote_action_summary( $remote_actions );
		if ( isset( $site_data['recent'] ) ) {
			$support['recent_safe'] = $this->support_recent_outcomes( $site_data['recent'] );
		}

		return $support;
	}
}
