/**
 * microSlider settings screen.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var l10n = window.microsliderAdmin || {};
		var $preview = $( '#microslider_sliders_preview' );
		var frame;

		// One image tile: thumbnail, hidden fields that are saved, remove button.
		function addTile( id, url, thumb ) {
			var $tile = $( '<li class="microslider_upload"></li>' );

			$( '<img class="microslider_upload_image" alt="" />' ).attr( 'src', thumb || url ).appendTo( $tile );
			$( '<input type="hidden" name="microslider_image_id[]" />' ).val( id || 0 ).appendTo( $tile );
			$( '<input type="hidden" name="microslider_image_url[]" />' ).val( url ).appendTo( $tile );
			$( '<button type="button" class="microslider_image_remove"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>' )
				.attr( 'aria-label', l10n.removeImage || 'Remove image' )
				.appendTo( $tile );

			$preview.append( $tile );
		}

		// Add images from the Media Library.
		$( '#microslider_upload' ).on( 'click', function ( e ) {
			e.preventDefault();

			if ( ! frame ) {
				frame = wp.media( {
					title: l10n.frameTitle || 'Add Images to Slider',
					button: { text: l10n.frameButton || 'Add to slider' },
					library: { type: 'image' },
					multiple: 'add'
				} );

				frame.on( 'select', function () {
					frame.state().get( 'selection' ).each( function ( attachment ) {
						var data = attachment.toJSON();
						var thumb = data.sizes && data.sizes.medium ? data.sizes.medium.url : data.url;

						addTile( data.id, data.url, thumb );
					} );
				} );
			}

			frame.open();
		} );

		// Remove an image.
		$preview.on( 'click', '.microslider_image_remove', function () {
			var $tile = $( this ).closest( '.microslider_upload' );
			var $next = $tile.next().length ? $tile.next() : $tile.prev();

			$tile.remove();

			if ( $next.length ) {
				$next.find( '.microslider_image_remove' ).trigger( 'focus' );
			} else {
				$( '#microslider_upload' ).trigger( 'focus' );
			}
		} );

		// Drag to reorder. The order of the tiles is the order that is saved.
		if ( $.fn.sortable && $preview.length ) {
			$preview.sortable( {
				items: '> .microslider_upload',
				placeholder: 'microslider_upload microslider_upload_placeholder',
				forcePlaceholderSize: true,
				tolerance: 'pointer',
				cursor: 'move'
			} );
		}

		// "Add new slider" form.
		$( '#microslider_add_new_button' ).on( 'click', function () {
			$( '#microslider_add_new_form' ).addClass( 'microslider_add_new_open' );
			$( this ).attr( 'aria-expanded', 'true' ).hide();
			$( '#microslider_new' ).trigger( 'focus' );
		} );

		// Copy the shortcode.
		$( '#microslider_clipboard' ).on( 'click', function () {
			var field = document.getElementById( 'microslider_shortcode_field' );
			var $status = $( '#microslider_clipboard_status' );

			function done() {
				$status.text( l10n.copied || 'Copied!' );
				window.setTimeout( function () {
					$status.text( '' );
				}, 2000 );
			}

			if ( ! field ) {
				return;
			}

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( field.value ).then( done, function () {
					field.select();
				} );
				return;
			}

			// Older browsers, and pages that are not served over HTTPS.
			field.select();

			try {
				if ( document.execCommand( 'copy' ) ) {
					done();
				}
			} catch ( err ) {
				// The shortcode stays selected, so it can be copied by hand.
			}
		} );

		// Ask before deleting a slider.
		$( '#microslider_delete_form' ).on( 'submit', function ( e ) {
			if ( ! window.confirm( l10n.confirmDelete || 'Delete this slider?' ) ) {
				e.preventDefault();
			}
		} );
	} );
}( jQuery ) );
