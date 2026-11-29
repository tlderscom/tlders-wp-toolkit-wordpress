<?php
/**
 * Plugin Name:       TLDers WordPress Toolkit
 * Plugin URI:        https://tlders.com/
 * Description:       WordPress health, security and performance tools: a scored health check, one-click hardening (XML-RPC, file editor, security headers, login limiting, username hiding) and database cleanups.
 * Version:           0.1.0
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
		require_once __DIR__ . '/src/Checks.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\Toolkit\Module( __FILE__ ) )->boot();
	}
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers WordPress Toolkit requires the TLDers Core plugin.', 'tlders-wp-toolkit' ) . '</p></div>';
		}
	}
);
