<?php
/**
 * Reading and writing sliders.
 *
 * Storage (unchanged since 1.0):
 *  - option `microslider_ids`: list of array( 'slider_id' => int, 'slider_name' => string )
 *  - option `microslider_slide_{id}`: settings of one slider
 *
 * @package Microslider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data layer shared by the admin screen, the shortcode and the block.
 */
class Microslider_Sliders {

	/**
	 * Slide widths (percent) offered in the settings.
	 *
	 * @return int[]
	 */
	public static function widths() {
		return array( 100, 75, 50, 45, 40, 35, 33, 30, 25, 20, 15, 10 );
	}

	/**
	 * Slide alignments offered in the settings.
	 *
	 * @return string[]
	 */
	public static function alignments() {
		return array( 'left', 'center', 'right' );
	}

	/**
	 * Settings every slider has, with the values used when a key is missing.
	 *
	 * `microslider_align` is `right` here because that is how sliders saved by 1.0.6 and older behaved.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'microslider_images'     => '',
			'microslider_image_ids'  => '',
			'microslider_auto'       => 0,
			'microslider_fullscreen' => 'no',
			'microslider_fade'       => 'no',
			'microslider_height'     => 'no',
			'microslider_dots'       => 'no',
			'microslider_arrows'     => 'no',
			'microslider_group'      => 0,
			'microslider_width'      => 100,
			'microslider_align'      => 'right',
		);
	}

	/**
	 * Settings of a newly created slider, filled with the bundled demo images.
	 *
	 * @param int $demo_images How many demo images to add (1-3).
	 * @return array
	 */
	public static function new_slider_settings( $demo_images = 2 ) {
		$urls  = array();
		$ids   = array();
		$count = min( 3, max( 1, (int) $demo_images ) );

		for ( $i = 1; $i <= $count; $i++ ) {
			$urls[] = plugins_url( 'admin/images/demo/demo-' . $i . '.jpg', MICROSLIDER_FILE );
			$ids[]  = 0;
		}

		return array(
			'microslider_images'     => implode( ',', $urls ),
			'microslider_image_ids'  => implode( ',', $ids ),
			'microslider_auto'       => 1500,
			'microslider_fullscreen' => 'yes',
			'microslider_fade'       => 'yes',
			'microslider_height'     => 'yes',
			'microslider_dots'       => 'yes',
			'microslider_arrows'     => 'yes',
			'microslider_group'      => 0,
			'microslider_width'      => 100,
			'microslider_align'      => 'left',
		);
	}

	/**
	 * All sliders, in the order they were created.
	 *
	 * @return array[] List of array( 'slider_id' => int, 'slider_name' => string ). Empty when there are none.
	 */
	public static function get_list() {
		$stored = get_option( 'microslider_ids' );
		$list   = array();

		if ( ! is_array( $stored ) ) {
			return $list;
		}

		foreach ( $stored as $slider ) {
			if ( ! is_array( $slider ) || empty( $slider['slider_id'] ) ) {
				continue;
			}

			$list[] = array(
				'slider_id'   => absint( $slider['slider_id'] ),
				'slider_name' => isset( $slider['slider_name'] ) ? (string) $slider['slider_name'] : '',
			);
		}

		return $list;
	}

	/**
	 * Whether a slider with this ID exists.
	 *
	 * @param int $id Slider ID.
	 * @return bool
	 */
	public static function exists( $id ) {
		$id = absint( $id );

		if ( ! $id ) {
			return false;
		}

		foreach ( self::get_list() as $slider ) {
			if ( $slider['slider_id'] === $id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Name of a slider.
	 *
	 * @param int $id Slider ID.
	 * @return string|false Name, or false when the slider does not exist.
	 */
	public static function get_name( $id ) {
		$id = absint( $id );

		foreach ( self::get_list() as $slider ) {
			if ( $slider['slider_id'] === $id ) {
				return $slider['slider_name'];
			}
		}

		return false;
	}

	/**
	 * ID of the slider with this name (case-insensitive).
	 *
	 * @param string $name Slider name.
	 * @return int Slider ID, or 0 when there is no such slider.
	 */
	public static function get_id_by_name( $name ) {
		$name = trim( (string) $name );

		if ( '' === $name ) {
			return 0;
		}

		foreach ( self::get_list() as $slider ) {
			if ( 0 === strcasecmp( $slider['slider_name'], $name ) ) {
				return $slider['slider_id'];
			}
		}

		return 0;
	}

	/**
	 * Lowest existing slider ID.
	 *
	 * @return int Slider ID, or 0 when there are no sliders.
	 */
	public static function first_id() {
		$ids = wp_list_pluck( self::get_list(), 'slider_id' );

		return $ids ? min( $ids ) : 0;
	}

	/**
	 * ID for the next new slider. IDs of deleted sliders are not reused,
	 * so an old shortcode can never start showing a different slider.
	 *
	 * @return int
	 */
	public static function next_id() {
		$ids  = wp_list_pluck( self::get_list(), 'slider_id' );
		$last = absint( get_option( 'microslider_last_id' ) );

		return max( $ids ? max( $ids ) : 0, $last ) + 1;
	}

	/**
	 * Settings of one slider, with every key present.
	 *
	 * @param int $id Slider ID.
	 * @return array|false Settings, or false when the slider does not exist.
	 */
	public static function get( $id ) {
		$id = absint( $id );

		if ( ! self::exists( $id ) ) {
			return false;
		}

		$stored = get_option( 'microslider_slide_' . $id );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return self::normalize( array_merge( self::defaults(), $stored ) );
	}

	/**
	 * Images of a slider.
	 *
	 * @param array $settings Slider settings, as returned by get().
	 * @return array[] List of array( 'id' => int attachment ID or 0, 'url' => string ).
	 */
	public static function get_images( $settings ) {
		$images = array();
		$urls   = isset( $settings['microslider_images'] ) ? (string) $settings['microslider_images'] : '';
		$ids    = isset( $settings['microslider_image_ids'] ) ? (string) $settings['microslider_image_ids'] : '';

		if ( '' === $urls ) {
			return $images;
		}

		$ids = '' === $ids ? array() : explode( ',', $ids );

		foreach ( explode( ',', $urls ) as $index => $url ) {
			$url = trim( $url );

			if ( '' === $url ) {
				continue;
			}

			// Demo images: always point to the current plugin URL, also after the site address changes.
			if ( preg_match( '#/admin/images/demo/(demo-[1-3]\.jpg)$#', $url, $match ) ) {
				$url = plugins_url( 'admin/images/demo/' . $match[1], MICROSLIDER_FILE );
			}

			$images[] = array(
				'id'  => isset( $ids[ $index ] ) ? absint( $ids[ $index ] ) : 0,
				'url' => $url,
			);
		}

		return $images;
	}

	/**
	 * Makes settings safe to store and to use, whatever their source.
	 *
	 * @param array $settings Raw settings.
	 * @return array
	 */
	public static function normalize( $settings ) {
		$clean = self::defaults();

		$clean['microslider_images']    = isset( $settings['microslider_images'] ) ? (string) $settings['microslider_images'] : '';
		$clean['microslider_image_ids'] = isset( $settings['microslider_image_ids'] ) ? (string) $settings['microslider_image_ids'] : '';
		$clean['microslider_auto']      = isset( $settings['microslider_auto'] ) ? min( 600000, absint( $settings['microslider_auto'] ) ) : 0;
		$clean['microslider_group']     = isset( $settings['microslider_group'] ) ? min( 50, absint( $settings['microslider_group'] ) ) : 0;

		foreach ( array( 'fullscreen', 'fade', 'height', 'dots', 'arrows' ) as $flag ) {
			$key           = 'microslider_' . $flag;
			$clean[ $key ] = ( isset( $settings[ $key ] ) && 'yes' === $settings[ $key ] ) ? 'yes' : 'no';
		}

		$width                      = isset( $settings['microslider_width'] ) ? absint( $settings['microslider_width'] ) : 100;
		$clean['microslider_width'] = in_array( $width, self::widths(), true ) ? $width : 100;

		$align                      = isset( $settings['microslider_align'] ) ? (string) $settings['microslider_align'] : 'right';
		$clean['microslider_align'] = in_array( $align, self::alignments(), true ) ? $align : 'right';

		return $clean;
	}

	/**
	 * Saves the settings of an existing slider.
	 *
	 * @param int   $id       Slider ID.
	 * @param array $settings Settings.
	 * @return bool False when the slider does not exist.
	 */
	public static function save( $id, $settings ) {
		$id = absint( $id );

		if ( ! self::exists( $id ) ) {
			return false;
		}

		$name     = 'microslider_slide_' . $id;
		$settings = self::normalize( $settings );

		if ( false === get_option( $name ) ) {
			add_option( $name, $settings, '', false );
		} else {
			update_option( $name, $settings );
		}

		return true;
	}

	/**
	 * Creates a slider.
	 *
	 * @param string $name Slider name.
	 * @return int ID of the new slider.
	 */
	public static function create( $name ) {
		$id     = self::next_id();
		$list   = self::get_list();
		$list[] = array(
			'slider_id'   => $id,
			'slider_name' => (string) $name,
		);

		update_option( 'microslider_ids', $list );
		update_option( 'microslider_last_id', $id );

		delete_option( 'microslider_slide_' . $id );
		add_option( 'microslider_slide_' . $id, self::new_slider_settings( 2 ), '', false );

		return $id;
	}

	/**
	 * Renames a slider.
	 *
	 * @param int    $id   Slider ID.
	 * @param string $name New name.
	 * @return bool
	 */
	public static function rename( $id, $name ) {
		$id      = absint( $id );
		$name    = (string) $name;
		$list    = self::get_list();
		$changed = false;

		foreach ( $list as $index => $slider ) {
			if ( $slider['slider_id'] === $id && $slider['slider_name'] !== $name ) {
				$list[ $index ]['slider_name'] = $name;
				$changed                       = true;
			}
		}

		if ( $changed ) {
			update_option( 'microslider_ids', $list );
		}

		return $changed;
	}

	/**
	 * Deletes a slider. Images stay in the Media Library.
	 *
	 * @param int $id Slider ID.
	 * @return bool False when the slider does not exist.
	 */
	public static function delete( $id ) {
		$id = absint( $id );

		if ( ! self::exists( $id ) ) {
			return false;
		}

		$list = array();

		foreach ( self::get_list() as $slider ) {
			if ( $slider['slider_id'] !== $id ) {
				$list[] = $slider;
			}
		}

		// Remember the highest ID ever used, so it is not handed out again.
		if ( $id > absint( get_option( 'microslider_last_id' ) ) ) {
			update_option( 'microslider_last_id', $id );
		}

		update_option( 'microslider_ids', $list );
		delete_option( 'microslider_slide_' . $id );

		return true;
	}
}
