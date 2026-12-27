<?php
/**
 * REST API Endpoint (/wp-json/rmae/v1/status) for App Configuration & Status.
 *
 * @package Rico_Mobile_App_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RMAE_REST_API {

	/**
	 * Initialize REST API routes.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register /wp-json/rmae/v1/status route.
	 */
	public static function register_routes() {
		register_rest_route(
			'rmae/v1',
			'/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_status' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Return live app shell config for PWA, Android, and iOS apps.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_status() {
		$settings = RMAE_Plugin::get_settings();
		$is_pro   = RMAE_Freemius_Init::is_pro_package_active();

		$response_data = array(
			'plugin'           => 'rico-mobile-app-exporter',
			'version'          => RMAE_VERSION,
			'is_pro'           => (bool) $is_pro,
			'show_banner'      => false,
			'app_name'         => sanitize_text_field( $settings['app_name'] ),
			'short_name'       => sanitize_text_field( $settings['short_name'] ),
			'theme_color'      => sanitize_hex_color( $settings['theme_color'] ),
			'background_color' => sanitize_hex_color( $settings['background_color'] ),
			'checked_at'       => gmdate( 'c' ),
		);

		$response_data = apply_filters( 'rmae_rest_status_data', $response_data, $settings );

		$response = new WP_REST_Response( $response_data, 200 );
		$response->header( 'Cache-Control', 'public, max-age=3600' );

		return $response;
	}
}
