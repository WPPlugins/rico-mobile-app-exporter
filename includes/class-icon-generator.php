<?php
/**
 * Automatic App Icon Resizer (PWA, Android mipmap & iOS AppIcon sizes via WP_Image_Editor / GD / Imagick).
 *
 * @package Rico_Mobile_App_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RMAE_Icon_Generator {

	/**
	 * Required PWA icon dimensions (square pixels).
	 *
	 * @return int[]
	 */
	public static function get_pwa_sizes() {
		return array( 48, 72, 96, 128, 144, 152, 192, 384, 512 );
	}

	/**
	 * Required Android mipmap dimensions.
	 *
	 * @return array<string,int>
	 */
	public static function get_android_sizes() {
		return array(
			'mipmap-mdpi'    => 48,
			'mipmap-hdpi'    => 72,
			'mipmap-xhdpi'   => 96,
			'mipmap-xxhdpi'  => 144,
			'mipmap-xxxhdpi' => 192,
			'playstore'      => 512,
		);
	}

	/**
	 * Required iOS AppIcon dimensions.
	 *
	 * @return array<string,int>
	 */
	public static function get_ios_sizes() {
		return array(
			'Icon-App-20x20@2x.png'     => 40,
			'Icon-App-20x20@3x.png'     => 60,
			'Icon-App-29x29@2x.png'     => 58,
			'Icon-App-29x29@3x.png'     => 87,
			'Icon-App-40x40@2x.png'     => 80,
			'Icon-App-40x40@3x.png'     => 120,
			'Icon-App-60x60@2x.png'     => 120,
			'Icon-App-60x60@3x.png'     => 180,
			'Icon-App-76x76@1x.png'     => 76,
			'Icon-App-76x76@2x.png'     => 152,
			'Icon-App-83.5x83.5@2x.png' => 167,
			'Icon-App-1024x1024@1x.png' => 1024,
		);
	}

	/**
	 * Get the base upload directory for generated icons.
	 *
	 * @return array{dir:string,url:string}
	 */
	public static function get_storage_dir() {
		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . 'rmae-icons';
		$url     = trailingslashit( $uploads['baseurl'] ) . 'rmae-icons';

		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
			wp_mkdir_p( $dir . '/pwa' );
			wp_mkdir_p( $dir . '/android' );
			wp_mkdir_p( $dir . '/ios' );
		}

		return array(
			'dir' => $dir,
			'url' => $url,
		);
	}

	/**
	 * Generate all PWA, Android, and iOS icon sizes from a WordPress attachment ID.
	 *
	 * @param int $attachment_id WordPress media attachment ID.
	 * @return array|WP_Error
	 */
	public static function generate_all_icons( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return new WP_Error( 'invalid_attachment', __( 'Invalid icon attachment ID.', 'rico-mobile-app-exporter' ) );
		}

		$source_path = get_attached_file( $attachment_id );
		if ( ! $source_path || ! file_exists( $source_path ) ) {
			return new WP_Error( 'file_missing', __( 'Uploaded icon file could not be found on disk.', 'rico-mobile-app-exporter' ) );
		}

		$storage   = self::get_storage_dir();
		$generated = array(
			'pwa'     => array(),
			'android' => array(),
			'ios'     => array(),
		);

		foreach ( self::get_pwa_sizes() as $size ) {
			$dest_file = $storage['dir'] . '/pwa/icon-' . $size . 'x' . $size . '.png';
			if ( self::resize_square_png( $source_path, $dest_file, $size ) ) {
				$generated['pwa'][ $size ] = $storage['url'] . '/pwa/icon-' . $size . 'x' . $size . '.png';
			}
		}

		foreach ( self::get_android_sizes() as $folder => $size ) {
			$sub_dir = $storage['dir'] . '/android/' . $folder;
			wp_mkdir_p( $sub_dir );
			$dest_file = $sub_dir . '/ic_launcher.png';
			if ( self::resize_square_png( $source_path, $dest_file, $size ) ) {
				$generated['android'][ $folder ] = $dest_file;
			}
		}

		foreach ( self::get_ios_sizes() as $filename => $size ) {
			$dest_file = $storage['dir'] . '/ios/' . $filename;
			if ( self::resize_square_png( $source_path, $dest_file, $size ) ) {
				$generated['ios'][ $filename ] = $dest_file;
			}
		}

		update_option( 'rmae_generated_icons', $generated );

		return $generated;
	}

	/**
	 * Resize an image to a square PNG of $size x $size using WP_Image_Editor (GD / Imagick).
	 *
	 * @param string $source_path Source file path.
	 * @param string $dest_path   Destination PNG path.
	 * @param int    $size        Width and height in pixels.
	 * @return bool
	 */
	public static function resize_square_png( $source_path, $dest_path, $size ) {
		$editor = wp_get_image_editor( $source_path );
		if ( is_wp_error( $editor ) ) {
			return copy( $source_path, $dest_path );
		}

		$editor->resize( $size, $size, true );
		$saved = $editor->save( $dest_path, 'image/png' );

		return ! is_wp_error( $saved );
	}
}
