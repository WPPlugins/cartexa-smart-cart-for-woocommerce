<?php
/**
 * Settings Manager — MVP v1.0
 *
 * Single source of truth for all Cartexa feature options.
 *
 * Feature groups:
 * 1.  Side Cart (AJAX drawer)         — existing
 * 2.  Floating Cart Button            — new
 * 3.  Mini Cart (header dropdown)     — new
 * 4.  Sticky Cart Bar (bottom)        — new
 * 5.  Popup Cart                      — new
 * 6.  Free Shipping Progress Bar      — new
 * 7.  Coupon Box                      — new
 * 8.  Cross-Sell Products             — new
 * 9.  Frequently Bought Together      — new
 * 10. Trust Badges                    — new
 * 11. Stock Scarcity Messages         — new
 * 12. Sticky Checkout Button          — new
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings
 *
 * @since 1.0.0
 */
class Settings {

	const OPTION_KEY   = 'cartexa_settings';
	const OPTION_GROUP = 'cartexa_group';

	/** @var Settings|null */
	private static ?Settings $instance = null;

	/** @var array<string, mixed> */
	private array $options = array();

	/** @var bool */
	private bool $loaded = false;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	// ─── Defaults ─────────────────────────────────────────────────

	/**
	 * All plugin defaults — all 12 feature groups.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(

			// ══════════════════════════════════════════════════════
			// 1. SIDE CART (AJAX Drawer)
			// ══════════════════════════════════════════════════════
			'enable_drawer'             => 'yes',
			'drawer_position'           => 'right',      // right | left
			'drawer_trigger'            => 'both',        // add_to_cart | icon_click | both
			'animation_style'           => 'slide',       // slide | fade | none
			'overlay_close'             => 'yes',
			'drawer_width'              => '420',

			// Display.
			'show_subtotal'             => 'yes',
			'show_checkout_btn'         => 'yes',
			'show_view_cart_btn'        => 'yes',
			'show_item_count_badge'     => 'yes',
			'show_continue_btn'         => 'yes',
			'show_tax_note'             => 'yes',
			'checkout_btn_text'         => '',
			'view_cart_btn_text'        => '',

			// Empty cart.
			'empty_cart_message'        => '',
			'empty_cart_btn_text'       => '',
			'empty_cart_btn_url'        => '',

			// ══════════════════════════════════════════════════════
			// 2. FLOATING CART BUTTON
			// ══════════════════════════════════════════════════════
			'enable_floating_cart'      => 'no',
			'floating_cart_position'    => 'bottom-right', // bottom-right | bottom-left
			'floating_cart_icon'        => 'bag',           // bag | basket | trolley
			'floating_cart_label'       => '',              // Optional label text.
			'floating_cart_offset_x'    => '24',            // px from edge.
			'floating_cart_offset_y'    => '24',            // px from bottom.

			// ══════════════════════════════════════════════════════
			// 3. MINI CART (Header Dropdown)
			// ══════════════════════════════════════════════════════
			'enable_mini_cart'          => 'yes',
			'enable_mini_cart_block'    => 'yes',           // v1.0.3: open Cartexa from the WooCommerce Mini-Cart block.
			'cart_icon_style'           => 'bag',
			'cart_icon_size'            => '22',
			'mini_cart_max_items'       => '5',             // Max items shown in dropdown.

			// ══════════════════════════════════════════════════════
			// 4. STICKY CART BAR (Bottom of page)
			// ══════════════════════════════════════════════════════

			// ══════════════════════════════════════════════════════
			// 5. POPUP CART
			// ══════════════════════════════════════════════════════

			// ══════════════════════════════════════════════════════
			// 6. FREE SHIPPING PROGRESS BAR
			// ══════════════════════════════════════════════════════
			'enable_shipping_bar'       => 'yes',
			'shipping_threshold'        => '0',             // 0 = auto-detect from WooCommerce free shipping.
			'shipping_bar_msg_progress' => '',              // e.g. "Add {amount} more for free shipping!"
			'shipping_bar_msg_reached'  => '',              // e.g. "🎉 You've unlocked free shipping!"
			'shipping_bar_color'        => '#10b981',       // Progress fill color.

			// ══════════════════════════════════════════════════════
			// 7. COUPON BOX
			// ══════════════════════════════════════════════════════

			// ══════════════════════════════════════════════════════
			// 8. CROSS-SELL PRODUCTS
			// ══════════════════════════════════════════════════════

			// ══════════════════════════════════════════════════════
			// 9. FREQUENTLY BOUGHT TOGETHER
			// ══════════════════════════════════════════════════════

			// ══════════════════════════════════════════════════════
			// 10. TRUST BADGES
			// ══════════════════════════════════════════════════════
			'enable_trust_badges'       => 'yes',
			'trust_badge_secure'        => 'yes',           // 🔒 Secure Checkout
			'trust_badge_returns'       => 'yes',           // 🔄 Easy Returns
			'trust_badge_shipping'      => 'yes',           // 🚚 Fast Shipping
			'trust_badge_support'       => 'yes',           // 💬 24/7 Support
			'trust_badges_position'     => 'after_actions', // after_actions | drawer_bottom
			'trust_custom_text_1'       => '',
			'trust_custom_text_2'       => '',

			// ══════════════════════════════════════════════════════
			// 11. STOCK SCARCITY MESSAGES
			// ══════════════════════════════════════════════════════
			'enable_scarcity'           => 'yes',
			'scarcity_threshold'        => '5',             // Show message when stock ≤ this.
			'scarcity_message'          => '',              // e.g. "Only {qty} left in stock!"
			'scarcity_color'            => '#ef4444',       // Message text color.

			// ══════════════════════════════════════════════════════
			// 12. STICKY CHECKOUT BUTTON (Product pages)
			// ══════════════════════════════════════════════════════

			// ══════════════════════════════════════════════════════
			// GLOBAL / ADVANCED
			// ══════════════════════════════════════════════════════
			'accent_color'              => '#7c3aed',
			'cart_icon_size'            => '22',
			'load_assets_globally'      => 'no',
			'enable_debug_mode'         => 'no',

			// ── Feature: Nav Menu Cart Icon ──────────────────────
			'enable_nav_menu_icon'      => 'no',
			'nav_menu_location'         => 'primary',
			'nav_menu_position'         => 'last',

			// ── Feature: Toast / Snackbar ────────────────────────
			'enable_toast'              => 'yes',
			'toast_duration'            => '3',
			'toast_show_thumb'          => 'yes',
			'toast_position'            => 'top-right',

			// ── Feature: Undo Remove ─────────────────────────────
			'enable_undo_remove'        => 'yes',
			'undo_remove_duration'      => '5',

			// ── Feature: Save for Later (v1.0.1) ────────────────
			'enable_save_for_later'     => 'yes',
			'save_for_later_btn_text'   => '',
			'restore_btn_text'          => '',

			// ── Feature: Coupon Box (v1.0.1) ─────────────────────
			'enable_coupon_box'         => 'yes',
			'coupon_box_placeholder'    => '',
			'coupon_box_btn_text'       => '',

			// ── Feature: Cross-sell slider (v1.0.2) ──────────────
			'enable_cross_sells'        => 'yes',
			'cross_sells_title'         => '',
			'cross_sells_limit'         => '4',
			'cross_sells_fallback'      => 'yes',  // Fall back to related products.

			// ── Feature: Style & Layout (v1.0.2) ─────────────────
			'drawer_layout'             => 'side',      // side | popup
			'style_drawer_radius'       => '0',         // px, 0-28
			'style_btn_shape'           => 'pill',      // pill | rounded | square
			'style_shadow'              => 'soft',      // soft | strong | none
			'style_font'                => 'system',    // system | theme
			'mobile_full_width'         => 'yes',
		);
	}

	// ─── Load / Cache ──────────────────────────────────────────────

	private function load(): void {
		if ( $this->loaded ) {
			return;
		}
		$saved         = get_option( self::OPTION_KEY, array() );
		$saved         = is_array( $saved ) ? $saved : array();
		$this->options = wp_parse_args( $saved, self::get_defaults() );
		$this->loaded  = true;
	}

	public function refresh(): void {
		$this->loaded = false;
		$this->load();
	}

	// ─── Typed Getters ─────────────────────────────────────────────

	/**
	 * Get all settings as an array.
	 * Used by the Export/Import feature.
	 *
	 * @return array<string, mixed>
	 */
	public function get_all(): array {
		return is_array( $this->options ) ? $this->options : array();
	}

	public function get( string $key, $default = null ) {
		$this->load();
		if ( array_key_exists( $key, $this->options ) ) {
			return $this->options[ $key ];
		}
		return null !== $default ? $default : ( self::get_defaults()[ $key ] ?? null );
	}

	public function get_string( string $key, string $default = '' ): string {
		return (string) $this->get( $key, $default );
	}

	public function get_bool( string $key, bool $default = false ): bool {
		$raw = $this->get( $key );
		return null !== $raw ? 'yes' === $raw : $default;
	}

	public function get_int( string $key, int $default = 0 ): int {
		$val = $this->get( $key );
		return null !== $val ? (int) $val : $default;
	}

	public function all(): array {
		$this->load();
		return $this->options;
	}

	// ─── Static Shortcuts ──────────────────────────────────────────

	public static function fetch( string $key, $default = null ) {
		return self::instance()->get( $key, $default );
	}

	public static function fetch_bool( string $key, bool $default = false ): bool {
		return self::instance()->get_bool( $key, $default );
	}

	// ─── Sanitization ──────────────────────────────────────────────

	/** Upper sanity limit for money-like settings (store currency units). */
	const MAX_AMOUNT = 99999999.0;

	/**
	 * Turn what an admin typed into a money amount.
	 *
	 * Accepts "10000", "10,000", "1,00,000" (Indian grouping), "10,000.50",
	 * "10.000,50" (European) and "10,5". A plain "(float) '10,000'" would give 10.
	 * A single dot is always treated as a decimal point ("10.500" = 10.5).
	 *
	 * @param  mixed $raw Raw value.
	 * @return float
	 */
	private static function parse_amount( $raw ): float {
		if ( is_int( $raw ) || is_float( $raw ) ) {
			return (float) $raw;
		}
		if ( ! is_string( $raw ) ) {
			return 0.0;
		}

		// Drop currency symbols, spaces and signs; keep digits and separators.
		$raw = preg_replace( '/[^\d.,]/', '', $raw );
		if ( '' === $raw ) {
			return 0.0;
		}

		$last_dot   = strrpos( $raw, '.' );
		$last_comma = strrpos( $raw, ',' );

		if ( false !== $last_dot && false !== $last_comma ) {
			// Both present: the right-most one is the decimal separator.
			if ( $last_comma > $last_dot ) {
				$raw = str_replace( ',', '.', str_replace( '.', '', $raw ) );
			} else {
				$raw = str_replace( ',', '', $raw );
			}
		} elseif ( false !== $last_comma ) {
			// Commas only: thousands groups ("10,000", "1,00,000") or a decimal comma ("10,5").
			$is_grouped = preg_match( '/^\d{1,3}(,\d{3})+$/', $raw ) || preg_match( '/^\d{1,2}(,\d{2})+,\d{3}$/', $raw );
			$raw        = $is_grouped ? str_replace( ',', '', $raw ) : str_replace( ',', '.', $raw );
		} elseif ( preg_match( '/^\d{1,3}(\.\d{3}){2,}$/', $raw ) ) {
			// Several dot groups ("1.000.000"): thousands separators.
			$raw = str_replace( '.', '', $raw );
		}

		return (float) $raw;
	}

	/**
	 * Sanitize all raw POST input before saving to DB.
	 *
	 * @param  mixed $input
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		if ( ! is_array( $input ) ) {
			return self::get_defaults();
		}

		$clean    = array();
		$defaults = self::get_defaults();

		// The admin UI renders ONE settings section at a time, so a save only
		// posts the fields of that section. The form lists them in `__keys`.
		// Every key NOT in that list keeps its currently saved value; without
		// this, saving one tab would reset every other tab to defaults.
		// Input without `__keys` (import, defaults, programmatic) is a full save.
		if ( isset( $input['__keys'] ) ) {
			$posted_keys = array_filter( array_map( 'sanitize_key', explode( ',', (string) $input['__keys'] ) ) );
			$saved       = get_option( self::OPTION_KEY, array() );
			$base        = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
			unset( $input['__keys'] );
			foreach ( $base as $base_key => $base_value ) {
				if ( ! in_array( $base_key, $posted_keys, true ) ) {
					$input[ $base_key ] = $base_value;
				}
			}
		}

		// ── All toggle keys (yes/no checkboxes) ──────────────────
		$toggles = array(
			// Side cart.
			'enable_drawer', 'overlay_close', 'show_subtotal',
			'show_checkout_btn', 'show_view_cart_btn', 'show_item_count_badge',
			'show_continue_btn', 'show_tax_note',
			// Floating cart.
			'enable_floating_cart',
			// Mini cart.
			'enable_mini_cart', 'enable_mini_cart_block',
			// Shipping bar.
			'enable_shipping_bar',
			// Trust badges.
			'enable_trust_badges', 'trust_badge_secure', 'trust_badge_returns',
			'trust_badge_shipping', 'trust_badge_support',
			// Scarcity.
			'enable_scarcity',
			// Sticky checkout.
			// Advanced.
			'load_assets_globally', 'enable_debug_mode',
			// Nav Menu.
			'enable_nav_menu_icon',
			// Toast.
			'enable_toast', 'toast_show_thumb',
			// Undo Remove.
			'enable_undo_remove',
			// Save for Later.
			'enable_save_for_later',
			// Coupon Box.
			'enable_coupon_box',
			// Cross-sells + style (v1.0.2).
			'enable_cross_sells', 'cross_sells_fallback', 'mobile_full_width',
		);
		foreach ( $toggles as $key ) {
			$clean[ $key ] = ( ! empty( $input[ $key ] ) && 'no' !== $input[ $key ] ) ? 'yes' : 'no';
		}

		// ── Selects with allowlists ───────────────────────────────
		$selects = array(
			'drawer_position'         => array( 'right', 'left' ),
			'drawer_trigger'          => array( 'add_to_cart', 'icon_click', 'both' ),
			'animation_style'         => array( 'slide', 'fade', 'none' ),
			'cart_icon_style'         => array( 'bag', 'basket', 'trolley' ),
			'floating_cart_position'  => array( 'bottom-right', 'bottom-left' ),
			'floating_cart_icon'      => array( 'bag', 'basket', 'trolley' ),
			'trust_badges_position'   => array( 'after_actions', 'drawer_bottom' ),
			'nav_menu_position'       => array( 'first', 'last' ),
			'toast_position'          => array( 'top-right', 'top-left', 'bottom-right', 'bottom-left' ),
			'drawer_layout'           => array( 'side', 'popup' ),
			'style_btn_shape'         => array( 'pill', 'rounded', 'square' ),
			'style_shadow'            => array( 'soft', 'strong', 'none' ),
			'style_font'              => array( 'system', 'theme' ),
		);
		foreach ( $selects as $key => $allowed ) {
			$clean[ $key ] = in_array( $input[ $key ] ?? '', $allowed, true )
				? $input[ $key ]
				: $defaults[ $key ];
		}

		// nav_menu_location is dynamic — sanitize as slug only.
		$clean['nav_menu_location'] = isset( $input['nav_menu_location'] )
			? sanitize_key( $input['nav_menu_location'] )
			: 'primary';

		// ── Numeric (clamped) ─────────────────────────────────────
		$clean['drawer_width']         = (string) max( 280, min( 680, (int) ( $input['drawer_width'] ?? 420 ) ) );
		$clean['cart_icon_size']       = (string) max( 16,  min( 40,  (int) ( $input['cart_icon_size'] ?? 22 ) ) );
		$clean['floating_cart_offset_x'] = (string) max( 8, min( 120, (int) ( $input['floating_cart_offset_x'] ?? 24 ) ) );
		$clean['floating_cart_offset_y'] = (string) max( 8, min( 120, (int) ( $input['floating_cart_offset_y'] ?? 24 ) ) );
		$clean['mini_cart_max_items']  = (string) max( 1,  min( 10,  (int) ( $input['mini_cart_max_items'] ?? 5 ) ) );
		// Amount in store currency. The cap is only a sanity limit: currencies such as
		// BDT, INR, JPY or IDR routinely use thresholds far above 9,999.
		$clean['shipping_threshold']   = (string) round( max( 0.0, min( self::MAX_AMOUNT, self::parse_amount( $input['shipping_threshold'] ?? 0 ) ) ), 2 );
		$clean['scarcity_threshold']   = (string) max( 1,  min( 50,  (int) ( $input['scarcity_threshold'] ?? 5 ) ) );
		$clean['toast_duration']       = (string) max( 1,  min( 10,  (int) ( $input['toast_duration'] ?? 3 ) ) );
		$clean['undo_remove_duration'] = (string) max( 3,  min( 10,  (int) ( $input['undo_remove_duration'] ?? 5 ) ) );
		$clean['cross_sells_limit']    = (string) max( 1,  min( 8,   (int) ( $input['cross_sells_limit'] ?? 4 ) ) );
		$clean['style_drawer_radius']  = (string) max( 0,  min( 28,  (int) ( $input['style_drawer_radius'] ?? 0 ) ) );

		// ── Colors ────────────────────────────────────────────────
		$color_keys = array( 'accent_color', 'shipping_bar_color', 'scarcity_color' );
		foreach ( $color_keys as $key ) {
			$color         = sanitize_hex_color( $input[ $key ] ?? '' );
			$clean[ $key ] = $color ?: $defaults[ $key ];
		}

		// ── Text fields ───────────────────────────────────────────
		$text_keys = array(
			'checkout_btn_text', 'view_cart_btn_text',
			'empty_cart_message', 'empty_cart_btn_text',
			'floating_cart_label',
			'shipping_bar_msg_progress', 'shipping_bar_msg_reached',
			'scarcity_message',
			'trust_custom_text_1', 'trust_custom_text_2',
			'save_for_later_btn_text', 'restore_btn_text',
			'coupon_box_placeholder', 'coupon_box_btn_text',
			'cross_sells_title',
		);
		foreach ( $text_keys as $key ) {
			$clean[ $key ] = sanitize_text_field( $input[ $key ] ?? '' );
		}

		// ── URL fields ────────────────────────────────────────────
		$clean['empty_cart_btn_url'] = esc_url_raw( $input['empty_cart_btn_url'] ?? '' );

		/**
		 * Filter sanitized settings before saving.
		 *
		 * @since 1.0.0
		 * @param array<string, mixed> $clean Sanitized values.
		 * @param array<string, mixed> $input Raw input.
		 */
		$clean = (array) apply_filters( 'cartexa_sanitize_settings', $clean, $input );

		self::instance()->refresh();

		return $clean;
	}
}
