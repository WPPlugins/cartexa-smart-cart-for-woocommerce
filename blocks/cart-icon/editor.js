/**
 * Cartexa Cart Icon block — editor UI.
 *
 * Plain ES5-style script (no build step). The front-end markup is rendered
 * on the server by Cartexa\Block::render(), so the editor preview always
 * matches what visitors see.
 */
( function ( wp ) {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, ToggleControl, TextControl } = wp.components;
	const { __ } = wp.i18n;
	const ServerSideRender = wp.serverSideRender;
	const domain = 'cartexa-smart-cart-for-woocommerce';

	registerBlockType( 'cartexa-smart-cart/cart-icon', {
		edit: function ( props ) {
			const attributes = props.attributes;
			const setAttributes = props.setAttributes;
			const blockProps = useBlockProps();

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Cart icon', domain ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Icon style', domain ),
							value: attributes.iconStyle,
							options: [
								{ label: __( 'Default (from Cartexa settings)', domain ), value: '' },
								{ label: __( 'Bag', domain ), value: 'bag' },
								{ label: __( 'Basket', domain ), value: 'basket' },
								{ label: __( 'Trolley', domain ), value: 'trolley' },
							],
							onChange: function ( value ) {
								setAttributes( { iconStyle: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show text label', domain ),
							checked: !! attributes.showLabel,
							onChange: function ( value ) {
								setAttributes( { showLabel: value } );
							},
						} ),
						attributes.showLabel
							? el( TextControl, {
									label: __( 'Label text', domain ),
									value: attributes.labelText,
									placeholder: __( 'Cart', domain ),
									onChange: function ( value ) {
										setAttributes( { labelText: value } );
									},
							  } )
							: null
					)
				),
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: 'cartexa-smart-cart/cart-icon',
						attributes: attributes,
						EmptyResponsePlaceholder: function () {
							return el(
								'p',
								null,
								__( 'Cartexa cart icon (enable the side cart and cart icon in Cartexa settings to preview it).', domain )
							);
						},
					} )
				)
			);
		},
		save: function () {
			// Dynamic block — rendered in PHP.
			return null;
		},
	} );
} )( window.wp );
