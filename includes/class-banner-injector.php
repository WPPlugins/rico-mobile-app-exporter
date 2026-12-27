<?php
/**
 * Frontend PWA Install Prompt & App Shell Helper (No Powered-By Banner).
 *
 * @package Rico_Mobile_App_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RMAE_Banner_Injector {

	/**
	 * Initialize frontend hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_app_shell_ui' ), 99 );
	}

	/**
	 * Detect server-side whether current request comes from an installed PWA (?rmae_app=1)
	 * or native Android/iOS WebView container (?rmae_native_app=1 or User-Agent RicoMobileApp/1.0).
	 *
	 * @return bool
	 */
	public static function is_app_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['rmae_app'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['rmae_app'] ) ) ) {
			return true;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['rmae_native_app'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['rmae_native_app'] ) ) ) {
			return true;
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( false !== strpos( $ua, 'RicoMobileApp/1.0' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Enqueue frontend CSS and JS via wp_enqueue_style / wp_enqueue_script.
	 */
	public static function enqueue_frontend_assets() {
		$settings = RMAE_Plugin::get_settings();

		wp_enqueue_style(
			'rmae-frontend-shell',
			RMAE_PLUGIN_URL . 'assets/css/frontend-banner.css',
			array(),
			RMAE_VERSION
		);

		wp_enqueue_script(
			'rmae-pwa-install',
			RMAE_PLUGIN_URL . 'assets/js/pwa-install.js',
			array(),
			RMAE_VERSION,
			true
		);

		$script_config = array(
			'statusEndpoint'   => esc_url_raw( rest_url( 'rmae/v1/status' ) ),
			'isAppRequest'     => (bool) self::is_app_request(),
			'enableInstallBar' => (bool) $settings['enable_install_bar'],
			'appName'          => sanitize_text_field( $settings['app_name'] ),
			'themeColor'       => sanitize_hex_color( $settings['theme_color'] ),
		);

		$script_config = apply_filters( 'rmae_frontend_script_config', $script_config, $settings );

		wp_localize_script( 'rmae-pwa-install', 'RMAE_Config', $script_config );
	}

	/**
	 * Render PWA install prompt bar and optional Pro footer hooks.
	 */
	public static function render_app_shell_ui() {
		$settings = RMAE_Plugin::get_settings();
		$is_app   = self::is_app_request();

		if ( ! empty( $settings['enable_pwa'] ) && ! empty( $settings['enable_install_bar'] ) && ! $is_app ) {
			?>
			<div id="rmae-install-prompt" class="rmae-install-prompt" style="display:none;">
				<div class="rmae-install-content">
					<?php if ( ! empty( $settings['icon_url'] ) ) : ?>
						<img src="<?php echo esc_url( $settings['icon_url'] ); ?>" alt="<?php echo esc_attr( $settings['app_name'] ); ?>" class="rmae-install-icon" />
					<?php endif; ?>
					<div class="rmae-install-text">
						<strong><?php echo esc_html( $settings['app_name'] ); ?></strong>
						<span><?php esc_html_e( 'Install our official app for fast access', 'rico-mobile-app-exporter' ); ?></span>
					</div>
				</div>
				<div class="rmae-install-actions">
					<button type="button" id="rmae-install-btn" class="rmae-install-btn" style="background-color: <?php echo esc_attr( sanitize_hex_color( $settings['theme_color'] ) ); ?>">
						<?php esc_html_e( 'Install App', 'rico-mobile-app-exporter' ); ?>
					</button>
					<button type="button" id="rmae-install-dismiss" class="rmae-install-dismiss" aria-label="<?php esc_attr_e( 'Close', 'rico-mobile-app-exporter' ); ?>">&times;</button>
				</div>
			</div>
			<?php
		}

		do_action( 'rmae_render_app_footer_pro', $settings, $is_app );
	}
}
