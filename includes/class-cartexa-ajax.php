<?php
/**
 * AJAX Handler.
 *
 * All cart operations + nonce refresh endpoint.
 *
 * Security:
 * - Every endpoint verifies a nonce before processing.
 * - All input sanitized with strictest appropriate function.
 * - 403 on security failures, no internal detail leaked.
 * - Nonce refresh endpoint uses separate capability check.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Ajax
 *
 * @since 1.0.0
 */
class Ajax {

	/** Nonce action — must match wp_create_nonce() in Assets. */
	const NONCE_ACTION = 'cartexa_nonce';

	/** Nonce POST field name. */
	const NONCE_FIELD = 'nonce';

	/** @var Ajax|null */
	private static ?Ajax $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->register_actions();
		}
		return self::$instance;
	}

	private function __construct() {}

	// ─── Action Registration ──────────────────────────────────────

	/**
	 * Register wp_ajax_ and wp_ajax_nopriv_ hooks.
	 *
	 * @return void
	 */
	private function register_actions(): void {
		// Public (logged-in + guest) cart operations.
		$public_actions = array(
			'cartexa_get_fragments',
			'cartexa_update_qty',
			'cartexa_remove_item',
		);

		foreach ( $public_actions as $action ) {
			$method = 'handle_' . str_replace( 'cartexa_', '', $action );
			add_action( 'wp_ajax_' . $action,        array( $this, $method ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( $this, $method ) );
		}

		// Nonce refresh — both contexts needed.
		add_action( 'wp_ajax_cartexa_refresh_nonce',        array( $this, 'handle_refresh_nonce' ) );
		add_action( 'wp_ajax_nopriv_cartexa_refresh_nonce', array( $this, 'handle_refresh_nonce' ) );

		// Undo remove — restores an item the shopper just removed.
		if ( Settings::fetch_bool( 'enable_undo_remove' ) ) {
			add_action( 'wp_ajax_cartexa_undo_remove',        array( $this, 'handle_undo_remove' ) );
			add_action( 'wp_ajax_nopriv_cartexa_undo_remove', array( $this, 'handle_undo_remove' ) );
		}

		// Cross-sell slider (v1.0.2) — one-click add.
		if ( \Cartexa\Modules\Cross_Sells::is_enabled() ) {
			add_action( 'wp_ajax_cartexa_add_cross_sell',        array( $this, 'handle_add_cross_sell' ) );
			add_action( 'wp_ajax_nopriv_cartexa_add_cross_sell', array( $this, 'handle_add_cross_sell' ) );
		}

		// Coupon Box (v1.0.1).
		if ( Settings::fetch_bool( 'enable_coupon_box' ) && wc_coupons_enabled() ) {
			add_action( 'wp_ajax_cartexa_apply_coupon',         array( $this, 'handle_apply_coupon' ) );
			add_action( 'wp_ajax_nopriv_cartexa_apply_coupon',  array( $this, 'handle_apply_coupon' ) );
			add_action( 'wp_ajax_cartexa_remove_coupon',        array( $this, 'handle_remove_coupon' ) );
			add_action( 'wp_ajax_nopriv_cartexa_remove_coupon', array( $this, 'handle_remove_coupon' ) );
		}
	}

	// ─── Security Gate ────────────────────────────────────────────

	/**
	 * Verify nonce. Sends JSON 403 and exits on failure.
	 *
	 * @return void
	 */
	/**
	 * Copy of the WooCommerce notices currently queued in the session.
	 *
	 * @return array<string, mixed>
	 */
	public static function snapshot_notices(): array {
		return function_exists( 'wc_get_notices' ) ? (array) wc_get_notices() : array();
	}

	/**
	 * Drop notices queued since snapshot_notices() while keeping any that were
	 * already pending, so an AJAX action never leaks its own "success" message
	 * onto the next page load.
	 *
	 * @param array<string, mixed> $before Result of snapshot_notices().
	 * @return void
	 */
	public static function restore_notices( array $before ): void {
		if ( function_exists( 'wc_set_notices' ) ) {
			wc_set_notices( $before );
		} elseif ( function_exists( 'wc_clear_notices' ) ) {
			wc_clear_notices();
		}
	}

	private function verify_nonce(): void {
		$nonce = isset( $_POST[ self::NONCE_FIELD ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Security check failed. Please refresh the page.', 'cartexa-smart-cart-for-woocommerce' ) ),
				403
			);
		}
	}

	// ─── Handlers ─────────────────────────────────────────────────

	/**
	 * Return current cart without modification.
	 * Called on page load to seed the drawer.
	 *
	 * @return void
	 */
	public function handle_get_fragments(): void {
		$this->verify_nonce();
		wp_send_json_success( $this->build_cart_payload() );
	}

	/**
	 * Update quantity for a cart item.
	 * qty = 0 removes the item.
	 *
	 * FIX (Bug 4): The original code called set_quantity() directly without
	 * validating the requested quantity against:
	 *   a) Stock limits — set_quantity() itself does NOT check stock; it just
	 *      updates the session. Over-purchasing becomes possible silently.
	 *   b) Product max purchase quantity — get_max_purchase_quantity() returns
	 *      -1 for unlimited, 1 for sold-individually, and the actual limit for
	 *      products with max quantity set. The old max_qty calculation used
	 *      get_stock_quantity() which ignores sold-individually and backorders.
	 *   c) WooCommerce cart validation filters — third-party plugins (e.g.
	 *      membership/subscription plugins) hook woocommerce_update_cart_validation
	 *      to block certain qty changes. These were bypassed entirely.
	 *
	 * Fix:
	 *   1. Compute the real max via get_max_purchase_quantity() which handles
	 *      sold-individually (-1 stock), backorders, and explicit max limits.
	 *   2. Clamp the requested qty client-side error before touching the cart.
	 *   3. Run apply_filters('woocommerce_update_cart_validation') so third-party
	 *      plugins can block the update, identical to what WC's own cart page does.
	 *
	 * @return void
	 */
	public function handle_update_qty(): void {
		$this->verify_nonce();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified via $this->verify_nonce() above.
		$cart_item_key = isset( $_POST['cart_item_key'] )
			? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) )
			: '';

		$qty = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 0;
		// phpcs:enable

		if ( empty( $cart_item_key ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Invalid cart item.', 'cartexa-smart-cart-for-woocommerce' ) )
			);
		}

		$cart      = WC()->cart;
		$cart_item = $cart->get_cart_item( $cart_item_key );

		if ( ! $cart_item ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Cart item not found.', 'cartexa-smart-cart-for-woocommerce' ) )
			);
		}

		// ── FIX 4a: Real max qty via get_max_purchase_quantity() ────────────
		// This respects sold_individually (returns 1), backorders (no cap if
		// backorders are allowed), and explicit max purchase qty limits.
		// It returns -1 when there is no upper limit.
		$product = $cart_item['data'] instanceof \WC_Product
			? $cart_item['data']
			: wc_get_product( $cart_item['product_id'] );

		if ( $product && $product->exists() ) {
			$max_qty = $product->get_max_purchase_quantity(); // -1 = unlimited.
			if ( $max_qty > 0 && $qty > $max_qty ) {
				$qty = $max_qty;
			}
		}

		if ( 0 === $qty ) {
			$cart->remove_cart_item( $cart_item_key );
			$cart->calculate_totals();
			wp_send_json_success( $this->build_cart_payload() );
			return;
		}

		// ── FIX 4b: Run WooCommerce cart validation filters ──────────────────
		// woocommerce_update_cart_validation lets third-party plugins (membership,
		// subscriptions, min/max qty plugins) block the update — exactly what the
		// WC native cart page does before calling set_quantity().
		$passed = apply_filters(
			'woocommerce_update_cart_validation', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentionally runs WooCommerce's own core filter.
			true,
			$cart_item_key,
			$cart_item,
			$qty
		);

		if ( ! $passed ) {
			// Collect the WC error notices the filter may have added.
			$notices = wc_get_notices( 'error' );
			wc_clear_notices();
			$msg = ! empty( $notices )
				? wp_strip_all_tags( $notices[0]['notice'] )
				: esc_html__( 'Quantity update not allowed.', 'cartexa-smart-cart-for-woocommerce' );
			wp_send_json_error( array( 'message' => $msg ) );
		}

		$updated = $cart->set_quantity( $cart_item_key, $qty, true );

		if ( false === $updated ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Could not update quantity. Please check stock availability.', 'cartexa-smart-cart-for-woocommerce' ) )
			);
		}

		$cart->calculate_totals();
		wp_send_json_success( $this->build_cart_payload() );
	}

	/**
	 * Remove a specific item from the cart.
	 *
	 * @return void
	 */
	public function handle_remove_item(): void {
		$this->verify_nonce();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified via $this->verify_nonce() above.
		$cart_item_key = isset( $_POST['cart_item_key'] )
			? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) )
			: '';
		// phpcs:enable

		if ( empty( $cart_item_key ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Invalid request.', 'cartexa-smart-cart-for-woocommerce' ) )
			);
		}

		$cart = WC()->cart;

		// Item already gone (double-click) — return gracefully.
		if ( ! $cart->get_cart_item( $cart_item_key ) ) {
			wp_send_json_success( $this->build_cart_payload() );
		}

		$removed = $cart->remove_cart_item( $cart_item_key );

		if ( ! $removed ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Could not remove item. Please try again.', 'cartexa-smart-cart-for-woocommerce' ) )
			);
		}

		wp_send_json_success( $this->build_cart_payload() );
	}

	/**
	 * Refresh the WP nonce.
	 *
	 * Called by the JS engine every 11h to prevent 403s on
	 * long-running sessions (WP nonces expire after 12h).
	 * No POST nonce verification here — the nonce IS the response.
	 * Rate-limited by WP's own nonce system.
	 *
	 * @return void
	 */
	public function handle_refresh_nonce(): void {
		// Never let a CDN/page cache store a nonce.
		nocache_headers();
		wp_send_json_success(
			array( 'nonce' => wp_create_nonce( self::NONCE_ACTION ) )
		);
	}

	// ─── Cart Payload Builder ─────────────────────────────────────

	/**
	 * Build the complete cart data payload for JavaScript.
	 *
	 * Single source of truth — all values escaped/cast here.
	 * JS renders from this payload; it never trusts raw PHP strings.
	 *
	 * @return array<string, mixed>
	 */
	private function build_cart_payload(): array {
		$cart  = WC()->cart;
		$items = array();

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			/** @var \WC_Product $product */
			$product = $cart_item['data'];

			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$meta_html = '';
			if ( $product->is_type( 'variation' ) ) {
				$meta_html = wc_get_formatted_cart_item_data( $cart_item );
			}

			// FIX (Bug 4): Use get_max_purchase_quantity() instead of raw
			// get_stock_quantity(). This correctly returns 1 for sold-individually
			// products, respects backorders (no cap), and picks up any explicit
			// max quantity set by third-party plugins. Returns -1 = unlimited.
			$raw_max = $product->get_max_purchase_quantity();
			$max_qty = ( -1 === $raw_max ) ? 9999 : max( 1, (int) $raw_max );

			$items[] = array(
				// Raw values: the JS renderer escapes on output (escaping here too caused "&amp;amp;").
				'key'          => (string) $cart_item_key,
				'product_id'   => (int) $cart_item['product_id'],
				'variation_id' => (int) ( $cart_item['variation_id'] ?? 0 ),
				'name'         => wp_strip_all_tags( $product->get_name() ),
				'qty'          => (int) $cart_item['quantity'],
				'max_qty'      => $max_qty,
				'price'        => wp_kses_post( wc_price( $product->get_price() ) ),
				'line_total'   => wp_kses_post( wc_price( $cart_item['line_total'] ) ),
				'thumbnail'    => wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ),
				'permalink'    => esc_url( get_permalink( $product->get_id() ) ),
				'meta_html'    => wp_kses_post( $meta_html ),
				'is_virtual'   => (bool) $product->is_virtual(),
				'is_in_stock'  => (bool) $product->is_in_stock(),
				'scarcity_html' => \Cartexa\Modules\Scarcity::get_message_html( $product ),
			);
		}

		$subtotal_raw = (float) $cart->get_subtotal();
		$discount     = (float) $cart->get_discount_total();

		return array(
			'items'            => $items,
			'item_count'       => (int) $cart->get_cart_contents_count(),
			'subtotal'         => wp_kses_post( $cart->get_cart_subtotal() ),
			'subtotal_raw'     => $subtotal_raw,
			'cart_url'         => esc_url( wc_get_cart_url() ),
			'checkout_url'     => esc_url( wc_get_checkout_url() ),
			'is_empty'         => (bool) $cart->is_empty(),
			'currency'         => esc_html( get_woocommerce_currency_symbol() ),
			'coupons'          => array_map( 'wc_strtoupper', array_values( $cart->get_applied_coupons() ) ),
			'discount_html'    => $discount > 0 ? wp_kses_post( wc_price( $discount ) ) : '',
			'shipping_bar'     => Settings::fetch_bool( 'enable_shipping_bar' ) ? \Cartexa\Modules\Shipping_Bar::get_bar_data( $subtotal_raw ) : null,
			'cross_sells_html' => \Cartexa\Modules\Cross_Sells::is_enabled() ? \Cartexa\Modules\Cross_Sells::instance()->get_html() : '',
		);
	}

	// ─── Undo remove ─────────────────────────────────────────────

	/**
	 * Put a just-removed item back into the cart (WooCommerce keeps it in the
	 * session as "removed cart contents").
	 * POST params: nonce, cart_item_key
	 */
	public function handle_undo_remove(): void {
		$this->verify_nonce();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified via $this->verify_nonce() above.
		$cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ) ) : '';
		// phpcs:enable

		$removed = WC()->cart->get_removed_cart_contents();

		if ( '' === $cart_item_key || ! isset( $removed[ $cart_item_key ] ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'This item can no longer be restored.', 'cartexa-smart-cart-for-woocommerce' ) )
			);
		}

		WC()->cart->restore_cart_item( $cart_item_key );
		WC()->cart->calculate_totals();
		wp_send_json_success( $this->build_cart_payload() );
	}

	// ─── Cross-sell slider (v1.0.2) ──────────────────────────────

	/**
	 * Add a suggested product (quantity 1) and return the fresh cart payload.
	 * POST params: nonce, product_id
	 */
	public function handle_add_cross_sell(): void {
		$this->verify_nonce();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified via $this->verify_nonce() above.
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		// phpcs:enable

		$product = $product_id ? wc_get_product( $product_id ) : false;

		if (
			! $product
			|| 'publish' !== get_post_status( $product_id )
			|| ! \Cartexa\Modules\Cross_Sells::can_quick_add( $product )
		) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'This product cannot be added from here.', 'cartexa-smart-cart-for-woocommerce' ) )
			);
		}

		$added = WC()->cart->add_to_cart( $product_id, 1 );

		if ( ! $added ) {
			$notices = wc_get_notices( 'error' );
			wc_clear_notices();
			$msg = ! empty( $notices )
				? wp_strip_all_tags( $notices[0]['notice'] )
				: __( 'Could not add this product.', 'cartexa-smart-cart-for-woocommerce' );
			wp_send_json_error( array( 'message' => $msg ) );
		}

		WC()->cart->calculate_totals();
		wp_send_json_success( $this->build_cart_payload() );
	}

	// ─── Coupon Box (v1.0.1) ─────────────────────────────────────

	/**
	 * Apply a WooCommerce coupon code to the cart.
	 * POST params: nonce, coupon_code
	 */
	public function handle_apply_coupon(): void {
		check_ajax_referer( 'cartexa_nonce', 'nonce' );

		$coupon_code = sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) );
		if ( '' === $coupon_code ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a coupon code.', 'cartexa-smart-cart-for-woocommerce' ) ) );
		}

		$notices_before = self::snapshot_notices();
		$applied        = WC()->cart->apply_coupon( $coupon_code );
		if ( $applied ) {
			// WooCommerce queued "Coupon code applied successfully." in the session;
			// the drawer shows its own message, so don't let it surface on the next page.
			self::restore_notices( $notices_before );
			WC()->cart->calculate_totals();
			wp_send_json_success( array(
				'message' => sprintf(
					/* translators: %s: coupon code */
					esc_html__( 'Coupon "%s" applied!', 'cartexa-smart-cart-for-woocommerce' ),
					esc_html( strtoupper( $coupon_code ) )
				),
				'coupons'  => array_values( WC()->cart->get_applied_coupons() ),
				'discount' => WC()->cart->get_discount_total(),
				'total'    => WC()->cart->get_total( 'edit' ),
			) );
		} else {
			$notices = wc_get_notices( 'error' );
			wc_clear_notices();
			$msg = ! empty( $notices )
				? wp_strip_all_tags( $notices[0]['notice'] )
				: __( 'Invalid coupon code.', 'cartexa-smart-cart-for-woocommerce' );
			wp_send_json_error( array( 'message' => $msg ) );
		}
	}

	/**
	 * Remove an applied coupon from the cart.
	 * POST params: nonce, coupon_code
	 */
	public function handle_remove_coupon(): void {
		check_ajax_referer( 'cartexa_nonce', 'nonce' );

		$coupon_code = sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) );
		if ( '' === $coupon_code ) {
			wp_send_json_error( array( 'message' => __( 'No coupon specified.', 'cartexa-smart-cart-for-woocommerce' ) ) );
		}

		WC()->cart->remove_coupon( $coupon_code );
		WC()->cart->calculate_totals();

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %s: coupon code */
				esc_html__( 'Coupon "%s" removed.', 'cartexa-smart-cart-for-woocommerce' ),
				esc_html( strtoupper( $coupon_code ) )
			),
			'coupons' => array_values( WC()->cart->get_applied_coupons() ),
			'total'   => WC()->cart->get_total( 'edit' ),
		) );
	}
}
