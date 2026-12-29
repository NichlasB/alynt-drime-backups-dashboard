<?php
/**
 * Diagnostics site metrics helpers.
 *
 * @package Alynt_Drime_Backups_Dashboard
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds site count and recent polling diagnostics.
 *
 * @since 0.1.0
 */
trait Alynt_Drime_Backups_Dashboard_Diagnostics_Site_Metrics {
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Backup_Source_Metrics;
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Restore_Readiness_Metrics;
	use Alynt_Drime_Backups_Dashboard_Diagnostics_Attention_History_Metrics;

	/**
	 * Builds site count diagnostics.
	 *
	 * @param array<int,array<string,mixed>>      $sites Sites.
	 * @param array<int,array<string,mixed>>|null $snapshots Snapshots keyed by site ID, or null if unreadable.
	 * @param int                                 $now Current Unix timestamp.
	 * @return array<string,mixed>
	 */
	private function count_diagnostics( array $sites, ?array $snapshots, $now ) {
		$counts = array(
			'total_sites'         => count( $sites ),
			'polling_ready'       => 0,
			'not_polling'         => 0,
			'due_now'             => 0,
			'missing_credentials' => 0,
			'paused'              => 0,
			'with_failures'       => 0,
			'statuses'            => array(),
			'record_states'       => array(
				'active'              => 0,
				'awaiting_first_poll' => 0,
				'pending'             => 0,
				'revoked'             => 0,
				'archived'            => 0,
				'other'               => 0,
				'unknown'             => 0,
			),
			'backup_sources'      => array(
				'reporting_sites'            => 0,
				'stale_sources'              => 0,
				'no_upload_evidence_sources' => 0,
				'not_configured_sources'     => 0,
			),
			'schedule_management' => array(
				'reporting_sites'                  => 0,
				'preview_only_sites'               => 0,
				'apply_sites'                      => 0,
				'unavailable_sites'                => 0,
				'reported_schedules'               => 0,
				'rollback_preview_supported_sites' => 0,
				'rollback_preview_hidden_sites'    => 0,
				'rollback_apply_advertised_sites'  => 0,
			),
			'cleanup_preview'     => array(
				'reporting_sites'                    => 0,
				'preview_supported_sites'            => 0,
				'unavailable_sites'                  => 0,
				'apply_or_mutation_advertised_sites' => 0,
				'supported_categories'               => 0,
			),
			'restore_readiness'   => array(
				'reporting_sites'       => 0,
				'evidence_sites'        => 0,
				'incomplete_sites'      => 0,
				'stale_sites'           => 0,
				'incompatible_sites'    => 0,
				'unknown_sites'         => 0,
				'reported_candidates'   => 0,
				'complete_candidates'   => 0,
				'incomplete_candidates' => 0,
			),
			'local_removal'       => array(
				'archived_records'         => 0,
				'ready_records'            => 0,
				'blocked_records'          => 0,
				'retained_snapshot_rows'   => 0,
				'retained_action_rows'     => 0,
				'non_terminal_action_rows' => 0,
			),
		);

		$local_removal_counts_by_site = $this->local_removal_counts_for_sites( $sites );
		if ( null === $local_removal_counts_by_site ) {
			$counts['local_removal'] = array(
				'archived_records' => 0,
				'counts_available' => false,
			);
		}

		foreach ( $sites as $site ) {
			$site_id  = isset( $site['id'] ) ? (int) $site['id'] : 0;
			$snapshot = $snapshots[ $site_id ] ?? null;
			$state    = $this->site_record_state( $site );

			if ( null !== $snapshots ) {
				$status   = $this->classifier->classify( $site, $snapshot, $now );
				$category = isset( $status['category'] ) ? (string) $status['category'] : 'unknown';

				$counts['statuses'][ $category ] = ( $counts['statuses'][ $category ] ?? 0 ) + 1;
			}

			if ( ! isset( $counts['record_states'][ $state ] ) ) {
				$counts['record_states'][ $state ] = 0;
			}

			++$counts['record_states'][ $state ];

			if ( ! empty( $site['archived_at'] ) ) {
				if ( null === $local_removal_counts_by_site ) {
					++$counts['local_removal']['archived_records'];
				} else {
					$local_removal_counts = $this->local_removal_readiness_diagnostics( $site, $local_removal_counts_by_site );

					foreach ( $local_removal_counts as $key => $value ) {
						$counts['local_removal'][ $key ] += $value;
					}
				}

				++$counts['not_polling'];
				continue;
			}

			if ( ! empty( $site['paused_at'] ) ) {
				++$counts['paused'];
			}

			if ( $this->is_polling_ready( $site ) ) {
				++$counts['polling_ready'];

				if ( $this->is_due_now( $site, $now ) ) {
					++$counts['due_now'];
				}
			} elseif ( $this->is_enrolled_for_polling( $site ) && empty( $site['paused_at'] ) && ! $this->has_polling_credentials( $site ) ) {
				++$counts['missing_credentials'];
			}

			if ( ! $this->is_polling_ready( $site ) ) {
				++$counts['not_polling'];
			}

			if ( ! empty( $site['consecutive_failures'] ) ) {
				++$counts['with_failures'];
			}

			if ( null === $snapshots ) {
				continue;
			}

			$source_counts = $this->backup_source_diagnostics( $snapshot );

			foreach ( $source_counts as $key => $value ) {
				$counts['backup_sources'][ $key ] += $value;
			}

			$schedule_counts = $this->schedule_management_diagnostics( $snapshot );

			foreach ( $schedule_counts as $key => $value ) {
				$counts['schedule_management'][ $key ] += $value;
			}

			$cleanup_counts = $this->cleanup_preview_diagnostics( $snapshot );

			foreach ( $cleanup_counts as $key => $value ) {
				$counts['cleanup_preview'][ $key ] += $value;
			}

			$restore_readiness_counts = $this->restore_readiness_diagnostics( $snapshot );

			foreach ( $restore_readiness_counts as $key => $value ) {
				if ( ! isset( $counts['restore_readiness'][ $key ] ) ) {
					$counts['restore_readiness'][ $key ] = 0;
				}

				$counts['restore_readiness'][ $key ] += $value;
			}
		}

		if ( null === $snapshots ) {
			unset( $counts['statuses'], $counts['backup_sources'], $counts['schedule_management'], $counts['cleanup_preview'], $counts['restore_readiness'] );
		} else {
			ksort( $counts['statuses'] );
		}

		return $counts;
	}

	/**
	 * Builds recent safe polling outcomes.
	 *
	 * @param array<int,array<string,mixed>> $sites Sites.
	 * @param int                            $limit Maximum rows.
	 * @return array<int,array<string,mixed>>
	 */
	private function recent_poll_outcomes( array $sites, $limit = 8 ) {
		$recent = array();

		foreach ( $sites as $site ) {
			if ( empty( $site['last_poll_attempt_at'] ) ) {
				continue;
			}

			$recent[] = array(
				'site_id'              => isset( $site['id'] ) ? (int) $site['id'] : 0,
				'site_label'           => $this->site_name( $site ),
				'enrollment_status'    => isset( $site['enrollment_status'] ) ? sanitize_key( $site['enrollment_status'] ) : '',
				'overall_status'       => isset( $site['overall_status'] ) ? sanitize_key( $site['overall_status'] ) : '',
				'last_poll_attempt_at' => (string) $site['last_poll_attempt_at'],
				'last_seen_at'         => isset( $site['last_seen_at'] ) ? (string) $site['last_seen_at'] : '',
				'next_poll_at'         => isset( $site['next_poll_at'] ) ? (string) $site['next_poll_at'] : '',
				'next_poll_display'    => array(
					'status'          => $site['enrollment_status'] ?? '',
					'archived'        => ! empty( $site['archived_at'] ),
					'paused'          => ! empty( $site['paused_at'] ),
					'has_credentials' => $this->has_polling_credentials( $site ),
					'at'              => array_key_exists( 'next_poll_at', $site ) ? $site['next_poll_at'] : '',
				),
				'consecutive_failures' => isset( $site['consecutive_failures'] ) ? max( 0, (int) $site['consecutive_failures'] ) : 0,
				'last_error_code'      => isset( $site['last_error_code'] ) ? sanitize_key( $site['last_error_code'] ) : '',
				'last_error_summary'   => isset( $site['last_error_summary'] ) ? sanitize_text_field( $site['last_error_summary'] ) : '',
			);
		}

		usort(
			$recent,
			function ( $left, $right ) {
				return $this->timestamp( $right['last_poll_attempt_at'] ) <=> $this->timestamp( $left['last_poll_attempt_at'] );
			}
		);

		return array_slice( $recent, 0, max( 1, min( 50, (int) $limit ) ) );
	}
}
