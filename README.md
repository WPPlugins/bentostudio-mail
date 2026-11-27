# Bentostudio Mail

**Version:** 2.0.7
**Requires WordPress:** 6.2
**Tested up to:** 7.1
**Requires PHP:** 8.0
**License:** [GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html)
**Author:** [Bento Studio](https://www.bentostudio.de/)

---

A modular WordPress mail management plugin with SMTP configuration, connection diagnostics, mail logging, and delivery statistics — all built on native WordPress APIs, with no external dependencies.

---

## Features

- **SMTP Configuration** — Set host, port, encryption (TLS / SSL / none), authentication credentials, and a custom From address and name.
- **SMTP Connection Test** — Runs a two-step diagnostic: a raw socket probe followed by a full PHPMailer SMTP handshake. The complete debug transcript is captured and displayed inline.
- **Live Test Email** — Sends a real test message via `wp_mail()` to any address you choose, exercising the exact live SMTP configuration.
- **Mail Log** — Every outgoing email is recorded in a dedicated database table with recipient, subject, body, headers, sending method, status, error message, and source label.
- **Delivery Statistics** — Dashboard cards show total sent, successful, and failed counts plus a calculated success rate.
- **Recent Activity Preview** — The overview page surfaces the five most recent log entries at a glance.
- **Detail Modal** — Click any log row to inspect full headers and a sandboxed body preview without leaving the page.
- **Role-Based Access Control** — Each admin page is protected by its own custom capability. Administrators always have full access; other roles are assigned per capability in the Plugin Setup screen.
- **Log Retention Limits** — Configure a maximum number of entries (default: 10,000) and/or a maximum age in days (default: 14). Limits are enforced automatically on every write.
- **Modular Architecture** — Each feature area is a self-contained module that registers itself via a `config.php` file. New modules can be added without touching core files.
- **Clean Uninstall** — Activating "Delete" in the plugin list drops the database table and removes every `wp_options` entry the plugin ever wrote.

---

## Admin Pages

The plugin adds a top-level **Bentostudio Mail** menu entry (position 80) with four sub-pages:

| Page | Slug | Capability required |
|---|---|---|
| **Overview** | `bentostudio-mail` | `bentostudiomail_access_dashboard` |
| **Statistics** | `bentostudio-mail-statistik` | `bentostudiomail_access_statistik` |
| **SMTP Settings** | `bentostudio-mail-smtp` | `bentostudiomail_access_smtp` |
| **Plugin Setup** | `bentostudio-mail-settings` | `bentostudiomail_access_settings` |

The **Plugin Setup** page has two internal tabs: *Role Assignment* and *Statistics Settings*.

---

## Installation

1. Upload the `bentostudio-mail` folder to `/wp-content/plugins/`.
2. Activate the plugin through **Plugins → Installed Plugins**.
3. Navigate to **Bentostudio Mail → SMTP Settings** and enter your SMTP credentials.
4. Click **Test Connection** to verify the server is reachable, then **Send Test Email** to confirm end-to-end delivery.

---

## Requirements

| Component | Minimum version |
|---|---|
| WordPress | 6.2 |
| PHP | 8.0 |
| MySQL / MariaDB | Any version that supports `dbDelta` and `DATETIME` columns |

---

## Database

On activation the plugin creates one custom table:

```
{prefix}bentostudiomail_mail_log
```

| Column | Type | Description |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Auto-incremented primary key |
| `sent_at` | `DATETIME` | Timestamp when the mail was dispatched |
| `recipient` | `TEXT` | Comma-separated recipient addresses |
| `subject` | `VARCHAR(255)` | Email subject line |
| `body` | `LONGTEXT` | Raw email body (HTML or plain text) |
| `headers` | `TEXT` | Normalised header block |
| `sending_method` | `VARCHAR(100)` | Human-readable routing label (e.g. SMTP, PHP mail) |
| `status` | `VARCHAR(20)` | `success` or `failed` |
| `error_message` | `TEXT` | Error description (empty on success) |
| `source_label` | `VARCHAR(100)` | Detected originating plugin or theme |

Indexes: `idx_sent_at`, `idx_status`.

The schema version is stored in `wp_options` under `bentostudiomail_mail_log_db_version`. The table is upgraded automatically via `dbDelta` when the version constant changes.

---

## WordPress Options

All options are prefixed with `bentostudiomail_`.

### SMTP

| Option | Default | Description |
|---|---|---|
| `bentostudiomail_smtp_enabled` | `0` | Master switch — `1` enables SMTP routing |
| `bentostudiomail_smtp_host` | _(empty)_ | SMTP server hostname |
| `bentostudiomail_smtp_port` | `587` | SMTP port |
| `bentostudiomail_smtp_secure` | `tls` | Encryption: `tls`, `ssl`, or `none` |
| `bentostudiomail_smtp_auth` | `1` | Whether SMTP authentication is required |
| `bentostudiomail_smtp_username` | _(empty)_ | SMTP username |
| `bentostudiomail_smtp_password` | _(empty)_ | SMTP password (stored in plain text in `wp_options`) |
| `bentostudiomail_smtp_from_email` | _(empty)_ | Override the From address for all outgoing mail |
| `bentostudiomail_smtp_from_name` | _(empty)_ | Override the From name (falls back to the site name) |

### Role Access

| Option | Default | Description |
|---|---|---|
| `bentostudiomail_allowed_roles_dashboard` | `[]` | Roles granted `bentostudiomail_access_dashboard` |
| `bentostudiomail_allowed_roles_statistik` | `[]` | Roles granted `bentostudiomail_access_statistik` |
| `bentostudiomail_allowed_roles_smtp` | `['administrator']` | Roles granted `bentostudiomail_access_smtp` |
| `bentostudiomail_allowed_roles_settings` | `[]` | Roles granted `bentostudiomail_access_settings` |

### Statistics

| Option | Default | Description |
|---|---|---|
| `bentostudiomail_statistik_enabled` | `1` | Whether mail logging is active |
| `bentostudiomail_statistik_log_types` | `['success','failed']` | Which delivery outcomes to record |
| `bentostudiomail_statistik_max_days` | `0` | Delete entries older than N days (0 → 14) |
| `bentostudiomail_statistik_max_entries` | `0` | Hard cap on total rows (0 → 10,000) |

---

## Custom Capabilities

Capabilities are injected at runtime via the `user_has_cap` filter — no database writes are made.

| Capability | Controls access to |
|---|---|
| `bentostudiomail_access_dashboard` | Overview page |
| `bentostudiomail_access_statistik` | Statistics page |
| `bentostudiomail_access_smtp` | SMTP Settings page |
| `bentostudiomail_access_settings` | Plugin Setup page |

Administrators (`manage_options`) always receive all four capabilities regardless of the saved role lists.

---

## Developer Notes

### Adding a New Module

1. Create a directory under `modules/`, e.g. `modules/my-feature/`.
2. Add a `config.php` file that calls `BentostudioMail_Module_Loader::register_module()`:

```php
BentostudioMail_Module_Loader::register_module(
    'my-feature',
    [
        'title'    => __( 'My Feature', 'bentostudio-mail' ),
        'priority' => 50,           // Controls display order
        'view'     => __DIR__ . '/view.php',
        'dir'      => __DIR__,
    ]
);
```

3. Optionally add a `functions.php` for hooks and a `view.php` for the HTML output.
4. The module loader discovers and loads all `config.php` files automatically — no registration in core files required.

### POST Handler Pattern

All form submissions use `admin-post.php` actions secured with `check_admin_referer()` and `current_user_can()`, followed by `wp_safe_redirect()` to prevent double-submissions.

### AJAX Detail Endpoint

The mail log detail modal fetches data via `wp_ajax_bentostudiomail_get_mail_detail`. Requests are verified with the nonce `bentostudiomail_mail_detail` (created per-page via `wp_localize_script`). The email body is rendered in a sandboxed `<iframe>` to prevent script execution.

---

## Changelog

### 2.0.7
- **New:** The mail log now stores the title and ID of the page from which a mail was triggered (e.g. Contact Form 7 submissions) and shows it in the mail detail view. The log table is upgraded automatically (schema version 4).

### 2.0.4
- **Performance:** Changed age-based log retention to run efficiently via a daily WP-Cron job instead of on every page load. The cleanup is also triggered instantly when the settings limit changes.
- **Fix:** Improved Multisite compatibility for the mail log database table and limit enforcement.

### 2.0.3
- **Fix:** Age-based log retention ("Max. storage duration") now correctly removes entries older than the configured number of days. `enforce_limits()` was previously never invoked, causing old entries to persist indefinitely regardless of the setting. The method is now run daily via WP-Cron and immediately when the settings limit changes.
- **New:** The SMTP Settings page now shows the currently active WordPress mail sending method (SMTP, PHP mail, Sendmail, etc.) with its full configuration details, detected live by inspecting the `phpmailer_init` hook.
- **Change:** "Max. storage duration" now defaults to **14 days** when left empty — identical to how "Max. number of entries" falls back to 10,000. Saving `0` or an empty value applies the 14-day default; the field shows `placeholder="14"` accordingly.

### 2.0.2
- Initial public release.
- Modular architecture with four built-in modules: Overview, Statistics, SMTP Settings, Plugin Setup.
- Role-based capability system with per-module granularity.
- SMTP connection tester with raw socket probe and full PHPMailer debug transcript.
- Mail log with configurable entry-count and age-based retention limits.
- AJAX detail modal with sandboxed body preview.
- Clean uninstall script.
