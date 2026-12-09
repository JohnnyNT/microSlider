<?php
/**
 * Fired when the plugin is uninstalled (deleted from the Plugins screen).
 *
 * Removes every option the plugin created. Images stay in the Media Library.
 *
 * @package Microslider
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes the plugin options of the current site.
 */
function microslider_uninstall_site() {
	$sliders = get_option( 'microslider_ids' );

	if ( is_array( $sliders ) ) {
		foreach ( $sliders as $slider ) {
			if ( is_array( $slider ) && isset( $slider['slider_id'] ) ) {
				delete_option( 'microslider_slide_' . absint( $slider['slider_id'] ) );
			}
		}
	}

	// Options of sliders that are missing from the list for any reason.
	$last_id = absint( get_option( 'microslider_last_id' ) );
	for ( $i = 1; $i <= $last_id; $i++ ) {
		delete_option( 'microslider_slide_' . $i );
	}

	delete_option( 'microslider_ids' );
	delete_option( 'microslider_last_id' );
	delete_option( 'microslider_version' );
}

if ( is_multisite() ) {
	$microslider_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $microslider_site_ids as $microslider_site_id ) {
		switch_to_blog( $microslider_site_id );
		microslider_uninstall_site();
		restore_current_blog();
	}
} else {
	microslider_uninstall_site();
}
