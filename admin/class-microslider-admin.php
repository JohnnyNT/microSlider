<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package Microslider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings > microSlider.
 */
class Microslider_Admin {

	/**
	 * Plugin slug.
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
	 * Hook suffix of the settings screen.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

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
	 * Adds Settings > microSlider.
	 */
	public function microslider_admin_menu() {
		$this->hook_suffix = (string) add_options_page(
			__( 'microSlider Settings', 'microslider' ),
			'microSlider',
			'manage_options',
			'microslider',
			array( $this, 'microslider_options' )
		);

		if ( $this->hook_suffix ) {
			add_action( 'load-' . $this->hook_suffix, array( $this, 'handle_actions' ) );
		}
	}

	/**
	 * Adds a Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $this->page_url() ),
			esc_html__( 'Settings', 'microslider' )
		);

		array_unshift( $links, $settings );

		return $links;
	}

	/**
	 * Loads the styles and scripts, on the microSlider settings screen only.
	 *
	 * @param string $hook Hook suffix of the current admin screen.
	 */
	public function enqueue_assets( $hook ) {
		if ( ! $this->hook_suffix || $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style( 'microslider-admin', plugin_dir_url( __FILE__ ) . 'css/microslider-admin.css', array( 'dashicons' ), $this->version );
		wp_enqueue_script( 'microslider-admin', plugin_dir_url( __FILE__ ) . 'js/microslider-admin.js', array( 'jquery', 'jquery-ui-sortable' ), $this->version, true );

		wp_localize_script(
			'microslider-admin',
			'microsliderAdmin',
			array(
				'frameTitle'    => __( 'Add Images to Slider', 'microslider' ),
				'frameButton'   => __( 'Add to slider', 'microslider' ),
				'removeImage'   => __( 'Remove image', 'microslider' ),
				'confirmDelete' => __( 'Delete this slider? Its shortcodes and blocks will stop showing it. Images stay in the Media Library.', 'microslider' ),
				'copied'        => __( 'Copied!', 'microslider' ),
			)
		);
	}

	/**
	 * URL of the settings screen.
	 *
	 * @param array $args Extra query arguments.
	 * @return string
	 */
	private function page_url( $args = array() ) {
		return add_query_arg(
			array_merge( array( 'page' => 'microslider' ), $args ),
			admin_url( 'options-general.php' )
		);
	}

	/**
	 * Sends the browser back to the settings screen after a form was handled,
	 * so that a page refresh never repeats the action.
	 *
	 * @param int    $slider_id Slider to show.
	 * @param string $message   Message code, see messages().
	 */
	private function redirect( $slider_id, $message ) {
		$args = array( 'microslider_msg' => $message );

		if ( $slider_id ) {
			$args['microslider_edit'] = absint( $slider_id );
		}

		wp_safe_redirect( $this->page_url( $args ) );
		exit;
	}

	/**
	 * Messages shown after an action.
	 *
	 * @return array[] code => array( text, notice type ).
	 */
	private function messages() {
		return array(
			'saved'     => array( __( 'Successfully saved!', 'microslider' ), 'success' ),
			'created'   => array( __( 'Slider created. It starts with demo images: replace them with your own.', 'microslider' ), 'success' ),
			'deleted'   => array( __( 'Successfully deleted!', 'microslider' ), 'success' ),
			'no_images' => array( __( 'Please select images for this slider!', 'microslider' ), 'error' ),
			'no_name'   => array( __( 'Please enter the name of the new slider!', 'microslider' ), 'error' ),
			'not_found' => array( __( 'Slider with that ID does not exist!', 'microslider' ), 'error' ),
		);
	}

	/**
	 * Handles the forms of the settings screen. Runs before any output.
	 */
	public function handle_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['submit_new_slider'] ) ) {
			check_admin_referer( 'microslider-new-nonce' );
			$this->handle_new();
		}

		if ( isset( $_POST['delete_microslider'] ) ) {
			check_admin_referer( 'microslider-delete-nonce' );
			$this->handle_delete();
		}

		if ( isset( $_POST['submit_microslider_data'] ) ) {
			check_admin_referer( 'microslider-admin-nonce' );
			$this->handle_save();
		}
	}

	/**
	 * Creates a slider.
	 */
	private function handle_new() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_actions().
		$name = isset( $_POST['microslider_new'] ) ? sanitize_text_field( wp_unslash( $_POST['microslider_new'] ) ) : '';

		if ( '' === $name ) {
			$this->redirect( $this->current_slider_id(), 'no_name' );
		}

		$this->redirect( Microslider_Sliders::create( $name ), 'created' );
	}

	/**
	 * Deletes a slider.
	 */
	private function handle_delete() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in handle_actions().
		$id = isset( $_POST['microslider_edit_id'] ) ? absint( wp_unslash( $_POST['microslider_edit_id'] ) ) : 0;

		if ( ! Microslider_Sliders::delete( $id ) ) {
			$this->redirect( 0, 'not_found' );
		}

		$this->redirect( 0, 'deleted' );
	}

	/**
	 * Saves the settings of a slider.
	 */
	private function handle_save() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in handle_actions().
		$id = isset( $_POST['microslider_edit_id'] ) ? absint( wp_unslash( $_POST['microslider_edit_id'] ) ) : 0;

		if ( ! Microslider_Sliders::exists( $id ) ) {
			$this->redirect( 0, 'not_found' );
		}

		$posted_ids  = $this->posted_list( 'microslider_image_id' );
		$posted_urls = $this->posted_list( 'microslider_image_url' );

		$urls = array();
		$ids  = array();

		foreach ( $posted_urls as $index => $url ) {
			$image_id = isset( $posted_ids[ $index ] ) ? absint( $posted_ids[ $index ] ) : 0;

			if ( $image_id && wp_attachment_is_image( $image_id ) ) {
				$url = wp_get_attachment_url( $image_id );
			} else {
				$image_id = 0;
				$url      = esc_url_raw( $url, array( 'http', 'https' ) );
			}

			if ( ! $url ) {
				continue;
			}

			// The list is stored comma-separated, as it always was.
			$urls[] = str_replace( ',', '%2C', $url );
			$ids[]  = $image_id;
		}

		if ( ! $urls ) {
			$this->redirect( $id, 'no_images' );
		}

		$settings = array(
			'microslider_images'    => implode( ',', $urls ),
			'microslider_image_ids' => implode( ',', $ids ),
			'microslider_auto'      => isset( $_POST['microslider_auto'] ) ? absint( wp_unslash( $_POST['microslider_auto'] ) ) : 0,
			'microslider_group'     => isset( $_POST['microslider_group'] ) ? absint( wp_unslash( $_POST['microslider_group'] ) ) : 0,
			'microslider_width'     => isset( $_POST['microslider_width'] ) ? absint( wp_unslash( $_POST['microslider_width'] ) ) : 100,
			'microslider_align'     => isset( $_POST['microslider_align'] ) ? sanitize_key( wp_unslash( $_POST['microslider_align'] ) ) : 'left',
		);

		foreach ( array( 'fullscreen', 'fade', 'height', 'dots', 'arrows' ) as $flag ) {
			$key              = 'microslider_' . $flag;
			$settings[ $key ] = ( isset( $_POST[ $key ] ) && 'yes' === sanitize_key( wp_unslash( $_POST[ $key ] ) ) ) ? 'yes' : 'no';
		}

		Microslider_Sliders::save( $id, $settings );

		$name = isset( $_POST['microslider_name'] ) ? sanitize_text_field( wp_unslash( $_POST['microslider_name'] ) ) : '';

		if ( '' !== $name ) {
			Microslider_Sliders::rename( $id, $name );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$this->redirect( $id, 'saved' );
	}

	/**
	 * Reads a posted list (name[]) as plain strings. The caller sanitizes each value for its use.
	 *
	 * @param string $key Field name.
	 * @return string[]
	 */
	private function posted_list( $key ) {
		$list = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified in handle_actions(); values are sanitized in handle_save().
		$raw = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : array();

		foreach ( $raw as $index => $value ) {
			$list[ $index ] = is_scalar( $value ) ? (string) $value : '';
		}

		return $list;
	}

	/**
	 * The slider being edited: the one in the URL, or the first one.
	 *
	 * @return int Slider ID, or 0 when there are no sliders.
	 */
	private function current_slider_id() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which slider to display.
		$requested = isset( $_GET['microslider_edit'] ) ? absint( wp_unslash( $_GET['microslider_edit'] ) ) : 0;

		if ( $requested && Microslider_Sliders::exists( $requested ) ) {
			return $requested;
		}

		return Microslider_Sliders::first_id();
	}

	/**
	 * Prints the settings screen.
	 */
	public function microslider_options() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page!', 'microslider' ) );
		}

		$microslider_list     = Microslider_Sliders::get_list();
		$microslider_active   = $this->current_slider_id();
		$microslider_settings = $microslider_active ? Microslider_Sliders::get( $microslider_active ) : false;
		$microslider_images   = $microslider_settings ? Microslider_Sliders::get_images( $microslider_settings ) : array();
		$microslider_name     = $microslider_active ? (string) Microslider_Sliders::get_name( $microslider_active ) : '';
		$microslider_notice   = false;
		$microslider_messages = $this->messages();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which message to display.
		$microslider_code = isset( $_GET['microslider_msg'] ) ? sanitize_key( wp_unslash( $_GET['microslider_msg'] ) ) : '';

		if ( isset( $microslider_messages[ $microslider_code ] ) ) {
			$microslider_notice = $microslider_messages[ $microslider_code ];
		}

		$microslider_links = array();

		foreach ( $microslider_list as $microslider_item ) {
			$microslider_links[ $microslider_item['slider_id'] ] = $this->page_url( array( 'microslider_edit' => $microslider_item['slider_id'] ) );
		}

		require plugin_dir_path( __FILE__ ) . 'partials/microslider-admin-display.php';
	}

	/**
	 * Whether a slider exists. Kept for code written against versions up to 1.0.6.
	 *
	 * @param int $id Slider ID.
	 * @return bool
	 */
	public function microslider_check_id( $id ) {
		return Microslider_Sliders::exists( $id );
	}
}
