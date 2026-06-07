/**
 * NikoCrow GitHub Contributions — editor.js
 * ─────────────────────────────────────────────────────────────────
 * • Registers nikocrow/github-contributions (no JSX, no build step)
 * • InspectorControls: username, heading, sub-label
 * • Live server-side preview via wp.serverSideRender
 * ─────────────────────────────────────────────────────────────────
 */
( function () {
	'use strict';

	/* ── WP globals ───────────────────────────────────────────── */
	var el                = wp.element.createElement;
	var Fragment          = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps     = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody         = wp.components.PanelBody;
	var TextControl       = wp.components.TextControl;
	var ServerSideRender  = wp.serverSideRender;

	/* ═══════════════════════════════════════════════════════════
	   EDIT FUNCTION
	   ═══════════════════════════════════════════════════════════ */

	function Edit( props ) {
		var attributes    = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps    = useBlockProps( { style: { position: 'relative' } } );

		return el( Fragment, null,

			/* ── Inspector sidebar ────────────────────────────── */
			el( InspectorControls, null,
				el( PanelBody, { title: '// CONFIG', initialOpen: true },

					el( TextControl, {
						label:    'GitHub Username',
						value:    attributes.username,
						help:     'Public GitHub username (contributions are fetched from a public API)',
						onChange: function ( val ) { setAttributes( { username: val } ); },
					} ),

					el( TextControl, {
						label:    'Section Heading',
						value:    attributes.heading,
						onChange: function ( val ) { setAttributes( { heading: val } ); },
					} ),

					el( TextControl, {
						label:    'Sub Label',
						value:    attributes.subLabel,
						onChange: function ( val ) { setAttributes( { subLabel: val } ); },
					} )
				)
			),

			/* ── Canvas: live server-side render ─────────────── */
			el( 'div', blockProps,
				el( ServerSideRender, {
					block:      'nikocrow/github-contributions',
					attributes: attributes,
				} )
			)
		);
	}

	/* ── Register ─────────────────────────────────────────────── */
	registerBlockType( 'nikocrow/github-contributions', {
		edit: Edit,
		save: function () { return null; }, // dynamic block
	} );

}() );
