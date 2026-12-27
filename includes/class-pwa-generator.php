<?php
/**
 * Dynamic PWA Generator (manifest.json, service-worker.js, offline fallback & enqueued SW script).
 *
 * @package Rico_Mobile_App_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RMAE_PWA_Generator {

	/**
	 * Initialize PWA hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve_pwa_assets' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'output_head_tags' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_service_worker_loader' ) );
	}

	/**
	 * Add rewrite rules for manifest.json and service-worker.js.
	 */
	public static function add_rewrite_rules() {
		add_rewrite_rule( '^rmae-manifest\.json$', 'index.php?rmae_pwa_asset=manifest', 'top' );
		add_rewrite_rule( '^rmae-service-worker\.js$', 'index.php?rmae_pwa_asset=sw', 'top' );
		add_rewrite_rule( '^rmae-offline\.html$', 'index.php?rmae_pwa_asset=offline', 'top' );
	}

	/**
	 * Register custom query var.
	 *
	 * @param array $vars Existing query vars.
	 * @return array
	 */
	public static function register_query_vars( $vars ) {
		$vars[] = 'rmae_pwa_asset';
		return $vars;
	}

	/**
	 * Output PWA meta tags and manifest link in <head> (no raw <script> tags).
	 */
	public static function output_head_tags() {
		$settings = RMAE_Plugin::get_settings();
		if ( empty( $settings['enable_pwa'] ) ) {
			return;
		}

		$manifest_url = home_url( '/?rmae_pwa_asset=manifest' );
		$theme_color  = sanitize_hex_color( $settings['theme_color'] );
		$app_name     = sanitize_text_field( $settings['app_name'] );
		$icon_url     = ! empty( $settings['icon_url'] ) ? esc_url( $settings['icon_url'] ) : '';

		echo '<link rel="manifest" href="' . esc_url( $manifest_url ) . '" />' . "\n";
		echo '<meta name="theme-color" content="' . esc_attr( $theme_color ? $theme_color : '#2563eb' ) . '" />' . "\n";
		echo '<meta name="apple-mobile-web-app-capable" content="yes" />' . "\n";
		echo '<meta name="mobile-web-app-capable" content="yes" />' . "\n";
		echo '<meta name="apple-mobile-web-app-status-bar-style" content="default" />' . "\n";
		echo '<meta name="apple-mobile-web-app-title" content="' . esc_attr( $app_name ) . '" />' . "\n";

		if ( $icon_url ) {
			echo '<link rel="apple-touch-icon" href="' . esc_url( $icon_url ) . '" />' . "\n";
		}
	}

	/**
	 * Enqueue Service Worker registration via wp_register_script / wp_enqueue_script / wp_add_inline_script.
	 */
	public static function enqueue_service_worker_loader() {
		$settings = RMAE_Plugin::get_settings();
		if ( empty( $settings['enable_pwa'] ) ) {
			return;
		}

		$sw_url = home_url( '/?rmae_pwa_asset=sw' );
		wp_register_script( 'rmae-sw-register', false, array(), RMAE_VERSION, true );
		wp_enqueue_script( 'rmae-sw-register' );
		wp_add_inline_script(
			'rmae-sw-register',
			'if ("serviceWorker" in navigator) { window.addEventListener("load", function() { navigator.serviceWorker.register(' . wp_json_encode( $sw_url ) . ').catch(function(){}); }); }'
		);
	}

	/**
	 * Serve dynamic manifest.json, service-worker.js, or offline fallback page.
	 */
	public static function serve_pwa_assets() {
		$asset = get_query_var( 'rmae_pwa_asset' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $asset ) && isset( $_GET['rmae_pwa_asset'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$asset = sanitize_key( wp_unslash( $_GET['rmae_pwa_asset'] ) );
		}

		if ( empty( $asset ) ) {
			return;
		}

		$settings = RMAE_Plugin::get_settings();

		if ( 'manifest' === $asset ) {
			self::serve_manifest( $settings );
		} elseif ( 'sw' === $asset ) {
			self::serve_service_worker();
		} elseif ( 'offline' === $asset ) {
			self::serve_offline_page( $settings );
		}
	}

	/**
	 * Output dynamic Web App Manifest JSON.
	 *
	 * @param array $settings Plugin settings.
	 */
	private static function serve_manifest( $settings ) {
		$generated_icons = get_option( 'rmae_generated_icons', array() );
		$icons           = array();

		if ( ! empty( $generated_icons['pwa'] ) && is_array( $generated_icons['pwa'] ) ) {
			foreach ( $generated_icons['pwa'] as $size => $url ) {
				$icons[] = array(
					'src'     => esc_url_raw( $url ),
					'sizes'   => intval( $size ) . 'x' . intval( $size ),
					'type'    => 'image/png',
					'purpose' => 'any maskable',
				);
			}
		} elseif ( ! empty( $settings['icon_url'] ) ) {
			$icons[] = array(
				'src'     => esc_url_raw( $settings['icon_url'] ),
				'sizes'   => '512x512',
				'type'    => 'image/png',
				'purpose' => 'any maskable',
			);
		}

		$manifest = array(
			'name'             => sanitize_text_field( $settings['app_name'] ),
			'short_name'       => sanitize_text_field( $settings['short_name'] ),
			'description'      => sanitize_text_field( $settings['description'] ),
			'start_url'        => esc_url_raw( add_query_arg( 'rmae_app', '1', $settings['start_url'] ) ),
			'scope'            => esc_url_raw( home_url( '/' ) ),
			'display'          => 'standalone',
			'orientation'      => sanitize_text_field( $settings['orientation'] ),
			'theme_color'      => sanitize_hex_color( $settings['theme_color'] ),
			'background_color' => sanitize_hex_color( $settings['background_color'] ),
			'icons'            => $icons,
		);

		nocache_headers();
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Output dynamic Service Worker JS with offline caching & fallback.
	 */
	private static function serve_service_worker() {
		$cache_name  = 'rmae-pwa-cache-v' . sanitize_key( RMAE_VERSION );
		$offline_url = home_url( '/?rmae_pwa_asset=offline' );
		$home_url    = home_url( '/' );

		nocache_headers();
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: /' );

		echo 'const CACHE_NAME = ' . wp_json_encode( $cache_name ) . ";\n";
		echo 'const OFFLINE_URL = ' . wp_json_encode( $offline_url ) . ";\n";
		echo 'const PRECACHE_URLS = [OFFLINE_URL, ' . wp_json_encode( $home_url ) . "];\n\n";
		?>
self.addEventListener('install', function(event) {
	event.waitUntil(
		caches.open(CACHE_NAME).then(function(cache) {
			return cache.addAll(PRECACHE_URLS);
		}).then(function() {
			return self.skipWaiting();
		})
	);
});

self.addEventListener('activate', function(event) {
	event.waitUntil(
		caches.keys().then(function(keys) {
			return Promise.all(
				keys.map(function(key) {
					if (key.indexOf('rmae-pwa-cache-') === 0 && key !== CACHE_NAME) {
						return caches.delete(key);
					}
				})
			);
		}).then(function() {
			return self.clients.claim();
		})
	);
});

self.addEventListener('fetch', function(event) {
	if (event.request.mode === 'navigate') {
		event.respondWith(
			fetch(event.request).catch(function() {
				return caches.match(OFFLINE_URL);
			})
		);
		return;
	}
	event.respondWith(
		caches.match(event.request).then(function(response) {
			return response || fetch(event.request);
		})
	);
});
		<?php
		exit;
	}

	/**
	 * Serve clean offline fallback HTML page.
	 *
	 * @param array $settings Plugin settings.
	 */
	private static function serve_offline_page( $settings ) {
		$app_name    = sanitize_text_field( $settings['app_name'] );
		$theme_color = sanitize_hex_color( $settings['theme_color'] );
		$btn_color   = $theme_color ? $theme_color : '#2563eb';
		header( 'Content-Type: text/html; charset=utf-8' );
		?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?php echo esc_html( $app_name ); ?> - Offline</title>
	<style>
		body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #f8fafc; color: #0f172a; text-align: center; padding: 24px; }
		.rmae-offline-card { background: #fff; padding: 36px 28px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); max-width: 400px; width: 100%; }
		.rmae-offline-card h1 { font-size: 22px; margin: 0 0 12px; }
		.rmae-offline-card p { font-size: 15px; color: #475569; margin: 0 0 24px; line-height: 1.5; }
		.rmae-btn { display: inline-block; background: <?php echo esc_attr( $btn_color ); ?>; color: #fff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer; }
	</style>
</head>
<body>
	<div class="rmae-offline-card">
		<h1><?php echo esc_html( $app_name ); ?></h1>
		<p><?php esc_html_e( 'You are currently offline. Please check your internet connection and try again.', 'rico-mobile-app-exporter' ); ?></p>
		<button class="rmae-btn" onclick="window.location.reload();"><?php esc_html_e( 'Retry Connection', 'rico-mobile-app-exporter' ); ?></button>
	</div>
</body>
</html>
		<?php
		exit;
	}
}
