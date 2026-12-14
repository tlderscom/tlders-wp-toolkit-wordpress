=== TLDers Site Toolkit ===
Contributors: tlders
Tags: security, health check, hardening, cleanup, performance
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
Requires Plugins: tlders-core
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A scored site health check with plain-language fixes, one-click hardening switches and database cleanups, on one screen.

== Description ==

* health score (0–100) from security, performance and maintenance checks, each with a plain-language fix
* one-click fixes and hardening switches: disable XML-RPC and the file editor, hide the WordPress version, security headers, HSTS, login attempt limiting, hide usernames, limit revisions
* database cleanups: expired transients, revisions older than 30 days, spam and trashed comments
* every switch is off until you turn it on

= TLDers Pro =

Everything above is free and complete. The optional TLDers Pro add-on adds:
* scheduled cleanups, weekly or monthly
* a weekly health report by email
* two-factor login with an authenticator app, required for the roles you choose, with backup codes
* an activity log of logins, settings, plugin, theme and user changes
* file change detection for WordPress core, plugins and themes

= Your data =

Deleting the plugin keeps its settings unless you tick **Delete a TLDers plugin's data when the plugin is deleted** on the TLDers dashboard first. Cleanups only run when you click them, and only remove the items they list.

= External services =

This plugin does not connect to any external service.

== Changelog ==

= 0.2.2 =
* Filter and escape output (WordPress.org plugin review).
* Requires TLDers Core 0.4.0.

= 0.2.1 =
* Tested with WordPress 7.1. Code fixes found by Plugin Check. Renamed to TLDers Site Toolkit.

= 0.2.0 =
* Renamed to TLDers WP Toolkit (WordPress.org does not allow "WordPress" in plugin names).
* Free vs Pro: Pro feature declarations and hooks for TLDers Pro.
* Requires TLDers Core 0.3.0.

= 0.1.0 =
* First release.
