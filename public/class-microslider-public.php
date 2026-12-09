<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @package Microslider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode, block and front-end assets.
 */
class Microslider_Public {

	/**
	 * Plugin slug, used as the main script and style handle.
	 *
	 * @var string
	 */
	private $plugin_name;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * How many sliders were printed on this page (used for unique HTML IDs).
	 *
	 * @var int
	 */
	private $instances = 0;

	/**
	 * Constructor.
	 *
	 * @param string $plugin_name Plugin slug.
	 * @param string $version     Plugin version.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Registers the styles and scripts. They are only loaded on pages that show a slider.
	 *
	 * Hooked to `init`, because block themes render the content before `wp_enqueue_scripts`.
	 */
	public function register_assets() {
		$css = plugin_dir_url( __FILE__ ) . 'css/';
		$js  = plugin_dir_url( __FILE__ ) . 'js/';

		wp_register_style( 'microslider_flickity_css', $css . 'flickity.min.css', array(), '2.3.0' );
		wp_register_style( 'microslider_flickity_fullscreen_css', $css . 'fullscreen.css', array( 'microslider_flickity_css' ), '1.1.1' );
		wp_register_style( 'microslider_flickity_fade_css', $css . 'flickity-fade.css', array( 'microslider_flickity_css' ), '1.0.0' );
		wp_register_style(
			$this->plugin_name,
			$css . 'microslider-public.css',
			array( 'microslider_flickity_css', 'microslider_flickity_fullscreen_css', 'microslider_flickity_fade_css' ),
			$this->version
		);

		wp_register_script( 'microslider_flickity_js', $js . 'flickity.pkgd.min.js', array(), '2.3.0', true );
		wp_register_script( 'microslider_flickity_fullscreen_js', $js . 'fullscreen.js', array( 'microslider_flickity_js' ), '1.1.1', true );
		wp_register_script( 'microslider_flickity_fade_js', $js . 'flickity-fade.js', array( 'microslider_flickity_js' ), '1.0.0', true );
		wp_register_script(
			$this->plugin_name,
			$js . 'microslider-public.js',
			array( 'microslider_flickity_js', 'microslider_flickity_fullscreen_js', 'microslider_flickity_fade_js' ),
			$this->version,
			true
		);
	}

	/**
	 * Loads the assets in the head when the posts of the current page contain a slider.
	 */
	public function maybe_enqueue_assets() {
		if ( $this->page_has_slider() ) {
			$this->enqueue_assets();
		}
	}

	/**
	 * Loads the styles and scripts on the current page.
	 */
	public function enqueue_assets() {
		wp_enqueue_style( $this->plugin_name );
		wp_enqueue_script( $this->plugin_name );
	}

	/**
	 * Whether the posts of the current page contain the shortcode or the block.
	 *
	 * When this returns true the stylesheets are printed in the head. Sliders placed elsewhere
	 * (widgets, templates, page builders) are detected when they are rendered, and their
	 * stylesheets are printed in the footer.
	 *
	 * @return bool
	 */
	private function page_has_slider() {
		/**
		 * Filters whether the slider assets are loaded on every page, as versions up to 1.0.6 did.
		 *
		 * @since 1.0.7
		 *
		 * @param bool $everywhere Default false.
		 */
		if ( apply_filters( 'microslider_load_assets_everywhere', false ) ) {
			return true;
		}

		global $wp_query;

		if ( empty( $wp_query->posts ) || ! is_array( $wp_query->posts ) ) {
			return false;
		}

		foreach ( $wp_query->posts as $post ) {
			if ( ! isset( $post->post_content ) ) {
				continue;
			}

			if ( has_shortcode( $post->post_content, 'microslider' ) || has_block( 'microslider/slider', $post ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Registers the [microslider] shortcode.
	 */
	public function register_shortcodes() {
		add_shortcode( 'microslider', array( $this, 'microslider_shortcode' ) );
	}

	/**
	 * Renders the [microslider] shortcode.
	 *
	 * [microslider id="3"] shows slider 3. Without an ID the slider is looked up by `name`,
	 * and when that is missing too, the first slider is shown.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Not used.
	 * @return string
	 */
	public function microslider_shortcode( $atts, $content = null ) {
		unset( $content );

		$atts = shortcode_atts(
			array(
				'id'   => 0,
				'name' => '',
			),
			$atts,
			'microslider'
		);

		$slider_id = absint( $atts['id'] );

		if ( ! $slider_id ) {
			$slider_id = Microslider_Sliders::get_id_by_name( $atts['name'] );
		}

		if ( ! $slider_id ) {
			$slider_id = Microslider_Sliders::first_id();
		}

		return $this->render( $slider_id );
	}

	/**
	 * Builds the HTML of one slider.
	 *
	 * @param int $slider_id Slider ID.
	 * @return string
	 */
	public function render( $slider_id ) {
		$slider_id = absint( $slider_id );
		$options   = Microslider_Sliders::get( $slider_id );

		if ( false === $options ) {
			return $this->not_found( $slider_id );
		}

		$images = Microslider_Sliders::get_images( $options );

		if ( ! $images ) {
			return '';
		}

		$this->enqueue_assets();
		++$this->instances;

		$auto  = (int) $options['microslider_auto'];
		$group = (int) $options['microslider_group'];
		$width = (int) $options['microslider_width'];

		$flickity = array(
			'imagesLoaded'    => true,
			'cellAlign'       => $options['microslider_align'],
			'wrapAround'      => true,
			'autoPlay'        => $auto > 0 ? $auto : false,
			'fullscreen'      => 'yes' === $options['microslider_fullscreen'],
			'fade'            => 'yes' === $options['microslider_fade'],
			'adaptiveHeight'  => 'yes' === $options['microslider_height'],
			'pageDots'        => 'yes' === $options['microslider_dots'],
			'prevNextButtons' => 'yes' === $options['microslider_arrows'],
			'groupCells'      => $group > 0 ? $group : false,
		);

		/**
		 * Filters the Flickity options of a slider.
		 *
		 * @since 1.0.7
		 *
		 * @param array $flickity  Options, see https://flickity.metafizzy.co/options.html
		 * @param int   $slider_id Slider ID.
		 */
		$flickity = apply_filters( 'microslider_flickity_options', $flickity, $slider_id );

		/**
		 * Filters the accessible name of the slider region.
		 *
		 * @since 1.0.7
		 *
		 * @param string $label     Default "Image slider".
		 * @param int    $slider_id Slider ID.
		 */
		$label = apply_filters( 'microslider_aria_label', __( 'Image slider', 'microslider' ), $slider_id );

		// `carousel` and `carousel-image` are the class names used up to 1.0.6; they stay for existing custom CSS.
		$html = sprintf(
			'<div id="%1$s" class="microslider microslider-%2$d carousel" role="region" aria-roledescription="carousel" aria-label="%3$s" data-flickity="%4$s">',
			esc_attr( 'microslider-' . $slider_id . '-' . $this->instances ),
			$slider_id,
			esc_attr( $label ),
			esc_attr( wp_json_encode( $flickity ) )
		);

		foreach ( $images as $index => $image ) {
			$html .= $this->image_html( $image, $index, $width, $slider_id );
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Builds one slide.
	 *
	 * Media Library images get srcset, sizes, dimensions and their alt text. Images that are only
	 * known by URL (demo images, images removed from the library) are printed as plain <img>.
	 * Every image except the first is lazy-loaded.
	 *
	 * @param array $image     array( 'id' => int, 'url' => string ).
	 * @param int   $index     Position in the slider, from 0.
	 * @param int   $width     Slide width in percent.
	 * @param int   $slider_id Slider ID.
	 * @return string
	 */
	private function image_html( $image, $index, $width, $slider_id ) {
		$class = 'microslider-image carousel-image ' . sanitize_html_class( 'microslider_single_' . $width );
		$lazy  = $index > 0;

		if ( $image['id'] && wp_attachment_is_image( $image['id'] ) ) {
			/**
			 * Filters the image size used for the slides.
			 *
			 * @since 1.0.7
			 *
			 * @param string|int[] $size      Default 'full'. The browser picks a smaller file from srcset when it can.
			 * @param int          $slider_id Slider ID.
			 */
			$size = apply_filters( 'microslider_image_size', 'full', $slider_id );
			$src  = wp_get_attachment_image_src( $image['id'], $size );

			if ( $src ) {
				// Built by hand instead of wp_get_attachment_image(): themes filter that function's
				// attributes (Twenty Twenty-One adds inline sizes) and that breaks the slide layout.
				$html = sprintf( '<img class="%1$s" src="%2$s"', esc_attr( $class ), esc_url( $src[0] ) );

				if ( $src[1] && $src[2] ) {
					$html .= sprintf( ' width="%1$d" height="%2$d"', $src[1], $src[2] );
				}

				$srcset = wp_get_attachment_image_srcset( $image['id'], $size );

				if ( $srcset ) {
					if ( $width < 100 ) {
						// Slides are $width percent wide, but never narrower than 150px (see microslider-public.css).
						$sizes = sprintf( '(max-width: %1$dpx) 150px, %2$dvw', (int) ceil( 15000 / $width ), $width );
					} else {
						$sizes = wp_get_attachment_image_sizes( $image['id'], $size );
					}

					$html .= sprintf( ' srcset="%1$s" sizes="%2$s"', esc_attr( $srcset ), esc_attr( $sizes ? $sizes : '100vw' ) );
				}

				$alt = trim( wp_strip_all_tags( (string) get_post_meta( $image['id'], '_wp_attachment_image_alt', true ) ) );

				return $html . sprintf( ' alt="%1$s"%2$s decoding="async" />', esc_attr( $alt ), $lazy ? ' loading="lazy"' : '' );
			}
		}

		return sprintf(
			'<img class="%1$s" src="%2$s" alt=""%3$s decoding="async" />',
			esc_attr( $class ),
			esc_url( $image['url'] ),
			$lazy ? ' loading="lazy"' : ''
		);
	}

	/**
	 * Message shown in place of a slider that does not exist. Visitors see nothing.
	 *
	 * @param int $slider_id Requested slider ID.
	 * @return string
	 */
	private function not_found( $slider_id ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}

		$this->enqueue_assets();

		if ( ! $slider_id ) {
			$message = __( 'microSlider: there are no sliders yet. Create one in Settings > microSlider.', 'microslider' );
		} else {
			/* translators: %d: slider ID */
			$message = sprintf( __( 'Slider with ID %d is not found', 'microslider' ), $slider_id );
		}

		return '<div class="microslider_not_found">' . esc_html( $message ) . '</div>';
	}

	/**
	 * Registers the microSlider block.
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'microslider-block-editor',
			plugins_url( 'admin/js/microslider-block.js', MICROSLIDER_FILE ),
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ),
			$this->version,
			true
		);
		wp_set_script_translations( 'microslider-block-editor', 'microslider' );

		register_block_type(
			'microslider/slider',
			array(
				'api_version'     => version_compare( get_bloginfo( 'version' ), '6.3', '>=' ) ? 3 : 2,
				'title'           => __( 'microSlider', 'microslider' ),
				'description'     => __( 'Shows one of your microSlider image sliders.', 'microslider' ),
				'category'        => 'media',
				'icon'            => 'images-alt2',
				'keywords'        => array( 'slider', 'carousel', 'gallery' ),
				'attributes'      => array(
					'id' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
				'editor_script'   => 'microslider-block-editor',
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Renders the block on the front end.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		$slider_id = isset( $attributes['id'] ) ? absint( $attributes['id'] ) : 0;

		if ( ! $slider_id ) {
			$slider_id = Microslider_Sliders::first_id();
		}

		$html = $this->render( $slider_id );

		if ( '' === $html ) {
			return '';
		}

		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Hands the list of sliders to the block editor.
	 */
	public function enqueue_block_editor_data() {
		if ( ! wp_script_is( 'microslider-block-editor', 'registered' ) ) {
			return;
		}

		$sliders = array();

		foreach ( Microslider_Sliders::get_list() as $slider ) {
			$settings = Microslider_Sliders::get( $slider['slider_id'] );
			$images   = $settings ? Microslider_Sliders::get_images( $settings ) : array();
			$thumbs   = array();

			foreach ( array_slice( $images, 0, 8 ) as $image ) {
				$thumb = $image['id'] ? wp_get_attachment_image_url( $image['id'], 'thumbnail' ) : '';

				$thumbs[] = esc_url_raw( $thumb ? $thumb : $image['url'] );
			}

			$sliders[] = array(
				'id'     => $slider['slider_id'],
				'name'   => $slider['slider_name'],
				'count'  => count( $images ),
				'thumbs' => $thumbs,
			);
		}

		$data = array(
			'sliders'     => $sliders,
			'settingsUrl' => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=microslider' ) : '',
		);

		wp_add_inline_script( 'microslider-block-editor', 'window.microsliderBlock = ' . wp_json_encode( $data ) . ';', 'before' );
	}
}
