# Settings Schema

## Alynt Drime Backups Dashboard Settings

The plugin stores two administrator-configurable local policy/settings options and three internal local options. V2.1 action capability is not granted by an option alone; it requires an enrolled site row with a stored encrypted action signing key plus client-reported opt-in capability.

| Option Key | Type | Default | Sanitization | Tab | Description |
|------------|------|---------|--------------|-----|-------------|
| `alynt_drime_backups_dashboard_schema_version` | string | none | Internal constant value | Internal | Internal database schema marker written during activation/migration. Stored with autoload disabled. |
| `alynt_drime_backups_dashboard_source_policies` | array | empty | Site/source integer keys, allowlisted policy values | Site Detail | Dashboard-local source monitoring policy overrides, currently used to mark WPvivid as external/optional for a site without contacting the client site or changing backup behavior. Stored with autoload disabled. |
| `alynt_drime_backups_dashboard_diagnostics_settings` | array | disabled, minimum `warning`, 14 days, 200 events | Boolean, severity allowlist, bounded integers | Diagnostics | Admin-controlled structured diagnostics logging settings. Stored with autoload disabled. |
| `alynt_drime_backups_dashboard_diagnostics_events` | array | empty | Structured event normalizer and context redaction before persistence | Diagnostics | Bounded local diagnostics event ring buffer. Stored with autoload disabled. |
| `alynt_drime_backups_dashboard_audit_events` | array | empty | Operator-action normalizer and context redaction before persistence | Diagnostics | Always-on bounded local operator action history for dashboard-local actions. Stored with autoload disabled. |

### Conditional policy edits (development)

The Site Detail form saves against the policy revision it displayed. If
another edit changes the policy first, the stale submission is refused. Reload
the Site Detail page and review the current policy before submitting a fresh
edit. If a save could not be confirmed, it may already have taken effect:
reload and check the current value before doing anything else. The dashboard
does not automatically repeat an uncertain save.

The development form is read-only when it cannot verify the policy. Editing
requires an admitted single-site WordPress database connection, stock query
routing and option cache, and the expected InnoDB option identity. Database or
cache drop-ins and incompatible option filters can prevent editing; there is no
unconditional fallback. This does not change the existing classification read
path. See the [disposable FPM evidence and limits](SOURCE_POLICY_APPLICATION_FPM_ACCEPTANCE.md);
the two tested profiles do not establish installed-site eligibility.

## Diagnostics Privacy

Structured diagnostics logging is disabled by default. When enabled, events are stored locally and redacted before persistence/export. Pairing tokens, polling secrets, authorization headers, cookies, nonces, raw payloads, raw response bodies, filesystem paths, SQL, salts, and Drime credentials must not be stored.

Operator action history is stored separately from optional diagnostics logging. It is always-on, bounded to dashboard-local actions, and redacts context before persistence/export. It must not store pairing tokens, polling secrets, raw response bodies, filesystem paths, Drime identifiers beyond approved redacted payload fields, or Drime credentials.

## Related Non-Option Storage

Schema completion is recorded only after install/upgrade table-presence and
read-only core comparison checks. Failed attempts return a safe error and remain
retryable; a forced reinstall first invalidates a current marker. Failed storage
setup pauses normal dashboard initialization and activation scheduling. Healthy
current-version startup retains its fast path; it is not a schema-health audit.
Separately approved core-backed owned schema failure/retry qualification passed
on WordPress7.1.3/PHP8.5.12/MariaDB10.6.23; full installed lifecycle acceptance
remains distinct. See [proof and limits](SCHEMA_UPGRADE_CORE_OWNED_PROOF.md).

- Custom tables store dashboard-owned site enrollment records, encrypted polling credentials, encrypted V2.1 action signing keys, normalized read-only status snapshots, and bounded V2.1+ remote-action request/history records.
- Transient locks coordinate bounded polling batches, per-site poll attempts, and bounded enrollment failure rate limits.
- Uninstall cleanup removes transient locks, enrollment failure-rate-limit transients, and scheduled hooks without contacting client sites. Dashboard-owned tables and options are preserved by default because they contain the dashboard-side enrollment, polling, and action-history state. A permanent purge requires the explicit `ALYNT_DRIME_BACKUPS_DASHBOARD_PURGE_DATA_ON_UNINSTALL` constant in `wp-config.php`; copied rollback directories always exit before cleanup.
- Scheduled retention cleanup removes old local snapshot rows and completed remote-action history records without contacting client sites or changing client-side backups.

---

**How to maintain this file:**

- Add a row for every option registered with `register_setting()` or stored via `update_option()`.
- Include the owning admin tab or mark internal storage as `Internal`.
- Update when settings are added, changed, or removed.
- Keep internal-only options clearly marked as internal.
