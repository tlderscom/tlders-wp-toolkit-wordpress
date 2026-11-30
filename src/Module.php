<?php
namespace TLDers\Toolkit;

use TLDers\Core\Features;
use TLDers\Core\Module as Base;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	public function slug(): string {
		return 'toolkit';
	}

	public function name(): string {
		return 'TLDers Site Toolkit';
	}

	public function version(): string {
		return '0.2.1';
	}

	public function description(): string {
		return __( 'WordPress health, security and performance tools.', 'tlders-wp-toolkit' );
	}

	protected function menu_title(): string {
		return __( 'Site Health', 'tlders-wp-toolkit' );
	}

	public function free_features(): array {
		return array(
			__( 'Scored health check with plain-language fixes', 'tlders-wp-toolkit' ),
			__( 'Hardening switches: XML-RPC, file editor, version, security headers, HSTS, login limiting, username hiding', 'tlders-wp-toolkit' ),
			__( 'Database cleanups: expired transients, old revisions, spam and trash comments', 'tlders-wp-toolkit' ),
		);
	}

	public function pro_features(): array {
		return array(
			'toolkit.schedule' => array( 'label' => __( 'Scheduled cleanups', 'tlders-wp-toolkit' ), 'description' => __( 'Run the cleanups you choose automatically, weekly or monthly.', 'tlders-wp-toolkit' ) ),
			'toolkit.report' => array( 'label' => __( 'Weekly health report', 'tlders-wp-toolkit' ), 'description' => __( 'The health score and anything that needs attention, by email every week.', 'tlders-wp-toolkit' ) ),
			'toolkit.2fa' => array( 'label' => __( 'Two-factor login', 'tlders-wp-toolkit' ), 'description' => __( 'Authenticator-app codes (TOTP) at login, required for the roles you choose, with backup codes.', 'tlders-wp-toolkit' ) ),
			'toolkit.log' => array( 'label' => __( 'Activity log', 'tlders-wp-toolkit' ), 'description' => __( 'Logins, failed logins, settings, plugin, theme and user changes, with CSV export.', 'tlders-wp-toolkit' ) ),
			'toolkit.files' => array( 'label' => __( 'File change detection', 'tlders-wp-toolkit' ), 'description' => __( 'Daily checks of WordPress core against official checksums, and of plugins and themes against a baseline.', 'tlders-wp-toolkit' ) ),
		);
	}

	public function settings_fields(): array {
		return array(
			'disable_xmlrpc'    => array( 'type' => 'checkbox', 'label' => __( 'Disable XML-RPC', 'tlders-wp-toolkit' ), 'default' => false, 'description' => __( 'Keep it on only if you use the WordPress mobile app or Jetpack.', 'tlders-wp-toolkit' ) ),
			'disable_file_edit' => array( 'type' => 'checkbox', 'label' => __( 'Disable the file editor', 'tlders-wp-toolkit' ), 'default' => false, 'description' => __( 'Removes Appearance → Theme File Editor and Plugins → Plugin File Editor.', 'tlders-wp-toolkit' ) ),
			'hide_version'      => array( 'type' => 'checkbox', 'label' => __( 'Hide the WordPress version', 'tlders-wp-toolkit' ), 'default' => false, 'description' => __( 'Removes the generator tag from pages and feeds.', 'tlders-wp-toolkit' ) ),
			'security_headers'  => array( 'type' => 'checkbox', 'label' => __( 'Send security headers', 'tlders-wp-toolkit' ), 'default' => false, 'description' => __( 'X-Content-Type-Options, X-Frame-Options (same origin), Referrer-Policy and a basic Permissions-Policy.', 'tlders-wp-toolkit' ) ),
			'hsts'              => array( 'type' => 'checkbox', 'label' => __( 'Send HSTS', 'tlders-wp-toolkit' ), 'default' => false, 'description' => __( 'Tells browsers to always use HTTPS for one year. Only turn on when HTTPS works everywhere, including subdomains you use.', 'tlders-wp-toolkit' ) ),
			'limit_login'       => array( 'type' => 'checkbox', 'label' => __( 'Limit login attempts', 'tlders-wp-toolkit' ), 'default' => false ),
			'login_attempts'    => array( 'type' => 'number', 'label' => __( 'Failed logins allowed per 15 minutes', 'tlders-wp-toolkit' ), 'default' => 5, 'min' => 3 ),
			'block_user_enum'   => array( 'type' => 'checkbox', 'label' => __( 'Hide usernames', 'tlders-wp-toolkit' ), 'default' => false, 'description' => __( 'Blocks ?author=N scans and the public users REST endpoint for logged-out visitors.', 'tlders-wp-toolkit' ) ),
			'revisions'         => array( 'type' => 'number', 'label' => __( 'Revisions to keep per post', 'tlders-wp-toolkit' ), 'default' => 0, 'min' => 0, 'description' => __( '0 = WordPress default (unlimited).', 'tlders-wp-toolkit' ) ),
		);
	}

	protected function hooks(): void {
		// Hardening switches are read at runtime so changes apply immediately.
		add_filter( 'xmlrpc_enabled', fn( $on ) => $this->setting( 'disable_xmlrpc' ) ? false : $on );
		add_filter( 'wp_headers', array( $this, 'headers' ) );
		add_filter( 'map_meta_cap', array( $this, 'no_file_edit' ), 10, 2 );
		add_filter( 'the_generator', fn( $g ) => $this->setting( 'hide_version' ) ? '' : $g );
		add_filter( 'authenticate', array( $this, 'check_lockout' ), 30, 3 );
		add_action( 'wp_login_failed', array( $this, 'login_failed' ) );
		add_action( 'template_redirect', array( $this, 'block_author_scan' ), 1 );
		add_filter( 'rest_endpoints', array( $this, 'hide_users_endpoint' ) );
		add_filter( 'wp_revisions_to_keep', fn( $n ) => (int) $this->setting( 'revisions' ) > 0 ? (int) $this->setting( 'revisions' ) : $n );
		add_action( 'admin_post_tlders_toolkit_clean', array( $this, 'handle_clean' ) );
		add_action( 'admin_post_tlders_toolkit_enable', array( $this, 'handle_enable' ) );
	}

	/* ---------------------------------------------------------- Hardening */

	public function headers( array $headers ): array {
		if ( $this->setting( 'disable_xmlrpc' ) ) {
			unset( $headers['X-Pingback'] );
		}
		if ( $this->setting( 'security_headers' ) ) {
			$headers += array(
				'X-Content-Type-Options' => 'nosniff',
				'X-Frame-Options'        => 'SAMEORIGIN',
				'Referrer-Policy'        => 'strict-origin-when-cross-origin',
				'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(self), interest-cohort=()',
			);
		}
		if ( $this->setting( 'hsts' ) && is_ssl() ) {
			$headers['Strict-Transport-Security'] = 'max-age=31536000';
		}
		return $headers;
	}

	public function no_file_edit( array $caps, string $cap ): array {
		if ( in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) && $this->setting( 'disable_file_edit' ) ) { // Cheap check first: capability checks run very often.
			$caps[] = 'do_not_allow';
		}
		return $caps;
	}

	private function lock_key(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return 'tlders_login_' . md5( $ip . wp_salt( 'nonce' ) );
	}

	public function login_failed(): void {
		if ( $this->setting( 'limit_login' ) ) {
			$key = $this->lock_key();
			set_transient( $key, (int) get_transient( $key ) + 1, 15 * MINUTE_IN_SECONDS );
		}
	}

	/** @param WP_User|WP_Error|null $user */
	public function check_lockout( $user, $username = '', $password = '' ) {
		if ( $this->setting( 'limit_login' ) && '' !== (string) $username && (int) get_transient( $this->lock_key() ) >= max( 3, (int) $this->setting( 'login_attempts' ) ) ) {
			return new WP_Error( 'tlders_locked', __( '<strong>Too many failed logins.</strong> Please try again in 15 minutes.', 'tlders-wp-toolkit' ) );
		}
		return $user;
	}

	public function block_author_scan(): void {
		if ( $this->setting( 'block_user_enum' ) && ! is_user_logged_in() && isset( $_GET['author'] ) && is_numeric( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	public function hide_users_endpoint( array $endpoints ): array {
		if ( $this->setting( 'block_user_enum' ) && ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}

	/* ------------------------------------------------------------ Actions */

	public function handle_clean(): void {
		check_admin_referer( 'tlders_toolkit_clean' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tlders-wp-toolkit' ) );
		}
		$what = sanitize_key( wp_unslash( $_POST['what'] ?? '' ) );
		$n    = in_array( $what, array( 'clean_transients', 'clean_revisions', 'clean_comments' ), true ) ? Checks::clean( $what ) : 0;
		do_action( 'tlders_toolkit_cleaned', $what, $n, 'manual' );
		wp_safe_redirect( add_query_arg( array( 'cleaned' => $n ), admin_url( 'admin.php?page=' . $this->page_slug() ) ) );
		exit;
	}

	/** "Fix" buttons for switch-type checks. */
	public function handle_enable(): void {
		check_admin_referer( 'tlders_toolkit_enable' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'tlders-wp-toolkit' ) );
		}
		$key = sanitize_key( wp_unslash( $_POST['what'] ?? '' ) );
		if ( in_array( $key, array( 'disable_xmlrpc', 'disable_file_edit', 'limit_login', 'security_headers' ), true ) ) {
			$s         = $this->get_settings();
			$s[ $key ] = true;
			update_option( $this->option_name(), $s );
		}
		wp_safe_redirect( add_query_arg( array( 'enabled' => $key ), admin_url( 'admin.php?page=' . $this->page_slug() ) ) );
		exit;
	}

	/* -------------------------------------------------------------- Page */

	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$checks = Checks::run( $this->get_settings() );
		$score  = Checks::score( $checks );
		$color  = $score >= 85 ? '#00a32a' : ( $score >= 60 ? '#dba617' : '#d63638' );
		$icons  = array( 'good' => array( '✓', '#00a32a' ), 'info' => array( 'i', '#2271b1' ), 'warn' => array( '!', '#dba617' ), 'bad' => array( '✕', '#d63638' ) );
		$groups = array( 'security' => __( 'Security', 'tlders-wp-toolkit' ), 'performance' => __( 'Performance', 'tlders-wp-toolkit' ), 'maintenance' => __( 'Maintenance', 'tlders-wp-toolkit' ) );
		$post   = esc_url( admin_url( 'admin-post.php' ) );

		echo '<div class="wrap"><h1>' . esc_html( $this->name() ) . '</h1>';
		if ( isset( $_GET['cleaned'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			/* translators: %d items */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'Removed %d items.', 'tlders-wp-toolkit' ), absint( $_GET['cleaned'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		printf( '<div style="display:flex;align-items:center;gap:16px;margin:16px 0"><div style="width:84px;height:84px;border-radius:50%%;border:6px solid %1$s;display:grid;place-items:center;font-size:26px;font-weight:700;color:%1$s">%2$d</div><p style="font-size:14px;margin:0">%3$s</p></div>', esc_attr( $color ), (int) $score, esc_html__( 'Health score, based on the checks below. Fix the red and yellow items first.', 'tlders-wp-toolkit' ) );

		foreach ( $groups as $g => $title ) {
			echo '<h2>' . esc_html( $title ) . '</h2><table class="widefat striped" style="max-width:900px"><tbody>';
			foreach ( $checks as $c ) {
				if ( $c[0] !== $g ) {
					continue;
				}
				[ , $status, $label, $detail ] = $c;
				$fix  = $c[4] ?? '';
				$btn  = '';
				if ( $fix && 'good' !== $status ) {
					$action = str_starts_with( $fix, 'clean_' ) ? 'tlders_toolkit_clean' : 'tlders_toolkit_enable';
					$btn    = sprintf( '<form method="post" action="%s" style="margin:0"><input type="hidden" name="action" value="%s"><input type="hidden" name="what" value="%s">%s%s</form>', $post, esc_attr( $action ), esc_attr( $fix ), wp_nonce_field( $action, '_wpnonce', true, false ), get_submit_button( str_starts_with( $fix, 'clean_' ) ? __( 'Clean up', 'tlders-wp-toolkit' ) : __( 'Fix', 'tlders-wp-toolkit' ), 'small', 'submit', false ) );
				}
				printf(
					'<tr><td style="width:28px;text-align:center"><span style="display:inline-grid;place-items:center;width:20px;height:20px;border-radius:50%%;background:%1$s;color:#fff;font-weight:700;font-size:12px">%2$s</span></td><td><strong>%3$s</strong>%4$s</td><td style="width:110px;text-align:right">%5$s</td></tr>',
					esc_attr( $icons[ $status ][1] ),
					esc_html( $icons[ $status ][0] ),
					esc_html( $label ),
					$detail ? '<br><span class="description">' . esc_html( $detail ) . '</span>' : '',
					$btn // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
				);
			}
			echo '</tbody></table>';
		}
		echo '<h2>' . esc_html__( 'Hardening settings', 'tlders-wp-toolkit' ) . '</h2><form method="post" action="options.php">';
		settings_fields( $this->page_slug() );
		do_settings_sections( $this->page_slug() );
		submit_button();
		echo '</form>';
		/** TLDers Pro adds its tools for this plugin here. */
		do_action( 'tlders_toolkit_settings_extra', $this );
		foreach ( array_keys( $this->pro_features() ) as $id ) {
			if ( ! Features::can_use( $id ) ) {
				echo Features::locked( $id ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in locked().
			}
		}
		echo '</div>';
	}
}
