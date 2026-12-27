<?php
/**
 * Freemius SDK Initialization & License Helper (Guarded against library collisions).
 *
 * @package Rico_Mobile_App_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'RMAE_Freemius_Stub' ) ) {
	/**
	 * Lightweight fallback stub when Freemius SDK is unavailable.
	 */
	class RMAE_Freemius_Stub {
		public function is_paying() {
			return false;
		}
		public function is_trial() {
			return false;
		}
		public function is__premium_only() {
			return false;
		}
		public function can_use_premium_code() {
			return false;
		}
		public function get_upgrade_url() {
			return admin_url( 'admin.php?page=rico-mobile-app-exporter&tab=license' );
		}
		public function set_basename( $is_premium, $file ) {}
		public function add_action( $tag, $callback ) {
			add_action( $tag, $callback );
		}
	}
}

if ( ! function_exists( 'rmae_fs' ) ) {
	/**
	 * Helper function for Freemius SDK access with class_exists/function_exists collision guard.
	 *
	 * @return Freemius|RMAE_Freemius_Stub
	 */
	function rmae_fs() {
		global $rmae_fs;

		if ( ! isset( $rmae_fs ) ) {
			$sdk_path = RMAE_PLUGIN_DIR . 'freemius/start.php';

			if ( function_exists( 'fs_dynamic_init' ) || class_exists( 'Freemius' ) || file_exists( $sdk_path ) ) {
				try {
					if ( ! function_exists( 'fs_dynamic_init' ) && ! class_exists( 'Freemius' ) && file_exists( $sdk_path ) ) {
						require_once $sdk_path;
					}

					if ( function_exists( 'fs_dynamic_init' ) ) {
						$rmae_fs = fs_dynamic_init( array(
							'id'                  => '49011',
							'slug'                => 'rico-mobile-app-exporter',
							'premium_slug'        => 'rico-mobile-app-exporter-premium',
							'type'                => 'plugin',
							'public_key'          => 'pk_584450e0332908ad538e15f80d512',
							'is_premium'          => false,
							'premium_suffix'      => 'Pro',
							'has_premium_version' => true,
							'has_addons'          => false,
							'has_paid_plans'      => true,
							'is_org_compliant'    => true,
							'trial'               => array(
								'days'               => 7,
								'is_require_payment' => true,
							),
							'menu'                => array(
								'slug'    => 'rico-mobile-app-exporter',
								'support' => false,
								'contact' => true,
								'pricing' => true,
							),
						) );
					} else {
						$rmae_fs = new RMAE_Freemius_Stub();
					}
				} catch ( Throwable $e ) {
					$rmae_fs = new RMAE_Freemius_Stub();
				}
			} else {
				$rmae_fs = new RMAE_Freemius_Stub();
			}
		}

		return $rmae_fs;
	}
}

/**
 * Freemius Initialization & Uninstall Handler.
 */
class RMAE_Freemius_Init {

	/**
	 * Initialize Freemius hooks.
	 */
	public static function init() {
		$fs = rmae_fs();
		do_action( 'rmae_fs_loaded' );

		if ( is_object( $fs ) && method_exists( $fs, 'add_action' ) ) {
			$fs->add_action( 'after_uninstall', array( __CLASS__, 'uninstall_cleanup' ) );
		}

		add_action( 'fs_after_license_change_rico-mobile-app-exporter', array( __CLASS__, 'flush_status_cache' ) );
		add_action( 'fs_after_account_connection_rico-mobile-app-exporter', array( __CLASS__, 'flush_status_cache' ) );
	}

	/**
	 * Freemius after_uninstall callback.
	 */
	public static function uninstall_cleanup() {
		delete_option( 'rmae_app_settings' );
		delete_option( 'rmae_generated_icons' );
		delete_transient( 'rmae_pro_status_cache' );

		global $wpdb;
		$table_name = $wpdb->prefix . 'rmae_export_logs';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );
	}

	/**
	 * Check whether the separate Pro package is active.
	 *
	 * @return bool
	 */
	public static function is_pro_package_active() {
		return (bool) apply_filters( 'rmae_is_pro_active', false );
	}

	/**
	 * Clear cached status when license state changes.
	 */
	public static function flush_status_cache() {
		delete_transient( 'rmae_pro_status_cache' );
	}
}
