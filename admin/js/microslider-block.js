/**
 * microSlider block (editor side). Plain JavaScript on purpose: no build step is needed.
 * The front end is rendered in PHP, by the same code as the [microslider] shortcode.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var blockEditor = wp.blockEditor || {};
	var components = wp.components;
	var data = window.microsliderBlock || { sliders: [], settingsUrl: '' };

	function findSlider( id ) {
		var i;

		for ( i = 0; i < data.sliders.length; i++ ) {
			if ( data.sliders[ i ].id === id ) {
				return data.sliders[ i ];
			}
		}

		return null;
	}

	function edit( props ) {
		var blockProps = blockEditor.useBlockProps ? blockEditor.useBlockProps() : {};
		var id = parseInt( props.attributes.id, 10 ) || 0;
		var slider = id ? findSlider( id ) : ( data.sliders[ 0 ] || null );
		var options = [ { value: 0, label: __( 'First slider', 'microslider' ) } ];
		var children = [];
		var i;

		for ( i = 0; i < data.sliders.length; i++ ) {
			options.push( {
				value: data.sliders[ i ].id,
				/* translators: 1: slider name, 2: slider ID */
				label: sprintf( __( '%1$s (ID %2$d)', 'microslider' ), data.sliders[ i ].name, data.sliders[ i ].id )
			} );
		}

		if ( ! data.sliders.length ) {
			children.push( el( 'p', { key: 'none' }, __( 'You have no sliders yet. Create one in Settings > microSlider.', 'microslider' ) ) );
		} else {
			children.push(
				el( components.SelectControl, {
					key: 'select',
					label: __( 'Slider', 'microslider' ),
					value: id,
					options: options,
					onChange: function ( value ) {
						props.setAttributes( { id: parseInt( value, 10 ) || 0 } );
					},
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true
				} )
			);

			if ( slider ) {
				children.push(
					el(
						'div',
						{
							key: 'thumbs',
							style: { display: 'flex', flexWrap: 'wrap', gap: '6px', marginTop: '12px', width: '100%' }
						},
						slider.thumbs.map( function ( url, index ) {
							return el( 'img', {
								key: index,
								src: url,
								alt: '',
								style: { width: '64px', height: '64px', objectFit: 'cover' }
							} );
						} )
					)
				);
			} else {
				/* translators: %d: slider ID */
				children.push( el( 'p', { key: 'missing' }, sprintf( __( 'Slider with ID %d is not found', 'microslider' ), id ) ) );
			}
		}

		if ( data.settingsUrl ) {
			children.push(
				el(
					'p',
					{ key: 'link', style: { width: '100%', marginBottom: 0 } },
					el( 'a', { href: data.settingsUrl, target: '_blank', rel: 'noreferrer' }, __( 'Edit sliders', 'microslider' ) )
				)
			);
		}

		return el(
			'div',
			blockProps,
			el(
				components.Placeholder,
				{
					icon: 'images-alt2',
					label: 'microSlider',
					instructions: __( 'Choose which slider to show here. Visitors see the real slider.', 'microslider' )
				},
				children
			)
		);
	}

	// Title, description and API version come from the PHP registration; these are fallbacks.
	wp.blocks.registerBlockType( 'microslider/slider', {
		title: 'microSlider',
		category: 'media',
		icon: 'images-alt2',
		attributes: {
			id: { type: 'number', 'default': 0 }
		},
		supports: {
			html: false,
			align: [ 'wide', 'full' ]
		},
		edit: edit,
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
