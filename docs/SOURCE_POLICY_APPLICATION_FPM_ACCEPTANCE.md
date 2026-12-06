# Conditional Save — Application FPM Acceptance

## Scope and baseline

Explicitly approved development integration and one bounded L/M acceptance batch
with at most one evidence-backed repair/requalification per profile. Baseline
432d9ba06b0fb0f0c91f447b3c8771638a427c67, clean and remote-verified. R3 for this
private persistence/HTTP test only. No LocalWP, installed site, uploader, Drime,
production action, packaging, tag, release or deployment. PPA/definition
harness and historical evidence, allowances and counters are frozen.

WordPress 6.0+/PHP 7.4+ declarations and the existing option, data format,
classifier read path and action/nonce identities stay unchanged. Actual admin
form and boolean PHP setter use one guarded persistence owner with no
unconditional fallback. Stale observation or competing creation conflicts;
uncertain acknowledgement or post-write handling is not reported as success.
The form labels a refused view and removes its submit control rather than
displaying a fabricated authoritative revision.

## Evidence boundary

The conventional manual job binds reviewed exact source and the pinned
WordPress 7.1.4/PHP 8.5.12 FPM/MariaDB 10.11.18 Unix-socket profile and
WordPress 6.0/PHP 7.4.30 FPM/MySQL 8.4.8 private-TCP TLS profile. Both use a
runner-private Nginx 1.30.8 proxy, empty owned database and WordPress files,
synthetic dashboard records, real login and the real dashboard form. Test-only
observers coordinate two forms and verify post-commit core option reads; they
cannot open another application endpoint or replace authorization/persistence.
The row lock probe uses only the owned database and changes no policy bytes.

The new owner uses configured stock WP context and private prepared statements,
does not touch global reporting or ambient handle, and binds CA trust on TLS.
Additional installed routing/cache or hook profiles are not certified by this
fixture. A supported-configuration availability regression is a release blocker.
Neither FPM row qualifies an installed deployment or Windows web request.

## Status

[Exact ordinary CI 46705140489](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/46705140489)
passed at b82d4e980222310e71315caba68b86fa0a5aa055. The single initial
[L/M attempt 46705623324](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/46705623324)
pulled both profiles, then both reported setup refusal; no application receipt.
Both independent cleanup steps succeeded. The single permitted correction
removes an identified fixture fault: an internal-only Docker bridge is not a
reliable published-port path. The same Nginx proxy now accepts genuine HTTP
through its run-owned Unix socket without publishing any port. No extra image,
network permission, budget, or product/acceptance-guard change. The old setup
packet does not independently establish a narrower cause.

[Exact ordinary CI 46706232010](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/46706232010)
passed at ingress correction 282f29b441ee9b852fce9a71f10b691041142527:
PHP 7.4 3,083 tests/25,434 assertions, PHP 8.3 3,083/25,439, 365 Node
tests and 317 PHPCS files on each job; Composer/npm audits clear. Local scoped
handler, guard and stored-map suite: 231 tests/655 assertions; changed PHP
lint, structure, Bash/Node syntax and whitespace passed.

[Final L/M requalification 46706716820](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/46706716820)
failed on both profiles at `genuine login and rendered form`. Control flow
establishes private pre-install HTTP, database-version check and disposable
seed command completed. The retained failure line does not distinguish an
authentication/cookie assertion from a runtime/header/form assertion. No
positive application HTTP receipt or subsequent save/denial/concurrency
case was recorded. Both independent cleanup steps succeeded. Each profile's
initial attempt and one requalification are consumed. No third run or extra
diagnostic work is authorized. This is a working-tree implementation with
ordinary validation, not a qualified product milestone or a release candidate.

## Separately approved L-only login/form checkpoint

[Exact ordinary CI 46716407947](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/46716407947)
passed at `3223ed3d0b0caf3d690a0b149fe13c7a63aa1c7b`. PHP 7.4 ran
3,083 tests/25,434 assertions and PHP 8.3 ran 3,083/25,439; each job ran
365 Node tests with zero failures or skips and cleared dependency audits.
Local checks passed: 15 isolated checkpoint cases, 74 focused PHPUnit
tests/341 assertions, Node/Bash syntax, structure and whitespace. The local
Windows Node suite had 362 passes and three failures in unchanged legacy
tests; the exact Linux CI runs passed those tests.

[One L-only checkpoint 46716789256](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/46716789256)
ran on that same head and refused at `first-admin:dashboard-get`. The explicit
seed marker and all three login redirect/cookie checks passed. The first
authenticated dashboard request did not return a bounded response to the
controller; the label does not distinguish request I/O, deadline, response
header/body limits or another response-read failure. The controller did not
reach dashboard status/runtime checks, form assertions, initial policy-row
readback, or any policy save or concurrency test. The independent job step
reported `Verified cleanup: l`. No M job ran.

This separately approved checkpoint is consumed; it does not extend the
exhausted full-acceptance allowances. Historical PPA/definition results and
counters remain untouched.

## Final L-only first-response classification checkpoint

[Ordinary exact-head CI 47645931429](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47645931429)
passed at `92399933c423db3ee226db5a3690efd5534a80eb`. The 12 local isolated
classification and control-flow tests passed; both CI jobs ran 377 Node tests
without failures or skips.

[Single L-only checkpoint 47646132873](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47646132873)
on that same head returned `headers_arrived: true`, `failure_category: body_limit`.
The existing 65,536-byte cap stopped the first authenticated admin response.
No response content, form assertions, or save attempt was recorded. No retry
or M run occurred. The independent job step reported `Verified cleanup: l`.
The observed cap failure does not establish full response size, successful
rendering, or the cause of the earlier unclassified failure. The checkpoint
allowance is consumed. Keep conditional-save release blocked; any revised
test-only response budget and fresh acceptance attempt require separate approval.

## Approved bounded response cap and one fresh L/M batch

The approved cap is 131,072 bytes only on the three exact seeded Dashboard
detail routes in full test acceptance. Login, other routes, the historical
checkpoint, timeouts, header/request caps and production limits are unchanged.
The stale-conflict assertion checks both stored bytes and commit-event count
remain unchanged after the rejected genuine HTTP edit.

[Exact ordinary CI 47677289274](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47677289274)
passed at `77f4a532ed48584e713bd03e09eade4eff1633ca`. Local syntax, structure,
whitespace and all 13 focused Node tests passed. CI PHP 7.4 ran 3,083
tests/25,434 assertions and PHP 8.3 ran 3,083/25,439; each ran 378 Node
tests with no failures or skips and cleared dependency audits.

[One fresh L/M batch 47677537844](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47677537844)
ran at that same head, attempt 1, with a split outcome:

- **L passed:** WordPress 7.1.4 / PHP 8.5.12 FPM / MariaDB 10.11.18 Unix
  socket. Genuine HTTP save and stale-edit conflict were explicitly recorded.
  The full suite completed 39 HTTP exchanges and five commit receipts,
  including the denial, concurrent creation/edit, unrelated-policy, no-op,
  physical lock and post-acknowledgement uncertainty assertions.
- **M refused:** WordPress 6.0 / PHP 7.4.30 FPM / MySQL 8.4.8 private TCP/TLS
  fixture path, at `seed-completion-marker`. The seed subprocess returned
  successfully, but its final output line did not match the fixed completion
  marker. This does not distinguish an early core exit from unexpected output
  after seeding. No genuine login, form, policy save, or stale conflict was
  reached. The older M attempt only checked the command's exit before login;
  that is not proof the marker would have passed.

Independent cleanup succeeded for both profiles. No retry occurred.
This qualifies L only; it does not establish M, installed deployment
compatibility, or production readiness. Keep release blocked. The next
recommended slice is a bounded, source-backed M fixture-seed audit with no
native rerun. Do not waive the marker or reopen the PPA/definition work.

## M seed correction and genuine application acceptance

The M-only Goal authorized one pinned attempt after a source-backed fix and
one evidence-backed repair-and-rerun if needed. [WordPress 6.0 dbDelta](https://raw.githubusercontent.com/WordPress/WordPress/6.0/wp-admin/includes/upgrade.php)
compares integer metadata text literally, whereas
[MySQL 8.0.19 and later omit most integer display widths](https://dev.mysql.com/doc/relnotes/mysql/8.0/en/news-8-0-19.html).
The Dashboard's strict dry-run convergence check could therefore reject
equivalent declarations during fixture activation. No private output from the
old failure was retained. The correction removes only the three obsolete
display width spellings on recognized widthless MySQL. It preserves signedness,
types, defaults, indexes, tinyint(1), schema marker, and the existing refusal
on genuine pending changes. MariaDB declarations are byte-identical in the
isolated test; the existing L acceptance at its original head is retained, not
claimed as a rerun at the M head. No lab pins, limits, or policy guards changed.

[Exact ordinary CI 47692817032](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47692817032)
passed at `6237805321e94f69161afb576e00efdaa6fcd924`. Local focused checks
passed 11 PHPUnit tests/119 assertions (including a regression that failed
before the correction), PHP syntax and style, structure, and whitespace.
CI PHP 7.4 ran 3,084 tests/25,447 assertions and PHP 8.3 ran 3,084/25,452;
each ran 378 Node tests with no failures or skips and cleared dependency audits.

[M-only FPM acceptance 47693075570](https://github.com/NichlasB/alynt-drime-backups-dashboard/actions/runs/47693075570)
passed on that same head on attempt 1: WordPress 6.0 / PHP 7.4.30 FPM /
MySQL 8.4.8 private TCP/TLS. It passed the required seed marker and recorded
both genuine HTTP save and stale-edit conflict, with unchanged committed bytes
and no second write receipt for the stale edit. The full suite completed 40
HTTP exchanges and five commit receipts, including authorization denials,
no-op, concurrent changes, unrelated-policy preservation, the physical lock,
and honest uncertainty checks. Independent cleanup reported
`Verified cleanup: m`. L was not dispatched; the optional repair-and-rerun
was not used. No existing site, packaging, release, or deployment was involved.

The two pinned disposable profiles now have genuine application evidence.
This does not qualify an installed host or make the change release-ready.
Next: repository-only conditional-save release-readiness review.
