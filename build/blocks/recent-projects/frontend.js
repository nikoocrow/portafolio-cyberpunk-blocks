/**
 * recent-projects/frontend.js — "See More Projects" GSAP pagination
 *
 * On each button click reveals the next batch of hidden project cards
 * using a GSAP stagger animation, and updates the remaining-count label.
 *
 * Depends on GSAP being available globally (loaded by the theme).
 * Registered and enqueued from nikocrow-blocks.php.
 */

( function () {
	'use strict';

	// ── Helpers ───────────────────────────────────────────────────────
	/**
	 * Reveal a batch of hidden cards with a GSAP stagger entrance.
	 * Falls back to a plain CSS transition when gsap is not available.
	 *
	 * @param {HTMLElement[]} cards   Cards to reveal.
	 * @param {Function}      onDone  Callback fired after animation.
	 */
	function revealBatch( cards, onDone ) {
		// 1. Un-hide each card and set initial GSAP state
		cards.forEach( function ( card ) {
			card.classList.remove( 'nk-project-card--hidden' );
		} );

		if ( typeof window.gsap !== 'undefined' ) {
			// GSAP path — fancy stagger entrance
			window.gsap.set( cards, {
				opacity:   0,
				y:         60,
				scale:     0.96,
				rotateX:   6,
			} );

			window.gsap.to( cards, {
				opacity:  1,
				y:        0,
				scale:    1,
				rotateX:  0,
				duration: 0.65,
				stagger:  {
					amount: 0.35,
					from:   'start',
				},
				ease:       'power3.out',
				clearProps: 'transform,opacity',
				onComplete: onDone,
			} );

		} else {
			// No-GSAP fallback — simple CSS fade-in via class toggle
			cards.forEach( function ( card ) {
				card.style.opacity   = '0';
				card.style.transform = 'translateY(40px)';
				// Force reflow so the transition fires
				// eslint-disable-next-line no-void
				void card.offsetWidth;
				card.style.transition  = 'opacity 0.5s ease, transform 0.5s ease';
				card.style.opacity   = '1';
				card.style.transform = 'translateY(0)';
			} );

			// Clean up inline styles after transition
			var delay = 500 + cards.length * 80;
			setTimeout( function () {
				cards.forEach( function ( card ) {
					card.style.transition = '';
					card.style.opacity    = '';
					card.style.transform  = '';
				} );
				if ( onDone ) { onDone(); }
			}, delay );
		}
	}

	// ── Glitch flash on button ─────────────────────────────────────────
	function glitchBtn( btn ) {
		if ( typeof window.gsap === 'undefined' ) { return; }

		window.gsap.timeline()
			.to( btn, { skewX: 4,  opacity: 0.7, duration: 0.05, ease: 'none' } )
			.to( btn, { skewX: -3, opacity: 1,   duration: 0.05, ease: 'none' } )
			.to( btn, { skewX: 0,  opacity: 1,   duration: 0.08, ease: 'none' } );
	}

	// ── Init ──────────────────────────────────────────────────────────
	document.addEventListener( 'DOMContentLoaded', function () {
		var sections = document.querySelectorAll( '.nk-recent-projects' );

		sections.forEach( function ( section ) {
			var grid     = section.querySelector( '.nk-projects-grid' );
			var btn      = section.querySelector( '.nk-projects-see-more' );
			var countEl  = section.querySelector( '.nk-projects-see-more__count' );

			if ( ! grid || ! btn ) { return; }

			var pageSize = parseInt( section.dataset.pageSize, 10 ) || 4;
			var isAnimating = false;

			btn.addEventListener( 'click', function () {
				if ( isAnimating ) { return; }

				// Collect the current batch of hidden cards
				var hidden = Array.from(
					grid.querySelectorAll( '.nk-project-card--hidden' )
				);

				if ( ! hidden.length ) { return; }

				var batch = hidden.slice( 0, pageSize );
				isAnimating = true;

				// Glitch flash before reveal
				glitchBtn( btn );

				// Tiny delay so the glitch plays first
				setTimeout( function () {
					revealBatch( batch, function () {
						isAnimating = false;

						// Count remaining hidden cards
						var remaining = grid.querySelectorAll(
							'.nk-project-card--hidden'
						).length;

						if ( remaining === 0 ) {
							// All projects visible — hide the button
							if ( typeof window.gsap !== 'undefined' ) {
								window.gsap.to( btn.parentElement, {
									opacity:  0,
									y:        -16,
									duration: 0.4,
									ease:     'power2.in',
									onComplete: function () {
										btn.parentElement.style.display = 'none';
									},
								} );
							} else {
								btn.parentElement.style.display = 'none';
							}
						} else {
							// Update counter label
							if ( countEl ) {
								countEl.textContent = '( +' + remaining + ' more )';
							}
							btn.setAttribute( 'aria-label',
								'See more projects — ' + remaining + ' remaining'
							);
						}
					} );
				}, 80 );
			} );
		} );
	} );
} )();
