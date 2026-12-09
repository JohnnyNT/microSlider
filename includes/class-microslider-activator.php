<?php
/**
 * Activation and data upgrades.
 *
 * @package Microslider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the default data and upgrades data saved by older versions.
 */
class Microslider_Activator {

	/**
	 * Runs on plugin activation.
	 *
	 * @param bool $network_wide Whether the plugin is being activated network-wide.
	 */
	public static function activate( $network_wide = false ) {
		// On a network-wide activation every site is prepared on its first request, by maybe_upgrade().
		unset( $network_wide );
		self::maybe_upgrade();
	}

	/**
	 * Prepares the data of the current site: first install or upgrade from an older version.
	 *
	 * Hooked to `init`, because an update does not fire the activation hook.
	 */
	public static function maybe_upgrade() {
		$stored = get_option( 'microslider_version', '' );

		if ( MICROSLIDER_VERSION === $stored ) {
			return;
		}

		if ( false === get_option( 'microslider_ids' ) ) {
			self::install_defaults();
		} elseif ( '' === $stored || version_compare( $stored, '1.0.7', '<' ) ) {
			self::upgrade_to_107();
		}

		update_option( 'microslider_version', MICROSLIDER_VERSION );
	}

	/**
	 * Creates the demo slider on a fresh install.
	 */
	private static function install_defaults() {
		add_option(
			'microslider_ids',
			array(
				array(
					'slider_id'   => 1,
					'slider_name' => 'First one',
				),
			)
		);

		if ( false === get_option( 'microslider_slide_1' ) ) {
			add_option( 'microslider_slide_1', Microslider_Sliders::new_slider_settings( 3 ), '', false );
		}

		update_option( 'microslider_last_id', 1 );
	}

	/**
	 * Upgrades sliders saved by 1.0.6 and older.
	 *
	 * Nothing is removed: the image URLs stay where they were and the sliders keep looking the same.
	 * Media Library IDs are added next to the URLs, so that images get srcset, sizes and alt text.
	 */
	private static function upgrade_to_107() {
		$max_id = 0;

		foreach ( Microslider_Sliders::get_list() as $slider ) {
			$id      = $slider['slider_id'];
			$max_id  = max( $max_id, $id );
			$name    = 'microslider_slide_' . $id;
			$options = get_option( $name );

			if ( ! is_array( $options ) ) {
				continue;
			}

			if ( ! isset( $options['microslider_image_ids'] ) ) {
				$ids  = array();
				$urls = isset( $options['microslider_images'] ) ? explode( ',', (string) $options['microslider_images'] ) : array();

				foreach ( $urls as $url ) {
					$url   = trim( $url );
					$ids[] = '' === $url ? 0 : absint( attachment_url_to_postid( $url ) );
				}

				$options['microslider_image_ids'] = implode( ',', $ids );
			}

			// Older versions always aligned slides to the right edge. Keep that for existing sliders.
			if ( ! isset( $options['microslider_align'] ) ) {
				$options['microslider_align'] = 'right';
			}

			update_option( $name, $options );

			if ( function_exists( 'wp_set_option_autoload' ) ) {
				wp_set_option_autoload( $name, false );
			}
		}

		if ( $max_id > absint( get_option( 'microslider_last_id' ) ) ) {
			update_option( 'microslider_last_id', $max_id );
		}
	}
}
