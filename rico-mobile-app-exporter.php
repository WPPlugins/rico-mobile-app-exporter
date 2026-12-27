<?php
/**
 * Plugin Name:       Rico Mobile App Exporter for Android and iOS
 * Description:       Turn your WordPress site into an installable PWA and export ready-to-build Capacitor project archives (.zip) for Android and iOS with automated GitHub Actions build workflows.
 * Version:           1.0.3
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Rico - AI-APPS-RICO.NL
 * Author URI:        https://ai-apps-rico.nl
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rico-mobile-app-exporter
 * Domain Path:       /languages
 *
 * @package Rico_Mobile_App_Exporter
 * @fs_premium_only /includes/pro/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( function_exists( 'rmae_fs' ) ) {
	rmae_fs()->set_basename( true, __FILE__ );
} else {

	if ( ! defined( 'RMAE_VERSION' ) ) {
		define( 'RMAE_VERSION', '1.0.3' );
	}
	if ( ! defined( 'RMAE_PLUGIN_FILE' ) ) {
		define( 'RMAE_PLUGIN_FILE', __FILE__ );
	}
	if ( ! defined( 'RMAE_PLUGIN_DIR' ) ) {
		define( 'RMAE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
	}
	if ( ! defined( 'RMAE_PLUGIN_URL' ) ) {
		define( 'RMAE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
	}

	require_once RMAE_PLUGIN_DIR . 'includes/class-freemius-init.php';
	require_once RMAE_PLUGIN_DIR . 'includes/class-icon-generator.php';
	require_once RMAE_PLUGIN_DIR . 'includes/class-rest-api.php';
	require_once RMAE_PLUGIN_DIR . 'includes/class-pwa-generator.php';
	require_once RMAE_PLUGIN_DIR . 'includes/class-banner-injector.php';
	require_once RMAE_PLUGIN_DIR . 'includes/class-app-exporter.php';
	require_once RMAE_PLUGIN_DIR . 'includes/class-admin-settings.php';

	if ( rmae_fs()->is__premium_only() ) {
		if ( file_exists( RMAE_PLUGIN_DIR . 'includes/pro/class-pro-features.php' ) ) {
			require_once RMAE_PLUGIN_DIR . 'includes/pro/class-pro-features.php';
		}
	}

	/**
	 * Main Rico Mobile App Exporter Bootstrap Class.
	 */
	final class RMAE_Plugin {

		/**
		 * Singleton instance.
		 *
		 * @var RMAE_Plugin|null
		 */
		private static $instance = null;

		/**
		 * Get singleton instance.
		 *
		 * @return RMAE_Plugin
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Initialize plugin components.
		 */
		private function __construct() {
			RMAE_Freemius_Init::init();
			RMAE_REST_API::init();
			RMAE_PWA_Generator::init();
			RMAE_Banner_Injector::init();
			RMAE_App_Exporter::init();
			RMAE_Admin_Settings::init();

			if ( rmae_fs()->is__premium_only() ) {
				if ( class_exists( 'RMAE_Pro_Features' ) ) {
					RMAE_Pro_Features::init();
				}
			}

			register_activation_hook( RMAE_PLUGIN_FILE, array( __CLASS__, 'activate' ) );
			register_deactivation_hook( RMAE_PLUGIN_FILE, array( __CLASS__, 'deactivate' ) );
		}

		/**
		 * Get default plugin settings.
		 *
		 * @return array
		 */
		public static function get_default_settings() {
			$site_name = get_bloginfo( 'name' );
			$short     = substr( preg_replace( '/[^a-zA-Z0-9 ]/', '', (string) $site_name ), 0, 12 );
			$host      = wp_parse_url( home_url(), PHP_URL_HOST );
			$parts     = array_reverse( explode( '.', preg_replace( '/[^a-zA-Z0-9.]/', '', (string) $host ) ) );
			$bundle_id = 'nl.aiappsrico.' . ( ! empty( $parts[0] ) ? strtolower( $parts[0] ) : 'mobileapp' );

			$defaults = array(
				'app_name'           => $site_name ? $site_name : 'My WordPress App',
				'short_name'         => $short ? $short : 'MyApp',
				'description'        => get_bloginfo( 'description' ),
				'bundle_id'          => $bundle_id,
				'app_version'        => '1.0.0',
				'start_url'          => home_url( '/?rmae_app=1' ),
				'theme_color'        => '#2563eb',
				'background_color'   => '#ffffff',
				'orientation'        => 'portrait',
				'icon_attachment_id' => 0,
				'icon_url'           => '',
				'enable_pwa'         => 1,
				'enable_install_bar' => 1,
			);

			return apply_filters( 'rmae_default_settings', $defaults );
		}

		/**
		 * Get merged plugin settings.
		 *
		 * @return array
		 */
		public static function get_settings() {
			$saved = get_option( 'rmae_app_settings', array() );
			if ( ! is_array( $saved ) ) {
				$saved = array();
			}
			return wp_parse_args( $saved, self::get_default_settings() );
		}

		/**
		 * Plugin activation hook: create export log table via dbDelta() & flush rewrite rules.
		 */
		public static function activate() {
			global $wpdb;
			$table_name      = $wpdb->prefix . 'rmae_export_logs';
			$charset_collate = $wpdb->get_charset_collate();

			$sql = "CREATE TABLE {$table_name} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				platform varchar(32) NOT NULL DEFAULT '',
				bundle_id varchar(191) NOT NULL DEFAULT '',
				app_version varchar(32) NOT NULL DEFAULT '1.0.0',
				is_pro tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id)
			) {$charset_collate};";

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( $sql );

			if ( false === get_option( 'rmae_app_settings', false ) ) {
				update_option( 'rmae_app_settings', self::get_default_settings() );
			}

			RMAE_PWA_Generator::add_rewrite_rules();
			flush_rewrite_rules();
		}

		/**
		 * Plugin deactivation hook.
		 */
		public static function deactivate() {
			delete_transient( 'rmae_pro_status_cache' );
			flush_rewrite_rules();
		}
	}

	RMAE_Plugin::instance();
}
