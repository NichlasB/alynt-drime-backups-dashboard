=== Alynt Drime Backups Dashboard ===
Contributors: alynt
Tags: backups, monitoring, dashboard
Requires at least: 6.0
Tested up to: 6.0
Requires PHP: 7.4
Stable tag: 0.1.108
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Read-only central monitoring dashboard for Alynt Drime backup uploader sites.

== Description ==

Alynt Drime Backups Dashboard is planned as a read-only central status dashboard for client sites running Alynt Drime Backups Uploader.

Version 0.1.82 shows a retry notice in Diagnostics when the site list cannot be read. Support Copy marks site data unavailable instead of reporting zero counts or empty history. Scheduler, retention, and logging evidence remain available.

Version 0.1.81 distinguishes a temporary Site Detail record read failure from a missing site record. It shows a retry message and hides action controls while the record cannot be read.

Version 0.1.80 labels unreadable stored snapshot summaries as unavailable in the Sites list and Site Detail instead of showing zero counts. Genuine zero counts still appear as zero.

Version 0.1.79 prevents a stale Site Detail edit from overwriting a newer dashboard-local WPvivid monitoring policy. It also corrects the integer type spelling used during setup on modern MySQL with older WordPress versions, without changing the schema.

Version 0.1.78 prevents an in-flight status check from marking a locally revoked record active again. If enrollment or polling credentials change during a check, the dashboard rejects the stale completion. It also keeps failed storage setup retryable and reports scheduled local history cleanup failures in opt-in diagnostics.

Version 0.1.77 adds a CI structure guard for root-level PHPUnit test-class names and continues safe focused test-class splits without changing runtime behavior. It also backfills the WordPress readme changelog with the already-published 0.1.76 release notes.

Version 0.1.76 clarifies the Sites summary Working count so operators understand it is based on the latest stored local snapshot rather than a live connection or backup guarantee. It also pins GitHub Actions workflow runners to `ubuntu-24.04` for deterministic CI/release packaging and continues safe test-support cleanup without changing runtime behavior.

Version 0.1.75 clarifies the Attention and Sites summaries so operators can distinguish no enrollment, quiet latest local snapshots, and active records that need attention. It also adds a release-package structure guard and continues safe test-support cleanup without changing runtime behavior.

Version 0.1.74 adds display-only Diagnostics Runtime copy clarifying that Diagnostics does not deploy, update, roll back, or install dashboard packages and that live-site changes remain separately approval-gated.

Version 0.1.73 adds display-only Diagnostics Runtime help text clarifying that Diagnostics refresh/export reads support-safe dashboard data only and does not poll clients, run remote actions, change schedules, or mutate backups.

Version 0.1.72 adds display-only Support Copy help text explaining that remote-action boundary evidence is informational only and does not grant new actions or store Drime API credentials.

Version 0.1.71 clarifies Diagnostics remote-action capability gating in the UI and support summary while continuing safe remote-action test-support fixture cleanup without changing dashboard runtime behavior.

Version 0.1.70 adds display-only Diagnostics Runtime boundary copy and continues safe remote-action test-support fixture cleanup without changing dashboard runtime behavior.

Version 0.1.69 is a maintenance patch that continues safe remote-action test-support fixture cleanup after 0.1.68 without changing dashboard runtime behavior.

Version 0.1.68 is a maintenance patch that continues safe diagnostics test-support fixture cleanup after 0.1.67 without changing dashboard runtime behavior.

Version 0.1.67 is a maintenance patch that continues safe test-support structure cleanup after 0.1.66 without changing dashboard runtime behavior.

Version 0.1.66 is a maintenance patch that continues safe docs/test-support structure cleanup after 0.1.65 without changing dashboard runtime behavior.

Version 0.1.65 is a maintenance patch that continues safe local-removal and schedule-management helper/test-support structure cleanup without changing dashboard runtime behavior.

Version 0.1.64 is a maintenance patch that continues safe test-support structure cleanup and reconciles the local-removal readiness roadmap wording without changing dashboard runtime behavior.

Version 0.1.63 is a maintenance patch that modernizes the README as a concise operator/developer entry point and continues safe structure cleanup for diagnostics and test-support helpers without changing dashboard runtime behavior.

Version 0.1.62 adds dashboard-local retained-record removal planning and display-only readiness evidence for archived local records. It adds Site Detail preview evidence, support-safe Diagnostics aggregate counts, and compact archived-row readiness hints without adding any permanent remove/delete control, confirmation form, database write, remote action, client-site mutation, backup creation, restore, cleanup/delete apply, credential handling, Drime behavior, or live-site state change.

Version 0.1.61 is a maintenance patch that records the deployed 0.1.60 rollout state, documents the patch-release planning gate, and continues test-support structure cleanup without changing dashboard runtime behavior.

Version 0.1.60 includes pending-enrollment token generation, REST enrollment completion, credential-vault primitives, safe status-request preparation, first-poll activation, manual read-only status checks, scheduled read-only polling, dashboard-local scheduled polling pause/resume controls, dashboard-local archive/unarchive controls for revoked and expired pending records, bounded status-history retention, operator-focused admin views, Site Detail Attention / Recovery History derived from retained redacted snapshot summary fields, support-safe Diagnostics aggregate counts and readable summaries for retained attention/recovery snapshot history, redacted support diagnostics with aggregate dashboard record-state counts, a support-safe Diagnostics Dashboard Runtime panel showing the installed dashboard version and protocol/schema contract, optional structured diagnostics logging that is disabled by default, always-on redacted operator action history for dashboard-local actions with operator-friendly action labels, optional dashboard-side display of redacted per-source backup freshness evidence, redacted WPvivid source-activity hints, dashboard-side WPvivid freshness policy for weekly/biweekly schedules, schedule-aware WPvivid freshness-policy ingestion, a dashboard-owned per-site WPvivid external/optional monitoring policy for sites that intentionally handle WPvivid backups outside Alynt-uploaded evidence, clearer Sites-tab manual-check state copy, improved Sites-tab handling for action-button width and superseded revoked duplicates, stale-cache protection for read-only status polling, shorter manual-check button wording, aligned Sites-tab manual-check helper copy, copy-control busy-state polish, timestamp fallback hardening, malformed snapshot fail-closed behavior, safe default preservation of dashboard data during uninstall, V2.1 Request Backup Now for separately opted-in clients, V2.2 dashboard-side action-history reconciliation/audit hardening, Site Detail Remote Action History filters for action type and dashboard state, compact Remote Action History detail cells with longer support-safe details behind native disclosure, a patch fix that stores the signed action UUID as the dashboard action record public ID for newly dispatched actions, same-origin dashboard self-action safety for managed-host loopback/private DNS resolution, V2.3 preview-only schedule visibility for the Alynt scan/upload schedule capability, V2.3 signed read-only schedule-preview dispatch for separately opted-in clients, a classifier fix that keeps historical resolved failed upload counts visible without forcing `needs_attention` when no matching queue remains and current source evidence is otherwise healthy, reconciliation that preserves client-reported remote-action result code and summary aliases in dashboard action history, guarded V2.3 Schedule Apply for the Alynt uploader scan cadence only, clearer Schedule Apply history details showing sanitized cadence transitions, next run times, and pending client cadence-report states, clearer backup-source attention summaries on Sites and Site Detail, compact Sites-row source reason lines explaining why source evidence is fresh, policy-valid, optional, stale, missing, or queued, support-safe rollback readiness evidence for redacted Schedule Apply metadata, non-mutating Schedule Rollback Preview controls for separately opted-in clients with fresh rollback metadata, explicit Site Detail rollback-preview readiness states, compact rollback-preview readiness pills, display-only latest rollback-preview proof evidence in Site Detail Schedule Management, support-safe Diagnostics aggregate counts for rollback-preview-supported and hidden sites, structure cleanup that splits Diagnostics local actions and Site Detail local record panels into focused traits, Site Detail guidance for locally revoked dashboard records, clearer Sites-row schedule capability hints, an archived-records view that keeps audit history available without crowding default monitoring workflows, archive-toggle helper layout polish for constrained admin screens, reconciled roadmap status for completed dashboard slices, V2.4 Cleanup Preview controls for separately opted-in clients that advertise non-mutating cleanup-preview support for Alynt uploader-owned temporary artifacts, display-only latest cleanup-preview evidence on Site Detail, support-safe Diagnostics aggregate counts for optional restore-readiness evidence, compact Sites-row restore evidence hints when clients report optional restore-readiness summaries, a support-safe Diagnostics restore-readiness summary row, source-level restore-readiness Diagnostics counts for Server runner and WPvivid candidates, a Diagnostics support-copy JSON download control, structure-only roadmap/helper splits for restore-readiness docs, cleanup-preview history details, retained attention/recovery Diagnostics metrics, remote-action capability support checks, remote-action schedule-result sanitizers, and broad PHPUnit/test-support structure cleanup. Schedule Apply requires a fresh successful matching preview, signed action dispatch, and the client's separate local Schedule Apply opt-in. V2.1 is limited to signed `scan_upload_now` intents that ask the client uploader to scan for ready packages and upload eligible items using its own local settings; V2.2 reconciles redacted client action results back into dashboard history; V2.3 can display redacted schedule capability evidence, request a redacted client-side schedule preview, apply the one previewed Alynt uploader scan cadence change, and request a non-mutating rollback preview when the client separately advertises support, but it cannot execute rollback, change schedules during rollback preview, disable schedules, change upload-worker cadence, change WPvivid or server-runner schedules, or otherwise act as generic schedule management. V2.4 Cleanup Preview can request and display a non-mutating client-side estimate for uploader-owned temporary artifacts when a client separately advertises support; it cannot delete files, apply cleanup, clean Drime, change retention, restore backups, expose filesystem paths, or change credentials. The dashboard does not create fresh backups, restore, delete, clean up, change settings, store Drime credentials, or run arbitrary commands.

The current development tree can also show optional redacted per-source backup freshness, current package counts, latest backup/package time, and latest upload time directly on the Sites tab when schema-1 uploader payloads report that evidence.

Version 0.1.60 additionally includes broad test-support structure splits, release-history metadata alignment, rollback-preview proof completion documentation, and a file-structure baseline checkpoint while preserving the read-only dashboard boundary and existing remote-action behavior.

== Installation ==

1. Upload the plugin folder to `wp-content/plugins/alynt-drime-backups-dashboard`.
2. Activate Alynt Drime Backups Dashboard from the WordPress Plugins screen.
3. Open Tools > Drime Backups Dashboard.

== Frequently Asked Questions ==

= Can the dashboard run backups, restores, or cleanup on client sites? =

Version 1 cannot run any remote actions. Version 0.1.28 includes one bounded Request Backup Now action after separate client-side V2.1 opt-in. That action asks the client uploader to scan for ready packages and upload eligible items; it cannot create fresh backups, restore, delete, clean up, change settings, expose Drime credentials, or run arbitrary commands. V2.2 only reconciles redacted client action evidence into dashboard history and diagnostics. V2.3 schedule visibility and schedule preview remain bounded, Schedule Apply is limited to one previewed future Alynt uploader scan cadence change after the client separately enables Schedule Apply, and Schedule Rollback Preview is non-mutating support evidence only; V2.3 cannot execute rollback, disable schedules, change upload-worker cadence, change WPvivid or server-runner schedules, create backups, restore, delete, clean up, or change credentials. V2.4 Cleanup Preview is non-mutating evidence only for uploader-owned temporary artifacts and cannot apply cleanup or delete files. The WPvivid external/optional policy is dashboard-local classification only and does not change the client site.

= What happens when I generate a pairing token? =

The dashboard creates a pending local enrollment for the expected client origin and displays a one-time pairing credential. The client site must opt in by submitting the enrollment payload back to the dashboard REST endpoint before the dashboard can poll status.

= Does diagnostics logging store secrets? =

No. Diagnostics logging is disabled by default and redacts sensitive fields before local persistence or export. Pairing tokens, polling secrets, authorization headers, cookies, nonces, raw payloads, raw response bodies, filesystem paths, SQL, salts, and Drime credentials must not be stored.

= Does deleting the plugin erase dashboard monitoring records? =

No, not by default. Standard uninstall clears dashboard scheduler and transient state but preserves enrolled sites, status history, dashboard-side polling credentials, and dashboard settings. Permanent removal of this dashboard-owned data requires an explicit operator-controlled `ALYNT_DRIME_BACKUPS_DASHBOARD_PURGE_DATA_ON_UNINSTALL` constant in `wp-config.php`.

== Developer Notes ==

See `docs/IMPLEMENTATION_PLAN.md` for the implementation sequence, `docs/PROTOCOL_V1.md` for the read-only dashboard/uploader contract, `docs/THREAT_MODEL_V1.md` for the security model, `docs/SETTINGS.md` for stored options, and `docs/HOOKS.md` for hook ownership.

== Changelog ==

= 0.1.108 =

* Show when the latest backup seen by each source completed, its Drime upload status and time, and when the Dashboard checked the snapshot. Older Uploader versions retain their existing display.

= 0.1.107 =

* Distinguish the configured polling interval from the next stored poll event in Diagnostics and its support summary.

= 0.1.106 =

* Show when a site's scheduled poll is due or unavailable in Diagnostics, consistent with Sites and Site Detail.

= 0.1.105 =

* Clarify scheduled polling eligibility on Sites and Site Detail instead of showing past or inapplicable poll times.

= 0.1.104 =

* Clarify missing or unreadable snapshot evidence on Sites and Site Detail when scheduled polling is paused.

= 0.1.103 =

* Clarify missing or unreadable snapshot evidence for archived and revoked records that are no longer polled.

= 0.1.102 =

* Show unavailable instead of zero or No when individual stored snapshot fields are missing or malformed.

= 0.1.101 =

* Clarify that an empty Attention queue without any sites classified as Working is not a health confirmation.

= 0.1.100 =

* Return from an archived Site Detail record to Archived Local Records instead of the active Sites list.

= 0.1.99 =

* Include the site name in View links on Sites, Archived Local Records, and Attention for screen-reader users.

= 0.1.98 =

* Keep Site Detail on Remote Action History after you apply or reset its filters.

= 0.1.97 =

* Prevent an earlier Support Copy action from starting fallback copy or stealing focus after you request a download.

= 0.1.96 =

* Keep Support Copy feedback tied to the most recent Copy or Download action so a delayed result cannot replace it.

= 0.1.95 =

* Return keyboard focus after a successful fallback copy while respecting a field the user selected during a native clipboard request.
* Keep the Support Copy download URL available for browser handoff, and clean up temporary download resources even when an error occurs.

= 0.1.94 =

* Preserve focus when clipboard permission is denied after the user moves to another control, and avoid retrying a failed legacy copy.
* Report that the Support Copy download was requested, without claiming that the browser saved the file.

= 0.1.93 =

* Withhold Support Copy and Redacted Event Export controls when JSON cannot be generated, instead of offering a misleading empty payload. The existing refresh notices and valid exports are unchanged.

= 0.1.92 =

* Report the full retained diagnostics event count in Diagnostics and Support Copy, without increasing the recent-list or export limits.

= 0.1.91 =

* Show a refresh notice when Diagnostics cannot read fleet remote-action totals. Mark those totals unavailable in Support Copy instead of exporting zeroes or partial results, while keeping independent diagnostics visible.

= 0.1.90 =

* Show a refresh notice in Diagnostics when archived-record counts cannot be read. Keep the verified archived-record total and independent diagnostics, and withhold incomplete removal-readiness counts from Diagnostics and Support Copy.

= 0.1.89 =

* Show a reload notice in the Site Detail Local Removal Preview and Archived Local Records when retained counts cannot be read. Mark failed counts unavailable, preserve verified counts and known blockers, and withhold readiness when evidence is incomplete.

= 0.1.88 =

* Show a reload notice when Site Detail cannot read the latest snapshot. Withhold snapshot-derived status, evidence, and controls while keeping independent history and existing guarded local controls available.

= 0.1.87 =

* Show a reload notice when Diagnostics cannot read the latest snapshots. Mark snapshot-derived evidence unavailable in Support Copy instead of showing zeroes or partial totals, while keeping independent diagnostics visible.

= 0.1.86 =

* Show a reload notice when latest snapshots cannot be read in Sites and Attention. Keep readable site records and links visible, and withhold snapshot-derived health totals and the Attention queue and badge until the read succeeds.

= 0.1.85 =

* Show a refresh notice when Diagnostics cannot read fleet Attention / Recovery History. Mark the aggregate unavailable in Support Copy instead of showing zeroes or partial totals.

= 0.1.84 =

* Show a reload notice when Site Detail cannot read Remote Action History, rather than reporting empty history or no matching results.

= 0.1.83 =

* Show one reload notice in Site Detail when snapshot history cannot be read, instead of treating the failed read as empty history.

= 0.1.82 =

* Show a retry notice when Diagnostics cannot read the site list. Mark site counts and history unavailable in Support Copy while keeping scheduler, retention, and logging evidence visible.

= 0.1.81 =

* Show a retry message instead of “Site record not found” when Site Detail cannot read the record. Do not display action controls after a failed read.

= 0.1.80 =

* Show unavailable evidence, rather than zero counts, when the Sites list or Site Detail cannot read a stored snapshot summary.

= 0.1.79 =

* Prevented stale or competing edits from overwriting newer dashboard-local WPvivid monitoring policies.
* Withheld edits when the current policy cannot be verified and reported uncertain saves without retrying them.
* Corrected modern MySQL integer type spelling for older WordPress setup checks without changing the schema.

= 0.1.78 =

* Prevented stale status checks from overwriting dashboard-local revocation or credential changes.
* Paused dashboard initialization when local storage setup cannot be verified, so it can be retried.
* Reported scheduled local history cleanup failures in opt-in diagnostics without exposing database error details.
* Aligned Site Detail and action-capability checks with the fleet's current report when observation timestamps arrive out of order. History remains chronological.
* Rejected malformed site IDs before admin actions reach a dashboard record.
* Stopped invalid or future timestamps from making a report appear fresh.
* Showed when the site list is unavailable rather than displaying a misleading empty state.
* No database schema, client protocol, or remote-action capability changes.

= 0.1.77 =

* Added a CI structure guard for root-level PHPUnit test-class names so future test splits keep file names and class names aligned before release packaging.
* Continued safe focused PHPUnit test-class splits for polling states, event-log settings/audit persistence, enrollment pairing expiry, remote-action client-report details, schedule-apply dispatch, WPvivid schedule/external policies, pairing-token creation, cross-plugin backup-source contracts, and uninstall rollback-copy coverage.
* Backfilled the WordPress readme changelog with the already-published 0.1.76 release notes while preparing the 0.1.77 package metadata.
* Preserved existing dashboard boundaries: no production PHP behavior, UI strings, protocol behavior, database schema, remote-action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.76 =

* Clarified the Sites status summary so Working is explicitly described as latest stored local snapshot evidence, not a live connection or backup guarantee.
* Pinned GitHub Actions CI and release-package workflows to ubuntu-24.04 so validation and release packaging remain deterministic through the ubuntu-latest migration window.
* Continued safe focused test-structure cleanup without changing runtime behavior.
* Preserved existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.75 =

* Clarified the Attention tab empty state so operators can distinguish no active enrolled sites from active sites whose latest local snapshots are currently quiet.
* Added display-only Sites summary copy explaining that the Attention metric includes active records classified as needs attention, not reporting, incompatible, or not configured.
* Clarified that non-empty Attention queue rows are based on latest stored local snapshots and that Check Now requests a fresh read-only status report.
* Added a CI and release-package structure guard and continued safe test-support fixture/helper cleanup without changing runtime behavior.
* Preserved existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.74 =

* Added display-only Diagnostics Runtime copy clarifying that Diagnostics does not deploy, update, roll back, or install dashboard packages and that live-site changes remain separately approval-gated.
* Reconciled the implementation plan with the completed dashboard 0.1.73 live deployment and post-deploy scheduled-poll verification.
* Split the snapshot repository wpdb test double into focused test-support coverage without changing runtime behavior.

= 0.1.73 =
* Added display-only Diagnostics Runtime help text clarifying that Diagnostics refresh/export reads support-safe dashboard data only and does not poll clients, run remote actions, change schedules, or mutate backups.
* Preserved existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.72 =
* Added display-only Support Copy help text explaining that remote-action boundary evidence is informational only, does not grant new client actions, and does not store Drime API credentials in the dashboard.
* Preserved existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.71 =
* Clarified the Diagnostics Runtime panel with a display-only capability-gate row explaining that remote-action controls appear only when the latest client report advertises the specific supported action capability.
* Added support-safe remote-action boundary evidence to the Diagnostics Support Summary export.
* Split rollback-preview capability fixture builders into a focused test-support trait without changing runtime behavior.
* Preserved existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.70 =
* Added a display-only Diagnostics Runtime boundary row stating that remote actions are limited to explicitly opted-in signed client actions and that the dashboard stores no Drime API credentials.
* Split remote-action capability cleanup and schedule fixture builders into focused test-support traits without changing runtime behavior.
* Preserved existing dashboard boundaries: no protocol behavior, database schema, remote action capability, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.69 =
* Split remote-action capability, repository schedule lookup, client reconciliation, support-summary, and schedule-result fixture builders into focused test-support helpers without changing runtime behavior.
* Preserved existing dashboard boundaries: no UI output, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.68 =
* Split diagnostics overview, restore-readiness, and schedule-management aggregate fixture builders into focused test-support files without changing runtime behavior.
* Preserved existing dashboard boundaries: no UI output, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.67 =
* Split diagnostics, enrollment, polling, remote-action dispatcher/reconciler, schedule-management, action-audit, admin-action, and uninstall test-support helpers into focused files without changing runtime behavior.
* Preserved existing dashboard boundaries: no UI output, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.66 =
* Recorded the 0.1.65 deployment state and planned the 0.1.66 patch-release boundary.
* Split Sites-list, site repository, admin-action, polling-state, diagnostics, poller, remote-action repository, and WordPress shim test-support helpers into focused files without changing runtime behavior.
* Preserved existing dashboard boundaries: no UI output, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.65 =
* Split Site Detail local-removal preview eligibility/counting helpers into a focused admin helper trait without changing rendered output or runtime behavior.
* Split polling-state local-record rendering exposure methods into a focused test-support trait without changing assertions or production behavior.
* Split local-removal readiness diagnostics coverage into a focused test file without changing assertions or production behavior.
* Split the schedule-management fake action repository into a focused test-support file without changing assertions or production behavior.
* Preserved existing dashboard boundaries: no UI string behavior, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.64 =
* Split remote-action repository client-report payload fixtures into a focused test-support trait without changing runtime behavior.
* Split Site Detail local-removal preview rendering assertions into a focused test class without changing runtime behavior.
* Split Diagnostics overview aggregate payload fixtures into a focused test-support trait without changing runtime behavior.
* Reconciled implementation-plan wording so the deployed 0.1.62 Diagnostics local-removal readiness aggregate and archived-row readiness hint slices are marked implemented, released, and deployed.
* Preserved existing dashboard boundaries: no production PHP behavior, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, release behavior, or deployment behavior was introduced.

= 0.1.63 =
* Modernized the README as a concise operator/developer entry point while keeping detailed release history in the changelog.
* Reconciled implementation-plan status after the 0.1.62 dashboard rollout and post-poll health evidence.
* Recorded that permanent local retained-record removal remains deferred by default until there is a concrete operational, data-minimization, performance, or compliance need.
* Split polling-state rendering counting doubles out of the test harness without changing runtime behavior.
* Split diagnostics local-removal readiness metric helpers into a focused trait without changing runtime behavior.
* Preserved existing dashboard boundaries: no UI string behavior, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete apply, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, release behavior, or deployment behavior was introduced by the structure/doc cleanup.

= 0.1.62 =
* Added a planning-only design for future dashboard-local retained-record permanent removal while keeping implementation gated.
* Added display-only Site Detail local removal preview evidence for archived retained records.
* Added support-safe Diagnostics aggregate local removal-readiness counts for archived records.
* Added compact archived-row local removal-readiness hints in the Archived Local Records view.
* Preserved the dashboard-local removal boundary: no permanent remove/delete control, confirmation form, POST handler, database write, remote action, backup creation, restore, cleanup/delete apply, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

= 0.1.61 =
* Reconciled the implementation plan with the deployed 0.1.60 dashboard rollout state and post-poll health evidence.
* Continued test-support structure cleanup by splitting enrollment REST and remote-action repository test doubles into focused support files without changing runtime behavior.
* Preserved existing dashboard boundaries: no production PHP behavior, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule change, credential handling, Drime behavior, live-site behavior, release behavior, or deployment behavior was introduced.

= 0.1.60 =
* Continued focused production helper and PHPUnit support splits without changing dashboard runtime behavior.
* Reconciled release-history metadata and implementation-plan status for completed rollback-preview proof and current source-size baseline.
* Preserved existing dashboard boundaries: no new remote actions, backup creation, restore, cleanup/delete, schedule rollback, credential handling, Drime behavior, database schema, live-site behavior, or deployment behavior was introduced.

= 0.1.59 =
* Reconciled implementation-plan release status after the 0.1.58 release.
* Split remote-action capability support checks into a focused helper trait without changing behavior.
* Split remote-action schedule result sanitizers into a focused helper trait without changing behavior.

= 0.1.58 =
* Added a Diagnostics Support Copy download control so operators can save the already-redacted support summary as JSON without selecting the textarea manually.
* Preserved the Diagnostics redaction boundary: the download uses only the already-rendered support-safe summary and does not add a server endpoint, protocol change, database write, remote action, raw payload exposure, credential handling, Drime behavior, or live-site mutation.

= 0.1.57 =
* Added display-only latest cleanup-preview evidence on Site Detail when clients report sanitized V2.4 cleanup-preview results.
* Shows compact eligible temporary-item counts, approximate size, preview timestamps, allowlisted category evidence, and an explicit read-only boundary.
* Preserved the cleanup boundary: no cleanup apply, deletion, retention change, restore, credential, Drime, filesystem-path, protocol, or schema behavior was added.

= 0.1.56 =
* Reconciled restore-readiness roadmap documentation after the 0.1.55 release.
* Split cleanup-preview Remote Action History detail formatting into a focused helper trait without changing behavior.
* Split retained attention/recovery Diagnostics aggregate helpers into a focused metrics trait without changing behavior.

= 0.1.55 =
* Added a support-safe Diagnostics restore-readiness summary row for complete, incomplete, stale, mixed, incompatible, unknown, or unavailable evidence.
* Added source-level restore-readiness Diagnostics counts for Server runner and WPvivid candidates.
* Preserved the restore boundary: Diagnostics summaries and source counts do not expose candidate references, paths, filenames, package names, Drime identifiers, credentials, restore controls, or restore guarantees.

= 0.1.54 =
* Added compact Sites-row restore evidence hints when clients report optional restore-readiness summaries.
* Kept detailed restore-readiness evidence on Site Detail while preserving support-safe row summaries.
* Preserved the restore boundary: Sites-row hints do not expose candidate references, paths, filenames, package names, Drime identifiers, credentials, restore controls, or restore guarantees.

= 0.1.53 =
* Added support-safe Diagnostics and support-copy aggregate counts for optional restore-readiness evidence, including reporting sites, evidence states, and complete/incomplete source candidate totals.
* Removed optional watch-only npm development helpers that depended on a vulnerable transitive package while preserving supported build, lint, test, POT, and deploy scripts.
* Preserved the restore boundary: Diagnostics aggregates do not expose candidate references, paths, filenames, package names, Drime identifiers, credentials, restore controls, or restore guarantees.

= 0.1.52 =
* Added optional display-only restore-readiness evidence on Site Detail when clients report sanitized source-level restore candidate metadata.
* Added support-safe restore-readiness protocol, threat-model, implementation-plan, validator, rendering, and regression-test coverage.
* Preserved the restore boundary: no restore, file staging, backup-package download, database import, path browsing, raw candidate reference display, dashboard Drime credential storage, or Drime/client mutation was added.

= 0.1.51 =
* Added V2.4 Cleanup Preview dashboard controls for separately opted-in clients that advertise non-mutating support for uploader-owned temporary artifacts.
* Added support-safe cleanup-preview action history, diagnostics, support-copy, protocol, threat-model, and implementation-plan updates.
* Preserved the cleanup boundary: no cleanup apply, backup deletion, Drime cleanup/deletion, restore, arbitrary filesystem browsing, credential mutation, dashboard Drime credential storage, deployment behavior, or live-site state changes were added.

= 0.1.50 =
* Added a support-safe Dashboard Runtime panel to Diagnostics so operators can confirm the installed dashboard version and protocol/schema contract from the UI.
* Preserved the dashboard-local diagnostics boundary: no polling, classification, protocol, schema, remote-action permission, backup, restore, delete, cleanup, credential, Drime-token, deployment-behavior, or arbitrary-command actions were changed.

= 0.1.49 =
* Added display-only latest rollback-preview proof evidence to Site Detail Schedule Management when dashboard-local action history contains a successful rollback-preview result.
* Preserved the rollback-preview boundary: no rollback execution, schedule mutation during preview, backup creation, restore, delete, cleanup, credential, Drime-token, or arbitrary-command actions were added.

= 0.1.48 =
* Added support-safe Diagnostics aggregate counts and readable summaries for retained attention/recovery snapshot history.
* Preserved the dashboard-local, read-only boundary: no schema, client protocol, backup creation, restore, delete, cleanup, schedule mutation, credential, Drime-token, or arbitrary-command actions were added.

= 0.1.47 =
* Added a Site Detail Attention / Recovery History panel derived from retained redacted snapshot summary fields.
* Preserved the dashboard-local, read-only boundary: no schema, client protocol, backup creation, restore, delete, cleanup, schedule mutation, credential, Drime-token, or arbitrary-command actions were added.

= 0.1.46 =
* Added compact rollback-preview readiness pills on Site Detail for hidden, waiting, blocked, expired, and ready states.
* Reconciled implementation-roadmap wording for completed dashboard slices.
* Preserved the rollback-preview boundary: no rollback execution, schedule mutation during preview, backup creation, restore, delete, cleanup, credential, Drime-token, or arbitrary-command actions were added.

= 0.1.45 =
* Split dashboard-local Diagnostics POST handlers into a focused admin action trait during structure cleanup.
* Split Site Detail local record visibility and archive panels into a focused rendering trait during structure cleanup.

= 0.1.44 =
* Added explicit Site Detail rollback-preview readiness states for hidden, waiting-for-apply-metadata, and ready non-mutating preview conditions.
* Added support-safe Diagnostics aggregate counts for rollback-preview support visibility and rollback-apply advertised canary evidence.
* Preserved the rollback-preview boundary: no rollback execution, schedule mutation during preview, backup creation, restore, delete, cleanup, credential, Drime-token, or arbitrary-command actions were added.

= 0.1.43 =
* Added non-mutating Schedule Rollback Preview dispatch and Site Detail controls for clients that separately advertise rollback-preview support and have fresh support-safe rollback metadata.
* Added rollback-preview action-history details and Diagnostics/action-summary counts.
* Preserved the V2.3 boundary: rollback preview does not execute rollback or change schedules.

= 0.1.42 =
* Added compact Sites-row source reason lines so operators can see why source evidence is fresh, policy-valid, optional, stale, missing, or queued without opening Site Detail.

= 0.1.41 =
* Added Site Detail Remote Action History filters for action type and dashboard state.
* Compacted long Remote Action History detail cells while keeping longer support-safe details available behind native disclosure.
* Split backup-source evidence helpers into focused traits during pre-release structure cleanup.

= 0.1.40 =
* Clarified V2.3 Schedule Apply wording so operators see that apply changes only the Alynt uploader scan cadence.
* Avoided misleading Schedule Preview and Schedule Apply history rows such as `Unknown -> every 15 minutes` while the dashboard is waiting for the client to report current or previous cadence evidence.

= 0.1.39 =
* Stacked the Sites tab archive-toggle helper copy below its button by default so the helper stays readable in constrained admin layouts.

= 0.1.38 =
* Polished the Sites tab archive-toggle helper layout so the button and explanatory copy stack cleanly on narrow admin screens.

= 0.1.37 =
* Added dashboard-local archive/unarchive controls for revoked and expired pending dashboard records.
* Added an archived-records view and excluded archived records from default Sites, Attention, and scheduled polling contexts.
* Added archived-record counts to Diagnostics support summaries.

= 0.1.36 =
* Added Site Detail guidance for locally revoked dashboard records.
* Clarified Sites-row schedule hints for preview-only versus apply-gated clients without adding row-level schedule controls.

= 0.1.35 =
* Added Diagnostics generated-at freshness evidence and a cache-busted refresh link.
* Sent no-cache headers for the dashboard admin page to reduce stale admin renders.

= 0.1.34 =
* Increased the scheduled dashboard polling batch size so the current enrolled fleet can be refreshed in one normal scheduled run while keeping bounded repository caps and explicit runtime limits intact.

= 0.1.33 =
* Clarified Diagnostics polling summaries with aggregate dashboard record-state counts.

= 0.1.32 =
* Clarified V2.3 Schedule Apply wording so operators see that changes are limited to future Alynt scan/upload cadence and rollback remains unavailable in this release.

= 0.1.31 =
* Rounded compact Sites-tab backup source upload ages to readable minute/hour/day labels instead of raw seconds.

= 0.1.30 =
* Made Sites-tab backup evidence more compact with an at-a-glance backup-health summary and short per-source rows while keeping detailed reasons on Site Detail.

= 0.1.29 =
* Added targeted remote-action signer regression coverage for unsupported PHP Sodium runtimes and malformed signature material.
* Reused already-loaded Site Detail remote-action history when rendering V2 action panels, reducing duplicate repository reads.
* Added accessible names to display-once pairing-token and V2 action opt-in token copy fields.
* Treated clearing an already-empty diagnostics event buffer as a successful no-op.
* Wired scheduled maintenance to run completed remote-action retention cleanup alongside snapshot retention cleanup.

= 0.1.28 =
* Polished Diagnostics operator action history so audit rows use operator-friendly action labels instead of raw action slugs.
* Updated Operator Action History helper text to include scheduled polling pause/resume controls.

= 0.1.27 =
* Added dashboard-local scheduled polling Pause/Resume controls on Sites rows and Site Detail.
* Kept manual Check Now available while scheduled polling is paused, when polling credentials exist.
* Preserved the local-only boundary: pausing or resuming scheduled polling changes only dashboard-owned schedule state and does not contact client sites, start or stop backups, change settings, delete data, mutate Drime, or alter V2 remote-action capabilities.

= 0.1.26 =
* Added clearer backup-source attention summaries on the Sites list and Site Detail screens so operators can see why a source needs review.
* Added support-safe rollback readiness evidence for redacted Schedule Apply metadata while keeping rollback unavailable.
* Preserved the current remote-action boundary: no backup creation, restore, delete, cleanup, credential, Drime-token, generic schedule-management, rollback, or arbitrary-command capabilities were added.

= 0.1.25 =
* Polished Schedule Apply history details so applied schedule rows show the sanitized cadence transition and next run time reported by the client.
* Preserved support-safe Schedule Apply context fields in dashboard action history without storing raw payloads or secrets.

= 0.1.24 =
* Added guarded V2.3 Schedule Apply support for the Alynt scan/upload schedule. Apply can be dispatched only from a fresh successful matching preview and only when the client reports its separate local Schedule Apply opt-in.
* Extended new V2 action opt-in tokens to advertise `schedule_apply` while preserving the client-local mutation opt-in gate and excluding rollback, WPvivid/server-runner schedule mutation, backup creation, restore, delete, cleanup, settings, credential, Drime-token, arbitrary cron, and arbitrary-command actions.

= 0.1.23 =
* Preserved client-reported remote-action result codes and summaries when clients report `code` and `summary`, so schedule-preview action history can show the reconciled client result text.

= 0.1.22 =
* Added V2.3 signed, read-only schedule-preview dispatch for separately opted-in clients. The dashboard can request a redacted preview for the Alynt scan/upload schedule, but cannot apply, disable, roll back, or otherwise change schedules.
* Regenerated the translation template with release-artifact directories excluded.

= 0.1.21 =
* Kept historical resolved failed upload counts visible while preventing them from forcing `needs_attention` when no matching queue remains and current source evidence is otherwise healthy.

= 0.1.20 =
* Added V2.3 preview-only schedule visibility for the Alynt scan/upload schedule capability on Site Detail, Sites-row hints, and Diagnostics.
* Kept schedule management strictly read-only: unsupported schedules are ignored, mutation support is disabled, and the dashboard cannot apply, disable, or roll back schedules.
* Improved schedule interval copy so minute-based cadences display in human-readable form.

= 0.1.19 =
* Added a dashboard-owned per-site WPvivid external/optional monitoring policy for sites that intentionally handle WPvivid backups outside Alynt-uploaded evidence.
* Added a Site Detail toggle and at-a-glance source evidence labels for the policy while preserving attention for failed uploads and other hard failures.

= 0.1.18 =
* Allowed the dashboard host to dispatch the bounded V2.1 Request Backup Now action to its own same-origin uploader endpoint when managed-host DNS resolves the public hostname to loopback/private addresses, while preserving public-IP enforcement for all non-same-origin client action destinations.

= 0.1.17 =
* Fixed V2.2 action-history reconciliation for newly dispatched Request Backup Now actions by storing the signed action UUID as the dashboard row public ID, matching the client-reported action ID.

= 0.1.16 =
* Added V2.2 dashboard-side reconciliation of sanitized client action evidence into matching dashboard action-history records.
* Added stale-action detection, clearer dashboard/client action-history columns, compact Sites-row latest-client-action hints, and support-safe Diagnostics action aggregates.
* Preserved the V1 read-only polling boundary and V2.1 scan/upload-now-only action boundary; no new remote powers were added.

= 0.1.15 =
* Added V2.1 Request Backup Now for separately opted-in clients, limited to signed `scan_upload_now` intents that ask the client uploader to scan for ready packages and upload eligible items.
* Added display-once V2 action opt-in tokens, encrypted dashboard-side signing-key storage, signed dispatch, bounded redacted remote-action history, and safer action-history cleanup/uninstall coverage.
* Hardened dashboard activation so failed cron scheduling is reported instead of silently leaving polling or cleanup unscheduled.
* Improved V2.1 action-button accessibility by linking buttons to their explanatory guardrail text.

= 0.1.14 =
* Hardened uninstall safety. WordPress-discovered rollback copies cannot alter the canonical dashboard data, and normal plugin deletion now preserves dashboard records by default. A permanent data purge requires an explicit wp-config.php constant.

= 0.1.13 =
* Added an always-on, bounded, redacted operator action history for dashboard-local actions such as pairing-token creation, local revocation, manual Check Now, and diagnostics changes.

= 0.1.12 =
* Allowed dashboard ingestion of WPvivid Pro/addon schedule policy basis labels reported by live uploader sites.

= 0.1.11 =
* Added dashboard ingestion, classification, and display support for uploader-reported WPvivid schedule policy summaries.

= 0.1.10 =
* Added a dashboard-side WPvivid freshness policy so weekly or biweekly WPvivid backup evidence can remain healthy while server-runner evidence stays strictly monitored.

= 0.1.9 =
* Aligned the Sites-tab helper copy with the shortened Check Now manual status-check button label.

= 0.1.8 =
* Added accessible busy-state feedback for pairing-token, diagnostics-event, and support-summary copy buttons.
* Added explicit WordPress date/time format fallbacks for admin timestamp rendering.
* Added v2 remote-action planning documentation while preserving the v1 read-only boundary.
* Treated malformed or empty stored status snapshot payloads as not reporting instead of falling through to a misleading configuration state.
* Added focused status-classifier regression coverage for malformed JSON and empty decoded snapshot payloads.

= 0.1.7 =
* Shortened the manual status-check button label from Check Status Now to Check Now.

= 0.1.6 =
* Added a harmless per-request cache-buster to read-only status polling so managed page caches cannot serve stale authenticated status payloads from the fixed endpoint URL.

= 0.1.5 =
* Added dashboard validation and admin display support for redacted WPvivid source-activity hints while preserving strict upload-evidence warnings and the read-only protocol boundary.

= 0.1.4 =
* Prevented Sites-tab action buttons from overflowing the table on narrower desktop widths.
* Hid revoked duplicate Sites-tab rows when a healthy active enrollment exists for the same client origin.
* Added focused Sites-list tests for superseded revoked duplicate filtering.

= 0.1.3 =
* Clarified Sites-tab manual-check availability for pending, revoked, and missing-credential rows.
* Allowed active Sites-list rows with redacted stored polling-secret evidence to show Check Status Now without exposing encrypted credential data.
* Added focused admin rendering tests for credential-aware manual-check and next-poll state copy.

= 0.1.2 =
* Expanded the Sites tab with at-a-glance per-source backup freshness, current package counts, latest backup/package time, and latest upload time for reported Server and WPvivid evidence.
* Polished the narrow Sites table layout so the accessible table caption does not appear as a cramped visual column in stacked rows.
* Added focused admin rendering tests for compact Sites-row backup source evidence.

= 0.1.1 =
* Added dashboard-side consumption of optional redacted backup source freshness evidence while preserving the read-only boundary.
* Allowed exact same-origin dashboard self-polling when the site hostname resolves to loopback locally, while preserving private-address rejection for other client origins.
* Added a pending-origin lookup index for enrollment completion queries.
* Treated stale or unchanged enrollment completion and local revocation writes as failures.
* Cleaned enrollment failure-rate-limit transients during uninstall.
* Refreshed translation and documentation artifacts for the current release candidate.

= 0.1.0 =
* Initial local scaffold.
* Added local pending enrollment and protocol-v1 pairing token scaffolding.
* Added encrypted credential-vault and safe transport foundations without enabling polling.
* Added authenticated protocol-v1 REST enrollment completion while keeping first-poll activation separate.
* Added schema-1 status validation, first-poll activation, snapshot recording, and manual Check Status Now.
* Added scheduled read-only polling with bounded batches, locks, jitter, retry backoff, and retention cleanup.
* Added redacted admin Diagnostics for scheduler state, retention defaults, polling counts, and recent safe poll outcomes.
* Added operator UI polish for Sites, Attention, Site Detail, latest redacted snapshot summaries, accessible status guidance, and support-copy diagnostics.
* Added optional structured diagnostics logging with admin-only settings, redacted event viewing/export, and local clear controls.
* Added hook, settings, FAQ, and developer documentation for the read-only dashboard boundary.
