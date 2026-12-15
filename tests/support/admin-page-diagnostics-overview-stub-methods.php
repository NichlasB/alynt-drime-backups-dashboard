<?php
/**
 * Admin diagnostics overview stub methods.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

/**
 * No-op renderers for focused diagnostics overview tests.
 */
trait Alynt_Drime_Backups_Dashboard_Diagnostics_Overview_Stub_Methods {
	/**
	 * Stubs settings diagnostics for this focused overview test.
	 *
	 * @param array<string,mixed> $logging Logging diagnostics.
	 * @return void
	 */
	private function render_diagnostics_settings( array $logging ) {
		unset( $logging );
	}

	/**
	 * Stubs event-log diagnostics for this focused overview test.
	 *
	 * @param array<string,mixed> $logging Logging diagnostics.
	 * @return void
	 */
	private function render_event_log_diagnostics( array $logging ) {
		unset( $logging );
	}
}
