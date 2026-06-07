/**
 * nikocrow/blender-cards — Editor Script
 *
 * Plain ES5-compatible JavaScript (no JSX / no build step).
 * WordPress globals are available because editor.asset.php
 * declares the correct dependencies.
 */
(function () {
	'use strict';

	/* ── WP globals ───────────────────────────────────────── */
	var el                = window.wp.element.createElement;
	var Fragment          = window.wp.element.Fragment;
	var registerBlockType = window.wp.blocks.registerBlockType;
	var InspectorControls = window.wp.blockEditor.InspectorControls;
	var MediaUpload       = window.wp.blockEditor.MediaUpload;
	var MediaUploadCheck  = window.wp.blockEditor.MediaUploadCheck;
	var PanelBody         = window.wp.components.PanelBody;
	var TextControl       = window.wp.components.TextControl;
	var TextareaControl   = window.wp.components.TextareaControl;
	var SelectControl     = window.wp.components.SelectControl;
	var RangeControl      = window.wp.components.RangeControl;
	var Button            = window.wp.components.Button;
	var __                = window.wp.i18n.__;

	/* ── Helpers ──────────────────────────────────────────── */

	function uid() {
		return Math.random().toString( 36 ).slice( 2, 9 );
	}

	function patchCard( cards, index, patch ) {
		return cards.map( function ( c, i ) {
			return i === index ? Object.assign( {}, c, patch ) : c;
		} );
	}

	var MEDIA_OPTIONS = [
		{ label: __( 'Local Video (.mp4 / .webm)', 'nikocrow-blocks' ), value: 'video'   },
		{ label: __( 'YouTube URL',                'nikocrow-blocks' ), value: 'youtube' },
		{ label: __( 'GIF / Image',               'nikocrow-blocks' ), value: 'gif'     },
	];

	var COLUMN_OPTIONS = [
		{ label: '2 columns', value: 2 },
		{ label: '3 columns', value: 3 },
		{ label: '4 columns', value: 4 },
	];

	/* ── Single-card editor ───────────────────────────────── */

	function CardEditor( props ) {
		var card  = props.card;
		var index = props.index;
		var cards = props.cards;
		var set   = props.set;

		function patch( obj ) {
			set( { cards: patchCard( cards, index, obj ) } );
		}

		var mediaType = card.mediaType || 'video';

		return el( 'div', { className: 'nkb-bc-card-wrap' },

			/* header */
			el( 'div', { className: 'nkb-bc-card-header' },
				el( 'span', { className: 'nkb-bc-card-num' },
					'// card_' + String( index + 1 ).padStart( 2, '0' )
				),
				el( Button, {
					variant: 'tertiary',
					isDestructive: true,
					isSmall: true,
					onClick: function () {
						set( { cards: cards.filter( function ( _, i ) { return i !== index; } ) } );
					},
				}, '✕ ' + __( 'Remove', 'nikocrow-blocks' ) )
			),

			/* media type selector */
			el( SelectControl, {
				label: __( 'Background Type', 'nikocrow-blocks' ),
				value: mediaType,
				options: MEDIA_OPTIONS,
				onChange: function ( v ) {
					patch( { mediaType: v, mediaUrl: '', mediaId: 0 } );
				},
			} ),

			/* local video / gif picker */
			( mediaType === 'video' || mediaType === 'gif' ) && el( MediaUploadCheck, null,
				el( MediaUpload, {
					onSelect: function ( m ) { patch( { mediaUrl: m.url, mediaId: m.id } ); },
					allowedTypes: mediaType === 'video' ? [ 'video' ] : [ 'image' ],
					value: card.mediaId || 0,
					render: function ( rp ) {
						return el( 'div', { className: 'nkb-bc-media-row' },
							card.mediaUrl && el( 'span', { className: 'nkb-bc-media-name' },
								'📎 ' + card.mediaUrl.split( '/' ).pop().slice( 0, 38 )
							),
							el( Button, { onClick: rp.open, variant: 'secondary', isSmall: true },
								card.mediaUrl
									? __( 'Change file', 'nikocrow-blocks' )
									: __( 'Select file', 'nikocrow-blocks' )
							)
						);
					},
				} )
			),

			/* youtube url */
			mediaType === 'youtube' && el( TextControl, {
				label: __( 'YouTube URL', 'nikocrow-blocks' ),
				placeholder: 'https://www.youtube.com/watch?v=...',
				value: card.mediaUrl || '',
				onChange: function ( v ) { patch( { mediaUrl: v } ); },
			} ),

			/* overlay */
			el( RangeControl, {
				label: __( 'Overlay Opacity %', 'nikocrow-blocks' ),
				value: card.overlayOpacity !== undefined ? card.overlayOpacity : 50,
				min: 0,
				max: 100,
				onChange: function ( v ) { patch( { overlayOpacity: v } ); },
			} ),

			/* title */
			el( TextControl, {
				label: __( 'Title', 'nikocrow-blocks' ),
				value: card.title || '',
				onChange: function ( v ) { patch( { title: v } ); },
			} ),

			/* description */
			el( TextareaControl, {
				label: __( 'Description', 'nikocrow-blocks' ),
				value: card.description || '',
				rows: 2,
				onChange: function ( v ) { patch( { description: v } ); },
			} ),

			/* tag */
			el( TextControl, {
				label: __( 'Tag / Category', 'nikocrow-blocks' ),
				placeholder: 'Motion Design',
				value: card.tag || '',
				onChange: function ( v ) { patch( { tag: v } ); },
			} ),

			/* link */
			el( TextControl, {
				label: __( 'Link URL (optional)', 'nikocrow-blocks' ),
				placeholder: 'https://',
				value: card.link || '',
				onChange: function ( v ) { patch( { link: v } ); },
			} )
		);
	}

	/* ── Block registration ───────────────────────────────── */

	registerBlockType( 'nikocrow/blender-cards', {

		edit: function ( props ) {
			var attr  = props.attributes;
			var set   = props.setAttributes;
			var cards = attr.cards || [];

			return el( Fragment, null,

				/* ── Sidebar ────────────────────────────────── */
				el( InspectorControls, null,
					el( PanelBody, { title: __( 'Section', 'nikocrow-blocks' ), initialOpen: true },
						el( TextControl, {
							label: __( 'Heading', 'nikocrow-blocks' ),
							value: attr.heading,
							onChange: function ( v ) { set( { heading: v } ); },
						} ),
						el( TextControl, {
							label: __( 'Sub Label', 'nikocrow-blocks' ),
							value: attr.subLabel,
							onChange: function ( v ) { set( { subLabel: v } ); },
						} ),
						el( SelectControl, {
							label: __( 'Columns', 'nikocrow-blocks' ),
							value: attr.columns || 3,
							options: COLUMN_OPTIONS,
							onChange: function ( v ) { set( { columns: parseInt( v, 10 ) } ); },
						} )
					)
				),

				/* ── Canvas ─────────────────────────────────── */
				el( 'div', { className: 'nkb-bc-editor' },

					el( 'div', { className: 'nkb-bc-editor__head' },
						el( 'span', { className: 'nkb-bc-editor__label' }, '// section — blender_work' ),
						el( 'h2',   { className: 'nkb-bc-editor__h2'   }, attr.heading  ),
						el( 'p',    { className: 'nkb-bc-editor__sub'  }, attr.subLabel )
					),

					cards.map( function ( card, i ) {
						return el( CardEditor, {
							key:   card.id || String( i ),
							card:  card,
							index: i,
							cards: cards,
							set:   set,
						} );
					} ),

					el( 'div', { className: 'nkb-bc-add-wrap' },
						el( Button, {
							variant: 'primary',
							onClick: function () {
								set( {
									cards: cards.concat( [ {
										id:             uid(),
										title:          '',
										description:    '',
										tag:            '',
										mediaType:      'video',
										mediaUrl:       '',
										mediaId:        0,
										overlayOpacity: 50,
										link:           '',
									} ] ),
								} );
							},
						}, '+ ' + __( 'Add Card', 'nikocrow-blocks' ) )
					)
				)
			);
		},

		/* Dynamic block — frontend rendered by render.php */
		save: function () { return null; },
	} );

} )();
