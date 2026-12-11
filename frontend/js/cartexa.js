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
	const pendingQty = new Map(); // cart-item key → { timer, qty } (debounced edits not yet sent).
	let qtyQueue    = Promise.resolve(); // Serialises qty requests so concurrent edits never race on the WC session.
	let lastOpener  = null;   // Element that opened the drawer; focus returns to it on close.
	let noticeTimer = null;   // Auto-dismiss handle for the in-drawer notice.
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

	/**
	 * A product was just added from outside the drawer (archive, product page,
	 * WooCommerce Blocks). Tell listeners (e.g. the toast) whether the drawer
	 * is about to open, and return that decision.
	 *
	 * @return {boolean} True when the drawer will open.
	 */
	function announceAdd() {
		const onBlockPage = cartexaIsBlockCartPage() || cartexaIsBlockCheckoutPage();
		const trigger    = cfg.drawerTrigger || 'both';
		const willOpen   = ! onBlockPage && ( 'add_to_cart' === trigger || 'both' === trigger );
		emit( 'cart:added', { willOpen } );
		return willOpen;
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
	async function ajax( action, data = {}, isRetry = false ) {
		const body = new FormData();
		body.append( 'action', 'cartexa_' + action );
		body.append( 'nonce',  currentNonce );
		Object.entries( data ).forEach( ( [ k, v ] ) => body.append( k, String( v ) ) );

		const res = await fetch( cfg.ajaxUrl, { method: 'POST', body } );

		// A 403 on a long-lived (e.g. page-cached) page usually means the
		// embedded nonce expired. Fetch a fresh one and retry exactly once.
		if ( 403 === res.status && ! isRetry && await refreshNonceNow() ) {
			return ajax( action, data, true );
		}

		if ( ! res.ok ) {
			throw new Error( 'HTTP ' + res.status );
		}

		return res.json();
	}

	/**
	 * Fetch a fresh nonce from the server right now.
	 *
	 * @returns {Promise<boolean>} True when a new nonce was stored.
	 */
	async function refreshNonceNow() {
		try {
			const res  = await fetch(
				cfg.ajaxUrl + '?action=cartexa_refresh_nonce&_=' + Date.now(),
				{ method: 'GET', credentials: 'same-origin', cache: 'no-store' }
			);
			const json = await res.json();
			if ( json.success && json.data?.nonce ) {
				currentNonce = json.data.nonce;
				cfg.nonce    = currentNonce;
				log( 'Nonce refreshed after 403' );
				return true;
			}
		} catch ( e ) {
			log( 'Nonce refresh failed', e );
		}
		return false;
	}

	/* ─── Nonce Refresh ──────────────────────────────────────────── */

	/**
	 * Refresh the WP nonce every 11 hours to prevent 403s
	 * on long-running sessions (WP nonces expire in 12h).
	 *
	 * Uses the plugin's own admin-ajax action `cartexa_refresh_nonce`.
	 * ajax() additionally retries once on a 403 (see refreshNonceNow()).
	 *
	 * @returns {void}
	 */
	function startNonceRefresh() {
		// 11 hours in ms.
		const INTERVAL_MS = 11 * 60 * 60 * 1000;

		nonceTimer = setInterval( refreshNonceNow, INTERVAL_MS );
	}

	/**
	 * True when WooCommerce reports items in the cart (cookie set by WC_Cart_Session).
	 *
	 * @returns {boolean}
	 */
	function hasCartCookie() {
		const m = document.cookie.match( /(?:^|;\s*)woocommerce_items_in_cart=([^;]*)/ );
		return !! m && '' !== m[ 1 ] && '0' !== m[ 1 ];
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

		// Remember what had focus so it can be restored on close (a11y).
		const active = document.activeElement;
		lastOpener = ( active && active !== document.body && ! drawer.contains( active ) ) ? active : null;

		// No data yet, or only the empty placeholder used when the page-load
		// refresh was skipped (see init()): fetch the real cart first.
		if ( ! cartData || cartData._seeded ) {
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

		// Return focus to the element that opened the drawer. The closed drawer
		// is visibility:hidden (see CSS), so focus must not be left inside it.
		const opener = lastOpener;
		lastOpener = null;
		if ( drawer.contains( document.activeElement ) ) {
			if ( opener && opener.isConnected && typeof opener.focus === 'function' ) {
				opener.focus();
			} else if ( document.activeElement && typeof document.activeElement.blur === 'function' ) {
				document.activeElement.blur();
			}
		}

		isOpen = false;
		log( 'close' );
		emit( 'drawer:close' );
	}

	/* ─── In-drawer notices ──────────────────────────────────────── */

	/**
	 * Decode HTML entities in a server/translation string without ever
	 * parsing it as markup (a textarea never executes anything).
	 *
	 * @param {string} str
	 * @returns {string}
	 */
	function decodeText( str ) {
		const t = document.createElement( 'textarea' );
		t.innerHTML = String( str || '' );
		return t.value;
	}

	/**
	 * Show a short message inside the drawer (stock limits, validation
	 * errors from WooCommerce or third-party plugins, network errors).
	 * The container is created on demand so theme template overrides of
	 * cart-drawer.php keep working unchanged.
	 *
	 * @param {string} message
	 * @param {string} type    'error' | 'success' | 'info'.
	 */
	function showNotice( message, type = 'error' ) {
		if ( ! drawer || ! message ) return;

		let box = qs( '.cartexa-drawer__notices', drawer );
		if ( ! box ) {
			box = document.createElement( 'div' );
			box.className = 'cartexa-drawer__notices';
			box.setAttribute( 'role', 'status' );
			box.setAttribute( 'aria-live', 'polite' );
			const body = qs( '.cartexa-drawer__body', drawer );
			if ( body && body.parentNode ) {
				body.parentNode.insertBefore( box, body );
			} else {
				drawer.appendChild( box );
			}
		}

		const note = document.createElement( 'div' );
		note.className = 'cartexa-notice cartexa-notice--' + type;
		note.textContent = decodeText( message );
		box.textContent = '';
		box.appendChild( note );

		clearTimeout( noticeTimer );
		noticeTimer = setTimeout( () => { box.textContent = ''; }, 6000 );
	}

	/** Remove any visible in-drawer notice. */
	function clearNotice() {
		clearTimeout( noticeTimer );
		const box = qs( '.cartexa-drawer__notices', drawer );
		if ( box ) box.textContent = '';
	}

	/**
	 * Re-apply quantities the shopper typed/clicked that have not been sent
	 * yet, after a re-render replaced the inputs with server values.
	 */
	function reapplyPendingQty() {
		pendingQty.forEach( ( p, key ) => {
			const input = qs( `.cartexa-qty-input[data-key="${ key }"]`, drawer );
			if ( input ) input.value = p.qty;
		} );
	}

	/**
	 * Debounce a quantity edit PER cart item, so quick edits on different
	 * items are all sent (a single shared timer used to drop the first one).
	 *
	 * @param {string} key   Cart item key.
	 * @param {number} qty   New quantity.
	 * @param {number} delay Debounce in ms.
	 */
	function scheduleQty( key, qty, delay ) {
		const prev = pendingQty.get( key );
		if ( prev ) clearTimeout( prev.timer );

		const timer = setTimeout( () => {
			pendingQty.delete( key );
			updateQty( key, qty );
		}, delay );

		pendingQty.set( key, { timer, qty } );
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
	function updateQty( key, qty ) {
		// Run one request at a time, in the order the shopper made the edits.
		qtyQueue = qtyQueue.then( () => sendQty( key, qty ) ).catch( () => {} );
		return qtyQueue;
	}

	async function sendQty( key, qty ) {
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
				reapplyPendingQty();
				updateSubtotal( cartData.subtotal );
				updateBadges( cartData.item_count );
				clearNotice();
				log( 'qty updated', key, qty );
				emit( 'cart:qty_updated', { key, qty, cartData } );
			} else {
				log( 'qty update failed', res.data );
				// Roll the UI back to the server state and tell the shopper why
				// (stock limit, third-party validation, …).
				if ( cartData ) {
					renderItems( cartData.items, true );
					reapplyPendingQty();
				}
				showNotice( ( res.data && res.data.message ) || ( cfg.i18n && cfg.i18n.errorGeneric ) || '', 'error' );
			}
		} catch ( e ) {
			log( 'qty error', e );
			if ( cartData ) {
				renderItems( cartData.items, true );
				reapplyPendingQty();
			}
			showNotice( ( cfg.i18n && cfg.i18n.errorNetwork ) || '', 'error' );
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
		// A pending quantity edit for an item that is being removed is moot.
		const pending = pendingQty.get( key );
		if ( pending ) {
			clearTimeout( pending.timer );
			pendingQty.delete( key );
		}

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
				reapplyPendingQty();
				updateSubtotal( cartData.subtotal );
				updateBadges( cartData.item_count );
				clearNotice();
				log( 'item removed', key );
				emit( 'cart:item_removed', { key, cartData } );
			} else {
				log( 'remove failed', res.data );
				// Restore if server rejected, and say why.
				if ( cartData ) renderItems( cartData.items, true );
				showNotice( ( res.data && res.data.message ) || ( cfg.i18n && cfg.i18n.errorGeneric ) || '', 'error' );
			}
		} catch ( e ) {
			log( 'remove error', e );
			if ( cartData ) renderItems( cartData.items, true );
			showNotice( ( cfg.i18n && cfg.i18n.errorNetwork ) || '', 'error' );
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
		renderExtras( cartData );
	}

	/**
	 * Refresh the parts of the drawer that depend on the whole cart, not on
	 * single items: free-shipping bar and cross-sell slider.
	 *
	 * @param {Object|null} data Cart payload.
	 */
	function renderExtras( data ) {
		if ( ! data || ! drawer ) return;

		updateShippingBar( data.shipping_bar );

		const cross = qs( '.cartexa-cross-sells-wrap', drawer );
		if ( cross && typeof data.cross_sells_html === 'string' ) {
			cross.innerHTML = data.cross_sells_html;
		}
	}

	function updateShippingBar( sb ) {
		const bar = document.getElementById( 'cartexa-shipping-bar' );
		if ( ! bar || ! sb || ! sb.enabled ) return;

		bar.classList.toggle( 'cartexa-shipping-bar--reached', !! sb.reached );

		const msg   = qs( '.cartexa-shipping-bar__msg', bar );
		const fill  = qs( '.cartexa-shipping-bar__fill', bar );
		const track = qs( '.cartexa-shipping-bar__track', bar );

		if ( msg )   msg.innerHTML = sb.message;
		if ( fill )  {
			fill.style.width = sb.progress + '%';
			if ( sb.bar_color ) fill.style.background = sb.bar_color;
		}
		if ( track ) track.setAttribute( 'aria-valuenow', String( sb.progress ) );
	}

	/**
	 * Add a suggested product from the cross-sell slider (one click, qty 1).
	 *
	 * @param {string|number} productId Product ID.
	 * @param {HTMLElement}   btn       The clicked button.
	 */
	async function addCrossSell( productId, btn ) {
		const label = btn ? btn.textContent : '';
		if ( btn ) { btn.disabled = true; btn.textContent = '\u2026'; }
		setLoading( true );

		try {
			const res = await ajax( 'add_cross_sell', { product_id: productId } );

			if ( res.success ) {
				cartData = res.data;
				renderItems( cartData.items, false );
				updateSubtotal( cartData.subtotal );
				updateBadges( cartData.item_count );
				emit( 'cart:refreshed', cartData );
			} else {
				log( 'add_cross_sell failed', res );
				if ( btn ) {
					btn.disabled    = false;
					btn.textContent = label;
					btn.title       = ( res.data && res.data.message ) || '';
				}
			}
		} catch ( e ) {
			log( 'add_cross_sell error', e );
			if ( btn ) { btn.disabled = false; btn.textContent = label; }
		} finally {
			setLoading( false );
		}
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

		const sfl     = cfg.saveForLater || {};
		const saveBtn = sfl.enabled
			? `<button type="button" class="cartexa-save-for-later-btn" data-cart-item-key="${ escAttr( item.key ) }">${ escHtml( sfl.btnText || 'Save for Later' ) }</button>`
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

				${ item.scarcity_html || '' }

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
					${ saveBtn }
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

		syncWcBlocksStore();
	}

	/**
	 * Keep the WooCommerce Mini-Cart block's badge in step with changes made
	 * through the Cartexa drawer: ask the WC cart store to re-fetch.
	 * Throttled, and a no-op when the Mini-Cart block is not on the page.
	 */
	let lastStoreSync = 0;
	function syncWcBlocksStore() {
		if ( ! document.querySelector( '.wp-block-woocommerce-mini-cart' ) ) return;
		if ( ! window.wp || ! window.wp.data ) return;

		const now = Date.now();
		if ( now - lastStoreSync < 800 ) return;
		lastStoreSync = now;

		try {
			const dispatcher = window.wp.data.dispatch( 'wc/store/cart' );
			if ( dispatcher && dispatcher.invalidateResolutionForStoreSelector ) {
				dispatcher.invalidateResolutionForStoreSelector( 'getCartData' );
			}
		} catch ( err ) {
			log( 'WC store sync failed', err );
		}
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

		// ── WooCommerce Mini-Cart block (block themes, v1.0.3) ────
		// Capture phase + stopImmediatePropagation so the block's own
		// React handler never opens WooCommerce's drawer.
		const trigger = cfg.drawerTrigger || 'both';
		if ( cfg.miniCartBlock && ( 'icon_click' === trigger || 'both' === trigger ) ) {
			on( document, 'click', e => {
				const btn = e.target.closest && e.target.closest( '.wc-block-mini-cart__button' );
				if ( ! btn ) return;

				// Leave the native behaviour alone on Cart/Checkout block pages.
				if ( cartexaIsBlockCartPage() || cartexaIsBlockCheckoutPage() ) return;

				e.preventDefault();
				e.stopImmediatePropagation();
				toggleDrawer();
			}, true );
		}

		// ── Cross-sell slider (delegated) ─────────────────────────
		on( drawer, 'click', e => {
			const add = e.target.closest( 'button.cartexa-cross-sell__add' );
			if ( add ) {
				if ( ! add.disabled ) addCrossSell( add.dataset.productId, add );
				return;
			}

			const arrow = e.target.closest( '.cartexa-cross-sells__arrow' );
			if ( arrow ) {
				const list = qs( '.cartexa-cross-sells__list', drawer );
				if ( list ) {
					list.scrollBy( { left: Number( arrow.dataset.dir ) * list.clientWidth * 0.8, behavior: 'smooth' } );
				}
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

			scheduleQty( key, qty, 400 );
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

			scheduleQty( input.dataset.key, qty, 600 );
		} );

		// ── Remove buttons (delegated) ────────────────────────────
		on( drawer, 'click', e => {
			const btn = e.target.closest( '.cartexa-cart-item__remove' );
			if ( btn ) removeItem( btn.dataset.key );
		} );

		// ── WooCommerce classic: added_to_cart / removed_from_cart ────
		//
		// FIX (Bug 2): WooCommerce fires these events via jQuery's
		// trigger() on document.body (e.g. `$( document.body ).trigger(
		// 'added_to_cart', [...] )`). jQuery triggers do NOT propagate to
		// native addEventListener listeners — only to handlers registered
		// with $.on() / $.bind(). So `on( document.body, 'added_to_cart' )`
		// never fires on shop/archive pages where WC's own AJAX runs.
		//
		// Fix: when jQuery is present, register a jQuery handler that
		// re-dispatches a native CustomEvent so our vanilla listener picks
		// it up. The native listener below then handles both paths.
		( function installJQueryBridge() {
			if ( window.jQuery ) {
				window.jQuery( document.body )
					.on( 'added_to_cart',     function () {
						document.body.dispatchEvent(
							new CustomEvent( 'cartexa:added_to_cart', { bubbles: false } )
						);
					} )
					.on( 'removed_from_cart', function () {
						document.body.dispatchEvent(
							new CustomEvent( 'cartexa:removed_from_cart', { bubbles: false } )
						);
					} );
				log( 'jQuery bridge installed for WC classic cart events' );
			} else {
				// No jQuery (headless / block-only themes): also listen to the
				// native DOM event that our own wireSingleProductForm dispatches.
				on( document.body, 'added_to_cart', function () {
					document.body.dispatchEvent(
						new CustomEvent( 'cartexa:added_to_cart', { bubbles: false } )
					);
				} );
			}
		} )();

		// Unified native listener — handles both jQuery-bridge and block events.
		on( document.body, 'cartexa:added_to_cart', function () {
			log( 'WC added_to_cart (classic)' );
			if ( announceAdd() ) {
				refreshCart().then( openDrawer );
			} else {
				refreshCart();
			}
		} );

		on( document.body, 'cartexa:removed_from_cart', function () {
			log( 'WC removed_from_cart (classic)' );
			refreshCart();
		} );

		// ── WooCommerce Blocks: Cart/Checkout Store API events ──────
		// WC Blocks fires these on document.body instead of jQuery triggers.
		// We listen to BOTH classic and Block events for full compatibility.

		// Block: product added to cart (from product page or block button).
		on( document.body, 'wc-blocks_added_to_cart', ( e ) => {
			log( 'WC Blocks: added_to_cart', e.detail );
			// The drawer is not opened on Block cart/checkout pages.
			if ( announceAdd() ) {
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
	/**
	 * Wire the single-product add-to-cart form for AJAX interception.
	 *
	 * Fixes vs original:
	 *  1. Uses `new FormData(form, submitter)` so the submit button's
	 *     name="add-to-cart" value="ID" is included in the request.
	 *     Without the submitter argument WooCommerce never receives the
	 *     product ID and silently ignores the POST, yet returns HTTP 200.
	 *
	 *  2. Checks the HTML response for WooCommerce error notices instead
	 *     of trusting res.ok alone — WC always returns 200 even on failure.
	 *
	 *  3. Does NOT bail early on `.disabled` at wire-time.
	 *     Variable products toggle that class on variation change; bailing
	 *     at init time means the listener is never attached, so the very
	 *     first valid variation click is missed. Instead we check `.disabled`
	 *     inside the submit handler, at the moment of submission.
	 *
	 *  4. Falls back gracefully for products that require a page reload
	 *     (subscriptions, bundles) — if WC redirects, we follow it.
	 */
	function wireSingleProductForm() {
		// If WC is set to redirect to cart page, don't intercept.
		if ( cfg.redirectToCart ) return;

		// Only on single product pages.
		if ( ! document.body.classList.contains( 'single-product' ) ) return;

		const form = qs( 'form.cart' );
		if ( ! form ) return;

		const addToCartBtn = qs( '.single_add_to_cart_button', form );
		if ( ! addToCartBtn ) return;

		on( form, 'submit', async function ( e ) {
			// At submit-time: if variation is not selected WC puts `.disabled`
			// on the button — respect that and let WC handle the validation.
			if ( addToCartBtn.classList.contains( 'disabled' ) ) return;

			// Also respect WC's own variation-disabled body class.
			if ( document.body.classList.contains( 'woocommerce-variation-add-to-cart-disabled' ) ) return;

			e.preventDefault();

			// FIX 1: Pass `e.submitter ?? addToCartBtn` as the second argument
			// to FormData so the button's name/value pair (add-to-cart=ID) is
			// included. Without this, WooCommerce never knows which product to add.
			const submitter = e.submitter || addToCartBtn;
			const data      = new FormData( form, submitter );

			// Fallback for browsers that don't support FormData(form, submitter):
			// manually append the button value if it's missing.
			if ( ! data.has( 'add-to-cart' ) && submitter.name ) {
				data.append( submitter.name, submitter.value );
			}

			const btn = addToCartBtn;
			btn.classList.add( 'loading' );
			btn.setAttribute( 'disabled', 'disabled' );

			try {
				const res  = await fetch( window.location.href, {
					method:  'POST',
					body:    data,
					headers: { 'X-Requested-With': 'XMLHttpRequest' },
				} );

				if ( ! res.ok ) {
					// Network/server error — fall back to native submit.
					log( 'Single product ATC: non-OK response, falling back', res.status );
					form.submit();
					return;
				}

				// FIX 2: WooCommerce ALWAYS returns HTTP 200 even when the add
				// fails (e.g. out of stock). Parse the HTML and look for WC
				// error notices before declaring success.
				const html    = await res.text();
				const parser  = new DOMParser();
				const doc     = parser.parseFromString( html, 'text/html' );
				const notices = doc.querySelectorAll(
					'.woocommerce-error li, .woocommerce-notices-wrapper .woocommerce-error'
				);

				if ( notices.length ) {
					// Surface the first error message to the user.
					const msg = notices[ 0 ].textContent.trim();
					log( 'Single product ATC: WC error —', msg );
					// Re-render native notices in page (WC handles the rest on fallback).
					form.submit();
					return;
				}

				// WC sometimes redirects to /cart — detect via response URL.
				if ( res.url && res.url !== window.location.href && res.url.indexOf( 'add-to-cart' ) === -1 ) {
					// A redirect happened (e.g. subscription product) — follow it.
					window.location.href = res.url;
					return;
				}

				// Success — dispatch our internal event so drawer opens.
				// We use 'cartexa:added_to_cart' (the same event the jQuery bridge
				// re-emits) rather than the raw 'added_to_cart' so both paths go
				// through the same unified handler above.
				document.body.dispatchEvent(
					new CustomEvent( 'cartexa:added_to_cart', { bubbles: false } )
				);
				log( 'Single product add-to-cart: success' );

			} catch ( err ) {
				log( 'Single product ATC: network error, falling back', err );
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

			// Side Cart is off (or its markup is missing) but cart icons (FAB,
			// shortcode, widget) can still be on the page. Make them useful:
			// go to the cart page instead of doing nothing. Plain links (the
			// nav-menu icon) already navigate on their own.
			on( document, 'click', e => {
				const icon = e.target.closest && e.target.closest( '.cartexa-cart-icon-trigger' );
				if ( ! icon || ! cfg.cartUrl ) return;
				if ( 'A' === icon.tagName && icon.getAttribute( 'href' ) ) return;
				e.preventDefault();
				window.location.assign( cfg.cartUrl );
			} );
			return;
		}

		wire();

		// Most visitors have no cart. WooCommerce sets the `woocommerce_items_in_cart`
		// cookie whenever the cart has items, so without it the page-load request
		// to admin-ajax.php would only return "empty". Skip it; the drawer fetches
		// real data when opened, and any add-to-cart event refreshes as before.
		// Sites can restore the old behaviour with the `cartexa_lazy_initial_refresh` filter.
		if ( ! cfg.lazyInit || hasCartCookie() ) {
			refreshCart();
		} else {
			cartData = {
				items: [], item_count: 0, is_empty: true, subtotal: '', subtotal_raw: 0,
				coupons: [], discount_html: '', shipping_bar: null, cross_sells_html: '',
				_seeded: true,
			};
			log( 'No cart cookie — initial refresh skipped' );
		}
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
		ajax,
		version:     '1.0.3',
	};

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
	   1. User clicks remove (×) — the core handler removes the item
	      on the server right away, so totals are always truthful.
	   2. A toast appears: "Removed: Item  [Undo]" with a countdown bar.
	   3. Undo → the server restores the item with
	      WC_Cart::restore_cart_item() and the drawer refreshes.
	   ========================================================== */
	const undoCfg = cfg.undoRemove || {};

	if ( undoCfg.enabled ) {

		const DURATION = ( undoCfg.duration || 5 ) * 1000;
		let   undoTimer = null;
		let   lastKey   = null;
		let   removedAt = 0;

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

		const toastMsg = qs( '.cartexa-undo-toast__msg',      toast );
		const toastBar = qs( '.cartexa-undo-toast__progress', toast );
		const toastBtn = qs( '.cartexa-undo-toast__btn',      toast );

		function showToast( message ) {
			toastMsg.textContent = message;
			toast.classList.add( 'is-visible' );
			toastBar.style.transition = 'none';
			toastBar.style.width      = '100%';
			requestAnimationFrame( () => {
				requestAnimationFrame( () => {
					toastBar.style.transition = `width ${ DURATION }ms linear`;
					toastBar.style.width      = '0%';
				} );
			} );
		}

		function hideToast() {
			toast.classList.remove( 'is-visible' );
			clearTimeout( undoTimer );
			lastKey = null;
		}

		/* ── Undo button ─────────────────────────────────── */
		toastBtn.addEventListener( 'click', async () => {
			const key = lastKey;
			if ( ! key || toastBtn.disabled ) return;

			clearTimeout( undoTimer );
			toastBtn.disabled = true;

			// Let the removal request finish first so there is something to restore.
			const wait = 700 - ( Date.now() - removedAt );
			if ( wait > 0 ) await new Promise( r => setTimeout( r, wait ) );

			try {
				const res = await window.Cartexa.ajax( 'undo_remove', { cart_item_key: key } );
				if ( res.success ) {
					await window.Cartexa.refresh();
					log( 'undo remove — item restored', key );
				}
			} catch ( err ) {
				log( 'undo remove error', err );
			}

			toastBtn.disabled = false;
			hideToast();
		} );

		/* ── Watch remove clicks (capture: before the row is re-rendered) ── */
		const drawer = document.getElementById( 'cartexa-drawer' );

		drawer?.addEventListener( 'click', e => {
			const btn = e.target.closest( '.cartexa-cart-item__remove' );
			if ( ! btn ) return;

			const key    = btn.dataset.key;
			const itemEl = qs( `.cartexa-cart-item[data-key="${ key }"]`, drawer );
			const name   = itemEl
				? ( qs( '.cartexa-cart-item__name', itemEl )?.textContent?.trim() || '' )
				: '';

			lastKey   = key;
			removedAt = Date.now();

			showToast( undoCfg.message
				? undoCfg.message + ( name ? ` ${ name }` : '' )
				: `${ name || 'Item' } removed.` );

			clearTimeout( undoTimer );
			undoTimer = setTimeout( hideToast, DURATION );
		}, true );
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

		/* ── Show the toast only for a real add-to-cart ───── */
		// Every cart refresh (qty change, coupon, tab focus, undo…) fires
		// cartexa:cart:refreshed, so we compare against the previous cart and
		// only react when core announced an add (cartexa:cart:added) and the
		// drawer is not going to open (it already shows the item).
		let   expectToast = false;
		let   previous    = {};

		document.addEventListener( 'cartexa:cart:added', e => {
			expectToast = ! ( e.detail && e.detail.willOpen );
		} );

		document.addEventListener( 'cartexa:cart:refreshed', e => {
			const items = ( e.detail && e.detail.items ) || [];

			if ( expectToast ) {
				expectToast = false;
				const added = items.filter( i => ! ( i.key in previous ) || i.qty > previous[ i.key ] );
				const item  = added[ added.length - 1 ];
				if ( item ) {
					showSnack( item );
					log( 'toast shown for', item.name );
				}
			}

			previous = {};
			items.forEach( i => { previous[ i.key ] = i.qty; } );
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

		// Nothing to sync for visitors without a cart (WooCommerce sets this cookie
		// whenever the cart has items) — avoids a pointless admin-ajax request.
		if ( cfg.lazyInit && ! /(?:^|;\s*)woocommerce_items_in_cart=[^;0]/.test( document.cookie ) ) {
			log( 'Tab focus: no cart cookie, skipping refresh' );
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

/* ============================================================
 * Save for Later · Coupon Box
 * Uses the core AJAX helper (window.Cartexa.ajax) so the nonce is
 * always the live one and expired nonces are refreshed automatically.
 * ============================================================ */
( function () {
	'use strict';

	function ready( fn ) {
		if ( 'loading' === document.readyState ) {
			document.addEventListener( 'DOMContentLoaded', fn );
		} else {
			fn();
		}
	}

	ready( function () {
		const api = window.Cartexa;
		const cfg = window.cartexaConfig || {};
		if ( ! api || ! api.ajax ) return; // Drawer not on this page.

		const qs  = ( sel, ctx ) => ( ctx || document ).querySelector( sel );
		const esc = v => { const d = document.createElement( 'div' ); d.textContent = String( v ); return d.innerHTML; };

		// ── SAVE FOR LATER ───────────────────────────────────────
		const sfl = ( cfg.saveForLater && cfg.saveForLater.enabled ) ? cfg.saveForLater : null;

		function setSaved( html ) {
			const wrap = qs( '.cartexa-saved-items-wrap' );
			if ( wrap ) wrap.innerHTML = html || '';
		}

		if ( sfl ) {
			document.addEventListener( 'click', async function ( e ) {
				const save = e.target.closest( '.cartexa-save-for-later-btn' );
				if ( save ) {
					if ( save.disabled ) return;
					save.disabled = true;
					try {
						const r = await api.ajax( 'save_for_later', { cart_item_key: save.dataset.cartItemKey } );
						if ( r.success ) {
							setSaved( r.data.saved );
							await api.refresh();
						} else {
							save.disabled = false;
						}
					} catch ( err ) { save.disabled = false; }
					return;
				}

				const restore = e.target.closest( '.cartexa-saved-item__restore' );
				if ( restore ) {
					if ( restore.disabled ) return;
					restore.disabled = true;
					try {
						const r = await api.ajax( 'restore_saved', { save_key: restore.dataset.saveKey } );
						if ( r.success ) {
							setSaved( r.data.saved );
							await api.refresh();
						} else {
							restore.disabled = false;
							restore.title = ( r.data && r.data.message ) || '';
						}
					} catch ( err ) { restore.disabled = false; }
					return;
				}

				const remove = e.target.closest( '.cartexa-saved-item__remove' );
				if ( remove ) {
					const row = remove.closest( '.cartexa-saved-item' );
					if ( row ) { row.style.opacity = '.4'; row.style.pointerEvents = 'none'; }
					try {
						const r = await api.ajax( 'remove_saved', { save_key: remove.dataset.saveKey } );
						if ( r.success ) setSaved( r.data.saved );
					} catch ( err ) {}
					if ( row ) { row.style.opacity = ''; row.style.pointerEvents = ''; }
				}
			} );
		}

		// ── COUPON BOX ───────────────────────────────────────────
		const cc = ( cfg.couponBox && cfg.couponBox.enabled ) ? cfg.couponBox : null;
		if ( ! cc ) return;

		const footer = qs( '.cartexa-drawer__footer' );
		if ( ! footer || qs( '.cartexa-coupon-box' ) ) return;

		const placeholder = esc( cc.placeholder || 'Coupon code' );
		const box = document.createElement( 'div' );
		box.className = 'cartexa-coupon-box';
		box.innerHTML =
			'<button type="button" class="cartexa-coupon-box__toggle" aria-expanded="false">' +
				'<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7" stroke-width="3" stroke-linecap="round"/></svg>' +
				'<span>' + placeholder + '</span>' +
				'<svg class="cartexa-coupon-box__chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>' +
			'</button>' +
			'<div class="cartexa-coupon-box__body" hidden>' +
				'<div class="cartexa-coupon-box__row">' +
					'<input type="text" class="cartexa-coupon-box__input" placeholder="' + placeholder + '" autocomplete="off" aria-label="' + placeholder + '" />' +
					'<button type="button" class="cartexa-coupon-box__apply">' + esc( cc.btnText || 'Apply' ) + '</button>' +
				'</div>' +
				'<div class="cartexa-coupon-box__msg" role="status" aria-live="polite"></div>' +
				'<ul class="cartexa-coupon-box__tags"></ul>' +
				'<div class="cartexa-coupon-box__saving"></div>' +
			'</div>';
		footer.prepend( box );

		const toggle   = qs( '.cartexa-coupon-box__toggle', box );
		const body     = qs( '.cartexa-coupon-box__body', box );
		const input    = qs( '.cartexa-coupon-box__input', box );
		const applyBtn = qs( '.cartexa-coupon-box__apply', box );
		const msgEl    = qs( '.cartexa-coupon-box__msg', box );
		const tagsEl   = qs( '.cartexa-coupon-box__tags', box );
		const saveEl   = qs( '.cartexa-coupon-box__saving', box );

		function setOpen( open ) {
			body.hidden = ! open;
			toggle.setAttribute( 'aria-expanded', String( open ) );
		}

		function say( text, kind ) {
			msgEl.className   = 'cartexa-coupon-box__msg' + ( kind ? ' cartexa-coupon-box__msg--' + kind : '' );
			msgEl.textContent = text;
		}

		// Applied coupons + discount come with every cart payload.
		function renderApplied( data ) {
			const coupons = ( data && data.coupons ) || [];
			tagsEl.innerHTML = coupons.map( c =>
				'<li class="cartexa-coupon-tag"><span class="cartexa-coupon-tag__code">' + esc( c ) + '</span>' +
				'<button type="button" class="cartexa-coupon-tag__remove" data-coupon="' + esc( c ) + '" aria-label="' + esc( cc.removeTitle || 'Remove coupon' ) + '">\u00d7</button></li>'
			).join( '' );
			saveEl.innerHTML = ( data && data.discount_html ) ? ( esc( cc.savingLabel || 'You save' ) + ' <strong>' + data.discount_html + '</strong>' ) : '';
			if ( coupons.length ) setOpen( true );
		}

		toggle.addEventListener( 'click', function () {
			setOpen( body.hidden );
			if ( ! body.hidden ) input.focus();
		} );

		async function applyCoupon() {
			const code = input.value.trim();
			if ( ! code ) return;
			applyBtn.disabled = true;
			say( '\u2026' );
			try {
				const r = await api.ajax( 'apply_coupon', { coupon_code: code } );
				if ( r.success ) {
					input.value = '';
					await api.refresh();
					say( r.data.message, 'ok' );
				} else {
					say( ( r.data && r.data.message ) || 'Invalid coupon.', 'err' );
				}
			} catch ( err ) {
				say( 'Request failed.', 'err' );
			}
			applyBtn.disabled = false;
		}

		applyBtn.addEventListener( 'click', applyCoupon );
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) { e.preventDefault(); applyCoupon(); }
		} );

		tagsEl.addEventListener( 'click', async function ( e ) {
			const rm = e.target.closest( '.cartexa-coupon-tag__remove' );
			if ( ! rm ) return;
			rm.disabled = true;
			try {
				const r = await api.ajax( 'remove_coupon', { coupon_code: rm.dataset.coupon } );
				if ( r.success ) {
					await api.refresh();
					say( r.data.message );
				}
			} catch ( err ) { rm.disabled = false; }
		} );

		document.addEventListener( 'cartexa:cart:refreshed', function ( e ) { renderApplied( e.detail ); } );
		if ( api.getData && api.getData() ) renderApplied( api.getData() );
	} );
}() );
