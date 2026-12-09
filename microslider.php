<?php
/**
 * Plugin Name:       microSlider
 * Plugin URI:        https://dzoni.net/microslider
 * Description:       Fast and simple image slider. Create as many sliders as you need and place them with the [microslider] shortcode or the microSlider block.
 * Version:           1.0.7
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * Author:            Nikola Tomic
 * Author URI:        https://dzoni.net/
 * License:           GPLv3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       microslider
 * Domain Path:       /languages
 *
 * @package Microslider
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'MICROSLIDER_VERSION', '1.0.7' );
define( 'MICROSLIDER_FILE', __FILE__ );

require_once plugin_dir_path( __FILE__ ) . 'includes/class-microslider-sliders.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-microslider-activator.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-microslider.php';

/**
 * Runs on plugin activation.
 *
 * @param bool $network_wide Whether the plugin is being activated network-wide.
 */
function microslider_activate( $network_wide = false ) {
	Microslider_Activator::activate( $network_wide );
}
register_activation_hook( __FILE__, 'microslider_activate' );

/**
 * Starts the plugin.
 */
function microslider_run() {
	$plugin = new Microslider();
	$plugin->run();
}
microslider_run();
