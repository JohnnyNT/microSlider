<?php
/**
 * The core plugin class.
 *
 * @package Microslider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the dependencies and registers the admin and public hooks.
 */
class Microslider {

	/**
	 * Hook loader.
	 *
	 * @var Microslider_Loader
	 */
	protected $loader;

	/**
	 * Plugin slug, used as the main script and style handle.
	 *
	 * @var string
	 */
	protected $plugin_name;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Sets everything up.
	 */
	public function __construct() {
		$this->version     = defined( 'MICROSLIDER_VERSION' ) ? MICROSLIDER_VERSION : '1.0.7';
		$this->plugin_name = 'microslider';

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();
	}

	/**
	 * Loads the classes the plugin is made of.
	 */
	private function load_dependencies() {
		$dir = plugin_dir_path( __DIR__ );

		require_once $dir . 'includes/class-microslider-loader.php';
		require_once $dir . 'admin/class-microslider-admin.php';
		require_once $dir . 'public/class-microslider-public.php';

		$this->loader = new Microslider_Loader();
	}

	/**
	 * Hooks of the settings screen.
	 */
	private function define_admin_hooks() {
		$plugin_admin = new Microslider_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_menu', $plugin_admin, 'microslider_admin_menu' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_assets' );
		$this->loader->add_filter( 'plugin_action_links_' . plugin_basename( MICROSLIDER_FILE ), $plugin_admin, 'action_links' );
	}

	/**
	 * Hooks of the front end, the shortcode and the block.
	 */
	private function define_public_hooks() {
		$plugin_public = new Microslider_Public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'init', 'Microslider_Activator', 'maybe_upgrade', 5 );
		$this->loader->add_action( 'init', $plugin_public, 'register_shortcodes' );
		$this->loader->add_action( 'init', $plugin_public, 'register_block' );
		$this->loader->add_action( 'init', $plugin_public, 'register_assets' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'maybe_enqueue_assets' );
		$this->loader->add_action( 'enqueue_block_editor_assets', $plugin_public, 'enqueue_block_editor_data' );
	}

	/**
	 * Registers all hooks with WordPress.
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * Plugin slug.
	 *
	 * @return string
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * Hook loader.
	 *
	 * @return Microslider_Loader
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Plugin version.
	 *
	 * @return string
	 */
	public function get_version() {
		return $this->version;
	}
}
