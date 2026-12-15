<?php
/**
 * Dashboard diagnostics.
 *
 * @package Alynt_Drime_Backups_Dashboard
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds redacted operator diagnostics for the dashboard admin UI.
 *
 * @since 0.1.0
 */
class Alynt_Drime_Backups_Dashboard_Diagnostics {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Scheduler;
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Support;
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Site_Metrics;
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Site_Metric_Helpers;
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Local_Removal_Metric_Helpers;

	/**
	 * Site repository.
	 *
	 * @var Alynt_Drime_Backups_Dashboard_Site_Repository
	 */
	private $sites;

	/**
	 * Snapshot repository.
	 *
	 * @var Alynt_Drime_Backups_Dashboard_Snapshot_Repository
	 */
	private $snapshots;

	/**
	 * Status classifier.
	 *
	 * @var Alynt_Drime_Backups_Dashboard_Status_Classifier
	 */
	private $classifier;

	/**
	 * Structured event log.
	 *
	 * @var Alynt_Drime_Backups_Dashboard_Event_Log
	 */
	private $event_log;

	/**
	 * Remote action repository.
	 *
	 * @var Alynt_Drime_Backups_Dashboard_Remote_Action_Repository
	 */
	private $remote_actions;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 *
	 * @param Alynt_Drime_Backups_Dashboard_Site_Repository|null          $sites Site repository.
	 * @param Alynt_Drime_Backups_Dashboard_Snapshot_Repository|null      $snapshots Snapshot repository.
	 * @param Alynt_Drime_Backups_Dashboard_Status_Classifier|null        $classifier Status classifier.
	 * @param Alynt_Drime_Backups_Dashboard_Event_Log|null                $event_log Event log.
	 * @param Alynt_Drime_Backups_Dashboard_Remote_Action_Repository|null $remote_actions Remote action repository.
	 */
	public function __construct( $sites = null, $snapshots = null, $classifier = null, $event_log = null, $remote_actions = null ) {
		$this->sites          = $sites instanceof Alynt_Drime_Backups_Dashboard_Site_Repository ? $sites : new Alynt_Drime_Backups_Dashboard_Site_Repository();
		$this->snapshots      = $snapshots instanceof Alynt_Drime_Backups_Dashboard_Snapshot_Repository ? $snapshots : new Alynt_Drime_Backups_Dashboard_Snapshot_Repository();
		$this->classifier     = $classifier instanceof Alynt_Drime_Backups_Dashboard_Status_Classifier ? $classifier : new Alynt_Drime_Backups_Dashboard_Status_Classifier();
		$this->event_log      = $event_log instanceof Alynt_Drime_Backups_Dashboard_Event_Log ? $event_log : new Alynt_Drime_Backups_Dashboard_Event_Log();
		$this->remote_actions = $remote_actions instanceof Alynt_Drime_Backups_Dashboard_Remote_Action_Repository ? $remote_actions : new Alynt_Drime_Backups_Dashboard_Remote_Action_Repository();
	}

	/**
	 * Collects safe diagnostics for operator display.
	 *
	 * @since 0.1.0
	 *
	 * @return array<string,mixed>
	 */
	public function collect() {
		$inputs    = $this->diagnostic_site_inputs();
		$now       = time();
		$scheduler = $this->scheduler_diagnostics( $now );
		$site_data = $this->site_diagnostics( $inputs, $now, 8 );
		$logging   = $this->logging_diagnostics();

		return array( 'scheduler' => $scheduler ) + $site_data + array(
			'logging' => $logging,
			'support' => $this->support_summary_from_diagnostics( $scheduler, $site_data, $logging, $now, $this->remote_actions->support_summary() ),
		);
	}

	/**
	 * Reads diagnostic inputs, or uses those supplied explicitly by the caller.
	 *
	 * @param array<int,array<string,mixed>>|null $sites Sites.
	 * @param array<int,array<string,mixed>>|null $snapshots Snapshots keyed by site ID.
	 * @return array{sites:array,snapshots:array|null}|null Null inputs mean the site list failed; null snapshots mean the latest read failed.
	 */
	private function diagnostic_site_inputs( $sites = null, $snapshots = null ) {
		$snapshots = is_array( $snapshots ) ? $snapshots : array();
		if ( null === $sites ) {
			$sites = $this->sites->all();
			if ( $this->sites->last_list_read_failed() ) {
				return null;
			}
			$snapshots = $this->snapshots->latest_by_site_ids( $this->site_ids( $sites ) );
			if ( $this->snapshots->last_latest_read_failed() ) {
				$snapshots = null;
			}
		}

		return array(
			'sites'     => is_array( $sites ) ? $sites : array(),
			'snapshots' => $snapshots,
		);
	}

	/**
	 * Builds measurements only when the site inputs are available.
	 *
	 * @param array{sites:array,snapshots:array|null}|null $inputs Site and snapshot inputs.
	 * @param int                                          $now Current Unix timestamp.
	 * @param int                                          $recent_limit Maximum number of recent outcomes.
	 * @return array<string,mixed>
	 */
	private function site_diagnostics( $inputs, $now, $recent_limit ) {
		if ( null === $inputs ) {
			return array( 'site_data_available' => false );
		}

		$sites             = $inputs['sites'];
		$counts            = $this->count_diagnostics( $sites, $inputs['snapshots'], $now );
		$attention_history = $this->attention_history_diagnostics( $sites );
		$attention_summary = 'unavailable';
		if ( null !== $attention_history ) {
			$counts['attention_history'] = $attention_history;
			$attention_summary           = $this->attention_history_summary_code( $attention_history );
		}

		$result = array(
			'counts'    => $counts,
			'summaries' => array( 'attention_history' => $attention_summary ),
			'recent'    => $this->recent_poll_outcomes( $sites, $recent_limit ),
		);
		if ( null === $inputs['snapshots'] ) {
			$result['latest_snapshot_data_available'] = false;
		}

		return $result;
	}

	/**
	 * Gets the structured event log.
	 *
	 * @since 0.1.0
	 *
	 * @return Alynt_Drime_Backups_Dashboard_Event_Log
	 */
	public function event_log() {
		return $this->event_log;
	}

	/**
	 * Builds logging diagnostics.
	 *
	 * @return array<string,mixed>
	 */
	private function logging_diagnostics() {
		$settings = $this->event_log->settings();

		return array(
			'settings' => $settings,
			'summary'  => $this->event_log->summary(),
			'events'   => $this->event_log->recent_events( 25 ),
			'audit'    => array(
				'summary' => $this->event_log->audit_summary(),
				'events'  => $this->event_log->recent_audit_events( 25 ),
			),
		);
	}
}
