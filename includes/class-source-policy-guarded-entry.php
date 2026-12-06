<?php
/**
 * Guarded result-only entry for the existing source-policy form and PHP setter.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once __DIR__ . '/class-source-policy-error.php';

/** Keeps the conditional writer and record lookup private. */
final class Alynt_Drime_Backups_Dashboard_Source_Policy_Guarded_Entry {
	/**
	 * Fixed application writer.
	 *
	 * @var object|null
	 */
	private $owner = null;
	/**
	 * Existing site repository contract, never a request callback.
	 *
	 * @var object|null
	 */
	private $sites = null;

	/**
	 * Builds the normal admin entry without opening the writer.
	 *
	 * @return self
	 */
	public static function application() {
		require_once __DIR__ . '/class-source-policy-application-writer.php';
		$entry        = new self();
		$entry->sites = new Alynt_Drime_Backups_Dashboard_Site_Repository();
		$entry->owner = new Alynt_Drime_Backups_Dashboard_Source_Policy_Application_Writer();
		return $entry;
	}

	/**
	 * Retains a boolean PHP setter using the same conditional writer.
	 *
	 * @param int    $site Canonical site ID.
	 * @param string $source Admitted source.
	 * @param string $mode Desired mode.
	 * @return bool
	 */
	public static function application_set( $site, $source, $mode ) {
		$entry = self::application();
		return current_user_can( 'manage_options' ) && $entry->valid_site_id( $site ) && $entry->record_matches( $site )
			&& in_array( $entry->owner->save_source_mode_if_current( null, $site, $source, $mode ), array( 'saved', 'unchanged' ), true );
	}

	/** Opens/constructs nothing. */
	private function __construct() {}

	/**
	 * Requires current capability and record resolution before one owner view read.
	 *
	 * @param mixed $site_id Raw site identity.
	 * @param mixed $source Fixed allowed source.
	 * @return array|WP_Error
	 */
	public function view( $site_id, $source ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_forbidden' );
		}
		if ( ! $this->valid_site_id( $site_id ) || 'wpvivid' !== $source ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_invalid' );
		}
		$site_id = absint( $site_id );
		if ( $site_id <= 0 || ! $this->request_owner( $site_id ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_unavailable' );
		}
		$view = $this->owner->view_source_mode( $site_id, 'wpvivid' );
		if ( Alynt_Drime_Backups_Dashboard_Source_Policy_Error::is_error( $view ) ) {
			return $this->safe_error( $view );
		}
		if ( ! is_array( $view ) || array( 'mode', 'revision' ) !== array_keys( $view ) || ! in_array( $view['mode'], array( 'required', 'external_optional' ), true ) || ! $this->revision_valid( $view['revision'] ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_unavailable' );
		}
		return $view;
	}

	/**
	 * Admits raw POST-like DATA in capability/nonce/type/revision/record order.
	 *
	 * @param mixed $request Explicit request DATA; no global POST is read here.
	 * @return string|WP_Error Literal saved/unchanged, never model arrays/truthiness.
	 */
	public function submit( $request ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_forbidden' );
		}
		if ( ! is_array( $request ) || ! isset( $request['_wpnonce'] ) || ! is_string( $request['_wpnonce'] ) || strlen( $request['_wpnonce'] ) > 128 || ! wp_verify_nonce( wp_unslash( $request['_wpnonce'] ), 'alynt_drime_backups_dashboard_update_source_policy' ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_invalid' );
		}
		if ( ! isset( $request['dashboard_site_id'], $request['source_key'], $request['source_mode'], $request['source_policy_revision'] ) || ( ! is_string( $request['dashboard_site_id'] ) && ! is_int( $request['dashboard_site_id'] ) ) || ! is_string( $request['source_key'] ) || ! is_string( $request['source_mode'] ) || ! is_string( $request['source_policy_revision'] ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_invalid' );
		}
		if ( ! $this->valid_site_id( $request['dashboard_site_id'] ) || strlen( $request['source_key'] ) > 16 || strlen( $request['source_mode'] ) > 32 || strlen( $request['source_policy_revision'] ) > 64 ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_invalid' );
		}
		$site_id  = absint( wp_unslash( $request['dashboard_site_id'] ) );
		$source   = wp_unslash( $request['source_key'] );
		$mode     = wp_unslash( $request['source_mode'] );
		$revision = wp_unslash( $request['source_policy_revision'] );
		if ( $site_id <= 0 || 'wpvivid' !== $source || ! in_array( $mode, array( 'required', 'external_optional' ), true ) || ! $this->revision_valid( $revision ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_invalid' );
		}
		if ( ! $this->request_owner( $site_id ) ) {
			return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_unavailable' );
		}
		$result = $this->owner->save_source_mode_if_current( $revision, $site_id, $source, $mode );
		if ( Alynt_Drime_Backups_Dashboard_Source_Policy_Error::is_error( $result ) ) {
			return $this->safe_error( $result );
		}
		return in_array( $result, array( 'saved', 'unchanged' ), true ) ? $result : Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( 'source_policy_save_failed' );
	}

	/**
	 * Checks the existing record before handing off to the fixed application writer.
	 *
	 * @param int $site_id Admitted site identity.
	 * @return bool
	 */
	private function request_owner( $site_id ) {
		return null !== $this->owner && null !== $this->sites && $this->record_matches( $site_id );
	}

	/** Canonical bounded identity before absint/unslash or record/provider access.
	 *
	 * @param mixed $site Raw identity.
	 * @return bool
	 */
	private function valid_site_id( $site ) {
		$maximum = (string) PHP_INT_MAX;
		return is_int( $site ) ? $site > 0 : ( is_string( $site ) && 1 === preg_match( '/\A[1-9][0-9]{0,18}\z/', $site )
			&& ( strlen( $site ) < strlen( $maximum ) || ( strlen( $site ) === strlen( $maximum ) && strcmp( $site, $maximum ) <= 0 ) ) );
	}

	/**
	 * Requires the resolved record to name the admitted site exactly.
	 *
	 * @param int $site_id Admitted site identity.
	 * @return bool
	 */
	private function record_matches( $site_id ) {
		try {
			$record = $this->sites->get( $site_id );
			return is_array( $record ) && isset( $record['id'] ) && ( is_string( $record['id'] ) || is_int( $record['id'] ) ) && (string) $record['id'] === (string) $site_id;
		} catch ( Throwable $error ) {
			return false; // No collaborator diagnostic or protected capture after failed resolution.
		}
	}

	/**
	 * Does not coerce or normalize malformed consistency DATA.
	 *
	 * @param mixed $revision Expected digest.
	 * @return bool
	 */
	private function revision_valid( $revision ) {
		return is_string( $revision ) && 1 === preg_match( '/\A[a-f0-9]{64}\z/', $revision );
	}

	/**
	 * Projects codes only; collaborator messages/data/handles never escape.
	 *
	 * @param WP_Error $error Collaborator error.
	 * @return WP_Error
	 */
	private function safe_error( WP_Error $error ) {
		// Unknown subclasses can override getters; classify their type but do not invoke them.
		$code = 'WP_Error' === get_class( $error ) ? $error->get_error_code() : '';
		return Alynt_Drime_Backups_Dashboard_Source_Policy_Error::refusal( in_array( $code, array( 'source_policy_conflict', 'source_policy_unavailable', 'source_policy_invalid', 'source_policy_storage_error', 'source_policy_write_uncertain' ), true ) ? $code : 'source_policy_save_failed' );
	}

	/** Reject serialization of the operation identity.
	 *
	 * @throws RuntimeException Always.
	 */
	public function __sleep() {
		throw new RuntimeException( 'Request root cannot be serialized' );
	}

	/** Reject crafted serialized identities as well as our own.
	 *
	 * @throws RuntimeException Always.
	 */
	public function __wakeup() {
		throw new RuntimeException( 'Request root cannot be restored' );
	}

	/** No duplicate operation identity. */
	private function __clone() {}
}
