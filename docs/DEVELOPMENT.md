# Kuba's 2FA – TOTP, Email OTP, Static OTP

> Free two-factor authentication for WordPress: authenticator app, email code or a static password. No external services, no telemetry, no pro tier.

[![WordPress](https://img.shields.io/badge/WordPress-6.5%2B-21759b?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)
[![Last commit](https://img.shields.io/github/last-commit/mrmaksymkuba/kuba-2fa)](https://github.com/mrmaksymkuba/kuba-2fa/commits/main)

A second login step that actually fits the site: three interchangeable methods, backup codes, encrypted secrets, and a small public API so a theme or another plugin can reuse the check.

## Features

- **Three methods, any combination per user** — authenticator app (TOTP), email code, static password. Any enabled method works at sign-in.
- **Backup codes** — ten single-use codes, shown once, stored as HMAC hashes.
- **Encrypted at rest** — the TOTP secret is sealed with AES-256-GCM using a key derived from the site salts.
- **Replay protection** — a TOTP code that was already used is rejected.
- **Separate verification step** — the second factor gets its own screen after the password, with a five-minute pending login and five attempts.
- **Trusted device** — after a successful check the browser is remembered for 90 days, and one click forgets it. Changing the password invalidates every trusted device.
- **Admin screen** — searchable user list with each account's state, per-user method management, and a one-click reset for a lost phone.
- **No external calls** — the QR code is drawn in the browser by a bundled encoder; nothing leaves the server.
- **Translations** — English source, Ukrainian by hand, plus bundled Russian, Spanish, Portuguese (Brazil), Hindi, Simplified Chinese, Japanese, Arabic and Hebrew.

## Methods

| Method | What the user enters | Notes |
| --- | --- | --- |
| Authenticator app (TOTP) | 6-digit code, changes every 30 s | Strongest; scan a QR or type the Base32 key |
| Email code | 6 digits from an email | 10-minute lifetime, one resend per minute, five attempts |
| Static password | A second password set once | Weakest: can be phished and never expires, but needs no app and no email |
| Backup codes | One of ten codes | Always available as a fallback, single use |

## Installation

**From the WordPress admin**

1. Plugins → Add New → Upload Plugin, choose the ZIP.
2. Activate.
3. Profile → Two-factor authentication → pick a method.

**Manual**

```bash
git clone https://github.com/mrmaksymkuba/kuba-2fa.git wp-content/plugins/kuba-2fa
```

Then activate the plugin and open **Kuba's 2FA → Users** to see every account at a glance.

## For developers

The check is reusable — a custom login form, a membership area, a REST endpoint or a WooCommerce gate.

```php
if ( kuba2fa_is_enabled( $user_id ) ) {
	// At least one method is ready.
}

$labels = kuba2fa_methods( $user_id );

// After your own password check:
if ( ! kuba2fa_check_code( $user_id, $code ) ) {
	return new WP_Error( 'two_factor', 'Enter a valid code.' );
}
```

| Function | Purpose |
| --- | --- |
| `kuba2fa_is_enabled( $user_id )` | Does the user have a ready second factor |
| `kuba2fa_methods( $user_id )` | Labels of the enabled methods |
| `kuba2fa_check_code( $user_id, $code )` | Verify TOTP, email code, static password or a backup code |
| `kuba2fa_send_email_code( $user )` | Send a fresh email code |
| `kuba2fa_trust_device( $user )` / `kuba2fa_forget_device()` | Manage the 90-day browser trust |

**Hooks**

- `kuba2fa_verified( $user_id, $method )`
- `kuba2fa_user_enabled( $user_id, $method )`
- `kuba2fa_user_disabled( $user_id, $method )`
- `kuba2fa_device_trusted( $user_id, $expires )`

**Filters**

- `kuba2fa_providers` — register your own second factor by extending `Kuba2FA\Providers\Provider`.
- `kuba2fa_trust_days` — change the trusted-device window.

The admin page **Kuba's 2FA → For Developers** contains copy-ready snippets, a provider skeleton, and a prompt you can hand to an AI coding assistant. More detail in [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md).

## Security model

- The second factor is checked after the password, never instead of it. XML-RPC, REST and WP-CLI keep working through application passwords.
- The TOTP secret is encrypted with AES-256-GCM; a database dump alone does not produce working codes.
- Static passwords use `wp_hash_password()`, backup codes use HMAC-SHA256 with the site salt.
- The pending login lives in a transient plus an HttpOnly cookie: five minutes, five attempts, no secret in the URL.
- Trusted-device cookies are signed with `wp_salt( 'auth' )` and the current password hash.

## Requirements

- WordPress 6.5+
- PHP 7.4+
- No extensions beyond what WordPress already requires (`openssl` for secret encryption; without it the plugin falls back to a weaker storage format)

## Status

Submitted to the WordPress.org plugin directory, awaiting review. The SVN version will be published at `wordpress.org/plugins/kuba-2fa/` once approved.

## Support

The plugin is free — no pro version, no locked features. If it saved you time:

- Card — [Whop checkout](https://whop.com/checkout/plan_N4x038yVlNJHg)
- Crypto — [Paymento](https://app.paymento.io/payment-link/56d52dd8b871423ca7d33ea99f957b64)

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
