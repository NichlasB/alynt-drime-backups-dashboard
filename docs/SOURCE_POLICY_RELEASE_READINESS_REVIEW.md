# Conditional Save — Repository-Only Release-Readiness Review

## Verdict

The conditional-save application path is qualified on the two pinned
disposable FPM profiles. The development source is **not a release candidate**
and is not cleared for packaging, publication, or installation. Establish a
focused successor to the released Dashboard 0.1.78 line and reconcile what
that candidate would contain before running the whole-plugin release reviews.

The reviewed feature belongs to Dashboard `master`, with development metadata
`0.1.77` and review input `f4eac11fe7e75dd3bece58bad5d43972c7cfbbad`. The
explicit feature baseline is `432d9ba06b0fb0f0c91f447b3c8771638a427c67`, the
parent of the application integration. The diff covers the Site Detail form
and action, authoritative revision, existing option writer, type-spelling
compatibility correction, directly affected tests and disposable FPM harness.
The installed release line is separate: tag `v0.1.78` at
`7c22762661148fe40026a60359780f6109b4eb51`, not an ancestor of development
`master`. At review input, 955 repository paths differed across those trees,
including 116 under the runtime entry, includes, uninstall and asset-source
paths. Neither the old version label nor a version bump makes that whole
development tree a scoped conditional-save release.

## Focused review and corrections

This is the toolkit's feature-scoped path, using Feature Light Review, the
WordPress-native form/design guidance, focused security review and the
applicable DS3 criteria. The following results do not replace the numbered
whole-plugin runs. The toolkit checklist has existing unpublished changes
in the Dashboard section; those and the separate 0.1.78 rows were not edited.

| Focus | Verified source or evidence | Disposition |
|---|---|---|
| Structure and WP practice (01–04, 11) | The normal admin entry uses the fixed result-only owner; transport/session are separate from planning and the option-reader path. The structure guard accepts the 300-line session trait. No new public endpoint, global dependency, or reason to split code merely for size. | Keep the current boundaries. |
| Storage and resources (05–06) | One existing non-autoloaded option; prepared values, validated options-table identifier, unique name index, InnoDB, autocommit, one native statement for a change, and exact-byte/autoload predicates. An absence/creation race is resolved by the unique key. Reads and payload/connection/lock waits are bounded by the implemented guards. Schema marker remains 8; the MySQL fix changes type spelling, not data shape. | No migration, schema version bump, retry loop, or compatibility expansion. No installed latency, hook cost or database profile claim. |
| Errors, edges and test integrity (03, 07, 07A) | Capability, action nonce, canonical ID, source, mode and revision are verified before the owner can write. The form suppresses editing when a verified view is unavailable. Denial, stale conflict, unchanged result and uncertainty remain distinct; no unconditional whole-map write or hidden replay. The retained physical checks include coordinated creation/edit races, lock failure and post-acknowledgement uncertainty. | Keep both the isolated guard/codec fixtures and genuine FPM coverage. Earlier adapter API tests and in-memory plans do not prove the actual application owner, hooks, SQL or FPM. |
| Lifecycle boundaries (08) | No new table, option, cron hook or deletion path. Existing uninstall preserves this option by default and removes it only in the explicit purge path. | Source check only; no new lifecycle execution. |
| Form, accessibility and i18n (09–10) | Native submit with an action-specific visible label; request metadata are hidden fields rather than unlabeled controls. Existing focus/busy behavior and escaped status/alert notices stay in place. The read-only notice was translatable in PHP but missing from the POT. | Added just the extracted notice to the POT. No browser/assistive technology or translation-load claim. |
| Operator guidance (12) | Settings docs did not explain unavailable editing, stale reloading or checking an uncertain outcome. | Added guidance with disposable-profile and installed-profile limits. No release notes or version metadata advanced. |
| Focused security and delivery source | The form is administrator-local, the revision is not authorization, serialized data is bounded and object-disabled, and raw SQL/errors/credentials are not reflected. The pinned M source binds CA trust and observes TLS; a positive TCP/TLS test is not general trust or bad-certificate qualification. Development's build workflow missed the tag-validation guard already shipped in 0.1.78. | Restored the exact known workflow: validated tag/ref, metadata checks, credential-free checkout and safe variable passing. Compared it byte-for-byte in Git with the released workflow and syntax-checked all four shell blocks. No packaging workflow ran. |

The intended installation still has to support the owner's admitted config:
single site, supported non-persistent connection, stock query and option/cache
behavior, and the expected options table. Editing may otherwise fail closed
while classification reads continue; documentation does not waive an editing
availability regression. The older
[deployment profile audit](SOURCE_POLICY_DEPLOYMENT_MATCHED_QUALIFICATION_DESIGN.md#prior-approved-audit-observations-are-not-a-runtime-grant)
is historical and static, not evidence that the actual installed request
will be admitted today.

## Exact evidence and drift

- [L job in run 47677537844](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47677537844)
  succeeded at `77f4a532ed48584e713bd03e09eade4eff1633ca`: WordPress 7.1.4 /
  PHP 8.5.12 FPM / MariaDB 10.11.18 Unix socket, 39 exchanges, five commit receipts,
  explicit genuine save and stale conflict, verified cleanup. The parent
  run failed because the separate M job stopped at seeding.
- [M run 47693075570](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47693075570)
  succeeded at `6237805321e94f69161afb576e00efdaa6fcd924`: WordPress 6.0 /
  PHP 7.4.30 FPM / MySQL 8.4.8 private TCP/TLS, 40 exchanges, five commit receipts,
  explicit genuine save and stale conflict, verified cleanup.
- Before review, the only application runtime delta since L was the MySQL
  type spelling change. The MariaDB DDL fixture asserts byte identity. M's
  tested commit differed from the review input only in records.
- The review changes only the release workflow, translation template and
  documentation. Application PHP, JS, dependencies, FPM profile pins, seed,
  workflow and harness are unchanged since the applicable evidence. The
  POT is translation source; no compiled locale catalog changed. L and M
  stay recorded at their original commits; neither is an exact-head rerun
  of these review changes or of a not-yet-assembled release candidate.
- Local: 411 focused PHPUnit tests / 1,700 assertions, 13 Node cases, scope
  and structure checks, translation extraction, Bash syntax and whitespace
  passed. The application candidate evidence and [baseline CI](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47693251728)
  were rechecked without dispatch. Review publication requires its own
  successful ordinary exact-head CI; ordinary CI is not application or
  packaging proof.

## Next gate

Recommend a repository-only candidate lineage and scope audit starting from
the exact released 0.1.78 base. Identify the minimal dependency-complete
conditional-save changes, preserve existing backports and release-tag guards,
and recommend a fresh version and an evidence revalidation list. Do not select
all of development `master` by default. The eventual exact candidate requires
the canonical full pre-release workflow; any affected runtime proof,
installed-profile and lifecycle checks, packaging, publication and deployment
remain separate. No such action was run here.
