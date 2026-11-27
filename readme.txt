=== Bentostudio Mail ===
Contributors: gunther9966
Tags: smtp, email, mail-log, email-log, gdpr
Requires at least: 6.2
Tested up to: 7.1
Stable tag: 2.0.7
Requires PHP: 8.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Never lose WordPress emails again! Track, optimize, and secure SMTP delivery. GDPR compliance (EU/UK) and 100% open source.

== Description ==

**Secure Mail Delivery**

Sending via SMTP resolves delivery issues with WordPress emails. 

Messages are securely authenticated, reliably delivered, and do not end up in spam folders. The built-in email log allows you to track emails in compliance with the GDPR.

The plugin offers SMTP sending and email logging without relying on third-party providers. You retain full control over your data and can use both core features independently of one another.

All features are completely free—no Pro version or subscription required.

**SMTP Settings**

* Simple SMTP configuration in the WordPress backend.
* Two-step diagnostics (socket test & PHPMailer handshake) with debug log.
* Sending of test emails and detection of other active SMTP plugins.

**Mail Log & Analytics**

* Logs all outgoing emails (similar to Flamingo).
* Tracks failed delivery attempts for **quick troubleshooting**.
* Identifies the sending source in the statistics (e.g. **Contact Form 7**, WordPress system notifications and others).

**Data Privacy First**

* Privacy by design: All log data is stored **exclusively in your local database**—no external services, no cloud connections.
* Fully customizable retention policy based on log count and storage duration.
* Built-in data minimization features complying with major global privacy standards, including GDPR (EU/UK), CCPA/CPRA (California), LGPD (Brazil), PIPA (South Korea), PDPA (Singapore), and DPDPA (India).
* Automatic deletion of outdated logs (**Data Retention Policy**).
* New: Privacy Mode (disables storing email body content).

**Access Control**

* Access to the log or SMTP settings can be easily assigned to existing WordPress user roles. This allows even editors to view statistics or other settings.

**Multisite Compatible**

* Configure settings individually for each single site.
* Shared log table prevents database clutter and eliminates excessive separate queries.
* **Optimized performance for large multisite networks**.

**Additional Technical Features**

* Clean uninstall: Completely removes all database tables and settings.
* Deleted data is permanently purged and cannot be recovered.

**Support the Development**

Bentostudio Mail is 100% free, without any hidden costs or Pro versions. If you enjoy using it, there are a few ways you can support the ongoing development:

* **Rate the plugin:** Please leave a ★★★★★ review on WordPress.org.
* **Share your ideas:** Have suggestions for new features? Let us know in the support forum.

== Installation ==

1. Upload the plugin folder to your WordPress installation.
2. Activate the plugin under Plugins > Installed Plugins.

**SMTP Settings**

Configure your email sending options under Bentostudio Mail > SMTP Settings:
The current connection status is displayed on the right sidebar.
Save, test, and activate new settings effortlessly.
SMTP sending operates independently and can be disabled at any time.
When active, SMTP overrides default mail settings and can be verified using test emails.

**Mail Log**

View all outgoing WordPress emails under Bentostudio Mail > Statistics.

== Frequently Asked Questions ==

= Is sending via SMTP secure and reliable? =

Yes. Compared to the standard PHP `mail()` function, which many WordPress installations use without further configuration, sending via SMTP is generally much more reliable.

= What is SMTP and how do I use it? =

SMTP is a protocol for sending emails and is currently the standard for reliably sending messages on the web.

With SMTP, you simply use your own email address—for example, the one you already have with your hosting or email provider—as the sender address for all emails sent from WordPress. The actual sending takes place via your provider’s mailbox; the plugin merely handles the setup in WordPress and verifies the connection.

= Does the plugin support compliance with data protection laws such as the GDPR or CCPA? =

All email logs are stored exclusively in the local database on your own server. The freely configurable retention period and limits support the principle of data minimization.
Additional options for storage:

- Only failed deliveries are saved
- Email content (body text) is not stored

= Can I grant editors or shop managers access to SMTP or statistics? =

Yes, permissions can be managed flexibly under Plugin Settings > Role Assignment for each role and view.

= What happens to my data when I uninstall the plugin? =

During uninstallation, all log tables and plugin settings are completely deleted.

== Screenshots ==

1. Overview dashboard with live SMTP status, delivery statistics, and a recent mails table.
2. Statistics page showing sent mails, success rate, and errors, plus the full mail log view.
3. Detail view of an individual message.
4. SMTP settings page with connection test and debug view.
5. Plugin setup — statistics settings (enable/disable, delete logs, retention count and period, Privacy Mode).
6. Plugin setup — role assignment for statistics and SMTP access.

== Changelog ==

= 2.0.7 =
* New: The mail log now stores the title and ID of the page from which a mail was triggered (e.g. Contact Form 7 submissions) and shows it in the mail detail view.

= 2.0.6 =
* Fix compatibility with old PHP versions (before PHP 8.0).

= 2.0.5 =
* New: Privacy Mode — storing message body content can be disabled optionally, enabling privacy-first configurations for sensitive data.
* New: Filter function in the statistics view (filter by subject, status, recipient, sender, source label).
* New: Delete individual messages from the mail log.

= 2.0.4 =
* Performance: Changed age-based log retention to run efficiently via a daily WP-Cron job instead of on every page load. The cleanup is also triggered instantly when the settings limit changes.
* Fix: Improved Multisite compatibility for the mail log database table and limit enforcement.

= 2.0.3 =
* Fix: Age-based log retention (Max. storage duration) now correctly deletes entries older than the configured number of days.
* New: The SMTP Settings page now displays the currently active WordPress mail sending method (SMTP, PHP mail, Sendmail, etc.) with full configuration details, detected live via `phpmailer_init`.
* Change: "Max. storage duration" now defaults to 14 days when left empty — same behaviour as "Max. number of entries" (default: 10,000). Saving 0 or an empty field applies the 14-day default.

= 2.0.2 =
* Improved formatting in the mail preview.

= 2.0.1 =
* Consolidated update — see previous releases.

= 1.0.18 =
* Initial public release.
* Modular architecture with four built-in modules: Overview, Statistics, SMTP Settings, Plugin Setup.
* Role-based capability system with per-module granularity.
* SMTP connection tester with raw socket probe and full PHPMailer debug transcript.
* Detection of active third-party SMTP plugins.
* Mail log with configurable entry-count and age-based retention limits.
* AJAX detail modal with sandboxed email body preview.
* Clean uninstall script.

== Upgrade Notice ==

= 2.0.7 =
New: The mail log records the originating page. The log table is upgraded automatically.

= 2.0.6 =
Fix: Compatibility with older PHP versions.

= 2.0.5 =
New features: Privacy Mode, statistics filter, and single-message deletion. Update recommended.

= 2.0.4 =
Performance and Multisite improvements: log retention is now efficiently processed via WP-Cron.

= 2.0.3 =
Bug fix: age-based log retention now works correctly. Upgrade recommended if you use the "Max. storage duration" setting.

= 2.0.2 =
Minor improvement: refined formatting in the mail preview.

= 2.0.1 =
Consolidated update — no known breaking changes.