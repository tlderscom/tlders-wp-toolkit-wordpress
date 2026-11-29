# TLDers WordPress Toolkit

WordPress health, security and performance tools in one screen: a scored health check with plain-language fixes, one-click hardening switches and database cleanups.

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress).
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

## Install
Copy this folder to `wp-content/plugins/tlders-wp-toolkit/` (the folder must be named `tlders-wp-toolkit`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
