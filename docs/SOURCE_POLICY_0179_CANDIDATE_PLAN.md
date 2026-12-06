# Dashboard 0.1.79 Candidate Plan — Conditional Source-Policy Save

## Decision and immutable sources

Recommend a focused **0.1.79** development candidate on
`release/0.1.79-conditional-save`, starting from the released `v0.1.78`
commit `7c22762661148fe40026a60359780f6109b4eb51`. The current GitHub release
list marked 0.1.78 latest; neither local nor remote Git had the proposed tag
or branch when checked. Recheck at assembly. This is a recommended version
for an existing local editing operation, not a tag, release, or published
compatibility promise. Do not select or merge development `master` wholesale.

The source reference is reviewed development
`346266cf780ff6d981ba8a41fca0cbcd966535fe`. Use the historical
[repository-only review](SOURCE_POLICY_RELEASE_READINESS_REVIEW.md) and
[application acceptance record](SOURCE_POLICY_APPLICATION_FPM_ACCEPTANCE.md)
as supporting evidence. The application diff begins at `432d9ba`;
`b41c6c4` added the actual path and `6237805` corrected MySQL type spelling.
Those are source anchors, not a cherry-pick sequence. In particular, the
released admin traits still live under `includes/traits/`. Preserve that
layout and the released boot, polling, retention, snapshot selection, audit,
deactivation, and uninstall contracts.

Done means the normal authorized Dashboard form persists the existing local
WPvivid monitoring policy using its displayed revision; stale/competing
changes do not overwrite it. Keep authorized no-op, unrelated-policy
preservation, cache invalidation, honest uncertainty and no hidden replay.
The existing option key and stored format, schema marker 8, WordPress 6.0+
and PHP 7.4+ declarations, and client/Drime read-only boundary stay fixed.
Do not treat refusal on unknown database/cache/request contexts as proof
that supported installations retain editing availability.

## Ordered inclusion list

An item marked **copy** refers to the same path from the development reference.
**Port** means apply only the stated hunk onto the released path, not a whole
file replacement. **Adapt** means keep the qualified reachable behavior while
removing a dormant dependency at a named seam. Assembly and any runtime
execution require a new explicit authorization; this plan creates neither.

### 1. Storage and result-only runtime foundation

| Candidate path | Selection and dependency |
|---|---|
| `includes/class-storage.php` | **Port** the isolated `6237805` MySQL type-spelling change only. Released convergence, error handling, migration marker and MariaDB DDL remain intact. |
| `includes/class-source-policy-error.php` | **Copy** the fixed outcome projector. It uses the already-loaded WordPress `WP_Error`, not a lab provider. |
| `includes/class-source-policy-save-contract.php` | **Copy** the primitive observation, exact revision, and planner. Its in-memory normalizer uses the existing Source Policy class, with an explicit array, not the persistence setter. |
| `includes/class-source-policy-stored-map.php` | **Adapt** by declaring a direct `require_once` for `class-source-policy-save-contract.php` alongside the existing error include. Keep the decode body unchanged. Development preloads the planner from its root; the candidate can leave the production loader unchanged and load this chain lazily. |
| `includes/class-source-policy-hook-fingerprint.php` | **New, narrowly derived** from `includes/class-source-policy-native-profile.php`: carry only `fingerprint()`'s normal path, `hook_names()` and `callback_identity()` and their error dependency. Preserve the exact hook set, callback identity rules, ordering, limits and failure codes. Do not carry the alternate query-exclusion path, version/profile admission, transport table, reflection-based provider binding or any native factory. |
| `includes/traits/trait-source-policy-application-transport.php` | **Copy** the fixed WordPress-config endpoint and CA admission. No version allowlist, new endpoint, persistence or plaintext fallback. |
| `includes/traits/trait-source-policy-application-session.php` | **Copy** the one-session, prepared-options protocol. Its only application trait include is the transport above. Preserve TLS/crypto, deadline, metadata, uniqueness, atomic comparison, acknowledgement and release guards. |
| `includes/class-source-policy-application-writer.php` | **Adapt** only the hook-helper include and call to the new narrow class. Keep the view/write decision, capability, reentry, option hooks, cache invalidation, conflict/uncertainty and cleanup behavior unchanged. The other dependencies are the stored-map and session above. |

### 2. Application entry and released UI wiring

| Candidate path | Selection and dependency |
|---|---|
| `includes/class-source-policy-guarded-entry.php` | **Adapt** the qualified `application()`, `application_set()`, `view()` and `submit()`, with their canonical-ID, nonce, revision, record, and result gates. Replace the request-composition trait with its already-provisioned application leaf: require its fixed owner and repository, then require `record_matches()`. Keep private construction, clone and serialization refusal. Omit dormant `create()` and `request_*` machinery rather than shipping an alternate path. |
| `includes/class-source-policy.php` | **Port** the lazy `application_entry()` and persisted `set_source_mode()` delegation, removing the former unconditional whole-map write. Preserve existing reader, normalizer and explicit in-memory behavior. |
| `includes/traits/trait-admin-page-basic-detail-helpers.php` | **Port** only the three feature hunks in `render_source_policy_panel()` from the development `includes/admin/traits/` file: trusted view, read-only message, and hidden revision. Exclude the separate snapshot-summary hunk in the same file. |
| `includes/traits/trait-admin-page-local-actions.php` | **Port** `handle_update_source_policy_action()` result delegation and `source_policy_save_error()` from the development `includes/admin/traits/` file. Preserve the released action name, nonce precheck, audit projection, other handlers and notices. |
| `includes/traits/trait-admin-page-site-detail.php` | **Port** the one call-site hunk from the development `includes/admin/traits/` file to withhold the submit control after an error. |

Reuse without edits: the released `alynt-drime-backups-dashboard.php`
include list (except version metadata below), `includes/class-plugin.php`,
`includes/class-site-repository.php`, `includes/traits/trait-site-repository-reads.php`,
`includes/class-status-classifier.php`, and
`includes/traits/trait-status-classifier-backup-sources.php`. The repository
and classifier files are byte-identical across the two Git trees. The released
`includes/traits/trait-admin-page-actions.php` and
`includes/traits/trait-admin-page-action-notices.php` match their relocated
development counterparts; do not port them. Keep
`includes/traits/trait-snapshot-repository-reads.php`,
`assets/src/admin/index.js`, and `uninstall.php` from the release. The release
and development trees differ in snapshot batching and admin JS enhancements; the
conditional form uses the existing native POST and notice surface, not
those additional methods or scripts.

### 3. Focused permanent tests and CI

- Copy `tests/SourcePolicySaveObservationTest.php`,
  `tests/SourcePolicySavePlanTest.php`, `tests/SourcePolicySaveOutcomeTest.php`,
  and `tests/support/source-policy-memory-store.php`. Explicitly require the
  planner in this support file; don't change the root production include list.
- Copy `tests/SourcePolicyHandlerResultTest.php`; keep the released
  `tests/support/admin-page-actions-test-harness.php` and its shims so the
  test follows release paths. Port only the two handler-routing assertions in
  `tests/AdminPageCompoundRequestIdTest.php` and its
  `tests/support/admin-request-id-tripwire.php` adjustment. Keep malformed-ID
  denials and audit semantics; assert raw command delegation with no false
  success for errors or truthy responses.
- Port the MySQL width scenarios only in `tests/StorageInstallFailureTest.php`,
  `tests/fixtures/schema-runtime.inc`, and
  `tests/support/schema-lifecycle-worker.php`; reuse the released
  `tests/support/schema-lifecycle-process.php` and schema-core fixture.
- Author one focused `tests/SourcePolicyApplicationBoundaryTest.php` using
  the isolated guard/codec cases in the development
  `tests/SourcePolicyGuardedEntryFoundationTest.php` and
  `tests/SourcePolicyStoredMapFoundationTest.php` as references, **not**
  their `tests/support/source-policy-isolated-test-case.php` native-graph
  bootstrap. Test capability/nonce/record-before-owner ordering, a positive
  result through the actual guarded entry, refused/corrupt DATA, and
  equivalence of the extracted hook fingerprint (ordering, limits and
  refusal) using in-memory fixtures. Do not add a runtime test factory.
- Copy `tests/node/source-policy-fpm-response-checkpoint.test.mjs`.
  In the released `.github/workflows/ci.yml` add only its explicit
  `node --test` step. Keep the released PHP 7.4/8.3 jobs, lockfile installs,
  audits, build and structure checks. Dedicated branch pushes do not match
  the current push filter; use one ordinary manual `ci.yml` run on the
  candidate branch (or rerun ordinary CI after a necessary repair), and
  confirm `headSha` against the exact pushed commit. This is not a lab
  dispatch. No new dependency or generic CI replacement.

### 4. Existing FPM qualification source, not a new lab

Copy the following seven scripts unchanged:

- `scripts/ci/source-policy-fpm-compose.yml`
- `scripts/ci/source-policy-fpm-mysql.yml`
- `scripts/ci/source-policy-fpm-nginx.conf`
- `scripts/ci/source-policy-fpm-observers.php`
- `scripts/ci/source-policy-fpm-seed.php`
- `scripts/ci/source-policy-fpm-http.mjs`
- `scripts/ci/source-policy-fpm-response-checkpoint.mjs`

Port `.github/workflows/source-policy-application-acceptance.yml` and
`scripts/ci/source-policy-fpm-run.sh` with `refs/heads/master` replaced by
`refs/heads/release/0.1.79-conditional-save` in both the workflow's
`github.ref` test and the shell's exact
`GITHUB_WORKFLOW_REF` test. Do not wildcard the ref filter or relax
the repository, actor, exact reviewed SHA, checkout, runner, first-run,
ownership or cleanup guards. Keep the existing private Docker/Unix-socket
ingress, image digests, test limits, receipt assertions and fixture checks.
Do not change the default branch's workflow or repin a profile.

### 5. Candidate metadata and handoff

On the candidate only, align `alynt-drime-backups-dashboard.php` header and
version constant, `readme.txt` stable tag and scoped candidate notes,
`package.json` version and the two corresponding version fields in
`package-lock.json`. Preserve the historical 0.1.78 entries; document the
conditional-save correction and MySQL compatibility in `CHANGELOG.md` and
port only the conditional-edit guidance into `docs/SETTINGS.md`. Reference
the published development evidence rather than copying planning history with
unresolved local links. Update only the candidate POT metadata and applicable
translated entries in `languages/alynt-drime-backups-dashboard.pot` from
the flat release-path sources: the read-only, conflict, unavailable and
uncertainty messages. Use source extraction, not the development catalog.
Keep the same dependencies, `composer.json`, `composer.lock`,
`.phpcs.xml`, `phpunit.xml`, `scripts/build.mjs`, and
`scripts/check-structure.mjs`. Keep `.github/workflows/build-release.yml`
byte-identical to released 0.1.78: it already includes the tag guard and
excludes scripts, tests and docs. Do not trigger it here.

## Explicit exclusions

- No development merge, admin-path reorganization, or grouped snapshot
  performance changes; no diagnostics/event-log changes, browser copy/download
  work, wider cadence/authority/rollback/cleanup work or unrelated commits.
- No dormant policy connection, adapter, transport profile, query-context,
  lazy provider, trusted-source/context or request-composition graph. Keep
  `includes/traits/trait-source-policy-request-composition.php`,
  `includes/class-source-policy-native-profile.php`,
  `includes/class-source-policy-transport-profile.php` and
  `includes/class-source-policy-no-reconnect-connection.php` out of the
  candidate; the only reused portion is the pure fingerprint above. Do not
  transplant the original native fixture suites, PPA/distribution/ELF/
  definition runners, or their default-branch CI steps.
- No code removal on development, no dependency upgrade, new release site,
  support change, reset/rebase of the old backport branch, packaging,
  publishing, tagging or deployment.

## Evidence matrix and stop rules

| Evidence at the original commit | What carries forward | Required for this candidate |
|---|---|---|
| [L run 47677537844, successful L job](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47677537844) at `77f4a532ed48584e713bd03e09eade4eff1633ca`, WordPress 7.1.4 / PHP 8.5.12 FPM / MariaDB 10.11.18 Unix socket, 39 exchanges / five commit receipts and cleanup | Qualified behavior on that development commit and pinned profile; MariaDB DDL unit evidence remains byte-identical. The parent M job was not a pass. | One fresh full L job at the assembled exact head; no claim that adapted entry, relocated UI, base reader/asset layout or new branch is already qualified. |
| [M run 47693075570](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47693075570) at `6237805321e94f69161afb576e00efdaa6fcd924`, WordPress 6.0 / PHP 7.4.30 FPM / MySQL 8.4.8 private TCP/TLS, 40 exchanges / five commit receipts and cleanup | Qualified genuine save, conflict and schema-spelling correction at that head and profile only. | One fresh full M job at the assembled exact head, including seed completion, real login/nonce/capability, authorized persistence, stale result with unchanged bytes, contention/no-op, unrelated policies, uncertainty and cleanup. |
| [Development review CI 47695094805](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47695094805) and released 0.1.78 full CI, lifecycle, packaged-updater and deployment history | Supporting regression and baseline evidence; no new candidate status. | Validate selected include closure, candidate scope and version, focused PHP/Node and ordinary exact-head CI before any separately authorized L/M batch. Verify both jobs and sanitized receipts, not only parent status. |
| Installed-profile compatibility, activation/deactivation/uninstall lifecycle, package/updater proof and whole-plugin release reviews | No current candidate sign-off by these prior checks or by the fresh-empty FPM fixtures. | After candidate proof, run the canonical full pre-release workflow for that candidate and account for required lifecycle/upgrade/package/updater evidence and actual intended-host admission under separate authority. No lab test implies live eligibility. |

Stop if the closure needs unrelated production code or a new trust, security,
compatibility or product decision, if the proposed ref/version is taken, if
ordinary exact-head CI or the required FPM suite cannot pass under granted
attempt limits, or if fixture ownership/cleanup cannot be proven. Do not
remove guards or broaden profiles to finish. This plan was checked against the
two Git trees and the existing run records only. No candidate branch, changed
runtime, new CI-lab execution, package, tag, or installed-site action exists
as a result of this audit.
