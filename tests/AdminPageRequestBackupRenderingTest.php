<?php
/**
 * Admin request-backup rendering tests.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/support/admin-page-polling-state-rendering-bootstrap.php';
require_once __DIR__ . '/support/admin-page-request-backup-rendering-fixtures.php';

/**
 * Tests V2 request-backup UI rendering.
 */
class AdminPageRequestBackupRenderingTest extends TestCase {
	use Alynt_Drime_Backups_Dashboard_Admin_Page_Request_Backup_Rendering_Fixtures;

	/**
	 * The V2.1 detail panel renders a signed dispatch form when capability is present.
	 *
	 * @return void
	 */
	public function test_request_backup_now_panel_renders_dispatch_form_and_safe_history() {
		$harness = new Alynt_Drime_Backups_Dashboard_Polling_State_Rendering_Test_Harness();
		$site    = $this->request_backup_site();
		$snapshot = $this->request_backup_snapshot();
		$history  = array( $this->request_backup_history_row() );
		$html     = $harness->request_backup_panel_html( $site, $snapshot, $history );

		$this->assertStringContainsString( 'Request Backup Now', $html );
		$this->assertStringContainsString( 'Capability reported', $html );
		$this->assertStringContainsString( '<form method="post"', $html );
		$this->assertStringContainsString( 'value="request_backup_now"', $html );
		$this->assertStringContainsString( 'value="7"', $html );
		$this->assertStringContainsString( 'aria-describedby="adbd-request-backup-now-description"', $html );
		$this->assertStringContainsString( 'id="adbd-request-backup-now-description"', $html );
		$this->assertStringContainsString( 'Dashboard', $html );
		$this->assertStringContainsString( 'Client report', $html );
		$this->assertStringContainsString( 'Details', $html );
		$this->assertStringContainsString( 'Succeeded', $html );
		$this->assertStringContainsString( 'Scan completed safely.', $html );
		$this->assertStringContainsString( 'Found 2; Queued 0; Known 1; Attempts 1; Failed 0', $html );
		$this->assertStringNotContainsString( 'private', strtolower( $html ) );
	}

	/**
	 * Detail rows fail closed when a local signing key is missing.
	 *
	 * @return void
	 */
	public function test_request_backup_now_panel_requires_local_signing_key_when_detail_fields_are_loaded() {
		$harness = new Alynt_Drime_Backups_Dashboard_Polling_State_Rendering_Test_Harness();
		$site    = $this->request_backup_site(
			array(
				'action_key_id'                 => '',
				'action_private_key_ciphertext' => '',
			)
		);
		$snapshot = $this->request_backup_snapshot();
		$html     = $harness->request_backup_panel_html( $site, $snapshot, array() );

		$this->assertStringContainsString( 'encrypted signing key', $html );
		$this->assertStringNotContainsString( 'value="request_backup_now"', $html );
	}

	public function test_failed_snapshot_keeps_locally_justified_opt_in_under_the_existing_guard() {
		$harness = new Alynt_Drime_Backups_Dashboard_Polling_State_Rendering_Test_Harness();
		$site    = $this->request_backup_site( array( 'action_key_id' => '' ) );
		$history = array( $this->request_backup_history_row() );
		$html    = $harness->request_backup_panel_html( $site, null, $history, false, true );

		$this->assertStringContainsString( 'value="generate_action_opt_in_token"', $html );
		$this->assertStringContainsString( 'Scan completed safely.', $html );
		$this->assertStringNotContainsString( 'value="request_backup_now"', $html );
		$this->assertStringNotContainsString( 'The latest client report', $html );

		$site['enrollment_status'] = 'revoked';
		$html = $harness->request_backup_panel_html( $site, null, $history, false, true );
		$this->assertStringNotContainsString( 'value="generate_action_opt_in_token"', $html );
	}

}
