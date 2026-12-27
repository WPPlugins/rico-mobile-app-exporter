<?php
/**
 * WordPress Admin Dashboard & Settings Controller for Rico Mobile App Exporter.
 *
 * @package Rico_Mobile_App_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RMAE_Admin_Settings {

	/**
	 * Initialize admin menu and form handlers.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_rmae_save_settings', array( __CLASS__, 'handle_save_settings' ) );
	}

	/**
	 * Register top-level admin menu page.
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'Rico Mobile App Exporter for Android and iOS', 'rico-mobile-app-exporter' ),
			__( 'Rico App Exporter', 'rico-mobile-app-exporter' ),
			'manage_options',
			'rico-mobile-app-exporter',
			array( __CLASS__, 'render_admin_page' ),
			'dashicons-smartphone',
			58
		);
	}

	/**
	 * Enqueue admin scripts and styles ONLY on the plugin settings page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_rico-mobile-app-exporter' !== $hook ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'rmae-admin-css',
			RMAE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			RMAE_VERSION
		);

		wp_enqueue_script(
			'rmae-admin-js',
			RMAE_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			RMAE_VERSION,
			true
		);
	}

	/**
	 * Handle settings form submission with strict nonce & capability checks.
	 * Every setting present in the Free version is 100% functional without any license restriction.
	 */
	public static function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Rico Mobile App Exporter settings.', 'rico-mobile-app-exporter' ), 403 );
		}

		check_admin_referer( 'rmae_save_settings_nonce', 'rmae_settings_nonce' );

		$current = RMAE_Plugin::get_settings();

		$app_name         = isset( $_POST['app_name'] ) ? sanitize_text_field( wp_unslash( $_POST['app_name'] ) ) : $current['app_name'];
		$short_name       = isset( $_POST['short_name'] ) ? sanitize_text_field( wp_unslash( $_POST['short_name'] ) ) : $current['short_name'];
		$description      = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : $current['description'];
		$bundle_id        = isset( $_POST['bundle_id'] ) ? preg_replace( '/[^a-zA-Z0-9._-]/', '', sanitize_text_field( wp_unslash( $_POST['bundle_id'] ) ) ) : $current['bundle_id'];
		$app_version      = isset( $_POST['app_version'] ) ? sanitize_text_field( wp_unslash( $_POST['app_version'] ) ) : $current['app_version'];
		$start_url        = isset( $_POST['start_url'] ) ? esc_url_raw( wp_unslash( $_POST['start_url'] ) ) : $current['start_url'];
		$theme_color      = isset( $_POST['theme_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['theme_color'] ) ) : $current['theme_color'];
		$background_color = isset( $_POST['background_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['background_color'] ) ) : $current['background_color'];
		$orientation      = isset( $_POST['orientation'] ) && in_array( $_POST['orientation'], array( 'portrait', 'landscape', 'any' ), true )
			? sanitize_text_field( wp_unslash( $_POST['orientation'] ) )
			: 'portrait';

		$icon_attachment_id = isset( $_POST['icon_attachment_id'] ) ? absint( $_POST['icon_attachment_id'] ) : 0;
		$icon_url           = isset( $_POST['icon_url'] ) ? esc_url_raw( wp_unslash( $_POST['icon_url'] ) ) : '';

		if ( $icon_attachment_id > 0 ) {
			RMAE_Icon_Generator::generate_all_icons( $icon_attachment_id );
		}

		$updated = array(
			'app_name'           => $app_name,
			'short_name'         => $short_name,
			'description'        => $description,
			'bundle_id'          => $bundle_id,
			'app_version'        => $app_version,
			'start_url'          => $start_url,
			'theme_color'        => $theme_color ? $theme_color : '#2563eb',
			'background_color'   => $background_color ? $background_color : '#ffffff',
			'orientation'        => $orientation,
			'icon_attachment_id' => $icon_attachment_id,
			'icon_url'           => $icon_url,
			'enable_pwa'         => isset( $_POST['enable_pwa'] ) ? 1 : 0,
			'enable_install_bar' => isset( $_POST['enable_install_bar'] ) ? 1 : 0,
		);

		// Whitelist and sanitize only recognized extension fields before passing to filter.
		$sanitized_extra_data = array();
		if ( isset( $_POST['tab_items'] ) && is_array( $_POST['tab_items'] ) ) {
			$raw_tabs = wp_unslash( $_POST['tab_items'] );
			$clean_tabs = array();
			foreach ( $raw_tabs as $item ) {
				if ( is_array( $item ) ) {
					$clean_tabs[] = array(
						'label' => isset( $item['label'] ) ? sanitize_text_field( $item['label'] ) : '',
						'icon'  => isset( $item['icon'] ) ? sanitize_text_field( $item['icon'] ) : 'home',
						'url'   => isset( $item['url'] ) ? esc_url_raw( $item['url'] ) : '',
					);
				}
			}
			$sanitized_extra_data['tab_items'] = $clean_tabs;
		}
		if ( isset( $_POST['enable_bottom_tabs'] ) ) {
			$sanitized_extra_data['enable_bottom_tabs'] = 1;
		}
		if ( isset( $_POST['onesignal_app_id'] ) ) {
			$sanitized_extra_data['onesignal_app_id'] = sanitize_text_field( wp_unslash( $_POST['onesignal_app_id'] ) );
		}
		if ( isset( $_POST['firebase_sender_id'] ) ) {
			$sanitized_extra_data['firebase_sender_id'] = sanitize_text_field( wp_unslash( $_POST['firebase_sender_id'] ) );
		}

		$updated = apply_filters( 'rmae_sanitize_saved_settings', $updated, $sanitized_extra_data, $current );

		update_option( 'rmae_app_settings', $updated );

		wp_safe_redirect( add_query_arg( array( 'page' => 'rico-mobile-app-exporter', 'rmae_saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Render admin page view.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings       = RMAE_Plugin::get_settings();
		$is_pro         = RMAE_Freemius_Init::is_pro_package_active();
		$recent_exports = RMAE_App_Exporter::get_recent_exports( 10 );
		$generated      = get_option( 'rmae_generated_icons', array() );

		require RMAE_PLUGIN_DIR . 'admin/views/settings-page.php';
	}
}
