<?php
/**
 * Android & iOS Capacitor Project ZIP Exporter with GitHub Actions CI/CD Workflows.
 *
 * @package Rico_Mobile_App_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RMAE_App_Exporter {

	/**
	 * Initialize export action hooks.
	 */
	public static function init() {
		add_action( 'admin_post_rmae_export_android', array( __CLASS__, 'handle_export_android' ) );
		add_action( 'admin_post_rmae_export_ios', array( __CLASS__, 'handle_export_ios' ) );
	}

	/**
	 * Handle Android project export request.
	 */
	public static function handle_export_android() {
		self::process_export( 'android' );
	}

	/**
	 * Handle iOS project export request.
	 */
	public static function handle_export_ios() {
		self::process_export( 'ios' );
	}

	/**
	 * Validate permissions, nonce, log export using $wpdb->prepare, build ZIP, and stream download.
	 *
	 * @param string $platform 'android' or 'ios'.
	 */
	private static function process_export( $platform ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export mobile app packages.', 'rico-mobile-app-exporter' ), 403 );
		}

		check_admin_referer( 'rmae_export_' . $platform . '_nonce', 'rmae_nonce' );

		$settings = RMAE_Plugin::get_settings();
		$is_pro   = RMAE_Freemius_Init::is_pro_package_active();

		self::log_export( $platform, $settings['bundle_id'], $settings['app_version'], $is_pro );

		$zip_path = self::build_platform_zip( $platform, $settings );
		if ( is_wp_error( $zip_path ) ) {
			wp_die( esc_html( $zip_path->get_error_message() ), 500 );
		}

		$filename = 'rico-mobile-app-' . sanitize_file_name( $platform ) . '-' . sanitize_file_name( $settings['bundle_id'] ) . '-v' . sanitize_file_name( $settings['app_version'] ) . '.zip';

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . filesize( $zip_path ) );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		readfile( $zip_path );
		wp_delete_file( $zip_path );
		exit;
	}

	/**
	 * Log export event in database using $wpdb->prepare().
	 *
	 * @param string $platform    Target platform ('android' or 'ios').
	 * @param string $bundle_id   App Bundle ID.
	 * @param string $app_version App version string.
	 * @param bool   $is_pro      Whether Pro package was active.
	 */
	public static function log_export( $platform, $bundle_id, $app_version, $is_pro ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'rmae_export_logs';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table_name} (user_id, platform, bundle_id, app_version, is_pro, created_at) VALUES (%d, %s, %s, %s, %d, %s)",
				get_current_user_id(),
				sanitize_key( $platform ),
				sanitize_text_field( $bundle_id ),
				sanitize_text_field( $app_version ),
				$is_pro ? 1 : 0,
				current_time( 'mysql' )
			)
		);
	}

	/**
	 * Get recent export logs using $wpdb->prepare().
	 *
	 * @param int $limit Max rows to fetch.
	 * @return array
	 */
	public static function get_recent_exports( $limit = 10 ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'rmae_export_logs';
		$limit      = max( 1, absint( $limit ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );
		if ( ! $table_exists ) {
			return array();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, user_id, platform, bundle_id, app_version, is_pro, created_at FROM {$table_name} ORDER BY id DESC LIMIT %d",
				$limit
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Build a complete Capacitor Android or iOS project ZIP archive.
	 *
	 * @param string $platform 'android' or 'ios'.
	 * @param array  $settings Plugin settings.
	 * @return string|WP_Error Path to temporary ZIP file.
	 */
	public static function build_platform_zip( $platform, $settings ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'zip_missing', __( 'PHP ZipArchive extension is required to generate mobile app project archives.', 'rico-mobile-app-exporter' ) );
		}

		$tmp_file = wp_tempnam( 'rmae-export-' . $platform );
		$zip      = new ZipArchive();

		if ( true !== $zip->open( $tmp_file, ZipArchive::OVERWRITE ) ) {
			return new WP_Error( 'zip_open_failed', __( 'Could not create temporary ZIP archive.', 'rico-mobile-app-exporter' ) );
		}

		$replacements = array(
			'{{APP_NAME}}'           => sanitize_text_field( $settings['app_name'] ),
			'{{SHORT_NAME}}'         => sanitize_text_field( $settings['short_name'] ),
			'{{DESCRIPTION}}'        => sanitize_text_field( $settings['description'] ),
			'{{BUNDLE_ID}}'          => preg_replace( '/[^a-zA-Z0-9._-]/', '', $settings['bundle_id'] ),
			'{{APP_VERSION}}'        => sanitize_text_field( $settings['app_version'] ),
			'{{START_URL}}'          => esc_url_raw( add_query_arg( 'rmae_native_app', '1', $settings['start_url'] ) ),
			'{{SITE_URL}}'           => esc_url_raw( home_url( '/' ) ),
			'{{STATUS_API_URL}}'     => esc_url_raw( rest_url( 'rmae/v1/status' ) ),
			'{{THEME_COLOR}}'        => sanitize_hex_color( $settings['theme_color'] ),
			'{{BACKGROUND_COLOR}}'   => sanitize_hex_color( $settings['background_color'] ),
			'{{ONESIGNAL_APP_ID}}'   => '',
			'{{FIREBASE_SENDER_ID}}' => '',
			'{{TAB_ITEMS_JSON}}'     => '[]',
		);

		$replacements = apply_filters( 'rmae_export_replacements', $replacements, $settings );

		$template_dir = RMAE_PLUGIN_DIR . 'templates/' . ( 'ios' === $platform ? 'ios-capacitor' : 'android-capacitor' );
		if ( is_dir( $template_dir ) ) {
			self::add_directory_to_zip( $zip, $template_dir, '', $replacements );
		}

		$generated_icons = get_option( 'rmae_generated_icons', array() );
		if ( ! empty( $settings['icon_attachment_id'] ) && empty( $generated_icons ) ) {
			$generated_icons = RMAE_Icon_Generator::generate_all_icons( $settings['icon_attachment_id'] );
		}

		if ( 'android' === $platform && ! empty( $generated_icons['android'] ) && is_array( $generated_icons['android'] ) ) {
			foreach ( $generated_icons['android'] as $folder => $file_path ) {
				if ( file_exists( $file_path ) ) {
					$zip->addFile( $file_path, 'android/app/src/main/res/' . $folder . '/ic_launcher.png' );
				}
			}
		} elseif ( 'ios' === $platform && ! empty( $generated_icons['ios'] ) && is_array( $generated_icons['ios'] ) ) {
			foreach ( $generated_icons['ios'] as $filename => $file_path ) {
				if ( file_exists( $file_path ) ) {
					$zip->addFile( $file_path, 'ios/App/App/Assets.xcassets/AppIcon.appiconset/' . $filename );
				}
			}
		}

		$zip->close();
		return $tmp_file;
	}

	/**
	 * Recursively add template directory files to ZIP with placeholder replacement.
	 *
	 * @param ZipArchive $zip          Open ZipArchive instance.
	 * @param string     $source_dir   Absolute directory path on disk.
	 * @param string     $zip_prefix   Relative prefix inside ZIP.
	 * @param array      $replacements Key-value placeholder map.
	 */
	private static function add_directory_to_zip( $zip, $source_dir, $zip_prefix, $replacements ) {
		$items = scandir( $source_dir );
		if ( ! is_array( $items ) ) {
			return;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$full_path = $source_dir . DIRECTORY_SEPARATOR . $item;
			$rel_path  = ltrim( $zip_prefix . '/' . $item, '/' );

			if ( is_dir( $full_path ) ) {
				$zip->addEmptyDir( $rel_path );
				self::add_directory_to_zip( $zip, $full_path, $rel_path, $replacements );
			} else {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$contents = file_get_contents( $full_path );
				$contents = strtr( (string) $contents, $replacements );
				$zip->addFromString( $rel_path, $contents );
			}
		}
	}
}
