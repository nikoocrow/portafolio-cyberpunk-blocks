/**
 * NikoCrow AI Chat — editor.js
 * ─────────────────────────────────────────────────────────────────
 * • Registers the nikocrow/ai-chat Gutenberg block (no JSX, no build step)
 * • InspectorControls sidebar with two panels:
 *     // API KEYS   — Claude key, ElevenLabs key + Voice ID
 *     // SYSTEM PROMPT — editable textarea, never exposed to visitors
 * • Settings saved to wp_options via REST  /nikocrow/v1/ai-settings
 * • GET returns masked preview (key is set ✓ / not set ✗)
 * • POST accepts raw keys (empty = keep existing)
 * ─────────────────────────────────────────────────────────────────
 */
( function () {
	'use strict';

	/* ── WP globals ───────────────────────────────────────────── */
	var el               = wp.element.createElement;
	var useState         = wp.element.useState;
	var useEffect        = wp.element.useEffect;
	var Fragment         = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps    = wp.blockEditor.useBlockProps;
	var InspectorControls= wp.blockEditor.InspectorControls;
	var PanelBody        = wp.components.PanelBody;
	var TextControl      = wp.components.TextControl;
	var TextareaControl  = wp.components.TextareaControl;
	var Button           = wp.components.Button;
	var Spinner          = wp.components.Spinner;
	var Flex             = wp.components.Flex;
	var FlexItem         = wp.components.FlexItem;

	/* ═══════════════════════════════════════════════════════════
	   SETTINGS PANEL (React functional component)
	   ═══════════════════════════════════════════════════════════ */

	function SettingsPanel() {
		/* ── Local state ─────────────────────────────────────── */
		var ref     = useState( {
			/* input values — blank = keep existing key on server */
			claudeKey:      '',
			elevenlabsKey:  '',
			voiceId:        '',
			systemPrompt:   '',
			/* status from server */
			claudeKeySet:   false,
			elevenlabsKeySet: false,
			/* UI */
			status:  '',   // '' | 'saving' | 'saved' | 'error'
			fetched: false,
		} );
		var form    = ref[ 0 ];
		var setForm = ref[ 1 ];

		/* Functional-update helper — avoids stale closure on setForm */
		function merge( patch ) {
			setForm( function ( prev ) { return Object.assign( {}, prev, patch ); } );
		}

		/* ── Fetch current settings once on mount ───────────── */
		useEffect( function () {
			wp.apiFetch( { path: '/nikocrow/v1/ai-settings' } )
				.then( function ( data ) {
					merge( {
						voiceId:          data.elevenlabs_voice_id || '',
						systemPrompt:     data.system_prompt       || '',
						claudeKeySet:     !! data.claude_key_set,
						elevenlabsKeySet: !! data.elevenlabs_key_set,
						fetched:          true,
					} );
				} )
				.catch( function () { merge( { fetched: true } ); } );
		}, [] );

		/* ── Save handler ───────────────────────────────────── */
		function save() {
			/* Capture form values before async re-renders */
			var hadClaude     = !! form.claudeKey;
			var hadElevenlabs = !! form.elevenlabsKey;

			merge( { status: 'saving' } );

			wp.apiFetch( {
				path:   '/nikocrow/v1/ai-settings',
				method: 'POST',
				data: {
					claude_key:          form.claudeKey,
					elevenlabs_key:      form.elevenlabsKey,
					elevenlabs_voice_id: form.voiceId,
					system_prompt:       form.systemPrompt,
				},
			} )
				.then( function () {
					merge( {
						status:          'saved',
						claudeKey:       '',
						elevenlabsKey:   '',
						claudeKeySet:    hadClaude    ? true : form.claudeKeySet,
						elevenlabsKeySet:hadElevenlabs? true : form.elevenlabsKeySet,
					} );
					setTimeout( function () { merge( { status: '' } ); }, 3500 );
				} )
				.catch( function () { merge( { status: 'error' } ); } );
		}

		/* ── Style constants ────────────────────────────────── */
		var noteStyle = {
			display:       'flex',
			alignItems:    'center',
			gap:           '4px',
			fontSize:      '11px',
			color:         '#666',
			marginTop:     '-4px',
			marginBottom:  '12px',
			lineHeight:    '1.4',
		};
		var dot = function ( ok ) {
			return el( 'span', {
				style: {
					display:      'inline-block',
					width:        '7px',
					height:       '7px',
					borderRadius: '50%',
					background:   ok ? '#00a32a' : '#f0b849',
					flexShrink:   0,
				},
			} );
		};
		var statusMsg = function () {
			if ( form.status === 'saving' ) {
				return el( 'div', {
					style: { display:'flex', alignItems:'center', gap:'8px', fontSize:'11px', color:'#666', marginBottom:'8px' }
				}, el( Spinner ), 'Saving…' );
			}
			if ( form.status === 'saved' ) {
				return el( 'p', {
					style: { fontSize:'11px', color:'#00a32a', marginBottom:'8px' }
				}, '✓ Settings saved successfully.' );
			}
			if ( form.status === 'error' ) {
				return el( 'p', {
					style: { fontSize:'11px', color:'#d63638', marginBottom:'8px' }
				}, '✗ Error saving. Check that you are logged in as admin.' );
			}
			return null;
		};

		/* Loading state */
		if ( ! form.fetched ) {
			return el( PanelBody, { title: '// AI SETTINGS', initialOpen: true },
				el( 'div', { style: { display:'flex', alignItems:'center', gap:'8px', padding:'8px 0' } },
					el( Spinner ),
					el( 'span', { style: { fontSize:'12px', color:'#666' } }, 'Loading settings…' )
				)
			);
		}

		return el( Fragment, null,

			/* ═══════════════════════════════════
			   PANEL 1 — API KEYS
			   ═══════════════════════════════════ */
			el( PanelBody, { title: '// API KEYS', initialOpen: true },

				statusMsg(),

				/* ── Anthropic (Claude) ──────── */
				el( TextControl, {
					label:           'Anthropic (Claude) API Key',
					type:            'password',
					value:           form.claudeKey,
					onChange:        function ( v ) { merge( { claudeKey: v } ); },
					placeholder:     form.claudeKeySet
						? 'sk-ant-•••• (configured — type to replace)'
						: 'sk-ant-api03-…',
					autoComplete:    'new-password',
					__nextHasNoMarginBottom: true,
				} ),
				el( 'div', { style: noteStyle },
					dot( form.claudeKeySet ),
					form.claudeKeySet
						? 'Claude key configured. Leave blank to keep.'
						: 'Required. Get it at console.anthropic.com'
				),

				/* ── ElevenLabs ──────────────── */
				el( TextControl, {
					label:           'ElevenLabs API Key',
					type:            'password',
					value:           form.elevenlabsKey,
					onChange:        function ( v ) { merge( { elevenlabsKey: v } ); },
					placeholder:     form.elevenlabsKeySet
						? '•••• (configured — type to replace)'
						: 'Your ElevenLabs key…',
					autoComplete:    'new-password',
					__nextHasNoMarginBottom: true,
				} ),
				el( 'div', { style: noteStyle },
					dot( form.elevenlabsKeySet ),
					form.elevenlabsKeySet
						? 'TTS enabled — AI voice active.'
						: 'Optional — enables real voice synthesis.'
				),

				/* ── Voice ID ────────────────── */
				el( TextControl, {
					label:       'ElevenLabs Voice ID',
					value:       form.voiceId,
					onChange:    function ( v ) { merge( { voiceId: v } ); },
					placeholder: 'pNInz6obpgDQGcFmaJgB',
					help:        'Find voices at elevenlabs.io/voice-library',
					__nextHasNoMarginBottom: true,
				} ),

				el( 'div', { style: { marginTop: '16px' } },
					el( Button, {
						variant:  'primary',
						onClick:  save,
						disabled: form.status === 'saving',
						isBusy:   form.status === 'saving',
					}, 'Save API Keys' )
				)
			),

			/* ═══════════════════════════════════
			   PANEL 2 — SYSTEM PROMPT
			   ═══════════════════════════════════ */
			el( PanelBody, { title: '// SYSTEM PROMPT', initialOpen: false },

				el( 'p', {
					style: { fontSize:'11px', color:'#666', marginBottom:'10px', lineHeight:'1.6' }
				},
					'What Claude knows about you. Never exposed to visitors. ' +
					'Edit to add projects, skills, tone preferences.'
				),

				el( TextareaControl, {
					value:    form.systemPrompt,
					onChange: function ( v ) { merge( { systemPrompt: v } ); },
					rows:     12,
					placeholder:
						'You are NIKO, the AI assistant on this developer portfolio.\n' +
						'Represent the developer and answer questions about their experience, skills, and projects.\n' +
						'Keep responses concise (2-3 sentences). Be professional and friendly.',
					__nextHasNoMarginBottom: true,
				} ),

				el( 'div', { style: { marginTop: '12px', display:'flex', gap:'8px', alignItems:'center' } },
					el( Button, {
						variant:  'secondary',
						onClick:  save,
						disabled: form.status === 'saving',
					}, 'Save Prompt' ),
					form.status === 'saved' && el( 'span', { style:{ fontSize:'11px', color:'#00a32a' } }, '✓ Saved' ),
					form.status === 'error'  && el( 'span', { style:{ fontSize:'11px', color:'#d63638' } }, '✗ Error' )
				)
			)
		);
	} // end SettingsPanel

	/* ═══════════════════════════════════════════════════════════
	   BLOCK REGISTRATION
	   ═══════════════════════════════════════════════════════════ */

	registerBlockType( 'nikocrow/ai-chat', {

		edit: function () {
			var blockProps = useBlockProps( {
				style: {
					background:     'linear-gradient(135deg,#000 0%,#03030f 100%)',
					border:         '1px solid rgba(0,255,231,0.35)',
					minHeight:      '320px',
					display:        'flex',
					flexDirection:  'column',
					alignItems:     'center',
					justifyContent: 'center',
					gap:            '14px',
					padding:        '40px',
					fontFamily:     '"Share Tech Mono","Courier New",monospace',
					color:          '#00ffe7',
					position:       'relative',
					overflow:       'hidden',
					userSelect:     'none',
				},
			} );

			return el( Fragment, null,

				/* ── Sidebar Inspector ──────────────────────── */
				el( InspectorControls, null,
					el( SettingsPanel, null )
				),

				/* ── Block canvas preview ───────────────────── */
				el( 'div', blockProps,

					/* scanlines */
					el( 'div', {
						style: {
							position: 'absolute', inset: 0,
							background: 'repeating-linear-gradient(0deg,transparent,transparent 2px,rgba(0,255,231,0.018) 2px,rgba(0,255,231,0.018) 4px)',
							pointerEvents: 'none',
						},
					} ),

					/* corners */
					el( 'div', { style: { position:'absolute', top:'14px',    left:'14px',  width:'22px', height:'22px', borderTop:'1px solid rgba(0,255,231,0.5)', borderLeft:'1px solid rgba(0,255,231,0.5)'   } } ),
					el( 'div', { style: { position:'absolute', top:'14px',    right:'14px', width:'22px', height:'22px', borderTop:'1px solid rgba(0,255,231,0.5)', borderRight:'1px solid rgba(0,255,231,0.5)'  } } ),
					el( 'div', { style: { position:'absolute', bottom:'14px', left:'14px',  width:'22px', height:'22px', borderBottom:'1px solid rgba(0,255,231,0.5)', borderLeft:'1px solid rgba(0,255,231,0.5)' } } ),
					el( 'div', { style: { position:'absolute', bottom:'14px', right:'14px', width:'22px', height:'22px', borderBottom:'1px solid rgba(0,255,231,0.5)', borderRight:'1px solid rgba(0,255,231,0.5)'} } ),

					/* orbit rings SVG */
					el( 'svg', {
						width:'120', height:'120', viewBox:'0 0 120 120',
						style: { position:'relative', zIndex:1, opacity:0.7 },
					},
						el( 'circle', { cx:'60', cy:'60', r:'28', fill:'none', stroke:'#00ffe7', strokeWidth:'0.8', opacity:'0.9' } ),
						el( 'circle', { cx:'60', cy:'60', r:'40', fill:'none', stroke:'#ff00aa', strokeWidth:'0.5', opacity:'0.6', strokeDasharray:'4 4' } ),
						el( 'circle', { cx:'60', cy:'60', r:'52', fill:'none', stroke:'#7700ff', strokeWidth:'0.4', opacity:'0.4', strokeDasharray:'6 6' } ),
						el( 'circle', { cx:'88', cy:'60',  r:'2',   fill:'#00ffe7', opacity:'0.9' } ),
						el( 'circle', { cx:'60', cy:'20',  r:'1.5', fill:'#ff00aa', opacity:'0.8' } ),
						el( 'circle', { cx:'32', cy:'72',  r:'1.5', fill:'#7700ff', opacity:'0.7' } ),
						el( 'circle', { cx:'100', cy:'44', r:'1',   fill:'#00ffe7', opacity:'0.5' } ),
						el( 'circle', { cx:'20',  cy:'40', r:'1',   fill:'#ff00aa', opacity:'0.5' } )
					),

					el( 'div', {
						style: { fontSize:'15px', letterSpacing:'6px', fontWeight:'bold', textShadow:'0 0 16px #00ffe7', zIndex:1, textTransform:'uppercase' }
					}, 'LUNA // AI_ASSISTANT' ),

					el( 'div', {
						style: { fontSize:'9px', opacity:0.45, letterSpacing:'2.5px', zIndex:1, textTransform:'uppercase' }
					}, 'Three.js particles · Claude AI · ElevenLabs TTS' ),

					el( 'div', {
						style: { fontSize:'9px', color:'#ff00aa', letterSpacing:'3px', marginTop:'8px', zIndex:1 }
					}, '// CONFIGURE IN SIDEBAR →' )
				)
			);
		},

		save: function () { return null; }, // dynamic — render.php
	} );

} )();
