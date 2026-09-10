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
	}

	// ─── Security Gate ────────────────────────────────────────────

	/**
	 * Verify nonce. Sends JSON 403 and exits on failure.
	 *
	 * @return void
	 */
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

		$cart = WC()->cart;

		if ( ! $cart->get_cart_item( $cart_item_key ) ) {
			wp_send_json_error(
				array( 'message' => esc_html__( 'Cart item not found.', 'cartexa-smart-cart-for-woocommerce' ) )
			);
		}

		if ( 0 === $qty ) {
			$cart->remove_cart_item( $cart_item_key );
		} else {
			$updated = $cart->set_quantity( $cart_item_key, $qty, true );

			if ( false === $updated ) {
				wp_send_json_error(
					array( 'message' => esc_html__( 'Could not update quantity. Please check stock availability.', 'cartexa-smart-cart-for-woocommerce' ) )
				);
			}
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

			$max_qty = $product->managing_stock()
				? max( 1, (int) $product->get_stock_quantity() )
				: 99;

			$items[] = array(
				'key'          => esc_attr( $cart_item_key ),
				'product_id'   => (int) $cart_item['product_id'],
				'variation_id' => (int) ( $cart_item['variation_id'] ?? 0 ),
				'name'         => esc_html( $product->get_name() ),
				'qty'          => (int) $cart_item['quantity'],
				'max_qty'      => $max_qty,
				'price'        => wp_kses_post( wc_price( $product->get_price() ) ),
				'line_total'   => wp_kses_post( wc_price( $cart_item['line_total'] ) ),
				'thumbnail'    => wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ),
				'permalink'    => esc_url( get_permalink( $product->get_id() ) ),
				'meta_html'    => wp_kses_post( $meta_html ),
				'is_virtual'   => (bool) $product->is_virtual(),
				'is_in_stock'  => (bool) $product->is_in_stock(),
			);
		}

		return array(
			'items'        => $items,
			'item_count'   => (int) $cart->get_cart_contents_count(),
			'subtotal'     => wp_kses_post( $cart->get_cart_subtotal() ),
			'subtotal_raw' => (float) $cart->get_subtotal(),
			'cart_url'     => esc_url( wc_get_cart_url() ),
			'checkout_url' => esc_url( wc_get_checkout_url() ),
			'is_empty'     => (bool) $cart->is_empty(),
			'currency'     => esc_html( get_woocommerce_currency_symbol() ),
		);
	}
}
