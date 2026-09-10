/**
 * Cartexa – Cart Suite for WooCommerce
 * Admin JavaScript — Left Sidebar Navigation
 *
 * Features:
 * 1. Range slider live value display
 * 2. Color picker ↔ hex input two-way sync
 * 3. Color presets — one-click apply
 * 4. Icon picker visual selection update
 * 5. Shortcode copy-to-clipboard
 * 6. Save button feedback
 * 7. Dependent field groups
 *
 * Zero jQuery. Pure vanilla JS.
 *
 * @package Cartexa
 * @since   1.0.0
 */

( function () {
	'use strict';

	const qs  = ( s, c = document ) => c.querySelector( s );
	const qsa = ( s, c = document ) => Array.from( c.querySelectorAll( s ) );
	const on  = ( el, ev, fn ) => el?.addEventListener( ev, fn );

	document.addEventListener( 'DOMContentLoaded', () => {
		initRangeSliders();
		initColorPickers();
		initColorPresets();
		initIconPicker();
		initShortcodeCopy();
		initSaveStatus();
		initDependentFields();
	} );

	/* ─── Range Sliders ──────────────────────────────────────── */

	function initRangeSliders() {
		qsa( '.cartexa-range' ).forEach( range => {
			const wrap  = range.closest( '.cartexa-range-wrap' );
			const numEl = qs( '.cartexa-range-value__num', wrap );
			if ( ! numEl ) return;

			numEl.textContent = range.value;

			range.addEventListener( 'input', () => {
				numEl.textContent = range.value;
			} );
		} );
	}

	/* ─── Color Pickers ──────────────────────────────────────── */

	function initColorPickers() {
		qsa( '.cartexa-color-input' ).forEach( picker => {
			const wrap     = picker.closest( '.cartexa-row__control, .cartexa-card__body' ) || picker.parentElement.parentElement;
			const hexEl    = qs( '.cartexa-color-hex', wrap );
			const resetBtn = qs( '.cartexa-color-reset', wrap );

			if ( hexEl ) {
				on( picker, 'input', () => {
					hexEl.value = picker.value.toUpperCase();
				} );

				on( hexEl, 'input', () => {
					const val = hexEl.value.trim();
					if ( /^#[0-9A-Fa-f]{6}$/.test( val ) ) {
						picker.value = val;
					}
				} );

				on( hexEl, 'blur', () => {
					let val = hexEl.value.trim();
					if ( /^[0-9A-Fa-f]{6}$/.test( val ) ) {
						val = '#' + val.toUpperCase();
						hexEl.value  = val;
						picker.value = val;
					}
				} );
			}

			if ( resetBtn ) {
				on( resetBtn, 'click', () => {
					const def = resetBtn.dataset.default || '#7c3aed';
					picker.value = def;
					if ( hexEl ) hexEl.value = def.toUpperCase();
				} );
			}
		} );
	}

	/* ─── Color Presets ──────────────────────────────────────── */

	function initColorPresets() {
		qsa( '.cartexa-color-presets' ).forEach( presetsEl => {
			const wrap   = presetsEl.closest( '.cartexa-row__control, .cartexa-card__body' ) || presetsEl.parentElement;
			const picker = qs( '.cartexa-color-input', wrap );
			const hexEl  = qs( '.cartexa-color-hex', wrap );

			qsa( '.cartexa-color-preset', presetsEl ).forEach( btn => {
				on( btn, 'click', () => {
					const color = btn.dataset.color;
					if ( ! color ) return;

					if ( picker ) picker.value = color;
					if ( hexEl )  hexEl.value  = color.toUpperCase();

					qsa( '.cartexa-color-preset', presetsEl ).forEach( b => b.classList.remove( 'is-active' ) );
					btn.classList.add( 'is-active' );
				} );
			} );
		} );
	}

	/* ─── Icon Picker ────────────────────────────────────────── */

	function initIconPicker() {
		qsa( '.cartexa-icon-picker' ).forEach( picker => {
			const options = qsa( '.cartexa-icon-option', picker );

			options.forEach( opt => {
				const radio = qs( '.cartexa-icon-option__input', opt );
				if ( ! radio ) return;

				if ( radio.checked ) opt.classList.add( 'is-selected' );

				on( radio, 'change', () => {
					options.forEach( o => o.classList.remove( 'is-selected' ) );
					if ( radio.checked ) opt.classList.add( 'is-selected' );
				} );
			} );
		} );
	}

	/* ─── Shortcode Copy ─────────────────────────────────────── */

	function initShortcodeCopy() {
		qsa( '.cartexa-copy-btn' ).forEach( btn => {
			on( btn, 'click', () => {
				const text = btn.dataset.target;
				if ( text ) copyText( text, btn );
			} );
		} );

		qsa( '.cartexa-copy-code' ).forEach( code => {
			on( code, 'click', () => {
				const text = code.dataset.copy || code.textContent.trim();
				copyText( text, null );
				const orig = code.style.background;
				code.style.background = '#d1fae5';
				setTimeout( () => { code.style.background = orig; }, 1500 );
			} );
		} );
	}

	function copyText( text, btn ) {
		const done = () => {
			if ( ! btn ) return;
			const orig = btn.innerHTML;
			btn.classList.add( 'is-copied' );
			btn.textContent = '✓ Copied!';
			setTimeout( () => {
				btn.classList.remove( 'is-copied' );
				btn.innerHTML = orig;
			}, 1800 );
		};

		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done );
		} else {
			const ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.style.cssText = 'position:fixed;opacity:0;pointer-events:none';
			document.body.appendChild( ta );
			ta.select();
			document.execCommand( 'copy' );
			document.body.removeChild( ta );
			done();
		}
	}

	/* ─── Save Status ────────────────────────────────────────── */

	function initSaveStatus() {
		if ( ! window.location.search.includes( 'settings-updated' ) ) return;

		const status = qs( '.cartexa-save-status' );
		if ( status ) {
			status.textContent = '✓ Settings saved successfully.';
			status.classList.add( 'is-visible' );
			setTimeout( () => status.classList.remove( 'is-visible' ), 3500 );
		}

		qs( '.cartexa-section' )?.scrollIntoView( { behavior: 'smooth', block: 'start' } );
	}

	/* ─── Dependent Fields ───────────────────────────────────── */

	function initDependentFields() {
		qsa( '[data-depends-on]' ).forEach( group => {
			const key    = group.dataset.dependsOn;
			const parent = document.getElementById( 'cartexa_field_' + key );
			if ( ! parent ) return;

			applyState( group, parent.checked );
			on( parent, 'change', () => applyState( group, parent.checked ) );
		} );
	}

	function applyState( group, enabled ) {
		group.style.opacity       = enabled ? '1' : '.4';
		group.style.pointerEvents = enabled ? '' : 'none';
		qsa( 'input, select, textarea', group ).forEach( el => {
			if ( el.type !== 'hidden' ) el.disabled = ! enabled;
		} );
	}

} )();

/* ─── Export / Import Settings ───────────────────────────── */
// Config is passed via wp_add_inline_script() as window.cartexaToolsConfig.
// This avoids any inline <script> tags in PHP templates.

( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		const cfg = window.cartexaToolsConfig;
		if ( ! cfg ) return; // Not on the tools tab — bail.

		const nonce   = cfg.nonce;
		const ajaxUrl = cfg.ajaxUrl;

		// ── Export ──────────────────────────────────────────────
		const exportBtn = document.querySelector( '.cartexa-export-btn' );
		if ( exportBtn ) {
			exportBtn.addEventListener( 'click', async function () {
				this.disabled    = true;
				this.textContent = cartexaAdminL10n.exporting || 'Exporting\u2026';

				try {
					const body = new FormData();
					body.append( 'action', 'cartexa_export_settings' );
					body.append( 'nonce',  nonce );

					const res  = await fetch( ajaxUrl, { method: 'POST', body } );
					const data = await res.json();

					if ( data.success ) {
						const blob = new Blob(
							[ JSON.stringify( data.data, null, 2 ) ],
							{ type: 'application/json' }
						);
						const url  = URL.createObjectURL( blob );
						const link = document.createElement( 'a' );
						link.href     = url;
						link.download = 'cartexa-settings-' + new Date().toISOString().slice( 0, 10 ) + '.json';
						link.click();
						URL.revokeObjectURL( url );
					}
				} catch ( e ) {
					// Silent fail — no console.error in production.
				}

				this.disabled    = false;
				this.textContent = cartexaAdminL10n.exportSettings || 'Export Settings';
			} );
		}

		// ── Import file select ──────────────────────────────────
		const fileInput = document.getElementById( 'cartexa-import-file' );
		const selectBtn = document.querySelector( '.cartexa-import-select-btn' );
		const importBtn = document.querySelector( '.cartexa-import-btn' );
		const fileLabel = document.querySelector( '.cartexa-import-filename' );
		const resultDiv = document.querySelector( '.cartexa-import-result' );

		if ( selectBtn && fileInput ) {
			selectBtn.addEventListener( 'click', function () {
				fileInput.click();
			} );
		}

		if ( fileInput ) {
			fileInput.addEventListener( 'change', function () {
				const file = this.files[ 0 ];
				if ( file ) {
					if ( fileLabel ) fileLabel.textContent = file.name;
					if ( importBtn ) importBtn.style.display = '';
				}
			} );
		}

		// ── Import ──────────────────────────────────────────────
		if ( importBtn ) {
			importBtn.addEventListener( 'click', async function () {
				const file = fileInput ? fileInput.files[ 0 ] : null;
				if ( ! file ) return;

				this.disabled    = true;
				this.textContent = cartexaAdminL10n.importing || 'Importing\u2026';
				if ( resultDiv ) resultDiv.style.display = 'none';

				try {
					const text     = await file.text();
					const settings = JSON.parse( text );

					const body = new FormData();
					body.append( 'action',   'cartexa_import_settings' );
					body.append( 'nonce',    nonce );
					body.append( 'settings', JSON.stringify( settings ) );

					const res  = await fetch( ajaxUrl, { method: 'POST', body } );
					const data = await res.json();

					if ( resultDiv ) {
						resultDiv.style.display = '';
						if ( data.success ) {
							resultDiv.style.color = '#15803d';
							resultDiv.textContent = cartexaAdminL10n.importSuccess || '\u2713 Settings imported successfully. Reloading\u2026';
							setTimeout( function () { location.reload(); }, 1200 );
						} else {
							resultDiv.style.color = '#dc2626';
							resultDiv.textContent = data.data || ( cartexaAdminL10n.importFailed || 'Import failed. Please check the file format.' );
						}
					}
				} catch ( e ) {
					if ( resultDiv ) {
						resultDiv.style.display = '';
						resultDiv.style.color   = '#dc2626';
						resultDiv.textContent   = cartexaAdminL10n.invalidJson || 'Invalid JSON file.';
					}
				}

				this.disabled    = false;
				this.textContent = cartexaAdminL10n.importSettings || 'Import Settings';
			} );
		}
	} );
} )();
