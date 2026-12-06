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

## Editing the WPvivid monitoring policy

Site Detail shows a save control only when the dashboard can verify the current
policy. A save is conditional on the revision shown with the form. If another
edit has changed the policy, reload the page and review the current value
before trying again. An uncertain result means the change may already have
been saved; check the current value before making another edit. The dashboard
does not retry the write automatically.

If editing is unavailable, the dashboard remains usable for monitoring. Do
not bypass the conflict check by editing the stored option directly. This
policy changes dashboard classification only; it does not change WPvivid,
the uploader, or any backup on the client site. See the [development
acceptance record](https://github.com/NichlasB/alynt-drime-backups-dashboard/blob/346266cf780ff6d981ba8a41fca0cbcd966535fe/docs/SOURCE_POLICY_APPLICATION_FPM_ACCEPTANCE.md)
for the tested profiles and evidence limits.

## Diagnostics Privacy

Structured diagnostics logging is disabled by default. When enabled, events are stored locally and redacted before persistence/export. Pairing tokens, polling secrets, authorization headers, cookies, nonces, raw payloads, raw response bodies, filesystem paths, SQL, salts, and Drime credentials must not be stored.

Operator action history is stored separately from optional diagnostics logging. It is always-on, bounded to dashboard-local actions, and redacts context before persistence/export. It must not store pairing tokens, polling secrets, raw response bodies, filesystem paths, Drime identifiers beyond approved redacted payload fields, or Drime credentials.

## Related Non-Option Storage

The dashboard records schema completion only after verifying that its tables
exist and match the expected schema. Failed setup remains retryable and stops
normal initialization and activation scheduling. On startup, an already-current
schema marker still takes the existing fast path; this is not a schema-health
check.

- Custom tables store dashboard-owned site enrollment records, encrypted polling credentials, encrypted V2.1 action signing keys, normalized read-only status snapshots, and bounded V2.1+ remote-action request/history records.
- Transient locks coordinate bounded polling batches, per-site poll attempts, and bounded enrollment failure rate limits.
- Uninstall cleanup removes transient locks, enrollment failure-rate-limit transients, and scheduled hooks without contacting client sites. Dashboard-owned tables and options are preserved by default because they contain the dashboard-side enrollment, polling, and action-history state. A permanent purge requires the explicit `ALYNT_DRIME_BACKUPS_DASHBOARD_PURGE_DATA_ON_UNINSTALL` constant in `wp-config.php`; copied rollback directories always exit before cleanup.
- Scheduled retention cleanup removes old local snapshot rows and completed remote-action history records without contacting client sites or changing client-side backups. When diagnostics permits error logging, cleanup failures are reported without raw database error details.

---

**How to maintain this file:**

- Add a row for every option registered with `register_setting()` or stored via `update_option()`.
- Include the owning admin tab or mark internal storage as `Internal`.
- Update when settings are added, changed, or removed.
- Keep internal-only options clearly marked as internal.
