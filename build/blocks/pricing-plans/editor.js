/* nikocrow/pricing-plans — Gutenberg editor component (no-build plain JS) */
(function () {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const {
		PanelBody,
		TextControl,
		TextareaControl,
		ToggleControl,
		Button,
		Flex,
		FlexItem,
	} = wp.components;
	const { createElement: h, Fragment } = wp.element;

	/* ── Helpers ─────────────────────────────────────────── */

	function uid() {
		return 'plan-' + Math.random().toString(36).substr(2, 9);
	}

	function updatePlan(plans, index, key, value) {
		return plans.map(function (p, i) {
			return i === index ? Object.assign({}, p, { [key]: value }) : p;
		});
	}

	/* ── Editor preview card ──────────────────────────────── */

	function PreviewCard({ plan }) {
		const accent = plan.accentColor || '#00ffc8';
		return h('article', {
			style: {
				position: 'relative',
				background: plan.featured ? 'rgba(18,12,36,0.92)' : 'rgba(15,16,20,0.85)',
				border: '1px solid ' + (plan.featured ? accent : 'rgba(0,255,200,0.1)'),
				display: 'flex',
				flexDirection: 'column',
				gap: 0,
				boxShadow: plan.featured ? ('0 20px 50px rgba(0,0,0,0.4), 0 0 40px ' + accent + '30') : 'none',
				transform: plan.featured ? 'translateY(-8px)' : 'none',
				minWidth: 0,
			},
		},
			/* top accent bar */
			h('div', {
				style: {
					height: plan.featured ? '4px' : '3px',
					background: accent,
					width: '100%',
					opacity: plan.featured ? 1 : 0.7,
				},
			}),

			h('div', { style: { padding: '1.25rem', display: 'flex', flexDirection: 'column', gap: '0.6rem', flex: 1 } },

			plan.badge && h('span', {
				style: {
					display: 'inline-block',
					background: accent,
					color: '#0a0b0d',
					fontSize: '9px',
					fontWeight: '700',
					letterSpacing: '2px',
					padding: '2px 8px',
					alignSelf: 'flex-start',
					fontFamily: 'Orbitron, sans-serif',
					textTransform: 'uppercase',
					clipPath: 'polygon(0 0, calc(100% - 8px) 0, 100% 8px, 100% 100%, 8px 100%, 0 calc(100% - 8px))',
				},
			}, plan.badge),

			h('h3', {
				style: {
					margin: 0,
					fontSize: '11px',
					fontWeight: '700',
					textTransform: 'uppercase',
					letterSpacing: '2px',
					color: accent,
					fontFamily: 'Orbitron, sans-serif',
				},
			}, plan.name),

			/* price block */
			h('div', { style: { paddingBottom: '0.75rem', borderBottom: '1px solid rgba(255,255,255,0.06)' } },
				h('div', { style: { fontSize: '10px', fontFamily: 'monospace', color: 'rgba(255,255,255,0.3)', letterSpacing: '2px', textTransform: 'uppercase', marginBottom: '3px' } }, plan.priceNote),
				h('div', { style: { display: 'flex', alignItems: 'flex-start', lineHeight: 1 } },
					h('span', { style: { color: accent, fontSize: '12px', fontFamily: 'Orbitron, sans-serif', fontWeight: '700', marginTop: '5px', marginRight: '2px', opacity: 0.8 } }, '$'),
					h('span', { style: { color: '#fff', fontSize: '2.2rem', fontFamily: 'Orbitron, sans-serif', fontWeight: '900', lineHeight: 1, letterSpacing: '-1px' } }, plan.price),
					plan.pricePeriod && h('span', { style: { color: 'rgba(255,255,255,0.3)', fontSize: '10px', fontFamily: 'monospace', alignSelf: 'flex-end', paddingBottom: '5px', marginLeft: '2px' } }, plan.pricePeriod)
				)
			),

			h('p', {
				style: { margin: 0, fontSize: '10px', color: 'rgba(255,255,255,0.45)', lineHeight: '1.6' },
			}, plan.description),

			plan.features && h('ul', {
				style: { margin: 0, padding: 0, listStyle: 'none', display: 'flex', flexDirection: 'column', gap: '4px', flex: 1 },
			},
				plan.features.split(',').filter(Boolean).slice(0, 5).map(function (f, i) {
					return h('li', {
						key: i,
						style: { fontSize: '10px', color: 'rgba(255,255,255,0.5)', display: 'flex', gap: '5px', alignItems: 'flex-start' },
					},
						h('span', { style: { color: accent, flexShrink: 0, fontSize: '9px', marginTop: '2px', opacity: 0.8 } }, '▸'),
						f.trim()
					);
				})
			),

			h('a', {
				href: '#',
				onClick: function (e) { e.preventDefault(); },
				style: {
					display: 'inline-flex',
					alignItems: 'center',
					justifyContent: 'center',
					gap: '5px',
					padding: '8px 14px',
					border: '1px solid ' + accent,
					color: plan.featured ? '#0a0b0d' : accent,
					background: plan.featured ? accent : 'transparent',
					fontSize: '9px',
					fontFamily: 'Orbitron, sans-serif',
					fontWeight: '700',
					letterSpacing: '1px',
					textTransform: 'uppercase',
					clipPath: 'polygon(0 0, calc(100% - 10px) 0, 100% 10px, 100% 100%, 10px 100%, 0 calc(100% - 10px))',
					textDecoration: 'none',
					marginTop: '0.5rem',
					cursor: 'default',
				},
			}, plan.buttonLabel, ' →'),

			/* corner decoration */
			h('div', {
				style: {
					position: 'absolute',
					bottom: 0,
					right: 0,
					width: '12px',
					height: '12px',
					borderRight: '2px solid ' + accent,
					borderBottom: '2px solid ' + accent,
					opacity: 0.35,
				},
			})

			) /* end card inner div */
		);
	}

	/* ── Inspector panel for one plan ────────────────────── */

	function PlanPanel({ plan, index, plans, setAttributes }) {
		function set(key, value) {
			setAttributes({ plans: updatePlan(plans, index, key, value) });
		}

		return h(PanelBody, {
			title: plan.name || 'Plan ' + (index + 1),
			initialOpen: false,
		},
			h(TextControl, { label: 'Service name', value: plan.name, onChange: function (v) { set('name', v); } }),
			h(TextControl, { label: 'Price ($)', value: plan.price, onChange: function (v) { set('price', v); }, type: 'text' }),
			h(TextControl, { label: 'Price note (e.g. "from")', value: plan.priceNote, onChange: function (v) { set('priceNote', v); } }),
			h(TextControl, { label: 'Period (e.g. "/mo" — leave empty for one-time)', value: plan.pricePeriod, onChange: function (v) { set('pricePeriod', v); } }),
			h(TextareaControl, {
				label: 'Description',
				value: plan.description,
				onChange: function (v) { set('description', v); },
				rows: 2,
			}),
			h(TextareaControl, {
				label: 'Features (comma-separated)',
				help: 'e.g. Responsive design,Basic SEO,2 revisions',
				value: plan.features,
				onChange: function (v) { set('features', v); },
				rows: 3,
			}),
			h(TextControl, { label: 'Badge (e.g. "Popular" — leave empty to hide)', value: plan.badge, onChange: function (v) { set('badge', v); } }),
			h(TextControl, { label: 'CTA button label', value: plan.buttonLabel, onChange: function (v) { set('buttonLabel', v); } }),
			h(TextControl, { label: 'CTA button URL', value: plan.buttonUrl, onChange: function (v) { set('buttonUrl', v); } }),
			h(TextControl, {
				label: 'Accent color (hex)',
				help: 'Cyan: #00ffc8 · Purple: #7b5fff · Pink: #ff3399',
				value: plan.accentColor,
				onChange: function (v) { set('accentColor', v); },
			}),
			h(ToggleControl, {
				label: 'Featured plan (special border & glow)',
				checked: !!plan.featured,
				onChange: function (v) { set('featured', v); },
			}),
			h('div', { style: { marginTop: '8px' } },
				h(Button, {
					isDestructive: true,
					variant: 'secondary',
					onClick: function () {
						setAttributes({ plans: plans.filter(function (_, i) { return i !== index; }) });
					},
				}, 'Remove this plan')
			)
		);
	}

	/* ── Edit component ───────────────────────────────────── */

	function PricingEdit({ attributes, setAttributes }) {
		const { eyebrow, heading, subtext, plans } = attributes;
		const blockProps = useBlockProps({ className: 'nk-pricing-editor-wrap' });

		function addPlan() {
			setAttributes({
				plans: plans.concat([{
					id: uid(),
					name: 'New Service',
					price: '50',
					priceNote: 'from',
					pricePeriod: '',
					description: 'Service description.',
					features: 'Feature 1,Feature 2,Feature 3',
					badge: '',
					featured: false,
					buttonLabel: 'Get started',
					buttonUrl: '#contact',
					accentColor: '#00ffc8',
				}]),
			});
		}

		return h(Fragment, null,

			/* ── Sidebar ───────────────────────────────────── */
			h(InspectorControls, null,

				h(PanelBody, { title: 'Section settings', initialOpen: true },
					h(TextControl, {
						label: 'Eyebrow label',
						value: eyebrow,
						onChange: function (v) { setAttributes({ eyebrow: v }); },
					}),
					h(TextControl, {
						label: 'Main heading',
						value: heading,
						onChange: function (v) { setAttributes({ heading: v }); },
					}),
					h(TextControl, {
						label: 'Subtext',
						value: subtext,
						onChange: function (v) { setAttributes({ subtext: v }); },
					})
				),

				/* One PanelBody per plan */
				plans.map(function (plan, i) {
					return h(PlanPanel, {
						key: plan.id || i,
						plan: plan,
						index: i,
						plans: plans,
						setAttributes: setAttributes,
					});
				}),

				h(PanelBody, { title: '+ Add plan', initialOpen: false },
					h('p', { style: { marginBottom: '8px', fontSize: '12px', color: '#aaa' } },
						plans.length + ' plan(s) currently configured.'
					),
					h(Button, { variant: 'primary', onClick: addPlan }, '+ Add new plan')
				)
			),

			/* ── Canvas preview ───────────────────────────── */
			h('div', Object.assign({}, blockProps),
				h('div', {
					style: {
						background: '#0a0a0f',
						padding: '2rem 1.5rem',
						borderRadius: '4px',
						border: '1px solid rgba(0,255,200,0.08)',
					},
				},
					/* Header */
					h('div', { style: { textAlign: 'center', marginBottom: '2rem' } },
						h('span', {
							style: {
								display: 'block',
								fontFamily: 'monospace',
								fontSize: '11px',
								color: '#00ffc8',
								letterSpacing: '3px',
								textTransform: 'uppercase',
								marginBottom: '6px',
							},
						}, eyebrow),
						h('h2', {
							style: {
								margin: '0 0 6px',
								fontSize: 'clamp(1.4rem, 3vw, 2.2rem)',
								fontWeight: '900',
								letterSpacing: '0.1em',
								textTransform: 'uppercase',
								color: '#fff',
								textShadow: '0 0 30px rgba(0,255,200,0.3)',
							},
						}, heading),
						subtext && h('p', {
							style: { margin: 0, color: 'rgba(255,255,255,0.4)', fontSize: '12px', letterSpacing: '0.03em' },
						}, subtext)
					),

					/* Plan cards grid */
					h('div', {
						style: {
							display: 'grid',
							gridTemplateColumns: 'repeat(auto-fill, minmax(170px, 1fr))',
							gap: '1rem',
						},
					},
						plans.map(function (plan, i) {
							return h(PreviewCard, { key: plan.id || i, plan: plan });
						})
					)
				)
			)
		);
	}

	/* ── Register ─────────────────────────────────────────── */

	registerBlockType('nikocrow/pricing-plans', {
		edit: PricingEdit,
		save: function () { return null; }, // server-side render via render.php
	});

}());
