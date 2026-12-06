=== Kuba's 2FA – TOTP, Email OTP, Static OTP ===
Contributors: mrmaksymkuba
Tags: two-factor authentication, 2fa, totp, login security, email code
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Two-factor authentication for WordPress with three methods: authenticator app, email code, static password. No accounts, no external services.

== Description ==

Kuba's 2FA adds a second login step. Each user can turn on one or several methods, and any enabled method works at sign-in; backup codes always work as a fallback.

= Methods =

* **Authenticator app (TOTP)** — 6-digit code from Google Authenticator, Aegis, 1Password, Bitwarden or any TOTP app. Changes every 30 seconds.
* **Email code** — 6-digit code sent to the user's email, 10-minute lifetime, one resend per minute, five attempts.
* **Static password** — a second password the user sets once. The weakest option: it can be phished and never expires, but it needs no app and no email delivery.
* **Backup codes** — ten single-use codes, shown once.

= Security =

* The TOTP secret is encrypted at rest with AES-256-GCM (key derived from your site salts).
* The static password is stored as a bcrypt hash; backup codes as HMAC hashes.
* A used TOTP code cannot be replayed; email codes are one-time and rate-limited.
* Five verification attempts per login, then the pending login is destroyed.
* No outbound requests: the QR code is drawn in the browser by a bundled encoder, there is no QR image API, no third-party service and no telemetry.

= Admin =

Kuba's 2FA → Users is a searchable list of every account with its current 2FA state, method and backup-code count. Click a user to open their screen: enable or reset any method, regenerate codes, or wipe everything when a phone is lost.

Settings → who should enable 2FA (nobody, administrators, everyone). That only controls a reminder; nobody is locked out for not having set 2FA up.

= Support =

The plugin is free with no pro version and no locked features. If it saved you time, Kuba's 2FA → Support shows two buttons: Card (Whop checkout) and Crypto (Paymento payment link). Both are plain links to the provider; no card data or wallet keys ever touch the site.

It then appears in exactly two quiet places: a single dismissible bar on this plugin's own screens, and a "Support" link in the plugin row. One click on × hides the bar for 90 days. No popups, no countdowns, no dashboard widgets, and nothing anywhere else in wp-admin.

On other admin screens, administrators see one short notice with a Donate button — at most once per day, with a "Not today" link that silences it until tomorrow.

The bar links to a Support page (Kuba's 2FA → Support) with two options: Whop for card payments and Paymento for crypto. Both are plain links to the provider's checkout, so no card data ever touches the site.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate it in the Plugins screen.
3. Open Profile → Two-factor authentication and turn on at least one method.

= For developers =

The second-factor check is reusable in your own theme, plugin, custom login form or REST endpoint:

* `kuba2fa_is_enabled( $user_id )` — does the user have a ready method.
* `kuba2fa_methods( $user_id )` — labels of the enabled methods.
* `kuba2fa_check_code( $user_id, $code )` — verifies TOTP, email code, static password or a backup code, with replay protection.
* `kuba2fa_send_email_code( $user )` — sends a fresh email code.
* `kuba2fa_trust_device( $user )` / `kuba2fa_forget_device()` — manage the 90-day browser trust.

Hooks: `kuba2fa_verified`, `kuba2fa_user_enabled`, `kuba2fa_user_disabled`, `kuba2fa_device_trusted`. Filters: `kuba2fa_providers` (add your own second factor), `kuba2fa_trust_days`.

Full snippets live in 2FA with WP → For Developers and in README.md.

== Frequently Asked Questions ==

= What if I lose my phone? =

Use a backup code. If those are gone too, an administrator can reset the account in Kuba's 2FA → Users.

= Is it translatable? =

Yes. Every string goes through the standard translation functions. The plugin ships complete .pot plus bundled translations for Ukrainian, Russian, Spanish, Portuguese (Brazil), Hindi, Simplified Chinese, Japanese, Arabic and Hebrew. The eight non-Ukrainian bundles are machine-translated and marked as such in the file headers — corrections are welcome. On WordPress.org every other language arrives automatically through translate.wordpress.org.

= Does it support XML-RPC and the REST API? =

Application passwords keep working: the REST API and XML-RPC integrations that use them are not affected. Password authentication over XML-RPC is refused for any account with 2FA enabled, because XML-RPC has nowhere to ask for the code. Programmatic `wp_signon()` calls made by other plugins are out of scope — they are already inside your trusted code. If your site does not need XML-RPC, disable it entirely — it is the widest password surface WordPress has.

= Is the secret stored in plain text? =

No. The TOTP secret is encrypted before it is written to user meta.

= Why offer a static password at all? =

Some sites have no reliable email and users without phones. It is opt-in per user, and the UI states plainly that it is the weakest method.

== Changelog ==

= 0.1.1 =
* Security: password authentication over XML-RPC is now refused for accounts with 2FA enabled. Application passwords and the normal login form are unchanged.

= 0.1.0 =
* First release: TOTP, email codes and static password as interchangeable methods, backup codes, encrypted secrets, searchable admin screen.
