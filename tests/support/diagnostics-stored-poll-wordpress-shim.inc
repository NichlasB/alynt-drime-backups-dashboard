<?php
/**
 * Isolated WordPress cron reads loaded only in the recurrence regression process.
 *
 * @package Alynt_Drime_Backups_Dashboard
 */

/**
 * Returns the fixture's next scheduled time.
 *
 * @param string $hook Event hook.
 * @return int|false
 */
function wp_next_scheduled( $hook ) {
	if ( Alynt_Drime_Backups_Dashboard_Poller::CLEANUP_HOOK === $hook ) {
		return 4102531200;
	}

	$event = $GLOBALS['adbd_test_stored_poll_event'];
	return Alynt_Drime_Backups_Dashboard_Poller::CRON_HOOK === $hook && is_object( $event ) ? $event->timestamp : false;
}

/**
 * Returns a synthetic stored event for the exact poll hook.
 *
 * @param string $hook Event hook.
 * @return object|false
 */
function wp_get_scheduled_event( $hook ) {
	$GLOBALS['adbd_test_stored_poll_reads'][] = $hook;
	return Alynt_Drime_Backups_Dashboard_Poller::CRON_HOOK === $hook ? $GLOBALS['adbd_test_stored_poll_event'] : false;
}
