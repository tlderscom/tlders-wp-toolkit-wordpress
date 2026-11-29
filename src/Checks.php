<?php
namespace TLDers\Toolkit;

defined( 'ABSPATH' ) || exit;

/**
 * Site health checks. Each returns [ group, status (good|warn|bad|info), label, detail, fix? ].
 */
final class Checks {

	public static function run( array $settings ): array {
		global $wpdb;
		$out = array();

		// ---- Security.
		$out['https'] = str_starts_with( home_url(), 'https://' )
			? array( 'security', 'good', __( 'Site uses HTTPS', 'tlders-wp-toolkit' ), '' )
			: array( 'security', 'bad', __( 'Site is not using HTTPS', 'tlders-wp-toolkit' ), __( 'Install an SSL certificate and change the site address to https:// in Settings → General.', 'tlders-wp-toolkit' ) );

		$debug_display = defined( 'WP_DEBUG' ) && WP_DEBUG && ( ! defined( 'WP_DEBUG_DISPLAY' ) || WP_DEBUG_DISPLAY );
		$out['debug']  = $debug_display
			? array( 'security', 'bad', __( 'Errors are shown to visitors', 'tlders-wp-toolkit' ), __( 'WP_DEBUG is on with WP_DEBUG_DISPLAY. Turn it off in wp-config.php on a live site.', 'tlders-wp-toolkit' ) )
			: array( 'security', 'good', __( 'PHP errors are hidden from visitors', 'tlders-wp-toolkit' ), '' );

		$log          = WP_CONTENT_DIR . '/debug.log';
		$out['log']   = file_exists( $log ) && filesize( $log ) > 0
			/* translators: %s size */
			? array( 'security', 'warn', __( 'A debug.log file exists in wp-content', 'tlders-wp-toolkit' ), sprintf( __( 'It is %s and may be readable from the web. Delete it or move logging outside the web root.', 'tlders-wp-toolkit' ), size_format( (int) filesize( $log ) ) ) )
			: array( 'security', 'good', __( 'No public debug.log', 'tlders-wp-toolkit' ), '' );

		$editor          = ! ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) && empty( $settings['disable_file_edit'] );
		$out['file_edit'] = $editor
			? array( 'security', 'warn', __( 'Theme and plugin file editor is enabled', 'tlders-wp-toolkit' ), __( 'Anyone who steals an admin login can run code through it.', 'tlders-wp-toolkit' ), 'disable_file_edit' )
			: array( 'security', 'good', __( 'File editor is disabled', 'tlders-wp-toolkit' ), '' );

		$out['xmlrpc'] = empty( $settings['disable_xmlrpc'] )
			? array( 'security', 'warn', __( 'XML-RPC is enabled', 'tlders-wp-toolkit' ), __( 'A common target for password-guessing. Disable it unless you use the mobile app or Jetpack.', 'tlders-wp-toolkit' ), 'disable_xmlrpc' )
			: array( 'security', 'good', __( 'XML-RPC is disabled', 'tlders-wp-toolkit' ), '' );

		$out['admin_user'] = username_exists( 'admin' )
			? array( 'security', 'warn', __( 'A user called "admin" exists', 'tlders-wp-toolkit' ), __( 'It is the first username attackers try. Create a new administrator and delete it (attribute its content to the new user).', 'tlders-wp-toolkit' ) )
			: array( 'security', 'good', __( 'No "admin" username', 'tlders-wp-toolkit' ), '' );

		$out['logins'] = empty( $settings['limit_login'] )
			? array( 'security', 'warn', __( 'Login attempts are unlimited', 'tlders-wp-toolkit' ), __( 'Turn on login limiting to slow down password guessing.', 'tlders-wp-toolkit' ), 'limit_login' )
			: array( 'security', 'good', __( 'Login attempts are limited', 'tlders-wp-toolkit' ), '' );

		$out['headers'] = empty( $settings['security_headers'] )
			? array( 'security', 'warn', __( 'Security headers are not sent', 'tlders-wp-toolkit' ), __( 'Basic headers protect against clickjacking and content sniffing.', 'tlders-wp-toolkit' ), 'security_headers' )
			: array( 'security', 'good', __( 'Security headers are sent', 'tlders-wp-toolkit' ), '' );

		// ---- Maintenance.
		$updates = function_exists( 'wp_get_update_data' ) ? wp_get_update_data() : array( 'counts' => array() );
		$c       = $updates['counts'] ?? array();
		$pending = (int) ( $c['plugins'] ?? 0 ) + (int) ( $c['themes'] ?? 0 ) + (int) ( $c['wordpress'] ?? 0 );
		/* translators: %d updates */
		$out['updates'] = $pending ? array( 'maintenance', 'bad', sprintf( _n( '%d update is waiting', '%d updates are waiting', $pending, 'tlders-wp-toolkit' ), $pending ), __( 'Outdated plugins are the most common way sites get hacked. Update in Dashboard → Updates.', 'tlders-wp-toolkit' ) ) : array( 'maintenance', 'good', __( 'Everything is up to date', 'tlders-wp-toolkit' ), '' );

		$php           = PHP_VERSION;
		$out['php']    = version_compare( $php, '8.1', '>=' )
			/* translators: %s version */
			? array( 'maintenance', 'good', sprintf( __( 'PHP %s', 'tlders-wp-toolkit' ), $php ), '' )
			/* translators: %s version */
			: array( 'maintenance', 'warn', sprintf( __( 'PHP %s is old', 'tlders-wp-toolkit' ), $php ), __( 'Ask your host for PHP 8.2 or newer: it is faster and still receives security fixes.', 'tlders-wp-toolkit' ) );

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$inactive        = count( get_plugins() ) - count( (array) get_option( 'active_plugins', array() ) );
		/* translators: %d plugins */
		$out['inactive'] = $inactive > 0 ? array( 'maintenance', 'info', sprintf( _n( '%d inactive plugin', '%d inactive plugins', $inactive, 'tlders-wp-toolkit' ), $inactive ), __( 'Delete plugins you do not use: inactive code can still be attacked.', 'tlders-wp-toolkit' ) ) : array( 'maintenance', 'good', __( 'No inactive plugins', 'tlders-wp-toolkit' ), '' );

		$late         = 0;
		foreach ( (array) _get_cron_array() as $ts => $hooks ) {
			if ( $ts < time() - HOUR_IN_SECONDS ) {
				$late += count( $hooks );
			}
		}
		/* translators: %d tasks */
		$out['cron'] = $late ? array( 'maintenance', 'warn', sprintf( _n( '%d scheduled task is more than an hour late', '%d scheduled tasks are more than an hour late', $late, 'tlders-wp-toolkit' ), $late ), __( 'WP-Cron only runs on visits. Set up a real server cron that calls wp-cron.php.', 'tlders-wp-toolkit' ) ) : array( 'maintenance', 'good', __( 'Scheduled tasks run on time', 'tlders-wp-toolkit' ), '' );

		// ---- Performance.
		$autoload = (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto-on','auto')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		/* translators: %s size */
		$out['autoload'] = $autoload > 800 * KB_IN_BYTES ? array( 'performance', 'warn', sprintf( __( 'Autoloaded options are large (%s)', 'tlders-wp-toolkit' ), size_format( $autoload ) ), __( 'They load on every page. Old plugins often leave big options behind.', 'tlders-wp-toolkit' ) ) : array( 'performance', 'good', sprintf( __( 'Autoloaded options are small (%s)', 'tlders-wp-toolkit' ), size_format( $autoload ) ), '' );

		$out['object_cache'] = wp_using_ext_object_cache() ? array( 'performance', 'good', __( 'Persistent object cache is active', 'tlders-wp-toolkit' ), '' ) : array( 'performance', 'info', __( 'No persistent object cache', 'tlders-wp-toolkit' ), __( 'Redis or Memcached (ask your host) makes busy sites much faster.', 'tlders-wp-toolkit' ) );

		$counts = self::cleanup_counts();
		/* translators: %d items */
		$out['transients'] = $counts['transients'] ? array( 'performance', 'warn', sprintf( _n( '%d expired transient', '%d expired transients', $counts['transients'], 'tlders-wp-toolkit' ), $counts['transients'] ), '', 'clean_transients' ) : array( 'performance', 'good', __( 'No expired transients', 'tlders-wp-toolkit' ), '' );
		/* translators: %d revisions */
		$out['revisions'] = $counts['revisions'] > 200 ? array( 'performance', 'warn', sprintf( __( '%d old post revisions', 'tlders-wp-toolkit' ), $counts['revisions'] ), __( 'Revisions older than 30 days can be removed safely.', 'tlders-wp-toolkit' ), 'clean_revisions' ) : array( 'performance', 'good', __( 'Post revisions are under control', 'tlders-wp-toolkit' ), '' );
		/* translators: %d comments */
		$out['comments'] = $counts['comments'] ? array( 'performance', 'info', sprintf( _n( '%d spam or trashed comment', '%d spam or trashed comments', $counts['comments'], 'tlders-wp-toolkit' ), $counts['comments'] ), '', 'clean_comments' ) : array( 'performance', 'good', __( 'No spam or trashed comments', 'tlders-wp-toolkit' ), '' );

		return apply_filters( 'tlders_toolkit_checks', $out, $settings );
	}

	/** Score 0–100: good = 1, info = 1, warn = 0.5, bad = 0. */
	public static function score( array $checks ): int {
		if ( ! $checks ) {
			return 100;
		}
		$points = array( 'good' => 1, 'info' => 1, 'warn' => 0.5, 'bad' => 0 );
		$sum    = array_sum( array_map( static fn( $c ) => $points[ $c[1] ] ?? 0, $checks ) );
		return (int) round( $sum / count( $checks ) * 100 );
	}

	public static function cleanup_counts(): array {
		global $wpdb;
		$now = time();
		return array(
			'transients' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d", $wpdb->esc_like( '_transient_timeout_' ) . '%', $now ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'revisions'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision' AND post_modified_gmt < %s", gmdate( 'Y-m-d H:i:s', $now - 30 * DAY_IN_SECONDS ) ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'comments'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved IN ('spam','trash')" ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		);
	}

	/** @return int Items removed. */
	public static function clean( string $what ): int {
		global $wpdb;
		$n = 0;
		switch ( $what ) {
			case 'clean_transients':
				$keys = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d LIMIT 5000", $wpdb->esc_like( '_transient_timeout_' ) . '%', time() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				foreach ( $keys as $k ) {
					delete_transient( substr( (string) $k, strlen( '_transient_timeout_' ) ) ); // Deletes both the value and the timeout row.
					++$n;
				}
				break;
			case 'clean_revisions':
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'revision' AND post_modified_gmt < %s LIMIT 2000", gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				foreach ( $ids as $id ) {
					if ( wp_delete_post_revision( (int) $id ) ) {
						++$n;
					}
				}
				break;
			case 'clean_comments':
				$ids = $wpdb->get_col( "SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved IN ('spam','trash') LIMIT 5000" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				foreach ( $ids as $id ) {
					if ( wp_delete_comment( (int) $id, true ) ) {
						++$n;
					}
				}
				break;
		}
		return $n;
	}
}
