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
loopback-only Nginx 1.30.8 proxy, empty owned database and WordPress files,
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

Ordinary CI and actual L/M results are pending until their exact-head jobs
complete. No production eligibility or additional delivered milestone inferred.
