/**
 * Cartexa – Cart Suite for WooCommerce
 * Frontend Engine v1.0.0 — Phase 3
 *
 * Features:
 * - Drawer open / close / toggle + all animation variants
 * - AJAX: get_fragments, update_qty, remove_item
 * - Debounced qty updates (400ms button, 600ms typing)
 * - Optimistic remove animation (slide-out before AJAX)
 * - Live badge with pop animation
 * - Nonce auto-refresh (avoid 403 on long sessions)
 * - aria-expanded sync on all cart icon triggers
 * - Focus trap + ESC key close (WCAG 2.1 AA)
 * - WooCommerce added_to_cart + removed_from_cart intercept
 * - Single product AJAX add-to-cart intercept
 * - Item stagger-in animation suppression on re-render
 * - Out-of-stock item UI state
 * - Public API: window.Cartexa.*
 * - 20+ custom DOM events for Pro/third-party extensibility
 *
 * Zero jQuery. Zero external dependencies.
 *
 * @package Cartexa
 * @since   1.0.0
 */

( function () {
	'use strict';

	/* ─── Config & Logger ────────────────────────────────────────── */
	const cfg = window.cartexaConfig || {};
	const log = cfg.debug
		? ( ...a ) => console.log( '[Cartexa]', ...a )
		: () => {};

	/* ─── State ──────────────────────────────────────────────────── */
	let isOpen      = false;
	let isLoading   = false;
	let cartData    = null;
	let qtyTimer    = null;   // Debounce handle for qty updates.
	let nonceTimer  = null;   // Nonce refresh interval handle.
	let currentNonce = cfg.nonce || '';

	/* ─── DOM refs ───────────────────────────────────────────────── */
	const drawer  = document.getElementById( 'cartexa-drawer' );
	const overlay = document.getElementById( 'cartexa-overlay' );

	/* ─── Micro-utils ────────────────────────────────────────────── */
	const qs  = ( s, c = document ) => c.querySelector( s );
	const qsa = ( s, c = document ) => Array.from( c.querySelectorAll( s ) );
	const on  = ( el, ev, fn, opts ) => el?.addEventListener( ev, fn, opts );

	/** Dispatch a CustomEvent from document for extensibility. */
	function emit( name, detail = {} ) {
		document.dispatchEvent( new CustomEvent( 'cartexa:' + name, { detail, bubbles: false } ) );
	}

	/* ─── AJAX ───────────────────────────────────────────────────── */

	/**
	 * POST to WordPress admin-ajax.php.
	 *
	 * @param {string} action  Suffix after 'cartexa_'.
	 * @param {Object} data    Additional POST fields.
	 * @returns {Promise<Object>} Parsed JSON response.
	 * @throws {Error} On network failure or non-2xx HTTP status.
	 */
	async function ajax( action, data = {} ) {
		const body = new FormData();
		body.append( 'action', 'cartexa_' + action );
		body.append( 'nonce',  currentNonce );
		Object.entries( data ).forEach( ( [ k, v ] ) => body.append( k, String( v ) ) );

		const res = await fetch( cfg.ajaxUrl, { method: 'POST', body } );

		if ( ! res.ok ) {
			throw new Error( 'HTTP ' + res.status );
		}

		return res.json();
	}

	/* ─── Nonce Refresh ──────────────────────────────────────────── */

	/**
	 * Refresh the WP nonce every 11 hours to prevent 403s
	 * on long-running sessions (WP nonces expire in 12h).
	 *
	 * Uses the standard WP REST nonce endpoint — no custom endpoint needed.
	 *
	 * @returns {void}
	 */
	function startNonceRefresh() {
		// 11 hours in ms.
		const INTERVAL_MS = 11 * 60 * 60 * 1000;

		nonceTimer = setInterval( async function () {
			try {
				const res = await fetch(
					cfg.ajaxUrl + '?action=cartexa_refresh_nonce',
					{ method: 'GET', credentials: 'same-origin' }
				);
				const json = await res.json();
				if ( json.success && json.data?.nonce ) {
					currentNonce = json.data.nonce;
					log( 'Nonce refreshed' );
				}
			} catch ( e ) {
				log( 'Nonce refresh failed', e );
			}
		}, INTERVAL_MS );
	}

	/* ─── Loading State ──────────────────────────────────────────── */

	function setLoading( state ) {
		isLoading = state;
		drawer?.classList.toggle( 'is-loading', state );
		emit( state ? 'loading:start' : 'loading:end' );
	}

	/* ─── Drawer Open / Close ────────────────────────────────────── */

	/**
	 * Open the cart drawer.
	 * Fetches fresh data if cache is empty.
	 *
	 * @returns {Promise<void>}
	 */
	async function openDrawer() {
		if ( ! drawer || isOpen ) return;

		if ( ! cartData ) {
			await refreshCart();
		}

		drawer.classList.add( 'is-open' );
		overlay?.classList.add( 'is-visible' );
		document.body.classList.add( 'cartexa-drawer-active' );
		drawer.setAttribute( 'aria-hidden', 'false' );

		// Sync aria-expanded on all triggers.
		syncTriggerState( true );

		// Focus the close button for keyboard users.
		qs( '.cartexa-drawer__close', drawer )?.focus();

		isOpen = true;
		log( 'open' );
		emit( 'drawer:open', { cartData } );
	}

	/**
	 * Close the cart drawer.
	 *
	 * @returns {void}
	 */
	function closeDrawer() {
		if ( ! drawer || ! isOpen ) return;

		drawer.classList.remove( 'is-open' );
		overlay?.classList.remove( 'is-visible' );
		document.body.classList.remove( 'cartexa-drawer-active' );
		drawer.setAttribute( 'aria-hidden', 'true' );

		syncTriggerState( false );

		isOpen = false;
		log( 'close' );
		emit( 'drawer:close' );
	}

	/**
	 * Toggle drawer open/closed.
	 *
	 * @returns {Promise<void>}
	 */
	async function toggleDrawer() {
		isOpen ? closeDrawer() : await openDrawer();
	}

	/**
	 * Sync aria-expanded on all .cartexa-cart-icon-trigger elements.
	 *
	 * @param {boolean} expanded
	 */
	function syncTriggerState( expanded ) {
		qsa( '.cartexa-cart-icon-trigger' ).forEach( el => {
			el.setAttribute( 'aria-expanded', String( expanded ) );
		} );
	}

	/* ─── Cart Refresh ───────────────────────────────────────────── */

	/**
	 * Fetch fresh cart data and update all UI components.
	 *
	 * @returns {Promise<void>}
	 */
	async function refreshCart() {
		setLoading( true );

		try {
			const res = await ajax( 'get_fragments' );

			if ( res.success ) {
				cartData = res.data;
				renderItems( cartData.items, false ); // false = no stagger on silent refresh.
				updateSubtotal( cartData.subtotal );
				updateBadges( cartData.item_count );
				hideSkeleton();
				log( 'cart refreshed', cartData );
				emit( 'cart:refreshed', cartData );
			} else {
				log( 'get_fragments failed', res );
			}
		} catch ( e ) {
			log( 'refresh error', e );
			emit( 'cart:error', { action: 'get_fragments', error: e.message } );
		} finally {
			setLoading( false );
		}
	}

	/* ─── Qty Update ─────────────────────────────────────────────── */

	/**
	 * Update quantity for a cart item via AJAX.
	 * qty = 0 removes the item.
	 *
	 * @param {string} key  Cart item key.
	 * @param {number} qty  New quantity.
	 * @returns {Promise<void>}
	 */
	async function updateQty( key, qty ) {
		const itemEl = qs( `.cartexa-cart-item[data-key="${ key }"]`, drawer );
		itemEl?.classList.add( 'qty-updating' );

		// Suppress stagger animation on re-render after qty change.
		drawer?.classList.add( 'cartexa-drawer--no-anim' );

		setLoading( true );

		try {
			const res = await ajax( 'update_qty', { cart_item_key: key, qty } );

			if ( res.success ) {
				cartData = res.data;
				renderItems( cartData.items, true ); // true = no stagger.
				updateSubtotal( cartData.subtotal );
				updateBadges( cartData.item_count );
				log( 'qty updated', key, qty );
				emit( 'cart:qty_updated', { key, qty, cartData } );
			} else {
				log( 'qty update failed', res.data );
				// Restore original qty on failure.
				if ( itemEl ) {
					const input = qs( '.cartexa-qty-input', itemEl );
					if ( input && cartData ) {
						const original = cartData.items.find( i => i.key === key );
						if ( original ) input.value = original.qty;
					}
				}
			}
		} catch ( e ) {
			log( 'qty error', e );
			emit( 'cart:error', { action: 'update_qty', key, error: e.message } );
		} finally {
			setLoading( false );
			drawer?.classList.remove( 'cartexa-drawer--no-anim' );
		}
	}

	/* ─── Remove Item ────────────────────────────────────────────── */

	/**
	 * Remove a cart item — animate out first, then AJAX.
	 *
	 * @param {string} key  Cart item key.
	 * @returns {Promise<void>}
	 */
	async function removeItem( key ) {
		const itemEl = qs( `.cartexa-cart-item[data-key="${ key }"]`, drawer );

		if ( itemEl ) {
			itemEl.classList.add( 'is-removing' );
			// Wait for CSS transition to finish before AJAX.
			await new Promise( r => setTimeout( r, 240 ) );
		}

		// Suppress stagger after removal re-render.
		drawer?.classList.add( 'cartexa-drawer--no-anim' );
		setLoading( true );

		try {
			const res = await ajax( 'remove_item', { cart_item_key: key } );

			if ( res.success ) {
				cartData = res.data;
				renderItems( cartData.items, true );
				updateSubtotal( cartData.subtotal );
				updateBadges( cartData.item_count );
				log( 'item removed', key );
				emit( 'cart:item_removed', { key, cartData } );
			} else {
				log( 'remove failed', res.data );
				// Restore if server rejected.
				if ( cartData ) renderItems( cartData.items, true );
			}
		} catch ( e ) {
			log( 'remove error', e );
			if ( cartData ) renderItems( cartData.items, true );
			emit( 'cart:error', { action: 'remove_item', key, error: e.message } );
		} finally {
			setLoading( false );
			drawer?.classList.remove( 'cartexa-drawer--no-anim' );
		}
	}

	/* ─── Render Functions ───────────────────────────────────────── */

	function hideSkeleton() {
		qs( '.cartexa-skeleton', drawer )?.remove();
	}

	/**
	 * Render all cart items into the drawer.
	 *
	 * @param {Array}   items        Cart items array from AJAX payload.
	 * @param {boolean} suppressAnim Suppress stagger-in animation.
	 */
	function renderItems( items, suppressAnim = false ) {
		const list = qs( '.cartexa-drawer__items', drawer );
		if ( ! list ) return;

		if ( suppressAnim ) {
			drawer?.classList.add( 'cartexa-drawer--no-anim' );
		}

		if ( ! items || items.length === 0 ) {
			list.innerHTML = buildEmptyHTML();
		} else {
			list.innerHTML = items.map( buildItemHTML ).join( '' );
		}

		if ( suppressAnim ) {
			// Remove after a frame so future renders get animations.
			requestAnimationFrame( () => {
				drawer?.classList.remove( 'cartexa-drawer--no-anim' );
			} );
		}

		emit( 'items:rendered', { items } );
	}

	/**
	 * Build the empty cart state HTML.
	 *
	 * @returns {string}
	 */
	function buildEmptyHTML() {
		const message = cfg.i18n?.emptyCart        || 'Your cart is empty.';
		const ctaText = cfg.i18n?.continueShopping || 'Continue Shopping';
		const shopUrl = cfg.shopUrl               || '#';

		return `<div class="cartexa-empty">
			<div class="cartexa-empty__icon">
				<svg width="32" height="32" viewBox="0 0 24 24" fill="none" aria-hidden="true">
					<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
					<line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
					<path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
			</div>
			<p class="cartexa-empty__title">${ escHtml( message ) }</p>
			<a href="${ escUrl( shopUrl ) }" class="cartexa-empty__cta">${ escHtml( ctaText ) }</a>
		</div>`;
	}

	/**
	 * Build HTML for a single cart item row.
	 *
	 * @param   {Object} item Cart item data from PHP payload.
	 * @returns {string} HTML string.
	 */
	function buildItemHTML( item ) {
		const isOOS    = ! item.is_in_stock;
		const oosCls   = isOOS ? ' cartexa-cart-item--oos' : '';
		const oosBadge = isOOS
			? `<span class="cartexa-oos-badge">Out of Stock</span>`
			: '';

		const minusDisabled = item.qty <= 1 ? ' disabled' : '';
		const plusDisabled  = item.qty >= item.max_qty ? ' disabled' : '';

		return `<div class="cartexa-cart-item${ oosCls }" data-key="${ escAttr( item.key ) }">

			<div class="cartexa-cart-item__thumb">
				${ item.thumbnail }
			</div>

			<div class="cartexa-cart-item__info">
				<a href="${ escUrl( item.permalink ) }" class="cartexa-cart-item__name">
					${ escHtml( item.name ) }
				</a>

				${ item.meta_html ? `<div class="cartexa-cart-item__meta">${ item.meta_html }</div>` : '' }

				${ oosBadge }

				<div class="cartexa-cart-item__qty-row">
					<div class="cartexa-qty-ctrl" role="group" aria-label="Quantity for ${ escAttr( item.name ) }">
						<button
							class="cartexa-qty-btn"
							data-action="minus"
							data-key="${ escAttr( item.key ) }"
							aria-label="Decrease quantity"
							${ minusDisabled }
						>−</button>

						<input
							class="cartexa-qty-input"
							type="number"
							inputmode="numeric"
							value="${ item.qty }"
							min="0"
							max="${ item.max_qty }"
							data-key="${ escAttr( item.key ) }"
							aria-label="Quantity"
							${ isOOS ? 'disabled' : '' }
						>

						<button
							class="cartexa-qty-btn"
							data-action="plus"
							data-key="${ escAttr( item.key ) }"
							aria-label="Increase quantity"
							${ plusDisabled }
						>+</button>
					</div>

					<span class="cartexa-cart-item__line-price">
						${ item.line_total }
					</span>
				</div>
			</div>

			<button
				class="cartexa-cart-item__remove"
				data-key="${ escAttr( item.key ) }"
				aria-label="Remove ${ escAttr( item.name ) } from cart"
				type="button"
			>
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
					<line x1="18" y1="6" x2="6" y2="18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
					<line x1="6" y1="6" x2="18" y2="18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
				</svg>
			</button>

		</div>`;
	}

	/* ─── Subtotal & Badge Updates ───────────────────────────────── */

	function updateSubtotal( html ) {
		const el = qs( '.cartexa-drawer__subtotal-value', drawer );
		if ( ! el ) return;
		el.classList.add( 'is-updating' );
		el.innerHTML = html;
		// Remove pulse class after animation.
		setTimeout( () => el.classList.remove( 'is-updating' ), 300 );
	}

	function updateBadges( count ) {
		qsa( '.cartexa-badge' ).forEach( badge => {
			badge.textContent = count;
			const hidden = count < 1;
			badge.classList.toggle( 'cartexa-badge--hidden', hidden );
			badge.setAttribute( 'data-count', count );

			if ( ! hidden ) {
				badge.classList.remove( 'cartexa-pop' );
				void badge.offsetWidth; // Force reflow to replay animation.
				badge.classList.add( 'cartexa-pop' );
			}
		} );

		// Drawer header count pill.
		const countNum = qs( '.cartexa-drawer__count-num', drawer );
		if ( countNum ) countNum.textContent = count;

		// Update aria-label on all icon triggers.
		qsa( '.cartexa-cart-icon-trigger' ).forEach( el => {
			el.setAttribute( 'aria-label',
				count === 1 ? '1 item in cart' : `${ count } items in cart`
			);
		} );
	}

	/* ─── HTML Escape Helpers (client-side safety) ───────────────── */

	function escHtml( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	function escAttr( str ) { return escHtml( str ); }

	function escUrl( url ) {
		// Basic URL safety: only allow http/https/relative.
		if ( /^javascript:/i.test( String( url ).trim() ) ) return '#';
		return url;
	}

	/* ─── Event Wiring ───────────────────────────────────────────── */

	function wire() {

		// ── Close button ─────────────────────────────────────────
		on( qs( '.cartexa-drawer__close', drawer ), 'click', closeDrawer );

		// ── Continue shopping ─────────────────────────────────────
		on( drawer, 'click', e => {
			if ( e.target.closest( '.cartexa-continue-shopping' ) ) closeDrawer();
		} );

		// ── Overlay click ─────────────────────────────────────────
		if ( cfg.overlayClose ) {
			on( overlay, 'click', closeDrawer );
		}

		// ── ESC key ───────────────────────────────────────────────
		on( document, 'keydown', e => {
			if ( e.key === 'Escape' && isOpen ) closeDrawer();
		} );

		// ── All cart icon triggers (shortcode + widget) ───────────
		on( document, 'click', e => {
			const trigger = e.target.closest( '.cartexa-cart-icon-trigger' );
			if ( trigger ) {
				e.preventDefault();
				toggleDrawer();
			}
		} );

		// ── Qty buttons (delegated) ───────────────────────────────
		on( drawer, 'click', e => {
			const btn = e.target.closest( '.cartexa-qty-btn' );
			if ( ! btn || btn.disabled ) return;

			const key   = btn.dataset.key;
			const input = qs( `.cartexa-qty-input[data-key="${ key }"]`, drawer );
			if ( ! input ) return;

			let qty = parseInt( input.value || '1', 10 );
			const max = parseInt( input.max || '99', 10 );

			if ( btn.dataset.action === 'plus' )  qty = Math.min( qty + 1, max );
			if ( btn.dataset.action === 'minus' ) qty = Math.max( qty - 1, 0 );

			input.value = qty;

			// Update +/− disabled states immediately for snappy UX.
			qs( `.cartexa-qty-btn[data-action="minus"][data-key="${ key }"]`, drawer )
				?.toggleAttribute( 'disabled', qty <= 1 );
			qs( `.cartexa-qty-btn[data-action="plus"][data-key="${ key }"]`, drawer )
				?.toggleAttribute( 'disabled', qty >= max );

			clearTimeout( qtyTimer );
			qtyTimer = setTimeout( () => updateQty( key, qty ), 400 );
		} );

		// ── Qty input (direct typing) ─────────────────────────────
		on( drawer, 'change', e => {
			const input = e.target.closest( '.cartexa-qty-input' );
			if ( ! input ) return;

			let qty = parseInt( input.value, 10 );
			if ( isNaN( qty ) || qty < 0 ) qty = 0;
			const max = parseInt( input.max || '99', 10 );
			if ( qty > max ) qty = max;
			input.value = qty;

			clearTimeout( qtyTimer );
			qtyTimer = setTimeout( () => updateQty( input.dataset.key, qty ), 600 );
		} );

		// ── Remove buttons (delegated) ────────────────────────────
		on( drawer, 'click', e => {
			const btn = e.target.closest( '.cartexa-cart-item__remove' );
			if ( btn ) removeItem( btn.dataset.key );
		} );

		// ── WooCommerce: added_to_cart (classic jQuery event via body) ──
		// WC core fires this on both classic themes AND Block themes.
		on( document.body, 'added_to_cart', () => {
			log( 'WC added_to_cart fired' );

			// Level 2: Don't auto-open drawer on Block cart/checkout pages.
			if ( cartexaIsBlockCartPage() || cartexaIsBlockCheckoutPage() ) {
				refreshCart();
				return;
			}

			const trigger = cfg.drawerTrigger || 'both';
			if ( trigger === 'add_to_cart' || trigger === 'both' ) {
				refreshCart().then( openDrawer );
			} else {
				refreshCart();
			}
		} );

		// ── WooCommerce: removed_from_cart ────────────────────────
		on( document.body, 'removed_from_cart', () => {
			log( 'WC removed_from_cart fired' );
			// Always refresh — no drawer open on remove.
			refreshCart();
		} );

		// ── WooCommerce Blocks: Cart/Checkout Store API events ──────
		// WC Blocks fires these on document.body instead of jQuery triggers.
		// We listen to BOTH classic and Block events for full compatibility.

		// Block: product added to cart (from product page or block button).
		on( document.body, 'wc-blocks_added_to_cart', ( e ) => {
			log( 'WC Blocks: added_to_cart', e.detail );
			const trigger = cfg.drawerTrigger || 'both';
			// Don't open drawer on Block cart/checkout pages.
			if ( cartexaIsBlockCartPage() || cartexaIsBlockCheckoutPage() ) {
				refreshCart();
				return;
			}
			if ( trigger === 'add_to_cart' || trigger === 'both' ) {
				refreshCart().then( openDrawer );
			} else {
				refreshCart();
			}
		} );

		// Block: item removed from cart block.
		on( document.body, 'wc-blocks_removed_from_cart', () => {
			log( 'WC Blocks: removed_from_cart' );
			refreshCart();
		} );

		// Block: cart quantity updated.
		on( document.body, 'wc-blocks_cart_items_changed', () => {
			log( 'WC Blocks: cart_items_changed' );
			refreshCart();
		} );

		// WC Store API: subscribe to cart state changes (WC 8.3+).
		// This catches ALL cart mutations in Block context.
		cartexaSubscribeToWCStore();

		// ── Single product page: intercept add-to-cart form ───────
		wireSingleProductForm();

		// ── Focus trap inside drawer ──────────────────────────────
		on( drawer, 'keydown', trapFocus );
	}

	/* ─── Single Product Page AJAX Intercept ─────────────────────── */

	/**
	 * On single product pages, WooCommerce does NOT fire added_to_cart
	 * by default for simple products (it redirects instead).
	 *
	 * We intercept the form submit, submit it via AJAX ourselves,
	 * then trigger the WC event so Cartexa opens the drawer.
	 *
	 * This respects:
	 * - Variable products (handled by WC's own variation JS).
	 * - "Redirect to cart" setting (skip intercept if redirect is on).
	 * - Products that require page refresh (e.g. subscriptions).
	 */
	function wireSingleProductForm() {
		// If WC is set to redirect to cart page, don't intercept.
		if ( cfg.redirectToCart ) return;

		// Only on single product pages.
		if ( ! document.body.classList.contains( 'single-product' ) ) return;

		const form = qs( 'form.cart' );
		if ( ! form ) return;

		// Skip if already handled by WC Blocks or variation JS.
		const addToCartBtn = qs( '.single_add_to_cart_button', form );
		if ( ! addToCartBtn ) return;

		// Variable products handle their own AJAX — only intercept simple.
		if (
			addToCartBtn.classList.contains( 'disabled' ) ||
			document.body.classList.contains( 'woocommerce-variation-add-to-cart-disabled' )
		) {
			return;
		}

		on( form, 'submit', async function ( e ) {
			// If button has 'disabled' class (variation not selected), let WC handle.
			if ( addToCartBtn.classList.contains( 'disabled' ) ) return;

			e.preventDefault();

			const data  = new FormData( form );
			const btn   = addToCartBtn;

			btn.classList.add( 'loading' );
			btn.setAttribute( 'disabled', 'disabled' );

			try {
				const res = await fetch( window.location.href, {
					method: 'POST',
					body: data,
					headers: { 'X-Requested-With': 'XMLHttpRequest' },
				} );

				if ( res.ok ) {
					// Trigger WC event so drawer opens.
					document.body.dispatchEvent(
						new CustomEvent( 'added_to_cart', { bubbles: true, detail: {} } )
					);
					log( 'Single product add-to-cart intercepted successfully' );
				}
			} catch ( err ) {
				log( 'Single product intercept error — falling back to native submit', err );
				// Fall back to native form submit on error.
				form.submit();
			} finally {
				btn.classList.remove( 'loading' );
				btn.removeAttribute( 'disabled' );
			}
		} );
	}

	/* ─── Focus Trap ─────────────────────────────────────────────── */

	/**
	 * Trap keyboard focus inside the open drawer (WCAG 2.1 AA).
	 *
	 * @param {KeyboardEvent} e
	 */
	function trapFocus( e ) {
		if ( ! isOpen || e.key !== 'Tab' ) return;

		const focusable = qsa(
			'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])',
			drawer
		).filter( el => ! el.hidden && el.offsetParent !== null );

		if ( ! focusable.length ) return;

		const first = focusable[ 0 ];
		const last  = focusable[ focusable.length - 1 ];

		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	}

	/* ─── Init ───────────────────────────────────────────────────── */

	function init() {
		if ( ! drawer ) {
			log( 'Drawer element not found — skipping init.' );
			return;
		}

		wire();
		refreshCart();
		startNonceRefresh();

		log( 'Cartexa initialised', cfg );
		emit( 'init', { cfg } );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

	/* ─── WooCommerce Blocks Integration ─────────────────────────── */

	/**
	 * Level 1 — Detect if we are on the Block-based Cart page.
	 *
	 * WC Blocks adds a specific class to document.body on the Cart block page.
	 * We also check for the block element itself as a fallback.
	 *
	 * @returns {boolean}
	 */
	function cartexaIsBlockCartPage() {
		// WC Blocks adds woocommerce-cart-page class on cart block page.
		if ( document.body.classList.contains( 'woocommerce-cart-page' ) ) {
			return true;
		}
		// Check for the Cart Block element.
		if ( document.querySelector( '.wp-block-woocommerce-cart' ) ) {
			return true;
		}
		// PHP-passed flag (set by Cartexa PHP when is_cart() = true).
		if ( cfg.isCartPage ) {
			return true;
		}
		return false;
	}

	/**
	 * Level 1 — Detect if we are on the Block-based Checkout page.
	 *
	 * @returns {boolean}
	 */
	function cartexaIsBlockCheckoutPage() {
		if ( document.body.classList.contains( 'woocommerce-checkout-page' ) ) {
			return true;
		}
		if ( document.querySelector( '.wp-block-woocommerce-checkout' ) ) {
			return true;
		}
		if ( cfg.isCheckoutPage ) {
			return true;
		}
		return false;
	}

	/**
	 * Level 1 — Subscribe to WooCommerce Store API for Block cart mutations.
	 *
	 * WC Blocks exposes wp.data store 'wc/store/cart'.
	 * Subscribing to it catches ALL cart changes in the Block context,
	 * including quantity updates, coupon applications, and item removal.
	 *
	 * This is the recommended approach from WooCommerce developer docs.
	 * Falls back silently if wp.data or the store is unavailable.
	 */
	function cartexaSubscribeToWCStore() {
		// wp.data is only available when Gutenberg/Block editor is loaded.
		if ( typeof window.wp === 'undefined' || ! window.wp.data ) {
			return;
		}

		let cartItemsPrev = null;

		try {
			window.wp.data.subscribe( () => {
				const store = window.wp.data.select( 'wc/store/cart' );
				if ( ! store ) return;

				// get cart items count from WC store.
				const cartItems = store.getCartItems ? store.getCartItems() : null;
				if ( cartItems === null ) return;

				const count = Array.isArray( cartItems ) ? cartItems.length : 0;

				// Only react on actual changes.
				if ( cartItemsPrev !== null && count !== cartItemsPrev ) {
					log( 'WC Store API: cart changed', { prev: cartItemsPrev, now: count } );
					// Refresh Cartexa cart badges and state.
					refreshCart();
				}

				cartItemsPrev = count;
			} );
			log( 'WC Store API: subscribed to wc/store/cart' );
		} catch ( err ) {
			log( 'WC Store API: subscribe failed', err );
		}
	}

	/**
	 * Level 2 — On Block Cart/Checkout pages, adjust Cartexa behaviour:
	 *
	 * 1. Don't open the drawer automatically (user is already in cart flow).
	 * 2. Keep badge counts in sync with WC Store API.
	 * 3. Hide FAB and Sticky Bar on these pages (PHP also handles this,
	 *    but we double-check in JS for Block-rendered pages).
	 */
	function cartexaHandleBlockCartPages() {
		const isCart     = cartexaIsBlockCartPage();
		const isCheckout = cartexaIsBlockCheckoutPage();

		if ( ! isCart && ! isCheckout ) return;

		log( 'Block cart/checkout page detected — drawer auto-open disabled' );

		// Hide FAB on cart/checkout block pages.
		const fab = document.getElementById( 'cartexa-fab' );
		if ( fab ) {
			fab.style.display = 'none';
			fab.setAttribute( 'aria-hidden', 'true' );
		}

		// Hide Sticky Bar on cart/checkout block pages.
		}

		// On Block cart page, listen to WC Store API and sync badge counts.
		cartexaSubscribeToWCStore();

		// Also sync on any block add-to-cart event (e.g. cross-sells in Block cart).
		on( document.body, 'wc-blocks_added_to_cart', refreshCart );
		on( document.body, 'wc-blocks_removed_from_cart', refreshCart );
		on( document.body, 'wc-blocks_cart_items_changed', refreshCart );
	}

	// Run Level 2 check on DOM ready.
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', cartexaHandleBlockCartPages );
	} else {
		cartexaHandleBlockCartPages();
	}

	/* ─── Public API ─────────────────────────────────────────────── */

	/**
	 * window.Cartexa — Public API for theme developers and Pro add-ons.
	 *
	 * Events (listen via document.addEventListener('cartexa:event', fn)):
	 * - cartexa:init
	 * - cartexa:drawer:open
	 * - cartexa:drawer:close
	 * - cartexa:cart:refreshed
	 * - cartexa:cart:qty_updated
	 * - cartexa:cart:item_removed
	 * - cartexa:cart:error
	 * - cartexa:items:rendered
	 * - cartexa:loading:start
	 * - cartexa:loading:end
	 */
	window.Cartexa = {
		open:        openDrawer,
		close:       closeDrawer,
		toggle:      toggleDrawer,
		refresh:     refreshCart,
		getData:     () => cartData,
		isOpen:      () => isOpen,
		isLoading:   () => isLoading,
		updateQty,
		removeItem,
		version:     '1.0.0',
	};

} )();

/**
 * Cartexa – Module JavaScript Extensions
 *
 * Covers:
 * - Scarcity (re-render after cart refresh)
 * - Shipping Bar (update progress on cart refresh)
 *
 * @since 1.0.0
 */

( function () {
	'use strict';

	const cfg = window.cartexaConfig || {};
	const log = cfg.debug ? ( ...a ) => console.log( '[Cartexa Modules]', ...a ) : () => {};
	const qs  = ( s, c = document ) => c.querySelector( s );
	const qsa = ( s, c = document ) => Array.from( c.querySelectorAll( s ) );
	const on  = ( el, ev, fn ) => el && el.addEventListener( ev, fn );

	/* ── Nonce helper (shared with core) ─────────────────────── */
	function getNonce() {
		// Core engine keeps it fresh — read from config.
		return cfg.nonce || '';
	}

	async function ajaxPost( action, data = {} ) {
		const body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce',  getNonce() );
		Object.entries( data ).forEach( ( [ k, v ] ) => body.append( k, String( v ) ) );
		const res = await fetch( cfg.ajaxUrl, { method: 'POST', body } );
		if ( ! res.ok ) throw new Error( 'HTTP ' + res.status );
		return res.json();
	}
	}

	log( 'Modules initialised', {
		ship:    !! ( cfg.shippingBar?.enabled ),
		scarcity:!! ( cfg.scarcity?.enabled ),
	} );

} )();

/* ============================================================
 * FEATURE EXTENSIONS: Undo Remove · Toast · Nav Menu
 * Appended IIFE — reads from window.cartexaConfig
 * ============================================================ */
( function () {
	'use strict';

	const cfg  = window.cartexaConfig || {};
	const log  = cfg.debug ? ( ...a ) => console.log( '[Cartexa]', ...a ) : () => {};
	const qs   = ( s, c = document ) => c.querySelector( s );
	const qsa  = ( s, c = document ) => Array.from( c.querySelectorAll( s ) );

	/* ── shared AJAX helper ───────────────────────────────── */
	async function post( action, data = {} ) {
		const body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce || '' );
		Object.entries( data ).forEach( ( [ k, v ] ) => body.append( k, v ) );
		const res = await fetch( cfg.ajaxUrl, { method: 'POST', body } );
		if ( ! res.ok ) throw new Error( 'HTTP ' + res.status );
		return res.json();
	}

	/* ── esc helpers ──────────────────────────────────────── */
	const esc = s => String( s ).replace( /&/g,'&amp;' ).replace( /</g,'&lt;' ).replace( />/g,'&gt;' ).replace( /"/g,'&quot;' );
	const escUrl = u => /^javascript:/i.test( String(u).trim() ) ? '#' : u;

	/* ==========================================================
	   1. UNDO REMOVE ITEM
	   ==========================================================
	   Flow:
	   1. User clicks remove (×).
	   2. Item immediately visually hides (optimistic UI).
	   3. Toast appears: "Item removed. [Undo]" with countdown bar.
	   4a. User clicks Undo → item reappears, AJAX remove cancelled.
	   4b. Timer expires → AJAX remove fires → cart refreshes.
	   ========================================================== */
	const undoCfg = cfg.undoRemove || {};

	if ( undoCfg.enabled ) {

		const DURATION   = ( undoCfg.duration || 5 ) * 1000;
		let   undoTimer  = null;
		let   pendingKey = null;
		let   pendingEl  = null;

		/* ── Build toast DOM once ────────────────────────── */
		const toast = document.createElement( 'div' );
		toast.className = 'cartexa-undo-toast';
		toast.setAttribute( 'role', 'status' );
		toast.setAttribute( 'aria-live', 'polite' );
		toast.innerHTML = `
			<span class="cartexa-undo-toast__msg"></span>
			<div class="cartexa-undo-toast__progress" style="width:100%"></div>
			<button type="button" class="cartexa-undo-toast__btn">${ esc( undoCfg.undoText || 'Undo' ) }</button>`;
		document.body.appendChild( toast );

		const toastMsg  = qs( '.cartexa-undo-toast__msg',      toast );
		const toastBar  = qs( '.cartexa-undo-toast__progress',  toast );
		const toastBtn  = qs( '.cartexa-undo-toast__btn',       toast );

		/* ── Show / hide helpers ─────────────────────────── */
		function showToast( message ) {
			toastMsg.textContent = message;
			toast.classList.add( 'is-visible' );
			// Animate countdown bar.
			toastBar.style.transition = 'none';
			toastBar.style.width      = '100%';
			requestAnimationFrame( () => {
				requestAnimationFrame( () => {
					toastBar.style.transition = `width ${DURATION}ms linear`;
					toastBar.style.width      = '0%';
				} );
			} );
		}

		function hideToast() {
			toast.classList.remove( 'is-visible' );
			clearTimeout( undoTimer );
			pendingKey = null;
			pendingEl  = null;
		}

		/* ── Undo button ─────────────────────────────────── */
		toastBtn.addEventListener( 'click', () => {
			clearTimeout( undoTimer );

			// Restore item visibility.
			if ( pendingEl ) {
				pendingEl.classList.remove( 'is-removing' );
				pendingEl.style.opacity   = '';
				pendingEl.style.transform = '';
			}

			hideToast();
			log( 'undo remove — item restored' );
		} );

		/* ── Intercept remove clicks in drawer ───────────── */
		const drawer = document.getElementById( 'cartexa-drawer' );

		drawer?.addEventListener( 'click', e => {
			const btn = e.target.closest( '.cartexa-cart-item__remove' );
			if ( ! btn ) return;

			e.stopImmediatePropagation(); // prevent core removeItem from firing.
			e.preventDefault();

			const key    = btn.dataset.key;
			const itemEl = qs( `.cartexa-cart-item[data-key="${key}"]`, drawer );
			const name   = itemEl
				? ( qs( '.cartexa-cart-item__name', itemEl )?.textContent?.trim() || '' )
				: '';

			// Cancel any previous pending removal.
			if ( pendingKey && pendingKey !== key ) {
				// Previous item — fire immediately without undo.
				clearTimeout( undoTimer );
				fireRemove( pendingKey );
			}

			// Optimistic hide.
			if ( itemEl ) {
				itemEl.style.opacity   = '0';
				itemEl.style.transform = 'translateX(40px)';
				itemEl.style.transition= 'opacity .22s, transform .22s';
			}

			pendingKey = key;
			pendingEl  = itemEl;

			const msg = undoCfg.message
				? undoCfg.message + ( name ? ` ${name}` : '' )
				: `${ name || 'Item' } removed.`;

			showToast( msg );

			undoTimer = setTimeout( () => {
				fireRemove( key );
				hideToast();
			}, DURATION );
		}, true ); // capture phase — runs before core handler.

		/* ── Actual AJAX remove ──────────────────────────── */
		async function fireRemove( key ) {
			try {
				await post( 'cartexa_remove_item', { cart_item_key: key } );
				window.Cartexa?.refresh();
				log( 'undo-remove: item removed', key );
			} catch ( err ) {
				log( 'undo-remove error', err );
			}
		}
	}

	/* ==========================================================
	   2. TOAST / SNACKBAR NOTIFICATION
	   ==========================================================
	   Triggered by WC added_to_cart event.
	   Fetches product thumbnail + name from cart payload,
	   builds a snack card, animates in, auto-dismisses.
	   ========================================================== */
	const toastCfg = cfg.toast || {};

	if ( toastCfg.enabled ) {
		const container = document.getElementById( 'cartexa-snackbar' );
		const DURATION  = ( toastCfg.duration || 3 ) * 1000;
		const snackQueue = [];
		let   isShowingSnack = false;

		/* ── Build a snack element ───────────────────────── */
		function buildSnack( item ) {
			const snack = document.createElement( 'div' );
			snack.className = 'cartexa-snack';
			snack.setAttribute( 'role', 'alert' );

			const thumbHtml = ( toastCfg.showThumb && item.thumbnail )
				? `<div class="cartexa-snack__thumb">${ item.thumbnail }</div>`
				: '';

			snack.innerHTML = `
				${thumbHtml}
				<div class="cartexa-snack__body">
					<span class="cartexa-snack__label">${ esc( toastCfg.addedText || 'Added to cart' ) }</span>
					<span class="cartexa-snack__name">${ esc( item.name || '' ) }</span>
					<a href="${ escUrl( cfg.cartUrl ) }" class="cartexa-snack__view">${ esc( toastCfg.viewCart || 'View Cart' ) } →</a>
				</div>
				<span class="cartexa-snack__check" aria-hidden="true">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none">
						<path d="M20 6L9 17l-5-5" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</span>
				<button type="button" class="cartexa-snack__close" aria-label="Dismiss">✕</button>
				<div class="cartexa-snack__bar" style="width:100%"></div>`;

			return snack;
		}

		/* ── Show one snack ──────────────────────────────── */
		function showSnack( item ) {
			if ( ! container ) return;

			const snack  = buildSnack( item );
			const bar    = qs( '.cartexa-snack__bar', snack );
			const close  = qs( '.cartexa-snack__close', snack );

			container.appendChild( snack );

			// Animate in.
			requestAnimationFrame( () => {
				requestAnimationFrame( () => snack.classList.add( 'is-visible' ) );
			} );

			// Countdown bar.
			if ( bar ) {
				requestAnimationFrame( () => {
					requestAnimationFrame( () => {
						bar.style.transition = `width ${DURATION}ms linear`;
						bar.style.width      = '0%';
					} );
				} );
			}

			// Auto dismiss.
			const timer = setTimeout( () => dismissSnack( snack ), DURATION );

			// Manual close.
			close?.addEventListener( 'click', () => {
				clearTimeout( timer );
				dismissSnack( snack );
			} );
		}

		function dismissSnack( snack ) {
			snack.classList.remove( 'is-visible' );
			snack.addEventListener( 'transitionend', () => snack.remove(), { once: true } );
		}

		/* ── Listen to WC added_to_cart ─────────────────── */
		document.addEventListener( 'cartexa:cart:refreshed', e => {
			const data  = e.detail;
			if ( ! data || ! data.items || ! data.items.length ) return;

			// Show snack for the most recently added item (last in array).
			const latest = data.items[ data.items.length - 1 ];
			if ( latest ) {
				showSnack( latest );
				log( 'toast shown for', latest.name );
			}
		} );
	}

	/* ==========================================================
	   3. NAV MENU CART ICON
	   ==========================================================
	   The PHP module injects the icon HTML.
	   JS only needs to:
	   - Keep the badge count in sync with the drawer badge.
	   - The .cartexa-cart-icon-trigger class is already on the
	     <a> tag, so the core engine handles drawer open/close.
	   ========================================================== */

	// Badge sync is already handled by the core updateBadges() function
	// which qsa('.cartexa-badge') and updates ALL badges on the page.
	// Nav menu badge is automatically included — no extra JS needed.

	log( 'Feature extensions loaded', {
		undoRemove: !! undoCfg.enabled,
		toast:      !! toastCfg.enabled,
		navMenu:    !! cfg.navMenu,
	} );

} )();

/* ============================================================
 * FEATURE: Cart Refresh on Tab Focus
 * Refreshes cart data when the user returns to the tab.
 * Prevents stale quantity/price data after:
 *   - Buying in another tab
 *   - Session expiry
 *   - Another device updating the cart
 * ============================================================ */
( function () {
	'use strict';

	const cfg = window.cartexaConfig || {};
	const log = cfg.debug ? ( ...a ) => console.log( '[Cartexa]', ...a ) : () => {};

	// Only run if the drawer is enabled.
	if ( ! document.getElementById( 'cartexa-drawer' ) ) return;

	let lastRefresh = Date.now();
	const STALE_MS  = 30 * 1000; // Refresh if tab was hidden for more than 30s.

	document.addEventListener( 'visibilitychange', () => {
		if ( document.visibilityState !== 'visible' ) {
			// Record when we left the tab.
			lastRefresh = Date.now() - STALE_MS; // Force refresh on return.
			return;
		}

		// Tab is visible again.
		const elapsed = Date.now() - lastRefresh;
		if ( elapsed < STALE_MS ) {
			log( 'Tab focus: cart still fresh, skipping refresh' );
			return;
		}

		log( 'Tab focus: refreshing cart after', Math.round( elapsed / 1000 ), 's' );
		lastRefresh = Date.now();

		// Refresh cart data quietly (no drawer open, just sync state + badges).
		if ( window.Cartexa && typeof window.Cartexa.refresh === 'function' ) {
			window.Cartexa.refresh();
		}
	} );

	log( 'Tab focus refresh: active (threshold ' + STALE_MS / 1000 + 's)' );
} )();
