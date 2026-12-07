<h1 align="center">SecondSeal</h1>

<p align="center"><em>TOTP · Email OTP · Static OTP</em></p>

<p align="center">
Free two-factor authentication for WordPress.<br>
No external services. No telemetry. No pro tier.
</p>

<p align="center">
  <a href="https://wordpress.org/"><img alt="WordPress 6.5+" src="https://img.shields.io/badge/WordPress-6.5%2B-21759b?logo=wordpress&logoColor=white"></a>
  <a href="https://www.php.net/"><img alt="PHP 7.4+" src="https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white"></a>
  <a href="LICENSE"><img alt="GPL-2.0-or-later" src="https://img.shields.io/badge/license-GPL--2.0--or--later-blue"></a>
  <a href="https://github.com/mrmaksymkuba/secondseal/commits/main"><img alt="Last commit" src="https://img.shields.io/github/last-commit/mrmaksymkuba/secondseal"></a>
</p>

A second login step that actually fits the site: three interchangeable methods, backup codes, encrypted secrets, and a small public API so a theme or another plugin can reuse the check.

> **Status:** submitted to the WordPress.org plugin directory and awaiting review. The SVN version will appear at `wordpress.org/plugins/secondseal/` once approved.

## Why another 2FA plugin?

- **No upsell machinery.** No pro tier, no "upgrade to unlock", no dashboard ads.
- **Three methods, not one.** Authenticator app, email code, or a static password — any combination per user.
- **Nothing leaves the server.** The QR code is drawn locally; there is no QR API, no telemetry, no account.
- **Readable code.** 30 files, no framework, no build step; the TOTP core passes the RFC 6238 vectors.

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
git clone https://github.com/mrmaksymkuba/secondseal.git wp-content/plugins/secondseal
```

Then activate the plugin and open **SecondSeal → Users** to see every account at a glance.

## For developers

The check is reusable — a custom login form, a membership area, a REST endpoint or a WooCommerce gate.

```php
if ( secondseal_is_enabled( $user_id ) ) {
	// At least one method is ready.
}

$labels = secondseal_methods( $user_id );

// After your own password check:
if ( ! secondseal_check_code( $user_id, $code ) ) {
	return new WP_Error( 'two_factor', 'Enter a valid code.' );
}
```

| Function | Purpose |
| --- | --- |
| `secondseal_is_enabled( $user_id )` | Does the user have a ready second factor |
| `secondseal_methods( $user_id )` | Labels of the enabled methods |
| `secondseal_check_code( $user_id, $code )` | Verify TOTP, email code, static password or a backup code |
| `secondseal_send_email_code( $user )` | Send a fresh email code |
| `secondseal_trust_device( $user )` / `secondseal_forget_device()` | Manage the 90-day browser trust |

**Hooks**

- `secondseal_verified( $user_id, $method )`
- `secondseal_user_enabled( $user_id, $method )`
- `secondseal_user_disabled( $user_id, $method )`
- `secondseal_device_trusted( $user_id, $expires )`

**Filters**

- `secondseal_providers` — register your own second factor by extending `SecondSeal\Providers\Provider`.
- `secondseal_trust_days` — change the trusted-device window.

The admin page **SecondSeal → For Developers** contains copy-ready snippets, a provider skeleton, and a prompt you can hand to an AI coding assistant. More detail in [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md).

## Security model

- The second factor is checked after the password, never instead of it. Application passwords keep REST and XML-RPC integrations working; plain password authentication over XML-RPC is refused for accounts with 2FA, because that endpoint has no place to ask for the code.
- The TOTP secret is encrypted with AES-256-GCM; a database dump alone does not produce working codes.
- Static passwords use `wp_hash_password()`, backup codes use HMAC-SHA256 with the site salt.
- The pending login lives in a transient plus an HttpOnly cookie: five minutes, five attempts, no secret in the URL.
- Trusted-device cookies are signed with `wp_salt( 'auth' )` and the current password hash.

## Requirements

- WordPress 6.5+
- PHP 7.4+
- No extensions beyond what WordPress already requires (`openssl` for secret encryption; without it the plugin falls back to a weaker storage format)

## Support

The plugin is free — no pro version, no locked features. If it saved you time:

- Card — [Whop checkout](https://whop.com/checkout/plan_N4x038yVlNJHg)
- Crypto — [Paymento](https://app.paymento.io/payment-link/56d52dd8b871423ca7d33ea99f957b64)

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
