<?php
/**
 * Dashboard storage schema.
 *
 * @package Alynt_Drime_Backups_Dashboard
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns local dashboard tables.
 *
 * @since 0.1.0
 */
class Alynt_Drime_Backups_Dashboard_Storage {
	const SCHEMA_VERSION        = '8';
	const OPTION_SCHEMA_VERSION = 'alynt_drime_backups_dashboard_schema_version';

	/**
	 * Returns the sites table name.
	 *
	 * @since 0.1.0
	 *
	 * @return string
	 */
	public static function sites_table() {
		global $wpdb;

		return $wpdb->prefix . 'alynt_drime_dashboard_sites';
	}

	/**
	 * Returns the snapshots table name.
	 *
	 * @since 0.1.0
	 *
	 * @return string
	 */
	public static function snapshots_table() {
		global $wpdb;

		return $wpdb->prefix . 'alynt_drime_dashboard_snapshots';
	}

	/**
	 * Returns the remote actions table name.
	 *
	 * @since 0.1.15
	 *
	 * @return string
	 */
	public static function actions_table() {
		global $wpdb;

		return $wpdb->prefix . 'alynt_drime_dashboard_actions';
	}

	/**
	 * Installs or upgrades dashboard-owned tables.
	 *
	 * @since 0.1.0
	 *
	 * @return true|WP_Error
	 */
	public static function maybe_install() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$sites_table     = self::sites_table();
		$snapshots_table = self::snapshots_table();
		$actions_table   = self::actions_table();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$queries = array(
			$sites_table     => "CREATE TABLE {$sites_table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				public_id char(36) NOT NULL,
				site_uuid char(36) NULL,
				site_label varchar(191) NOT NULL DEFAULT '',
				expected_origin varchar(255) NOT NULL DEFAULT '',
				environment varchar(32) NOT NULL DEFAULT 'production',
				enrollment_status varchar(32) NOT NULL DEFAULT 'pending',
				pairing_secret_hash varchar(255) NULL,
				pairing_expires_at datetime NULL,
				polling_key_id varchar(64) NULL,
				polling_secret_ciphertext longtext NULL,
				action_key_id varchar(128) NULL,
				action_private_key_ciphertext longtext NULL,
				plugin_version varchar(64) NULL,
				payload_schema_version smallint(5) unsigned NULL,
				overall_status varchar(32) NOT NULL DEFAULT 'pending',
				last_poll_attempt_at datetime NULL,
				last_seen_at datetime NULL,
				next_poll_at datetime NULL,
				consecutive_failures int(10) unsigned NOT NULL DEFAULT 0,
				last_error_code varchar(64) NULL,
				last_error_summary text NULL,
				paused_at datetime NULL,
				archived_at datetime NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY public_id (public_id),
				UNIQUE KEY site_uuid (site_uuid),
				KEY expected_origin (expected_origin(191)),
				KEY pending_origin (expected_origin(191), enrollment_status, pairing_expires_at),
				KEY enrollment_status (enrollment_status),
				KEY action_key_id (action_key_id),
				KEY next_poll_at (next_poll_at),
				KEY poll_due (enrollment_status, paused_at, next_poll_at, id),
				KEY archived_at (archived_at),
				KEY last_seen_at (last_seen_at)
			) {$charset_collate};",
			$snapshots_table => "CREATE TABLE {$snapshots_table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				dashboard_site_id bigint(20) unsigned NOT NULL,
				schema_version smallint(5) unsigned NOT NULL DEFAULT 1,
				observed_at datetime NOT NULL,
				payload_fingerprint char(64) NOT NULL DEFAULT '',
				overall_status varchar(32) NOT NULL DEFAULT '',
				queue_count int(10) unsigned NOT NULL DEFAULT 0,
				uploaded_count int(10) unsigned NOT NULL DEFAULT 0,
				failed_count int(10) unsigned NOT NULL DEFAULT 0,
				active_upload tinyint(1) NOT NULL DEFAULT 0,
				warning_count int(10) unsigned NOT NULL DEFAULT 0,
				cron_status varchar(64) NOT NULL DEFAULT '',
				payload_json longtext NOT NULL,
				PRIMARY KEY  (id),
				KEY site_observed (dashboard_site_id, observed_at),
				KEY site_fingerprint (dashboard_site_id, payload_fingerprint),
				KEY site_latest (dashboard_site_id, id),
				KEY retention_cleanup (observed_at, id),
				KEY overall_status (overall_status)
			) {$charset_collate};",
			$actions_table   => "CREATE TABLE {$actions_table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				public_id char(36) NOT NULL,
				dashboard_site_id bigint(20) unsigned NOT NULL,
				action_type varchar(64) NOT NULL DEFAULT '',
				state varchar(32) NOT NULL DEFAULT 'queued_for_dispatch',
				idempotency_key varchar(128) NOT NULL DEFAULT '',
				action_key_id varchar(128) NOT NULL DEFAULT '',
				requested_by bigint(20) unsigned NOT NULL DEFAULT 0,
				requested_at datetime NOT NULL,
				dispatched_at datetime NULL,
				accepted_at datetime NULL,
				completed_at datetime NULL,
				expires_at datetime NOT NULL,
				last_seen_at datetime NULL,
				retry_after_seconds int(10) unsigned NOT NULL DEFAULT 0,
				result_code varchar(64) NOT NULL DEFAULT '',
				result_summary text NULL,
				client_state varchar(32) NULL,
				client_result_code varchar(64) NULL,
				client_result_summary text NULL,
				client_counts_json longtext NULL,
				client_updated_at datetime NULL,
				reconciled_at datetime NULL,
				request_fingerprint char(64) NOT NULL DEFAULT '',
				redacted_context_json longtext NOT NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY public_id (public_id),
				KEY site_requested (dashboard_site_id, requested_at),
				KEY site_state_requested (dashboard_site_id, state, requested_at),
				KEY state_expires (state, expires_at),
				KEY idempotency_key (idempotency_key),
				KEY completed_at (completed_at, id)
			) {$charset_collate};",
		);

		try {
			// WordPress 6.0 dbDelta compares type text literally. MySQL 8.0.19+
			// omits these integer display widths from DESCRIBE; their ranges,
			// signedness and defaults are unchanged. Keep tinyint(1) as-is.
			if ( self::uses_widthless_mysql_metadata( $wpdb ) ) {
				$queries = str_replace(
					array( ' bigint(20) ', ' smallint(5) ', ' int(10) ' ),
					array( ' bigint ', ' smallint ', ' int ' ),
					$queries
				);
			}
			// Forced reinstallation must not leave a previously current marker on failure.
			if ( self::SCHEMA_VERSION === self::installed_version() ) {
				update_option( self::OPTION_SCHEMA_VERSION, '', false );
				if ( self::SCHEMA_VERSION === self::installed_version() ) {
					return self::installation_error();
				}
			}
			foreach ( $queries as $query ) {
				dbDelta( $query );
			}
			foreach ( $queries as $table => $query ) {
				$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Upgrade-only schema verification, not a request cache.
				if ( $table !== $exists || ! empty( $wpdb->last_error ) ) {
					return self::installation_error();
				}
				// Planned-change strings are not success: the schema must now converge.
				$remaining = dbDelta( $query, false );
				if ( ! is_array( $remaining ) || array() !== $remaining || ! empty( $wpdb->last_error ) ) {
					return self::installation_error();
				}
			}
			update_option( self::OPTION_SCHEMA_VERSION, self::SCHEMA_VERSION, false );
			if ( self::SCHEMA_VERSION !== self::installed_version() ) {
				return self::installation_error();
			}
		} catch ( Throwable $error ) {
			return self::installation_error();
		}

		return true;
	}

	/**
	 * Ensures installed schemas receive safe dbDelta upgrades after plugin updates.
	 *
	 * @since 0.1.0
	 *
	 * @return true|WP_Error
	 */
	public static function maybe_upgrade() {
		$stored_version = self::installed_version();

		if ( self::SCHEMA_VERSION === $stored_version ) {
			return true;
		}

		return self::maybe_install();
	}

	/**
	 * Reads the version without coercing corrupt compound option values.
	 *
	 * @return string
	 */
	private static function installed_version() {
		$stored = function_exists( 'get_option' ) ? get_option( self::OPTION_SCHEMA_VERSION, '' ) : '';
		return is_scalar( $stored ) ? (string) $stored : '';
	}

	/**
	 * Selects MySQL's current type spelling, not MariaDB or ambiguous servers.
	 *
	 * @param wpdb $wpdb WordPress database connection.
	 * @return bool
	 */
	private static function uses_widthless_mysql_metadata( $wpdb ) {
		if ( ! method_exists( $wpdb, 'db_server_info' ) ) {
			return false;
		}
		$server = $wpdb->db_server_info();
		return is_string( $server ) && preg_match( '/\A([0-9]+\.[0-9]+\.[0-9]+)(?:-commercial)?(?:-log)?\z/', $server, $parts )
			&& version_compare( $parts[1], '8.0.19', '>=' );
	}

	/**
	 * Returns a safe failure without exposing SQL or connection details.
	 *
	 * @return WP_Error
	 */
	private static function installation_error() {
		return new WP_Error( 'dashboard_schema_install_failed', __( 'The dashboard could not finish its storage update. Please retry activation or contact support. Dashboard operations are paused until the update succeeds.', 'alynt-drime-backups-dashboard' ) );
	}
}
