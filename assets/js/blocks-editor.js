/* Horseman blocks: editor side. Plain JavaScript, no build step. The live
 * product, cart and checkout render on the site; the editor shows a labelled
 * placeholder plus the settings each block needs. */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, TextControl, ToggleControl, SelectControl, Placeholder } = wp.components;
	const { __ } = wp.i18n;

	function preview( props, label, help ) {
		return el(
			'div',
			useBlockProps(),
			el( Placeholder, { icon: 'cart', label: label, instructions: help } )
		);
	}

	registerBlockType( 'horseman/product', {
		edit: function ( props ) {
			const a = props.attributes;
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Product', 'horseman' ) },
						el( TextControl, {
							label: __( 'Horseman product ID', 'horseman' ),
							help: __( 'Copy it from the product in your Horseman dashboard.', 'horseman' ),
							value: a.productId,
							onChange: function ( v ) { props.setAttributes( { productId: v.trim() } ); }
						} ),
						el( SelectControl, {
							label: __( 'Layout', 'horseman' ),
							value: a.layout,
							options: [
								{ label: __( 'Full', 'horseman' ), value: 'full' },
								{ label: __( 'Compact', 'horseman' ), value: 'compact' }
							],
							onChange: function ( v ) { props.setAttributes( { layout: v } ); }
						} )
					)
				),
				preview(
					props,
					__( 'Horseman Product', 'horseman' ),
					a.productId
						? __( 'Shows this product with its live price and buy button.', 'horseman' ) + ' (' + a.productId + ')'
						: __( 'Add a product ID in the block settings.', 'horseman' )
				)
			);
		}
	} );

	registerBlockType( 'horseman/shop', {
		edit: function ( props ) {
			const a = props.attributes;
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Shop', 'horseman' ) },
						el( TextControl, {
							label: __( 'Heading', 'horseman' ),
							help: __( 'Leave empty to use "Shop".', 'horseman' ),
							value: a.heading,
							onChange: function ( v ) { props.setAttributes( { heading: v } ); }
						} )
					)
				),
				preview( props, __( 'Horseman Shop', 'horseman' ), __( 'Shows your products as a grid with collection filters.', 'horseman' ) )
			);
		}
	} );

	registerBlockType( 'horseman/cart', {
		edit: function ( props ) {
			const a = props.attributes;
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Cart', 'horseman' ) },
						el( ToggleControl, {
							label: __( 'Show a checkout button', 'horseman' ),
							checked: a.showCheckoutButton,
							onChange: function ( v ) { props.setAttributes( { showCheckoutButton: v } ); }
						} )
					)
				),
				preview( props, __( 'Horseman Cart', 'horseman' ), __( 'Shows what the shopper has added.', 'horseman' ) )
			);
		}
	} );

	registerBlockType( 'horseman/checkout', {
		edit: function ( props ) {
			const a = props.attributes;
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Checkout', 'horseman' ) },
						el( TextControl, {
							label: __( 'Product ID for a one-product checkout (optional)', 'horseman' ),
							help: __( 'Leave empty to check out the cart.', 'horseman' ),
							value: a.productId,
							onChange: function ( v ) { props.setAttributes( { productId: v.trim() } ); }
						} )
					)
				),
				preview( props, __( 'Horseman Checkout', 'horseman' ), __( 'Payments go straight to your own processor account.', 'horseman' ) )
			);
		}
	} );

	registerBlockType( 'horseman/currency', {
		edit: function ( props ) {
			return preview( props, __( 'Horseman Currency', 'horseman' ), __( 'Shoppers choose the currency they pay in. Shows only when you list more than one currency under Horseman > Connect.', 'horseman' ) );
		}
	} );
} )( window.wp );
