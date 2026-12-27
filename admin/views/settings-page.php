<?php
/**
 * Admin Settings Page View for Rico Mobile App Exporter for Android and iOS.
 *
 * @var array $settings
 * @var bool  $is_pro
 * @var array $recent_exports
 * @var array $generated
 *
 * @package Rico_Mobile_App_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rmae_active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
?>
<div class="wrap rmae-admin-wrap">
	<div class="rmae-header">
		<div class="rmae-header-left">
			<h1>
				<span class="dashicons dashicons-smartphone"></span>
				<?php esc_html_e( 'Rico Mobile App Exporter for Android and iOS', 'rico-mobile-app-exporter' ); ?>
				<span class="rmae-badge <?php echo $is_pro ? 'rmae-badge-pro' : 'rmae-badge-free'; ?>">
					<?php echo $is_pro ? esc_html__( 'PRO ACTIVE', 'rico-mobile-app-exporter' ) : esc_html__( 'FREE EDITION', 'rico-mobile-app-exporter' ); ?>
				</span>
			</h1>
			<p class="rmae-subtitle">
				<?php esc_html_e( 'Turn your WordPress site into an installable PWA and export ready-to-build Capacitor project archives (.zip) for Android and iOS.', 'rico-mobile-app-exporter' ); ?>
			</p>
		</div>
		<div class="rmae-header-right">
			<?php if ( ! $is_pro ) : ?>
				<a href="<?php echo esc_url( rmae_fs()->get_upgrade_url() ); ?>" class="button button-primary rmae-upgrade-btn">
					<?php esc_html_e( 'Upgrade to Pro (Bottom Tab-Bar & Push Hooks)', 'rico-mobile-app-exporter' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>

	<?php
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( isset( $_GET['rmae_saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['rmae_saved'] ) ) ) :
		?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'App settings and scaled icons saved successfully!', 'rico-mobile-app-exporter' ); ?></p>
		</div>
	<?php endif; ?>

	<nav class="nav-tab-wrapper rmae-nav-tabs">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=rico-mobile-app-exporter&tab=general' ) ); ?>" class="nav-tab <?php echo 'general' === $rmae_active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( '1. App Identity & Icons', 'rico-mobile-app-exporter' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=rico-mobile-app-exporter&tab=pwa' ) ); ?>" class="nav-tab <?php echo 'pwa' === $rmae_active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( '2. PWA Settings', 'rico-mobile-app-exporter' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=rico-mobile-app-exporter&tab=export' ) ); ?>" class="nav-tab <?php echo 'export' === $rmae_active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( '3. Android & iOS Export', 'rico-mobile-app-exporter' ); ?>
		</a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=rico-mobile-app-exporter&tab=license' ) ); ?>" class="nav-tab <?php echo 'license' === $rmae_active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( '4. Status API & Pro Upgrade', 'rico-mobile-app-exporter' ); ?>
		</a>
	</nav>

	<div class="rmae-grid">
		<div class="rmae-main-col">
			<?php if ( 'export' === $rmae_active_tab ) : ?>
				<div class="rmae-card">
					<h2><?php esc_html_e( 'Export Ready-to-Build Android & iOS Capacitor Project Archives (.zip)', 'rico-mobile-app-exporter' ); ?></h2>
					<p>
						<?php esc_html_e( 'Download your pre-configured Capacitor mobile app projects. Each ZIP archive contains your Bundle ID, 27 auto-scaled app icons, splash screen colors, and automated GitHub Actions build workflows (.github/workflows/build-android.yml & build-ios.yml) to compile your signed APK/AAB or IPA in the cloud or locally.', 'rico-mobile-app-exporter' ); ?>
					</p>

					<div class="rmae-export-boxes">
						<div class="rmae-export-box">
							<h3><span class="dashicons dashicons-android"></span> <?php esc_html_e( 'Android Capacitor Project (.zip)', 'rico-mobile-app-exporter' ); ?></h3>
							<ul>
								<li><?php esc_html_e( 'Pre-filled Capacitor & Gradle config with Bundle ID:', 'rico-mobile-app-exporter' ); ?> <code><?php echo esc_html( $settings['bundle_id'] ); ?></code></li>
								<li><?php esc_html_e( 'Auto-scaled mipmap icons (48px to 512px Play Store icon)', 'rico-mobile-app-exporter' ); ?></li>
								<li><?php esc_html_e( 'Includes .github/workflows/build-android.yml for cloud APK & AAB builds', 'rico-mobile-app-exporter' ); ?></li>
							</ul>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="rmae_export_android" />
								<?php wp_nonce_field( 'rmae_export_android_nonce', 'rmae_nonce' ); ?>
								<button type="submit" class="button button-primary button-hero">
									<?php esc_html_e( 'Download Android Project (.zip)', 'rico-mobile-app-exporter' ); ?>
								</button>
							</form>
						</div>

						<div class="rmae-export-box">
							<h3><span class="dashicons dashicons-apple"></span> <?php esc_html_e( 'iOS Capacitor Project (.zip)', 'rico-mobile-app-exporter' ); ?></h3>
							<ul>
								<li><?php esc_html_e( 'Pre-filled Xcode / Capacitor config & Info.plist permissions', 'rico-mobile-app-exporter' ); ?></li>
								<li><?php esc_html_e( 'Auto-scaled AppIcon.appiconset (40px to 1024px App Store icon)', 'rico-mobile-app-exporter' ); ?></li>
								<li><?php esc_html_e( 'Includes .github/workflows/build-ios.yml (macOS runner) for cloud builds', 'rico-mobile-app-exporter' ); ?></li>
							</ul>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="rmae_export_ios" />
								<?php wp_nonce_field( 'rmae_export_ios_nonce', 'rmae_nonce' ); ?>
								<button type="submit" class="button button-primary button-hero">
									<?php esc_html_e( 'Download iOS Project (.zip)', 'rico-mobile-app-exporter' ); ?>
								</button>
							</form>
						</div>
					</div>

					<?php if ( ! empty( $recent_exports ) ) : ?>
						<h3><?php esc_html_e( 'Recent App Exports', 'rico-mobile-app-exporter' ); ?></h3>
						<table class="widefat striped">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Date', 'rico-mobile-app-exporter' ); ?></th>
									<th><?php esc_html_e( 'Platform', 'rico-mobile-app-exporter' ); ?></th>
									<th><?php esc_html_e( 'Bundle ID', 'rico-mobile-app-exporter' ); ?></th>
									<th><?php esc_html_e( 'Version', 'rico-mobile-app-exporter' ); ?></th>
									<th><?php esc_html_e( 'Edition', 'rico-mobile-app-exporter' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $recent_exports as $rmae_row ) : ?>
									<tr>
										<td><?php echo esc_html( $rmae_row['created_at'] ); ?></td>
										<td><strong><?php echo esc_html( strtoupper( $rmae_row['platform'] ) ); ?></strong></td>
										<td><code><?php echo esc_html( $rmae_row['bundle_id'] ); ?></code></td>
										<td><?php echo esc_html( $rmae_row['app_version'] ); ?></td>
										<td><?php echo ! empty( $rmae_row['is_pro'] ) ? esc_html__( 'Pro', 'rico-mobile-app-exporter' ) : esc_html__( 'Free', 'rico-mobile-app-exporter' ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>

			<?php elseif ( 'license' === $rmae_active_tab ) : ?>
				<div class="rmae-card">
					<h2><?php esc_html_e( 'App Status REST API & Optional Pro Edition', 'rico-mobile-app-exporter' ); ?></h2>
					<p>
						<?php esc_html_e( 'Your exported Android, iOS, and PWA apps synchronize live theme colors and app shell configuration from the REST endpoint below. The Free edition is 100% ad-free and never adds any "Powered by" banner on your site or apps.', 'rico-mobile-app-exporter' ); ?>
					</p>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Active Edition', 'rico-mobile-app-exporter' ); ?></th>
							<td>
								<?php if ( $is_pro ) : ?>
									<span class="rmae-status-pill rmae-status-pro"><?php esc_html_e( 'Rico Mobile App Exporter Pro Active', 'rico-mobile-app-exporter' ); ?></span>
								<?php else : ?>
									<span class="rmae-status-pill rmae-status-free"><?php esc_html_e( 'Free Edition (Clean & Ad-Free)', 'rico-mobile-app-exporter' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Live Status REST Endpoint', 'rico-mobile-app-exporter' ); ?></th>
							<td>
								<code><?php echo esc_url( rest_url( 'rmae/v1/status' ) ); ?></code>
								<p class="description">
									<a href="<?php echo esc_url( rest_url( 'rmae/v1/status' ) ); ?>" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Test Live JSON Response &rarr;', 'rico-mobile-app-exporter' ); ?>
									</a>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'PWA Web App Manifest', 'rico-mobile-app-exporter' ); ?></th>
							<td>
								<code><?php echo esc_url( home_url( '/?rmae_pwa_asset=manifest' ) ); ?></code>
							</td>
						</tr>
					</table>
				</div>

			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rmae-card">
					<input type="hidden" name="action" value="rmae_save_settings" />
					<?php wp_nonce_field( 'rmae_save_settings_nonce', 'rmae_settings_nonce' ); ?>

					<h2><?php esc_html_e( 'App Identity, Bundle ID & Automatic Icon Scaling', 'rico-mobile-app-exporter' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="rmae_app_name"><?php esc_html_e( 'App Name', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<input type="text" id="rmae_app_name" name="app_name" value="<?php echo esc_attr( $settings['app_name'] ); ?>" class="regular-text" required />
								<p class="description"><?php esc_html_e( 'Full name displayed on the Google Play Store, Apple App Store, and splash screen.', 'rico-mobile-app-exporter' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="rmae_short_name"><?php esc_html_e( 'Short Name (Home Screen)', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<input type="text" id="rmae_short_name" name="short_name" value="<?php echo esc_attr( $settings['short_name'] ); ?>" class="regular-text" maxlength="15" required />
								<p class="description"><?php esc_html_e( 'Max 12-15 characters shown under the app icon on the phone home screen.', 'rico-mobile-app-exporter' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="rmae_description"><?php esc_html_e( 'App Description', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<textarea id="rmae_description" name="description" rows="2" class="large-text"><?php echo esc_textarea( $settings['description'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="rmae_bundle_id"><?php esc_html_e( 'App Bundle ID / Package Name', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<input type="text" id="rmae_bundle_id" name="bundle_id" value="<?php echo esc_attr( $settings['bundle_id'] ); ?>" class="regular-text" placeholder="nl.company.myapp" required />
								<p class="description"><?php esc_html_e( 'Reverse-domain identifier used for Android (applicationId) and iOS (CFBundleIdentifier).', 'rico-mobile-app-exporter' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="rmae_app_version"><?php esc_html_e( 'App Version', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<input type="text" id="rmae_app_version" name="app_version" value="<?php echo esc_attr( $settings['app_version'] ); ?>" class="small-text" required />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="rmae_start_url"><?php esc_html_e( 'Start URL', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<input type="url" id="rmae_start_url" name="start_url" value="<?php echo esc_url( $settings['start_url'] ); ?>" class="regular-text" required />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="rmae_theme_color"><?php esc_html_e( 'Primary Theme Color', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<input type="color" id="rmae_theme_color" name="theme_color" value="<?php echo esc_attr( $settings['theme_color'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="rmae_background_color"><?php esc_html_e( 'Splash Background Color', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<input type="color" id="rmae_background_color" name="background_color" value="<?php echo esc_attr( $settings['background_color'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="rmae_orientation"><?php esc_html_e( 'Screen Orientation', 'rico-mobile-app-exporter' ); ?></label></th>
							<td>
								<select id="rmae_orientation" name="orientation">
									<option value="portrait" <?php selected( $settings['orientation'], 'portrait' ); ?>><?php esc_html_e( 'Portrait (Recommended)', 'rico-mobile-app-exporter' ); ?></option>
									<option value="landscape" <?php selected( $settings['orientation'], 'landscape' ); ?>><?php esc_html_e( 'Landscape', 'rico-mobile-app-exporter' ); ?></option>
									<option value="any" <?php selected( $settings['orientation'], 'any' ); ?>><?php esc_html_e( 'Any / Auto-Rotate', 'rico-mobile-app-exporter' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Master App Icon (1024x1024 PNG)', 'rico-mobile-app-exporter' ); ?></th>
							<td>
								<input type="hidden" id="rmae_icon_attachment_id" name="icon_attachment_id" value="<?php echo esc_attr( $settings['icon_attachment_id'] ); ?>" />
								<input type="url" id="rmae_icon_url" name="icon_url" value="<?php echo esc_url( $settings['icon_url'] ); ?>" class="regular-text" readonly />
								<button type="button" id="rmae-upload-icon-btn" class="button"><?php esc_html_e( 'Select / Upload Icon', 'rico-mobile-app-exporter' ); ?></button>
								<p class="description">
									<?php esc_html_e( 'Automatically scales via GD/Imagick into 9 PWA sizes, 6 Android mipmap sizes, and 12 iOS AppIcon sizes.', 'rico-mobile-app-exporter' ); ?>
								</p>
								<?php if ( ! empty( $generated['pwa'] ) ) : ?>
									<p class="rmae-icon-ok">
										&#10003; <?php
										/* translators: 1: number of PWA icons, 2: number of Android icons, 3: number of iOS icons */
										echo esc_html( sprintf( __( '%1$d PWA, %2$d Android, and %3$d iOS icon sizes generated.', 'rico-mobile-app-exporter' ), count( $generated['pwa'] ), count( $generated['android'] ), count( $generated['ios'] ) ) );
										?>
									</p>
								<?php endif; ?>
							</td>
						</tr>
					</table>

					<hr />
					<h2><?php esc_html_e( 'Progressive Web App (PWA) Options', 'rico-mobile-app-exporter' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Installable PWA', 'rico-mobile-app-exporter' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="enable_pwa" value="1" <?php checked( $settings['enable_pwa'], 1 ); ?> />
									<?php esc_html_e( 'Generate dynamic manifest.json, service-worker.js & offline fallback page', 'rico-mobile-app-exporter' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Mobile "Install App" Prompt Bar', 'rico-mobile-app-exporter' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="enable_install_bar" value="1" <?php checked( $settings['enable_install_bar'], 1 ); ?> />
									<?php esc_html_e( 'Show floating "Install App" prompt to mobile visitors', 'rico-mobile-app-exporter' ); ?>
								</label>
							</td>
						</tr>
						<?php do_action( 'rmae_render_pro_settings_fields', $settings ); ?>
					</table>

					<p class="submit">
						<button type="submit" class="button button-primary button-large">
							<?php esc_html_e( 'Save Settings & Generate Icons', 'rico-mobile-app-exporter' ); ?>
						</button>
					</p>
				</form>
			<?php endif; ?>
		</div>

		<!-- Live Phone Simulator Preview -->
		<div class="rmae-preview-col">
			<div class="rmae-phone-mockup">
				<div class="rmae-phone-notch"></div>
				<div class="rmae-phone-screen">
					<div class="rmae-sim-header" id="rmae-sim-header" style="background-color: <?php echo esc_attr( $settings['theme_color'] ); ?>;">
						<?php if ( ! empty( $settings['icon_url'] ) ) : ?>
							<img src="<?php echo esc_url( $settings['icon_url'] ); ?>" id="rmae-sim-icon" alt="" />
						<?php else : ?>
							<img src="" id="rmae-sim-icon" alt="" style="display:none;" />
						<?php endif; ?>
						<span id="rmae-sim-title"><?php echo esc_html( $settings['app_name'] ); ?></span>
					</div>
					<div class="rmae-sim-body">
						<div class="rmae-sim-card">
							<strong><?php echo esc_html( $settings['short_name'] ); ?></strong>
							<p><?php esc_html_e( 'Live Mobile App Preview (Android, iOS & PWA)', 'rico-mobile-app-exporter' ); ?></p>
						</div>
						<div class="rmae-sim-card">
							<code><?php echo esc_html( $settings['bundle_id'] ); ?></code>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
