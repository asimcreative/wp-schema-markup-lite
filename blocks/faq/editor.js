/**
 * FAQ (Schema) block: editor UI.
 *
 * Plain ES5 using the global wp.* packages, so no build step is needed.
 * The block is dynamic: save() returns null and PHP renders the markup.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var RichText = blockEditor.RichText;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var ToggleControl = components.ToggleControl;
	var Button = components.Button;

	function emptyItem() {
		return { question: '', answer: '' };
	}

	function copyItems( items ) {
		return items.map( function ( item ) {
			return { question: item.question || '', answer: item.answer || '' };
		} );
	}

	function changeItem( items, index, key, value ) {
		var next = copyItems( items );
		next[ index ][ key ] = value;
		return next;
	}

	function moveItem( items, from, to ) {
		var next = copyItems( items );
		var moved = next.splice( from, 1 )[ 0 ];
		next.splice( to, 0, moved );
		return next;
	}

	function removeItem( items, index ) {
		var next = copyItems( items );
		next.splice( index, 1 );
		return next.length ? next : [ emptyItem() ];
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var items = attributes.items && attributes.items.length ? attributes.items : [ emptyItem() ];
		var blockProps = useBlockProps( { className: 'wpsml-faq wpsml-faq--editor' } );

		function save( next ) {
			props.setAttributes( { items: next } );
		}

		var rows = items.map( function ( item, index ) {
			return el(
				'div',
				{ className: 'wpsml-faq__item', key: index },
				el( RichText, {
					tagName: 'p',
					className: 'wpsml-faq__question',
					value: item.question,
					allowedFormats: [],
					placeholder: __( 'Question', 'wp-schema-markup-lite' ),
					'aria-label': __( 'Question', 'wp-schema-markup-lite' ),
					onChange: function ( value ) {
						save( changeItem( items, index, 'question', value ) );
					}
				} ),
				el( RichText, {
					tagName: 'p',
					className: 'wpsml-faq__answer',
					value: item.answer,
					allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
					placeholder: __( 'Answer', 'wp-schema-markup-lite' ),
					'aria-label': __( 'Answer', 'wp-schema-markup-lite' ),
					onChange: function ( value ) {
						save( changeItem( items, index, 'answer', value ) );
					}
				} ),
				el(
					'div',
					{ className: 'wpsml-faq__actions' },
					el( Button, {
						icon: 'arrow-up-alt2',
						label: __( 'Move up', 'wp-schema-markup-lite' ),
						size: 'small',
						disabled: 0 === index,
						onClick: function () {
							save( moveItem( items, index, index - 1 ) );
						}
					} ),
					el( Button, {
						icon: 'arrow-down-alt2',
						label: __( 'Move down', 'wp-schema-markup-lite' ),
						size: 'small',
						disabled: index === items.length - 1,
						onClick: function () {
							save( moveItem( items, index, index + 1 ) );
						}
					} ),
					el( Button, {
						icon: 'trash',
						label: __( 'Remove question', 'wp-schema-markup-lite' ),
						size: 'small',
						isDestructive: true,
						onClick: function () {
							save( removeItem( items, index ) );
						}
					} )
				)
			);
		} );

		return el(
			element.Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'FAQ settings', 'wp-schema-markup-lite' ) },
					el( ToggleControl, {
						label: __( 'Open the first answer', 'wp-schema-markup-lite' ),
						checked: !! attributes.openFirst,
						onChange: function ( value ) {
							props.setAttributes( { openFirst: value } );
						}
					} ),
					el( ToggleControl, {
						label: __( 'Leave out of FAQ schema', 'wp-schema-markup-lite' ),
						help: __( 'Show the questions on the page without adding them to the FAQPage JSON-LD.', 'wp-schema-markup-lite' ),
						checked: !! attributes.hideFromSchema,
						onChange: function ( value ) {
							props.setAttributes( { hideFromSchema: value } );
						}
					} )
				)
			),
			el(
				'div',
				blockProps,
				rows,
				el(
					Button,
					{
						variant: 'secondary',
						icon: 'plus',
						onClick: function () {
							save( copyItems( items ).concat( [ emptyItem() ] ) );
						}
					},
					__( 'Add question', 'wp-schema-markup-lite' )
				)
			)
		);
	}

	blocks.registerBlockType( 'wpsml/faq', {
		edit: Edit,
		save: function () {
			return null;
		}
	} );
}( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n ) );
