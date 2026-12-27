=== Rico Mobile App Exporter for Android and iOS ===
Contributors: aiappsrico, freemius
Tags: pwa, mobile app, android, ios, capacitor
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn your WordPress site into an installable PWA and export ready-to-build Capacitor project archives (.zip) for Android and iOS.

== Description ==

**Rico Mobile App Exporter for Android and iOS** turns any WordPress or WooCommerce website into an installable Progressive Web App (PWA) and exports pre-configured **Capacitor mobile app project archives (.zip)** for **Android** and **iOS**.

Each exported ZIP archive contains a ready-to-build Capacitor project pre-filled with your Bundle ID, splash colors, all 27 auto-scaled app icon sizes, and automated GitHub Actions workflows (`build-android.yml` and `build-ios.yml`) so you can compile your signed `.apk` / `.aab` (Google Play) or `.ipa` (Apple App Store) in the cloud or locally in Android Studio / Xcode.

= Free Version Features =
* **Automatic App Icon Resizer (27 Sizes):** Upload a single 1024x1024 PNG master icon in WordPress and automatically generate 9 PWA sizes, 6 Android mipmap sizes, and 12 iOS `AppIcon.appiconset` sizes via `WP_Image_Editor` (GD / Imagick).
* **Dynamic Installable PWA:** Automatically serves `manifest.json`, `service-worker.js` with offline fallback caching, and a customizable mobile "Install App" prompt bar.
* **Android & iOS Capacitor Project ZIP Exporter:** One-click download of complete Capacitor Android and iOS source project ZIP archives, including GitHub Actions CI/CD workflow files for automated cloud compilation.
* **100% Clean Frontend (No Powered By Banner):** No public credit link or "Powered by" banner is added to your website, PWA, or exported app shell.
* **Export History Log:** Track all generated Android and iOS project exports inside WP-Admin.

= Pro Version (Separate Paid Edition via Freemius) =
An optional paid **Pro** edition is available separately and adds:
* **Native Bottom Navigation Tab-Bar:** Configure custom bottom navigation tabs (such as Home, Shop, Account, Contact) inside the mobile app shell.
* **Push Notification Integration:** Pre-configured OneSignal and Firebase Cloud Messaging (FCM) project hooks inside exported Capacitor projects.

= External Services =
* **Freemius SDK:** This plugin includes the official Freemius SDK for optional opt-in telemetry, in-dashboard account management, and optional Pro upgrades. No external requests are made during activation without explicit administrator consent.
  * Freemius Service Info: https://freemius.com
  * Freemius Terms of Use: https://freemius.com/terms/
  * Freemius Privacy Policy: https://freemius.com/privacy/

== Installation ==

1. Upload `rico-mobile-app-exporter.zip` via **Plugins > Add New > Upload Plugin** in WordPress, or install directly from the WordPress Plugin Directory.
2. Activate **Rico Mobile App Exporter for Android and iOS** through the **Plugins** screen.
3. Open **Rico App Exporter** in the WordPress admin menu, configure your App Name, Bundle ID, and 1024x1024 PNG icon, and click **Save Settings & Generate Icons**.
4. Open the **Android & iOS Export** tab to download your ready-to-build Capacitor Android (`.zip`) or iOS (`.zip`) project archive.

== Frequently Asked Questions ==

= Does this plugin directly output binary .apk, .aab, or .ipa files on my web server? =
No. Compiling native Android Gradle and iOS Xcode binaries requires JDK/Android SDK and macOS Xcode toolchains, which standard PHP web hosting servers do not have. Instead, this plugin exports a complete, pre-configured **Capacitor project archive (.zip)** with your icons, Bundle ID, and ready-to-run **GitHub Actions cloud workflows** (`.github/workflows/build-android.yml` and `build-ios.yml`) so GitHub Actions (or local Android Studio / Xcode) compiles the final `.apk`, `.aab`, or `.ipa` for you.

= Does the Free version show any "Powered by" banner to visitors? =
No. The Free version never injects any "Powered by" banner or public credit link on your website, PWA, or exported mobile app.

== Screenshots ==

1. Rico Mobile App Exporter admin dashboard — customize App Name, Short Name, Bundle ID, and view real-time mobile app preview with auto-scaled icons.

== Changelog ==

= 1.0.3 =
* Resolved Freemius WordPress.org compliance mode settings (set is_premium to false).
* Isolated Service Worker cache cleanup to plugin's own namespace (rmae-pwa-cache-) to prevent deleting external origin caches.

= 1.0.1 =
* Renamed plugin to Rico Mobile App Exporter for Android and iOS (`rico-mobile-app-exporter`) with unique `rmae_` / `RMAE_` prefixes across all classes, functions, options, hooks, and database tables.
* Clarified short and full descriptions regarding exported Capacitor project ZIP archives and GitHub Actions build workflows.
* Removed the "Powered by" banner from the Free version and moved all Pro-only code exclusively to the separate Pro package.
* Replaced inline `<script>` output with `wp_register_script()`, `wp_enqueue_script()`, and `wp_add_inline_script()`.
* Fixed `dbDelta()` table creation SQL syntax on activation (removed `IF NOT EXISTS`) and guarded Freemius SDK loading against library collisions.
* Updated `Tested up to: 7.2`.

= 1.0.0 =
* Initial release.
