/**
 * contact-cta/frontend.js — Vanilla JS para nikocrow/contact-cta
 *
 * Maneja:
 *   1. Apertura/cierre del modal
 *   2. Envío del formulario vía AJAX (admin-ajax.php)
 *   3. Accesibilidad: foco dentro del modal, ESC para cerrar
 *
 * Se registra y encola desde nikocrow-blocks.php.
 * Recibe nkContactData = { ajaxUrl, nonce } vía wp_localize_script.
 */

( function () {
	'use strict';

	// ── Helpers ───────────────────────────────────────────────────
	var FOCUSABLE = [
		'a[href]',
		'button:not([disabled])',
		'input:not([disabled])',
		'select:not([disabled])',
		'textarea:not([disabled])',
		'[tabindex]:not([tabindex="-1"])',
	].join( ',' );

	function getFocusable( container ) {
		return Array.from( container.querySelectorAll( FOCUSABLE ) );
	}

	// ── Init ──────────────────────────────────────────────────────
	document.addEventListener( 'DOMContentLoaded', function () {
		var sections = document.querySelectorAll( '.nk-contact-cta' );

		sections.forEach( function ( section ) {
			var btn     = section.querySelector( '.nk-contact-cta__btn' );
			var modal   = section.querySelector( '.nk-contact-modal' );
			var overlay = section.querySelector( '.nk-contact-modal__overlay' );
			var closeBtn = section.querySelector( '.nk-contact-modal__close' );
			var form    = section.querySelector( '.nk-contact-modal__form' );
			var statusEl = section.querySelector( '.nk-contact-modal__status' );
			var submitBtn = section.querySelector( '.nk-contact-modal__submit' );

			if ( ! btn || ! modal ) { return; }

			// ── Open ───────────────────────────────────────────────
			function openModal() {
				modal.classList.add( 'is-open' );
				modal.setAttribute( 'aria-hidden', 'false' );
				btn.setAttribute( 'aria-expanded', 'true' );
				document.body.style.overflow = 'hidden';

				// Focus first field after CSS transition
				var firstInput = modal.querySelector( 'input, textarea' );
				if ( firstInput ) {
					setTimeout( function () { firstInput.focus(); }, 80 );
				}
			}

			// ── Close ──────────────────────────────────────────────
			function closeModal() {
				modal.classList.remove( 'is-open' );
				modal.setAttribute( 'aria-hidden', 'true' );
				btn.setAttribute( 'aria-expanded', 'false' );
				document.body.style.overflow = '';
				btn.focus();
			}

			// ── Focus trap ─────────────────────────────────────────
			modal.addEventListener( 'keydown', function ( e ) {
				if ( e.key !== 'Tab' ) { return; }
				var focusable = getFocusable( modal );
				if ( ! focusable.length ) { return; }
				var first = focusable[ 0 ];
				var last  = focusable[ focusable.length - 1 ];

				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				}
			} );

			// ── Listeners ──────────────────────────────────────────
			btn.addEventListener( 'click', openModal );

			if ( closeBtn ) {
				closeBtn.addEventListener( 'click', closeModal );
			}

			if ( overlay ) {
				overlay.addEventListener( 'click', closeModal );
			}

			document.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Escape' && modal.classList.contains( 'is-open' ) ) {
					closeModal();
				}
			} );

			// ── Form submit ────────────────────────────────────────
			if ( ! form || ! statusEl || ! submitBtn ) { return; }

			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();

				// Get localized data
				var data    = ( typeof nkContactData !== 'undefined' ) ? nkContactData : {};
				var ajaxUrl = data.ajaxUrl || '';
				var nonce   = data.nonce   || '';

				if ( ! ajaxUrl ) {
					setStatus( 'error', '✗ Configuration error. Please contact me directly by email.' );
					return;
				}

				// Build FormData
				var formData = new FormData( form );
				formData.append( 'action', 'nkb_contact_form' );
				formData.append( 'nonce',  nonce );

				// Set loading state
				form.classList.add( 'is-loading' );
				submitBtn.disabled = true;
				clearStatus();

				// AJAX request
				fetch( ajaxUrl, {
					method: 'POST',
					body:   formData,
				} )
				.then( function ( res ) {
					if ( ! res.ok ) { throw new Error( 'Network error ' + res.status ); }
					return res.json();
				} )
				.then( function ( res ) {
					form.classList.remove( 'is-loading' );
					submitBtn.disabled = false;

					if ( res.success ) {
						var msg = ( res.data && res.data.message )
							? res.data.message
							: 'Message sent successfully.';
						setStatus( 'success', '✓ ' + msg );
						form.reset();
						// Auto-close after 3 s
						setTimeout( closeModal, 3000 );
					} else {
						var errMsg = ( res.data && res.data.message )
							? res.data.message
							: 'Failed to send. Please try again.';
						setStatus( 'error', '✗ ' + errMsg );
					}
				} )
				.catch( function () {
					form.classList.remove( 'is-loading' );
					submitBtn.disabled = false;
					setStatus( 'error', '✗ Connection error. Please try again later.' );
				} );
			} );

			// ── Status helpers ─────────────────────────────────────
			function setStatus( type, message ) {
				statusEl.textContent  = message;
				statusEl.className    = 'nk-contact-modal__status is-' + type;
			}

			function clearStatus() {
				statusEl.textContent = '';
				statusEl.className   = 'nk-contact-modal__status';
			}
		} );
	} );
} )();
