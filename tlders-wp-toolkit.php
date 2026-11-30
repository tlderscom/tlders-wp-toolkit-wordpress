<?php
/**
 * Plugin Name:       TLDers Site Toolkit
 * Plugin URI:        https://tlders.com/
 * Description:       WordPress health, security and performance tools: a scored health check, one-click hardening (XML-RPC, file editor, security headers, login limiting, username hiding) and database cleanups.
 * Version:           0.2.1
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-wp-toolkit
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'tlders_core_loaded',
	static function (): void {
		if ( version_compare( TLDERS_CORE_VERSION, '0.3.0', '<' ) ) {
			add_action( 'admin_notices', static fn() => print '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Site Toolkit needs TLDers Core 0.3.0 or newer. Please update TLDers Core.', 'tlders-wp-toolkit' ) . '</p></div>' );
			return;
		}
		require_once __DIR__ . '/src/Checks.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\Toolkit\Module( __FILE__ ) )->boot();
	}
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Site Toolkit requires the TLDers Core plugin.', 'tlders-wp-toolkit' ) . '</p></div>';
		}
	}
);
