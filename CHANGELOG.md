# Changelog

All notable changes to this project will be documented in this file.

## 0.1.108

### Added

- Site Detail shows the latest backup's completion and Drime upload separately, with the time the Dashboard checked the snapshot. The existing display remains available for older Uploader payloads.

## 0.1.107 - 2026-12-29

### Fixed

- Diagnostics distinguishes the configured poll interval from the recurrence of the next stored poll event. Support Copy includes the redacted recurrence without changing the configured interval or polling behavior.

## 0.1.106 - 2026-12-29

### Fixed

- Show scheduled poll eligibility in Diagnostics Recent Poll Outcomes without changing polling or the Support Copy export.

## 0.1.105 - 2026-12-29

### Fixed

- Clarify scheduled polling eligibility on Sites and Site Detail instead of showing past or inapplicable poll times.

## 0.1.104 - 2026-12-27

### Fixed

- Clarify missing or unreadable snapshot evidence on Sites and Site Detail when scheduled polling is paused.

## 0.1.103 - 2026-12-27

### Fixed

- Clarify missing or unreadable snapshot evidence for archived and revoked records that are no longer polled.

## 0.1.102 - 2026-12-27

### Fixed

- Show unavailable instead of zero or No when individual stored snapshot fields are missing or malformed.

## 0.1.101 - 2026-12-27

### Fixed

- Clarify that an empty Attention queue without any sites classified as Working is not a health confirmation.

## 0.1.100 - 2026-12-27

### Fixed

- Return from an archived Site Detail record to Archived Local Records instead of the active Sites list.

## 0.1.99 - 2026-12-26

### Fixed

- Include the site name in View links on Sites, Archived Local Records, and Attention for screen-reader users.

## 0.1.98 - 2026-12-26

### Fixed

- Keep Site Detail on Remote Action History after you apply or reset its filters.

## 0.1.97 - 2026-12-25

### Fixed

- Prevent an earlier Support Copy action from starting fallback copy or stealing focus after you request a download.

## 0.1.96 - 2026-12-25

### Fixed

- Keep Support Copy feedback tied to the most recent Copy or Download action so a delayed result cannot replace it.

## 0.1.95 - 2026-12-25

### Fixed

- Return keyboard focus after a successful fallback copy while respecting a field the user selected during a native clipboard request.
- Keep the Support Copy download URL available for browser handoff, and clean up temporary download resources even when an error occurs.

## 0.1.94 - 2026-12-25

### Fixed

- Preserve focus when clipboard permission is denied after the user moves to another control, and avoid retrying a failed legacy copy.
- Report that the Support Copy download was requested, without claiming that the browser saved the file.

## 0.1.93 - 2026-12-25

### Fixed

- Withhold Support Copy and Redacted Event Export controls when JSON cannot be generated, instead of offering a misleading empty payload. The existing refresh notices and valid exports are unchanged.

## 0.1.92 - 2026-12-25

### Fixed

- Report the full retained diagnostics event count in Diagnostics and Support Copy, without increasing the recent-list or export limits.

## 0.1.91 - 2026-12-24

### Fixed

- Show a refresh notice when Diagnostics cannot read fleet remote-action totals. Mark those totals unavailable in Support Copy instead of exporting zeroes or partial results, while keeping independent diagnostics visible.

## 0.1.90 - 2026-12-22

### Fixed

- Show a refresh notice in Diagnostics when archived-record counts cannot be read. Keep the verified archived-record total and independent diagnostics, and withhold incomplete removal-readiness counts from Diagnostics and Support Copy.

## 0.1.89 - 2026-12-21

### Fixed

- Show a reload notice in the Site Detail Local Removal Preview and Archived Local Records when retained counts cannot be read. Mark failed counts unavailable, preserve verified counts and known blockers, and withhold readiness when evidence is incomplete.

## 0.1.88 - 2026-12-18

### Fixed

- Show a reload notice when Site Detail cannot read the latest snapshot. Withhold snapshot-derived status, evidence, and controls while keeping independent history and existing guarded local controls available.

## 0.1.87 - 2026-12-16

### Fixed

- Show a reload notice when Diagnostics cannot read the latest snapshots. Mark snapshot-derived evidence unavailable in Support Copy instead of showing zeroes or partial totals, while keeping independent diagnostics visible.

## 0.1.86 - 2026-12-14

### Fixed

- Show a reload notice when latest snapshots cannot be read in Sites and Attention. Keep readable site records and links visible, and withhold snapshot-derived health totals and the Attention queue and badge until the read succeeds.

## 0.1.85 - 2026-12-14

### Fixed

- Show a refresh notice when Diagnostics cannot read fleet Attention / Recovery History. Mark the aggregate unavailable in Support Copy instead of showing zeroes or partial totals.

## 0.1.84 - 2026-12-13

### Fixed

- Show a reload notice when Site Detail cannot read Remote Action History, rather than reporting empty history or no matching results.

## 0.1.83 - 2026-12-11

### Fixed

- Show one reload notice in Site Detail when snapshot history cannot be read, instead of treating the failed read as empty history.

## 0.1.82 - 2026-12-10

### Fixed

- Show a retry notice when Diagnostics cannot read the site list. Mark site counts and history unavailable in Support Copy while keeping scheduler, retention, and logging evidence visible.

## 0.1.81 - 2026-12-10

### Fixed

- Show a retry message instead of treating a failed Site Detail lookup as a missing record. Do not display action controls after a failed read.

## 0.1.80 - 2026-12-08

### Fixed

- Show unavailable evidence, rather than zero counts, when the Sites list or Site Detail cannot read a stored snapshot summary.

## 0.1.79 - 2026-12-06

### Fixed

- Prevent a stale Site Detail edit from overwriting a newer dashboard-local WPvivid monitoring policy.
- Withhold edits when the current policy cannot be verified and report uncertain saves without retrying them.
- Correct modern MySQL integer type spelling for older WordPress setup checks without changing the schema.

## 0.1.78

### Fixed

- Prevent a status check that began before local revocation or a polling credential change from applying stale results to the dashboard's site record.
- Keep failed storage setup retryable and pause dashboard initialization until it succeeds.
- Report scheduled local history cleanup failures through opt-in diagnostics without exposing database error details.
- Use the same current report for Site Detail, the fleet, and capability checks when observation timestamps arrive out of order. Keep history in observation-time order.
- Reject malformed site IDs before routing an admin action to a dashboard record.
- Treat invalid and future snapshot timestamps as unavailable freshness evidence.
- Distinguish an unavailable site list from a successfully read empty fleet.

## 0.1.77 - 2026-10-13

### Changed

- Added a CI structure guard for root-level PHPUnit test-class names so future test splits keep file names and class names aligned before release packaging.
- Continued safe focused PHPUnit test-class splits for polling states, event-log settings/audit persistence, enrollment pairing expiry, remote-action client-report details, schedule-apply dispatch, WPvivid schedule/external policies, pairing-token creation, cross-plugin backup-source contracts, and uninstall rollback-copy coverage.
- Backfilled the WordPress readme changelog with the already-published `0.1.76` release notes while preparing the `0.1.77` package metadata.

### Security

- Preserved the existing dashboard boundaries: no production PHP behavior, UI strings, protocol behavior, database schema, remote-action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.76 - 2026-10-13

### Changed

- Clarified the Sites status summary so Working is explicitly described as latest stored local snapshot evidence, not a live connection or backup guarantee.
- Pinned GitHub Actions CI and release-package workflows to `ubuntu-24.04` so validation and release packaging remain deterministic through the `ubuntu-latest` migration window.
- Continued safe focused test-structure cleanup without changing runtime behavior.

### Security

- Preserved the existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.75 - 2026-10-11

### Changed

- Clarified the Attention tab empty state so operators can distinguish no active enrolled sites from active sites whose latest local snapshots are currently quiet.
- Added display-only Sites summary copy explaining that the Attention metric includes active records classified as needs attention, not reporting, incompatible, or not configured.
- Clarified that non-empty Attention queue rows are based on latest stored local snapshots and that Check Now requests a fresh read-only status report.
- Added a CI and release-package structure guard that keeps runtime includes and test-support helpers within focused file-size thresholds before a package is built.
- Continued safe test-support fixture/helper cleanup without changing runtime behavior.

### Security

- Preserved the existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.74 - 2026-10-10

### Changed

- Reconciled the implementation plan with the completed dashboard `0.1.73` live deployment and post-deploy scheduled-poll verification.
- Added display-only Diagnostics Runtime copy clarifying that Diagnostics does not deploy, update, roll back, or install dashboard packages and that live-site changes remain separately approval-gated.
- Split the snapshot repository `wpdb` test double into focused test-support coverage without changing runtime behavior.

### Security

- Preserved the existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.73 - 2026-10-09

### Changed

- Added display-only Diagnostics Runtime help text clarifying that Diagnostics refresh/export reads support-safe dashboard data only and does not poll clients, run remote actions, change schedules, or mutate backups.

### Security

- Preserved the existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.72 - 2026-10-08

### Changed

- Added display-only Support Copy help text explaining that remote-action boundary evidence is informational only, does not grant new client actions, and does not store Drime API credentials in the dashboard.

### Security

- Preserved the existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.71 - 2026-10-08

### Changed

- Clarified the Diagnostics Runtime panel with a display-only capability-gate row explaining that remote-action controls appear only when the latest client report advertises the specific supported action capability.
- Added support-safe remote-action boundary evidence to the Diagnostics Support Summary export.
- Split rollback-preview capability fixture builders into a focused test-support trait without changing runtime behavior.

### Security

- Preserved the existing dashboard boundaries: no protocol behavior, database schema, remote action capability, action dispatch behavior, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.70 - 2026-10-08

### Changed

- Added a display-only Diagnostics Runtime boundary row stating that remote actions are limited to explicitly opted-in signed client actions and that the dashboard stores no Drime API credentials.
- Split remote-action capability cleanup and schedule fixture builders into focused test-support traits without changing runtime behavior.

### Security

- Preserved the existing dashboard boundaries: no protocol behavior, database schema, remote action capability, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.69 - 2026-10-08

### Changed

- Split remote-action capability, repository schedule lookup, client reconciliation, support-summary, and schedule-result fixture builders into focused test-support helpers without changing runtime behavior.

### Security

- Preserved the existing dashboard boundaries: no UI output, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.65 - 2026-10-07

### Changed

- Split Site Detail local-removal preview eligibility/counting helpers into a focused admin helper trait without changing rendered output or runtime behavior.
- Split polling-state local-record rendering exposure methods into a focused test-support trait without changing assertions or production behavior.
- Split local-removal readiness diagnostics coverage into a focused test file without changing assertions or production behavior.
- Split the schedule-management fake action repository into a focused test-support file without changing assertions or production behavior.

### Security

- Preserved the existing dashboard boundaries: no UI string behavior, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, or deployment behavior was introduced.

## 0.1.64 - 2026-10-06

### Changed

- Split remote-action repository client-report payload fixtures into a focused test-support trait without changing runtime behavior.
- Split Site Detail local-removal preview rendering assertions into a focused test class without changing runtime behavior.
- Split Diagnostics overview aggregate payload fixtures into a focused test-support trait without changing runtime behavior.
- Reconciled the implementation plan so the deployed `0.1.62` Diagnostics local-removal readiness aggregate and archived-row readiness hint slices are marked implemented, released, and deployed.

### Security

- Preserved the existing dashboard boundaries: no production PHP behavior, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, release behavior, or deployment behavior was introduced.

## 0.1.63 - 2026-10-06

### Changed

- Reconciled the implementation plan with the deployed `0.1.62` dashboard rollout state and post-poll health evidence.
- Refreshed hook reference wording so it names the current `0.1.62` release line.
- Recorded that permanent local retained-record removal remains feasible but deferred by default until there is a concrete operational, data-minimization, performance, or compliance need.
- Modernized the README as a concise operator/developer entry point while keeping detailed release history in the changelog.
- Split polling-state rendering counting doubles out of the test harness without changing runtime behavior.
- Split diagnostics local-removal readiness metric helpers into a focused trait without changing runtime behavior.

### Security

- Preserved existing dashboard boundaries: no UI string behavior, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete apply, schedule apply/rollback, credential handling, Drime behavior, live-site behavior, release behavior, or deployment behavior was introduced by the structure/doc cleanup.

## 0.1.62 - 2026-10-06

### Added

- Added a planning-only design for a future dashboard-local retained-record permanent removal flow, explicitly keeping implementation gated because it would be a destructive local database action.
- Added a Site Detail Local Removal Preview for archived retained records so operators can see future-removal eligibility and retained snapshot/action row counts without any delete or confirmation action.
- Added support-safe Diagnostics aggregate local removal-readiness counts for archived records so operators can see ready, blocked, retained snapshot, retained action, and non-terminal action totals without opening each record.
- Added compact archived-row local removal-readiness hints in the Archived Local Records view.

### Changed

- Aligned Settings and Hook reference documentation with the current `0.1.61` release line, stored option set, custom table ownership, and dashboard REST route boundary.

### Security

- Preserved the current runtime boundary: the retained-record preview is display-only and adds no database write, delete control, remote action, backup creation, restore, cleanup/delete apply, credential handling, Drime behavior, release, deployment, or live-site state change.
- Preserved the dashboard-local removal boundary: `0.1.62` adds only planning and display/readiness evidence. It does not add a permanent remove/delete control, confirmation form, POST handler, database write, remote action, client-site mutation, backup creation, restore, cleanup/delete apply, credential handling, Drime behavior, or live-site state change.

## 0.1.61 - 2026-10-06

### Changed

- Reconciled the implementation plan with the deployed `0.1.60` dashboard rollout state and post-poll health evidence.
- Continued test-support structure cleanup by splitting the enrollment REST repository double and remote-action repository `wpdb` double into focused support files without changing runtime behavior.
- Recorded the remote-action summary docblock cleanup and the post-`0.1.60` support-file split boundaries in the implementation plan.

### Security

- Preserved the existing dashboard boundaries: no production PHP behavior, protocol behavior, database schema, remote action, backup creation, restore, cleanup/delete, schedule change, credential handling, Drime behavior, live-site behavior, release behavior, or deployment behavior was introduced.

## 0.1.60 - 2026-10-06

### Changed

- Continued the file-structure cleanup pass with focused production helper splits and broad PHPUnit/support harness splits without changing dashboard runtime behavior.
- Reconciled release-history metadata and implementation-plan status for completed rollback-preview proof and current source-size baseline.
- Recorded that current non-build source and test-support files are below the earlier large-file risk threshold so future structure work can avoid speculative security-sensitive refactors.

### Security

- Preserved the existing dashboard boundaries: no new remote actions, backup creation, restore, cleanup/delete, schedule rollback, credential handling, Drime behavior, database schema, live-site behavior, or deployment behavior was introduced.

## 0.1.59 - 2026-10-05

### Changed

- Reconciled the implementation plan after the `0.1.58` release so Diagnostics Support Summary export is marked released, deployed, and post-release monitored.
- Split remote-action capability support checks into a focused helper trait without changing capability parsing, support decisions, dispatch behavior, protocol behavior, database schema, UI output, or live-site state.
- Split remote-action schedule result sanitizers into a focused helper trait without changing sanitized output, remote-action permissions, protocol behavior, database schema, UI output, or live-site state.

## 0.1.58 - 2026-10-05

### Added

- Added a Diagnostics Support Copy download control so operators can save the already-redacted support summary as JSON without selecting the textarea manually.

### Security

- Preserved the Diagnostics redaction boundary: the download uses only the already-rendered support-safe summary and does not add a server endpoint, protocol change, database write, remote action, raw payload exposure, credential handling, Drime behavior, or live-site mutation.

## 0.1.57 - 2026-10-04

### Added

- Added display-only latest cleanup-preview evidence on Site Detail when clients report sanitized V2.4 cleanup-preview results.

### Security

- Preserved the read-only cleanup boundary: no cleanup apply, deletion, retention change, restore, credential, Drime, filesystem-path, protocol, or schema behavior is added.

## 0.1.56 - 2026-10-03

### Changed

- Reconciled restore-readiness roadmap docs after the `0.1.55` release so Site Detail, Sites-row, and Diagnostics visibility work is marked released/deployed/monitored and further restore-adjacent work is explicitly separated from restore execution.
- Split cleanup-preview Remote Action History detail formatting into a focused helper trait to keep the main history helper under the preferred production-file size threshold without changing behavior.
- Split retained attention/recovery Diagnostics aggregate helpers into a focused metrics trait to keep the main site-metrics helper comfortably below the preferred production-file size threshold without changing behavior.

## 0.1.55 - 2026-10-03

### Added

- Added a support-safe Diagnostics restore-readiness summary row so operators can quickly understand whether reporting sites have complete, incomplete, stale, mixed, incompatible, unknown, or unavailable restore evidence.
- Added source-level restore-readiness Diagnostics counts for Server runner and WPvivid candidates, including reported, complete, and incomplete totals.

### Security

- Preserved the restore boundary: Diagnostics summaries and source counts do not expose candidate references, paths, filenames, package names, Drime identifiers, credentials, restore controls, or restore guarantees.

## 0.1.54 - 2026-10-03

### Added

- Added compact Sites-row restore evidence hints when clients report optional restore-readiness summaries.
- Kept detailed restore-readiness evidence on Site Detail while adding at-a-glance Sites-tab visibility.

### Security

- Preserved the restore boundary: Sites-row hints do not expose candidate references, paths, filenames, package names, Drime identifiers, credentials, restore controls, or restore guarantees.

## 0.1.53 - 2026-10-03

### Added

- Added support-safe Diagnostics and support-copy aggregate counts for optional restore-readiness evidence, including reporting sites, evidence states, and complete/incomplete source candidate totals.

### Changed

- Removed optional watch-only npm development helpers that depended on a vulnerable `braces` transitive package while preserving the supported build, lint, test, POT, and deploy scripts.

### Security

- Preserved the restore boundary: the Diagnostics aggregates do not expose candidate references, paths, filenames, package names, Drime identifiers, credentials, restore controls, or restore guarantees.

## 0.1.52 - 2026-10-02

### Added

- Added optional display-only restore-readiness evidence on Site Detail when clients report sanitized source-level restore candidate metadata.
- Added support-safe restore-readiness protocol, threat-model, implementation-plan, validator, rendering, and regression-test coverage.

### Security

- Preserved the restore boundary: this release does not restore, stage files, download backup packages, import databases, browse paths, expose raw candidate references, store dashboard Drime credentials, or mutate Drime/client state.

## 0.1.51 - 2026-10-01

### Added

- Added V2.4 Cleanup Preview dashboard controls for separately opted-in clients that advertise non-mutating cleanup-preview support for Alynt uploader-owned temporary artifacts.
- Added support-safe Cleanup Preview action-history, diagnostics, support-copy, protocol, threat-model, and implementation-plan documentation.
- Added cleanup-preview capability sanitization and signed preview-only intent dispatch for the `safe_local_uploader_owned` / `uploader_temp_artifacts` allowlist.

### Security

- Preserved the cleanup boundary: this release does not add cleanup apply, backup deletion, Drime cleanup/deletion, restore behavior, arbitrary filesystem browsing, credential mutation, dashboard Drime credential storage, deployment behavior, or live-site state changes.

## 0.1.50 - 2026-09-30

### Added

- Added a support-safe Dashboard Runtime panel to Diagnostics so operators can confirm the installed dashboard version and protocol/schema contract from the UI.

### Security

- Preserved the dashboard-local diagnostics boundary: this release does not change polling, classification, protocol behavior, database schema, remote-action permissions, backup creation, restore, delete, cleanup, credential handling, Drime credential storage, deployment behavior, or live-site state.

## 0.1.49 - 2026-09-30

### Added

- Added display-only latest rollback-preview proof evidence to Site Detail Schedule Management when dashboard-local action history contains a successful rollback-preview result.

### Security

- Preserved the rollback-preview boundary: this release does not execute rollback, mutate schedules during rollback preview, create backups, restore, delete, clean up, change credentials, store Drime API credentials, or run arbitrary commands.

## 0.1.48 - 2026-09-29

### Added

- Added support-safe Diagnostics aggregate counts and readable summaries for retained attention/recovery snapshot history, so operators can see fleet-level recent recovery and repeated-attention patterns without exposing client identifiers.

### Security

- Preserved the dashboard-local, read-only boundary: this release does not add schema changes, client protocol changes, backup creation, restore, delete, cleanup, schedule mutation, credential changes, Drime credential storage, or arbitrary command actions.

## 0.1.47 - 2026-09-29

### Added

- Added a Site Detail Attention / Recovery History panel derived from retained redacted snapshot summary fields so operators can understand transient attention states that later recover.

### Security

- Preserved the dashboard-local, read-only boundary: this release does not add schema changes, client protocol changes, backup creation, restore, delete, cleanup, schedule mutation, credential changes, Drime credential storage, or arbitrary command actions.

## 0.1.46 - 2026-09-26

### Changed

- Added compact rollback-preview readiness pills on Site Detail so hidden, waiting, blocked, expired, and ready states are easier to scan without implying rollback execution is available.
- Reconciled the implementation roadmap so completed backup-evidence, diagnostics, archive, source-policy, schedule-hint, and action-history slices are clearly marked as implemented/released.

### Security

- Preserved the V2.3 rollback boundary: this release does not execute rollback, mutate schedules during rollback preview, create backups, restore, delete, clean up, change credentials, store Drime API credentials, or run arbitrary commands.

## 0.1.45 - 2026-09-26

### Changed

- Split dashboard-local Diagnostics POST handlers into a focused admin action trait during structure cleanup.
- Split Site Detail local record visibility and archive panels into a focused rendering trait during structure cleanup.

## 0.1.44 - 2026-09-22

### Added

- Added explicit Site Detail Schedule Management rollback-preview readiness states so operators can distinguish hidden, waiting-for-apply-metadata, and ready non-mutating preview conditions.
- Added support-safe Diagnostics aggregate counts for rollback-preview-supported sites, rollback-preview-hidden sites, and rollback-apply-advertised canary evidence.

### Security

- Preserved the rollback-preview boundary: this release does not execute rollback, mutate schedules during rollback preview, create backups, restore, delete, clean up, change credentials, store Drime API credentials, or run arbitrary commands.

## 0.1.43 - 2026-09-21

### Added

- Added non-mutating Schedule Rollback Preview dispatch and Site Detail controls for clients that separately advertise rollback-preview support and have fresh support-safe rollback metadata from a successful Schedule Apply action.
- Added support-safe Schedule Rollback Preview action-history details and Diagnostics/action-summary counts.

### Changed

- Clarified rollback-preview labels so operators can distinguish a preview from any future rollback execution.

### Security

- Preserved the V2.3 boundary: this release does not execute rollback, mutate schedules during rollback preview, change WPvivid/server-runner schedules, create backups, restore, delete, clean up, change credentials, store Drime API credentials, or run arbitrary commands.

## 0.1.42 - 2026-09-21

### Changed

- Added compact Sites-row source reason lines so operators can see why source evidence is fresh, policy-valid, optional, stale, missing, or queued without opening Site Detail.

## 0.1.41 - 2026-09-20

### Added

- Added Site Detail Remote Action History filters for action type and dashboard state with active-filter summaries, reset links, and empty filtered-result messaging.

### Changed

- Compacted long Site Detail Remote Action History detail cells so cadence transitions stay visible by default while longer support-safe details remain available behind a native disclosure.
- Split backup-source evidence helper methods into focused compact-row and operator-detail traits during pre-release structure cleanup.

## 0.1.40 - 2026-09-20

### Changed

- Clarified V2.3 Schedule Apply wording so operators see that apply changes only the Alynt uploader scan cadence, not upload-worker, WPvivid, server-runner, Drime, restore, cleanup, or credential behavior.

### Fixed

- Avoided misleading Schedule Preview and Schedule Apply history rows such as `Unknown → every 15 minutes` while waiting for the client to report current or previous cadence evidence.

## 0.1.39 - 2026-09-19

### Changed

- Stacked the Sites tab archive-toggle helper copy below its button by default so the helper stays readable in constrained admin layouts.

## 0.1.38 - 2026-09-19

### Changed

- Polished the Sites tab archive-toggle helper layout so the button and explanatory copy stack cleanly on narrow admin screens.

## 0.1.37 - 2026-09-19

### Added

- Added dashboard-local archive/unarchive controls for revoked and expired pending dashboard records.
- Added an archived-records view so operators can keep audit history without crowding the default Sites and Attention workflows.

### Changed

- Excluded archived local records from default Sites, Attention, and scheduled polling contexts.
- Added archived-record counts to Diagnostics support summaries.
- Split archive admin action handlers into a focused trait during release prep.

## 0.1.36 - 2026-09-19

### Changed

- Added Site Detail guidance for locally revoked dashboard records so operators understand audit retention, re-enrollment requirements, and the absence of permanent local removal in this release.
- Clarified Sites-row schedule capability hints so preview-only clients and apply-gated clients are distinguishable without adding row-level schedule controls.

## 0.1.35 - 2026-09-19

### Added

- Added Diagnostics generated-at freshness evidence and a cache-busted refresh link.
- Sent no-cache headers for the dashboard admin page to reduce stale admin renders.

## 0.1.34 - 2026-09-18

### Changed

- Increased the scheduled dashboard polling batch size so the current enrolled fleet can be refreshed in one normal scheduled run while keeping bounded repository caps and explicit runtime limits intact.

## 0.1.33 - 2026-09-18

### Changed

- Clarified Diagnostics polling summaries with aggregate dashboard record-state counts so operators can distinguish total records from active polling records, pending pairings, awaiting-first-poll records, and locally revoked records.

## 0.1.32 - 2026-09-18

### Changed

- Clarified V2.3 Schedule Apply wording so operators see that changes are limited to future Alynt scan/upload cadence and rollback remains unavailable in this release.

## 0.1.31 - 2026-09-18

### Fixed

- Rounded compact Sites-tab backup source upload ages to readable minute/hour/day labels instead of raw seconds.

## 0.1.30 - 2026-09-18

### Changed

- Made Sites-tab backup evidence more compact with an at-a-glance backup-health summary and short per-source rows while keeping detailed reasons on Site Detail.

## 0.1.29 - 2026-09-18

### Added

- Added targeted remote-action signer regression coverage for unsupported PHP Sodium runtimes and malformed signature material.

### Changed

- Reused already-loaded Site Detail remote-action history when rendering V2 action panels, reducing duplicate repository reads.
- Added accessible names to display-once pairing-token and V2 action opt-in token copy fields.

### Fixed

- Treated clearing an already-empty diagnostics event buffer as a successful no-op.
- Wired scheduled maintenance to run completed remote-action retention cleanup alongside snapshot retention cleanup.

## 0.1.28 - 2026-09-17

### Changed

- Polished Diagnostics operator action history so dashboard-local and remote-action audit rows show operator-friendly labels, including Pause Polling and Resume Polling, instead of raw action slugs.
- Updated Operator Action History helper text so scheduled polling pause/resume controls are documented alongside pairing-token creation, Check Now, local revocation, and diagnostics changes.

## 0.1.27 - 2026-09-17

### Added

- Added dashboard-local scheduled polling Pause/Resume controls on Sites rows and Site Detail so operators can temporarily stop automatic polling for an enrolled record while keeping manual Check Now available.

### Changed

- Preserved the local-only boundary: pausing or resuming scheduled polling changes only dashboard-owned schedule state and does not contact client sites, start or stop backups, change settings, delete data, mutate Drime, or alter V2 remote-action capabilities.

## 0.1.26 - 2026-09-17

### Added

- Added clearer operator-facing backup source attention summaries on the Sites list and Site Detail screens so stale or missing evidence explains which source needs review and why.
- Added support-safe rollback readiness evidence for redacted Schedule Apply metadata, including Diagnostics aggregates that show whether preview/apply context is available without exposing raw payloads or secrets.

### Changed

- Preserved the current remote-action boundary: rollback remains unavailable, and the dashboard still cannot create backups, restore, delete, clean up, change WPvivid or server-runner schedules, store Drime credentials, or run arbitrary commands.

## 0.1.25 - 2026-09-15

### Fixed

- Polished Schedule Apply history details so applied schedule rows show the sanitized cadence transition and next run time reported by the client.
- Preserved support-safe Schedule Apply context fields in dashboard action history, including preview identifiers and cadence evidence, without storing raw payloads or secrets.

## 0.1.24 - 2026-09-15

### Added

- Added V2.3 guarded Schedule Apply support for the Alynt scan/upload schedule. The dashboard can dispatch a signed `schedule_apply` intent only from a fresh successful matching `schedule_preview` result when the client reports local Schedule Apply support.

### Changed

- Extended V2 action opt-in tokens to include `schedule_apply` for new opt-ins while keeping client-side Schedule Apply disabled unless a local client administrator separately enables that policy.
- Preserved the schedule-management boundary: no rollback runtime behavior, WPvivid schedule mutation, server-runner schedule mutation, backup creation, restore, cleanup, delete, Drime credential storage, arbitrary cron, or arbitrary command actions were added.

## 0.1.23 - 2026-09-14

### Fixed

- Preserved client-reported remote-action result codes and summaries when clients report the current `code` and `summary` fields, so schedule-preview action history can show the reconciled client result text.

## 0.1.22 - 2026-09-13

### Added

- Added V2.3 preview-only schedule change dispatch for separately opted-in clients. The dashboard can send a signed `schedule_preview` intent for the Alynt scan/upload schedule and show the redacted client result without changing schedules.

### Changed

- Kept schedule management read-only: this release does not apply, disable, roll back, or otherwise change client schedules, and it does not add backup creation, restore, cleanup, settings, credential, Drime-token, or arbitrary-command actions.
- Regenerated the dashboard POT with release-artifact directories excluded so translation source references come only from current runtime source.

## 0.1.21 - 2026-09-12

### Fixed

- Kept historical resolved failed upload counts visible while preventing them from forcing `needs_attention` when no matching queue remains and the current source evidence is otherwise healthy.

## 0.1.20 - 2026-09-12

### Added

- Added V2.3 preview-only schedule visibility for clients that report the Alynt scan/upload schedule capability, including Site Detail schedule posture, compact Sites-row hints, and support-safe Diagnostics aggregates.

### Changed

- Kept V2.3 schedule management strictly read-only: the dashboard sanitizes schedule capability evidence, ignores unsupported schedules, and does not apply, disable, roll back, or otherwise change schedules.
- Improved schedule interval display so minute-based cadences such as the 15-minute scan/upload interval are shown in human-readable form.

## 0.1.19 - 2026-09-10

### Added

- Added a dashboard-owned per-site WPvivid monitoring policy so a site can explicitly treat WPvivid as external/optional when WPvivid backups are intentionally handled outside Alynt-uploaded evidence.
- Added a Site Detail toggle for the WPvivid source policy, with Sites-list and Site-detail evidence labels showing `External / optional` when enabled.

### Changed

- Kept WPvivid external/optional policy read-only and dashboard-local: it suppresses stale/missing WPvivid upload-evidence attention only for that source while preserving attention for failed uploads, global failures, cron problems, incompatible payloads, polling failures, and unrelated warnings.

## 0.1.18 - 2026-09-09

### Fixed

- Allowed the dashboard host to dispatch the bounded V2.1 Request Backup Now action to its own same-origin uploader endpoint when managed-host DNS resolves the public hostname to a loopback/private address, while preserving public-IP enforcement for all non-same-origin client action destinations.

## 0.1.17 - 2026-09-08

### Fixed

- Fixed V2.2 remote-action reconciliation for newly dispatched Request Backup Now actions by storing the signed action UUID as the dashboard action record public ID, matching the client-reported `remote_actions.last_action.action_id`.

## 0.1.16 - 2026-09-08

### Added

- Added V2.2 dashboard-side reconciliation for V2 remote-action history. Successful status polls now reconcile sanitized client `remote_actions.last_action` evidence back to matching dashboard action records for the same site.
- Added support-safe client execution evidence fields for action history, including client state, result code/summary, bounded numeric counts, client timestamp, and reconciliation timestamp.
- Added stale-action detection for accepted/running actions that do not receive matching client confirmation within the expected window.
- Added compact Sites-row latest-client-action hints and clearer Site Detail history columns that distinguish dashboard request state from client-reported execution state.
- Added support-safe Diagnostics aggregate counts for remote-action history.

### Changed

- Preserved the V1 read-only status-polling boundary and the V2.1 `scan_upload_now` action boundary; this release does not add backup creation, restore, cleanup, schedule management, delete actions, Drime credential storage, filesystem browsing, or arbitrary commands.

## 0.1.15 - 2026-08-20

### Added

- Added V2.1 **Request Backup Now** for separately opted-in clients. The dashboard generates display-once `adb2a` action opt-in tokens, stores the matching signing key encrypted, dispatches signed `scan_upload_now` intents, records bounded redacted remote-action history, and may run a follow-up read-only status poll after client acceptance.
- Added an action-history cleanup index and uninstall purge coverage for dashboard-owned remote-action records.

### Changed

- Bumped the release candidate to `0.1.15` because `v0.1.14` is already used by the prior dashboard patch release.
- Improved V2.1 action-button accessibility by linking buttons to their explanatory guardrail text.

### Fixed

- Hardened dashboard activation so failed cron scheduling is reported instead of silently leaving polling or cleanup unscheduled.
- Hardened uninstall safety: rollback copies discovered by WordPress now exit before touching dashboard state, and canonical plugin deletion preserves dashboard records by default. A permanent dashboard-data purge now requires an explicit `wp-config.php` constant.

## 0.1.14 - 2026-08-20

### Fixed

- Hardened uninstall safety so WordPress-discovered rollback copies exit before touching canonical dashboard state.
- Preserved dashboard records by default during normal canonical plugin deletion.
- Required the explicit `ALYNT_DRIME_BACKUPS_DASHBOARD_PURGE_DATA_ON_UNINSTALL` `wp-config.php` constant for permanent dashboard-data removal.
- Documented safe rollback archive placement outside `wp-content/plugins`.

### Security

- Preserved the read-only dashboard boundary and added no remote actions.

## 0.1.13 - 2026-08-19

### Added

- Added an always-on, bounded, redacted operator action history for dashboard-local actions such as pairing-token creation, local revocation, manual **Check Now**, and diagnostics changes.

## 0.1.12 - 2026-08-18

### Fixed

- Allowed dashboard ingestion of WPvivid Pro/addon schedule policy basis labels reported by live uploader sites.

## 0.1.11 - 2026-08-18

### Added

- Added dashboard ingestion, classification, and display support for uploader-reported WPvivid schedule policy summaries, using detected client cadence when available and the 15-day dashboard fallback otherwise.

## 0.1.10 - 2026-08-17

### Added

- Added a dashboard-side WPvivid freshness policy so weekly or biweekly WPvivid backup evidence can remain healthy while server-runner evidence stays strictly monitored.

## 0.1.9 - 2026-08-17

### Fixed

- Aligned the Sites-tab helper copy with the shortened **Check Now** manual status-check button label.

## 0.1.8 - 2026-08-17

### Changed

- Added accessible busy-state feedback for pairing-token, diagnostics-event, and support-summary copy buttons.
- Added explicit WordPress date/time format fallbacks for admin timestamp rendering.
- Added v2 remote-action planning documentation while preserving the v1 read-only boundary.

### Fixed

- Treated malformed or empty stored status snapshot payloads as not reporting instead of falling through to a misleading configuration state.

### Tests

- Added focused status-classifier regression coverage for malformed JSON and empty decoded snapshot payloads.

## 0.1.7 - 2026-08-16

### Changed

- Shortened the manual status-check button label from **Check Status Now** to **Check Now**.

## 0.1.6 - 2026-08-14

### Fixed

- Added a harmless per-request cache-buster to read-only status polling so managed page caches cannot serve stale authenticated status payloads from the fixed endpoint URL.

## 0.1.5 - 2026-08-13

### Added

- Added dashboard validation and admin display support for redacted WPvivid source-activity hints while preserving strict upload-evidence warnings and the read-only protocol boundary.

## 0.1.4 - 2026-08-13

### Fixed

- Prevented Sites-tab action buttons from overflowing the table on narrower desktop widths.
- Hid revoked duplicate Sites-tab rows when a healthy active enrollment exists for the same client origin, while preserving the stored revoked record for audit/history.

### Tests

- Added focused Sites-list coverage for superseded revoked duplicate filtering.

## 0.1.3 - 2026-08-13

### Fixed

- Clarified Sites-tab manual-check availability for pending, revoked, and missing-credential rows while preserving the read-only polling model.
- Allowed active Sites-list rows with redacted stored polling-secret evidence to show **Check Status Now** without exposing encrypted credential data.

### Tests

- Added focused admin rendering coverage for credential-aware manual-check and next-poll state copy.

## 0.1.2 - 2026-08-13

### Changed

- Expanded the Sites tab to show per-source backup freshness, current package counts, latest backup/package time, and latest upload time at a glance for reported Server and WPvivid backup evidence.
- Polished the narrow Sites table layout so the accessible table caption no longer appears as a cramped visual column in stacked mobile-style rows.

### Tests

- Added focused admin rendering coverage for compact Sites-row backup source evidence and detailed source timestamp output.

## 0.1.1 - 2026-08-12

### Added

- Added dashboard-side consumption of optional redacted `backup_sources` status evidence for validation, classification, admin display, aggregate diagnostics, and protocol documentation while preserving the read-only boundary.
- Added a pending-origin lookup index for enrollment completion queries.

### Changed

- Refreshed the dashboard translation template and release-readiness documentation for the current release candidate.

### Fixed

- Allowed exact same-origin dashboard self-polling when the site hostname resolves to loopback locally, while preserving private-address rejection for other client origins.
- Treated stale or unchanged enrollment completion and local revocation writes as failures instead of reporting success.
- Cleaned enrollment failure-rate-limit transients during uninstall.

### Tests

- Hardened adversarial coverage for stale enrollment and revoke writes, transport response-size limits, and backup-source payload bounds/status enums.

## 0.1.0 - 2026-08-11

### Added

- Created the separate Alynt Drime Backups Dashboard plugin scaffold.
- Added local dashboard storage schema hooks for sites and status snapshots.
- Added an admin page shell documenting the approved v1 read-only boundary.
- Added pairing token helper primitives and initial poller scaffolding, later expanded into scheduled read-only polling.
- Added implementation plan, package metadata, and development tooling placeholders.
- Added draft v1 protocol and threat-model documents for the read-only dashboard/uploader boundary.
- Froze the Phase 3 protocol and threat-model documents as the approved implementation baseline.
- Added dashboard-side pending enrollment creation, protocol-v1 pairing-token generation, public-HTTPS origin validation, and local revocation scaffolding while keeping polling and REST enrollment disabled.
- Added credential-vault encryption/decryption and safe status-request preparation foundations without enabling REST enrollment or outbound polling.
- Added the protocol-v1 REST enrollment endpoint for authenticated client opt-in completion, encrypted polling-credential storage, and display-once credential return while still requiring a later first-poll activation slice.
- Added schema-1 status payload validation, first-poll activation, snapshot recording, and manual **Check Status Now** through the fixed read-only client status route.
- Added scheduled read-only polling with bounded batches, global/per-site locks, deterministic jitter, retry backoff, and 30-day snapshot retention cleanup.
- Added a redacted admin Diagnostics tab for scheduler state, retention defaults, polling counts, and recent safe poll outcomes.
- Added operator UI polish for Sites, Attention, Site Detail, latest redacted snapshot summaries, accessible status guidance, and support-copy diagnostics.
- Added optional structured diagnostics logging with disabled-by-default settings, redacted local event storage, recent event viewing/export, clear controls, and targeted enrollment/polling failure instrumentation.
- Added a WordPress-native responsive admin design with accessible status badges, site summaries, guided pairing, prioritized attention review, bounded recent snapshot history, safer local confirmation screens, and progressive copy/busy-state enhancements.
- Added hook, settings, FAQ, and developer documentation for the read-only dashboard boundary.
