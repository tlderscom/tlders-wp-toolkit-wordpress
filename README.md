# TLDers WP Toolkit

WordPress health, security and performance tools in one screen: a scored health check with plain-language fixes, one-click hardening switches and database cleanups.

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress) **0.3.0 or newer**.
**Requirements:** WordPress 6.5+, PHP 8.0+.

## Health check (TLDers → Site Health)
A score from 0 to 100, with each check marked ✓ good, i info, ! warning or ✕ problem, plus what to do about it. Many have a **Fix** or **Clean up** button.

| Area | Checks |
|---|---|
| Security | HTTPS; errors shown to visitors; public `debug.log`; file editor; XML-RPC; a user named "admin"; login limiting; security headers |
| Maintenance | Pending core, plugin and theme updates; PHP version; inactive plugins; overdue scheduled tasks |
| Performance | Size of autoloaded options; persistent object cache; expired transients; old revisions; spam and trashed comments |

## Hardening switches
- **Disable XML-RPC:** also removes the `X-Pingback` header.
- **Disable the theme and plugin file editor:** works even for administrators, without editing `wp-config.php`.
- **Hide the WordPress version:** removes the generator tag.
- **Security headers:** `X-Content-Type-Options`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy` and a basic `Permissions-Policy`. **HSTS** is a separate, opt-in switch.
- **Limit login attempts:** blocks an IP for 15 minutes after N failed logins (5 by default).
- **Hide usernames:** blocks `?author=N` scans and the public `/wp/v2/users` REST endpoint for logged-out visitors.
- **Limit revisions** per post.

## Cleanups
- **Expired transients:** removes both the value and its expiry entry.
- **Revisions:** only those older than 30 days.
- **Comments:** spam and trash.

Each cleanup runs in batches, so it's safe on big sites.

Developers can add checks with the `tlders_toolkit_checks` filter.

## Free and Pro
Everything above is free and complete. [TLDers Pro](https://tlders.com/) adds:
- **Scheduled cleanups:** pick the cleanups and run them weekly or monthly.
- **Weekly health report:** the score and the items that need attention, by email.
- **Two-factor login:** authenticator-app codes (TOTP, RFC 6238) for the roles you choose, set up on each user's profile, with 10 one-time backup codes. Password logins over XML-RPC are refused for users with two-factor on; application passwords keep working.
- **Activity log:** logins and failed logins, settings changes, plugins and themes (installed, activated, deactivated, updated, deleted, switched), users (created, deleted, role changes). Kept 90 days by default, with CSV export.
- **File change detection:** a daily check of WordPress core files against the official checksums from api.wordpress.org, and of plugins and themes against a baseline you accept; an email lists added, changed and deleted files.

**Hooks** (version 0.2.0):
- `tlders_toolkit_cleaned` runs after a cleanup, with what was cleaned, how many items and whether it was manual or scheduled.
- `tlders_toolkit_settings_extra` is where Pro adds its tools.

## Your data
Settings are removed on uninstall only if you choose to delete data. See `uninstall.php`.

## Install
Copy this folder to `wp-content/plugins/tlders-wp-toolkit/` (the folder must be named `tlders-wp-toolkit`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
