/**
 * microSlider front end.
 *
 * Flickity starts the sliders by itself from the data-flickity attribute. This file only makes
 * lazy-loaded slides load a little ahead of time, so the next slide is ready before it is shown.
 */
( function () {
	'use strict';

	function loadNow( img ) {
		if ( img && img.getAttribute && 'lazy' === img.getAttribute( 'loading' ) ) {
			img.setAttribute( 'loading', 'eager' );
		}
	}

	function preload( flkty ) {
		var elements = [];
		var i;

		if ( 'function' === typeof flkty.getAdjacentCellElements ) {
			// Selected slide plus one slide on each side.
			elements = flkty.getAdjacentCellElements( 1 );
		} else if ( flkty.cells ) {
			for ( i = 0; i < flkty.cells.length; i++ ) {
				elements.push( flkty.cells[ i ].element );
			}
		}

		for ( i = 0; i < elements.length; i++ ) {
			loadNow( elements[ i ] );
		}
	}

	function setup() {
		var sliders, flkty, i;

		if ( ! window.Flickity || 'function' !== typeof window.Flickity.data ) {
			return;
		}

		sliders = document.querySelectorAll( '.microslider' );

		for ( i = 0; i < sliders.length; i++ ) {
			flkty = window.Flickity.data( sliders[ i ] );

			if ( ! flkty || sliders[ i ].microsliderReady ) {
				continue;
			}

			sliders[ i ].microsliderReady = true;
			preload( flkty );
			flkty.on( 'select', preload.bind( null, flkty ) );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', setup );
	} else {
		setup();
	}

	// Flickity may start after this file when scripts are deferred or delayed by an optimisation plugin.
	window.addEventListener( 'load', setup );
}() );
