<?php
/**
 * Remote action repository.
 *
 * @package Alynt_Drime_Backups_Dashboard
 * @since   0.1.15
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores dashboard-owned remote action request records.
 *
 * @since 0.1.15
 */
class Alynt_Drime_Backups_Dashboard_Remote_Action_Repository {

	use Alynt_Drime_Backups_Dashboard_Remote_Action_Repository_Sanitizers;
	use Alynt_Drime_Backups_Dashboard_Remote_Action_Repository_Context_Sanitizers;
	use Alynt_Drime_Backups_Dashboard_Remote_Action_Repository_Context;
	use Alynt_Drime_Backups_Dashboard_Remote_Action_Repository_Lookups;
	use Alynt_Drime_Backups_Dashboard_Remote_Action_Repository_Rollback_Preview_Lookups;
	use Alynt_Drime_Backups_Dashboard_Remote_Action_Repository_Summary;
	use Alynt_Drime_Backups_Dashboard_Remote_Action_Repository_State;
	use Alynt_Drime_Backups_Dashboard_Remote_Action_Repository_Reconciliation;

	const DEFAULT_STATE                       = 'queued_for_dispatch';
	const RETENTION_DAYS                      = 90;
	const ACCEPTED_CONFIRMATION_STALE_SECONDS = 1800;
	const RUNNING_CONFIRMATION_STALE_SECONDS  = 3600;
	const SCHEDULE_PREVIEW_FRESH_SECONDS      = 900;

	/**
	 * Capability sanitizer.
	 *
	 * @var Alynt_Drime_Backups_Dashboard_Remote_Action_Capabilities
	 */
	private $capabilities;

	/**
	 * Captured failure of the most recent scalar site count.
	 *
	 * @var bool
	 */
	private $last_site_count_read_failed = false;

	/**
	 * Whether the last batch count was incomplete after the existing fallback.
	 *
	 * @var bool
	 */
	private $last_count_batch_read_failed = false;

	/**
	 * Reports the last batch count outcome without exposing SQL details.
	 *
	 * @internal Used by Diagnostics to reject incomplete totals.
	 * @return bool Whether a count remained unreadable.
	 */
	public function last_count_batch_read_failed() {
		return $this->last_count_batch_read_failed;
	}

	/**
	 * Reports the last scalar count outcome without exposing SQL details.
	 *
	 * @return bool Whether the most recent per-site action count failed.
	 */
	public function last_site_count_read_failed() {
		return $this->last_site_count_read_failed;
	}

	/**
	 * Constructor.
	 *
	 * @since 0.1.15
	 *
	 * @param Alynt_Drime_Backups_Dashboard_Remote_Action_Capabilities|null $capabilities Capability sanitizer.
	 */
	public function __construct( $capabilities = null ) {
		$this->capabilities = $capabilities instanceof Alynt_Drime_Backups_Dashboard_Remote_Action_Capabilities ? $capabilities : new Alynt_Drime_Backups_Dashboard_Remote_Action_Capabilities();
	}
}
