<?php
/**
 * Asset Manager — Phase 4.
 *
 * Handles all script/style enqueueing for frontend and admin.
 *
 * Phase 4 additions:
 * - Inject accent_color, drawer_width, cart_icon_size into JS config.
 * - Output CSS custom properties as inline <style> from PHP settings,
 *   so the drawer reflects admin choices without a full page rebuild.
 * - Admin assets enqueue without wp-color-picker dep (we use native
 *   <input type="color"> with our own JS — lighter, no jQuery).
 *
 * Performance strategy:
 * - Frontend loads only on WooCommerce-related pages by default.
 * - 'load_assets_globally' forces load everywhere.
 * - JS is deferred — never render-blocking.
 * - Inline CSS vars: < 200 bytes — cheaper than an extra HTTP request.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Assets
 *
 * @since 1.0.0
 */
class Assets {

	/** @var Assets|null */
	private static ?Assets $instance = null;

	/** @var bool A block/module asked for the assets on this page. */
	private static bool $forced = false;

	/** @var bool Assets were already enqueued during this request. */
	private static bool $enqueued = false;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	// ─── Hooks ───────────────────────────────────────────────────

	private function hooks(): void {
		add_action( 'wp_enqueue_scripts',    array( $this, 'enqueue_frontend' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
	}

	// ─── Frontend ─────────────────────────────────────────────────

	/**
	 * Enqueue frontend CSS + JS.
	 *
	 * @return void
	 */
	public function enqueue_frontend(): void {
		if ( self::$enqueued || ! self::should_load_frontend() ) {
			return;
		}
		self::$enqueued = true;

		$this->register_styles();
		$this->register_scripts();
		$this->localize();
	}

	/**
	 * Ask for the Cartexa assets (and drawer markup) on the current page.
	 *
	 * Used by blocks whose position is only known at render time (for example
	 * the Cart Icon block or the WooCommerce Mini-Cart block in a header
	 * template part). Safe to call more than once; ignored in admin and REST
	 * requests such as the block editor preview.
	 *
	 * @since 1.0.3
	 * @return void
	 */
	public static function force_load(): void {
		if ( is_admin() || wp_doing_ajax() || wp_is_serving_rest_request() ) {
			return;
		}

		self::$forced = true;

		// Already past wp_enqueue_scripts? Enqueue now (prints in the footer).
		if ( did_action( 'wp_enqueue_scripts' ) ) {
			self::instance()->enqueue_frontend();
		}
	}

	/**
	 * Decide whether to load assets on the current page.
	 *
	 * @return bool
	 */
	public static function should_load_frontend(): bool {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}

		// A block (Cart Icon / Mini-Cart takeover) is rendered on this page.
		if ( self::$forced ) {
			return true;
		}

		// Global load setting — user opted in to load everywhere.
		if ( Settings::fetch_bool( 'load_assets_globally' ) ) {
			return true;
		}

		// Standard WooCommerce pages — always load here.
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			return true;
		}

		if ( is_front_page() || is_shop() ) {
			return true;
		}

		// Modules that put markup on every page type need their assets there:
		//   • Floating Cart (FAB) — printed in wp_footer on all pages.
		//   • Nav Menu Cart Icon  — injected into menus on all pages.
		if ( Settings::fetch_bool( 'enable_floating_cart' ) || Settings::fetch_bool( 'enable_nav_menu_icon' ) ) {
			return true;
		}

		// The [cartexa_cart_icon] shortcode in the current post, or the widget.
		if ( ! Settings::fetch_bool( 'enable_mini_cart' ) ) {
			return (bool) apply_filters( 'cartexa_load_assets', false );
		}
		if ( is_singular() ) {
			$post = get_post();
			if ( $post && has_shortcode( (string) $post->post_content, 'cartexa_cart_icon' ) ) {
				return true;
			}
		}
		if ( is_active_widget( false, false, \Cartexa\Widget::ID_BASE, true ) ) {
			return true;
		}

		/**
		 * Filter to force-load Cartexa assets on any additional page type.
		 *
		 * @since 1.0.0
		 * @param bool $should_load Default false for pages not matching above.
		 */
		return (bool) apply_filters( 'cartexa_load_assets', false );
	}

	private function register_styles(): void {
		// Core drawer styles.
		wp_enqueue_style(
			'cartexa-smart-cart',
			CARTEXA_URL . 'frontend/css/cartexa.css',
			array(),
			CARTEXA_VERSION,
			'all'
		);

		// Module styles — only when at least one module is active.
		if ( $this->any_module_active() ) {
			wp_enqueue_style(
				'cartexa-modules',
				CARTEXA_URL . 'frontend/css/cartexa-modules.css',
				array( 'cartexa-smart-cart' ),
				CARTEXA_VERSION,
				'all'
			);
		}

		// Inject dynamic CSS custom properties (accent color, drawer width,
		// icon size) as an inline style attached to the main stylesheet handle.
		// wp_add_inline_style() is the WP-compliant alternative to a raw <style> tag.
		wp_add_inline_style( 'cartexa-smart-cart', $this->build_css_vars() );
	}

	/**
	 * Build the CSS custom-properties string from saved settings.
	 *
	 * Returns a plain CSS string (no <style> wrapper) for use with
	 * wp_add_inline_style(), which handles the wrapper itself.
	 *
	 * @return string
	 */
	private function build_css_vars(): string {
		$s            = Settings::instance();
		$accent       = $s->get_string( 'accent_color', '#7c3aed' );
		$drawer_width = $s->get_int( 'drawer_width', 420 );
		$icon_size    = $s->get_int( 'cart_icon_size', 22 );

		// Clamp to safe ranges.
		$drawer_width = max( 280, min( 680, $drawer_width ) );
		$icon_size    = max( 16,  min( 40,  $icon_size ) );

		// Sanitize hex color strictly.
		$accent = sanitize_hex_color( $accent ) ?: '#7c3aed';

		$accent = $this->normalize_hex( $accent );
		list( $ar, $ag, $ab ) = array_map( 'hexdec', str_split( ltrim( $accent, '#' ), 2 ) );

		$radius = max( 0, min( 28, $s->get_int( 'style_drawer_radius', 0 ) ) );
		$shapes = array(
			'pill'    => '999px',
			'rounded' => '10px',
			'square'  => '3px',
		);
		$shape  = $shapes[ $s->get_string( 'style_btn_shape', 'pill' ) ] ?? '999px';

		$css  = ':root{';
		$css .= '--cartexa-accent:' . $accent . ';';
		$css .= '--cartexa-accent-dark:' . $this->darken_hex( $accent, 15 ) . ';';
		$css .= '--cartexa-accent-hover:' . $this->lighten_hex( $accent, 12 ) . ';';
		$css .= '--cartexa-accent-light:' . $this->lighten_hex( $accent, 90 ) . ';';
		$css .= '--cartexa-accent-mid:' . $this->lighten_hex( $accent, 78 ) . ';';
		$css .= '--cartexa-shadow-btn:0 2px 8px rgba(' . (int) $ar . ',' . (int) $ag . ',' . (int) $ab . ',.30);';
		$css .= '--cartexa-drawer-width:' . (int) $drawer_width . 'px;';
		$css .= '--cartexa-icon-size:' . (int) $icon_size . 'px;';
		$css .= '--cartexa-drawer-radius:' . (int) $radius . 'px;';
		$css .= '--cartexa-popup-radius:' . (int) ( $radius > 0 ? $radius : 16 ) . 'px;';
		$css .= '--cartexa-btn-radius:' . $shape . ';';

		$shadow = $s->get_string( 'style_shadow', 'soft' );
		if ( 'strong' === $shadow ) {
			$css .= '--cartexa-shadow-right:-14px 0 60px rgba(0,0,0,.38);--cartexa-shadow-left:14px 0 60px rgba(0,0,0,.38);--cartexa-popup-shadow:0 30px 90px rgba(0,0,0,.5);';
		} elseif ( 'none' === $shadow ) {
			$css .= '--cartexa-shadow-right:none;--cartexa-shadow-left:none;--cartexa-popup-shadow:none;';
		}

		if ( 'theme' === $s->get_string( 'style_font', 'system' ) ) {
			$css .= '--cartexa-font:inherit;';
		}

		$css .= '}';

		// Our :root width would otherwise beat the stylesheet's mobile rule.
		if ( $s->get_bool( 'mobile_full_width', true ) ) {
			$css .= '@media (max-width:480px){:root{--cartexa-drawer-width:100vw}}';
		}

		return $css;
	}

	/**
	 * Check whether the current page contains a specific WooCommerce Block.
	 *
	 * Used for Level 2 Block support — detects Block cart/checkout pages
	 * so Cartexa can adjust its behaviour accordingly.
	 *
	 * Checks two sources:
	 * 1. The current post content for the block name.
	 * 2. WooCommerce's own page detection (is_cart / is_checkout).
	 *
	 * @param  string $block_name e.g. 'woocommerce/cart'
	 * @return bool
	 */
	public static function page_has_block( string $block_name ): bool {
		// Fast path: WC function available.
		if ( 'woocommerce/cart' === $block_name && function_exists( 'is_cart' ) && is_cart() ) {
			// Check if this cart page uses the Block or the shortcode.
			$cart_page_id = wc_get_page_id( 'cart' );
			if ( $cart_page_id > 0 ) {
				$post = get_post( $cart_page_id );
				if ( $post && function_exists( 'has_block' ) && has_block( $block_name, $post ) ) {
					return true;
				}
			}
		}

		if ( 'woocommerce/checkout' === $block_name && function_exists( 'is_checkout' ) && is_checkout() ) {
			$checkout_page_id = wc_get_page_id( 'checkout' );
			if ( $checkout_page_id > 0 ) {
				$post = get_post( $checkout_page_id );
				if ( $post && function_exists( 'has_block' ) && has_block( $block_name, $post ) ) {
					return true;
				}
			}
		}

		// Fallback: check current queried object.
		if ( function_exists( 'has_block' ) && is_singular() ) {
			return has_block( $block_name );
		}

		return false;
	}

	/**
	 * Returns true if at least one non-drawer module is enabled.
	 * Prevents loading the modules CSS on sites using only the drawer.
	 *
	 * @return bool
	 */
	private function any_module_active(): bool {
		$module_keys = array(
			'enable_floating_cart',  'enable_shipping_bar',
			'enable_trust_badges',   'enable_scarcity',
			'enable_save_for_later', 'enable_coupon_box',
			'enable_cross_sells',
		);
		foreach ( $module_keys as $key ) {
			if ( Settings::fetch_bool( $key ) ) {
				return true;
			}
		}
		return false;
	}

	private function register_scripts(): void {
		wp_enqueue_script(
			'cartexa-smart-cart',
			CARTEXA_URL . 'frontend/js/cartexa.js',
			array(),
			CARTEXA_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Return a 6-digit lowercase hex colour (expands #abc, falls back to purple).
	 *
	 * @param string $hex Colour.
	 */
	private function normalize_hex( string $hex ): string {
		$hex = strtolower( ltrim( $hex, '#' ) );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return preg_match( '/^[0-9a-f]{6}$/', $hex ) ? '#' . $hex : '#7c3aed';
	}

	/**
	 * Mix a colour towards white. $pct 0 = unchanged, 100 = white.
	 *
	 * @param string $hex Colour.
	 * @param int    $pct Percent towards white.
	 */
	private function lighten_hex( string $hex, int $pct ): string {
		$hex = ltrim( $this->normalize_hex( $hex ), '#' );
		$out = '#';
		foreach ( str_split( $hex, 2 ) as $part ) {
			$v    = hexdec( $part );
			$out .= sprintf( '%02x', (int) round( $v + ( 255 - $v ) * ( $pct / 100 ) ) );
		}
		return $out;
	}

	/**
	 * Darken a hex color by a percentage for hover states.
	 * Pure PHP — no imagemagick or GD required.
	 *
	 * @param  string $hex  Hex color (with #).
	 * @param  int    $pct  Percentage to darken (0–100).
	 * @return string Darkened hex color.
	 */
	private function darken_hex( string $hex, int $pct ): string {
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) !== 6 ) {
			return '#' . $hex;
		}

		$r = max( 0, hexdec( substr( $hex, 0, 2 ) ) - (int) ( 255 * ( $pct / 100 ) ) );
		$g = max( 0, hexdec( substr( $hex, 2, 2 ) ) - (int) ( 255 * ( $pct / 100 ) ) );
		$b = max( 0, hexdec( substr( $hex, 4, 2 ) ) - (int) ( 255 * ( $pct / 100 ) ) );

		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}

	/**
	 * Pass PHP config to JavaScript.
	 * Single payload — one inline script tag.
	 *
	 * Phase 4: added accentColor, drawerWidth, iconSize,
	 * checkoutBtnText, viewCartBtnText.
	 *
	 * @return void
	 */
	private function localize(): void {
		$s = Settings::instance();

		$redirect_to_cart = 'yes' === get_option( 'woocommerce_cart_redirect_after_add', 'no' );

		// Button labels: use saved value or fall back to translated default.
		$checkout_label  = $s->get_string( 'checkout_btn_text' )  ?: esc_html__( 'Checkout',  'cartexa-smart-cart-for-woocommerce' );
		$view_cart_label = $s->get_string( 'view_cart_btn_text' ) ?: esc_html__( 'View Cart', 'cartexa-smart-cart-for-woocommerce' );

		$config = array(
			// Core.
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'nonce'            => wp_create_nonce( Ajax::NONCE_ACTION ),
			'version'          => CARTEXA_VERSION,

			// Drawer behaviour.
			'enableDrawer'     => $s->get_bool( 'enable_drawer' ),
			'drawerPosition'   => $s->get_string( 'drawer_position', 'right' ),
			'drawerTrigger'    => $s->get_string( 'drawer_trigger',  'both' ),
			'animationStyle'   => $s->get_string( 'animation_style', 'slide' ),
			'overlayClose'     => $s->get_bool( 'overlay_close', true ),
			'drawerWidth'      => $s->get_int( 'drawer_width', 420 ),

			// Display toggles.
			'showSubtotal'     => $s->get_bool( 'show_subtotal',         true ),
			'showCheckoutBtn'  => $s->get_bool( 'show_checkout_btn',     true ),
			'showViewCartBtn'  => $s->get_bool( 'show_view_cart_btn',    true ),
			'showBadge'        => $s->get_bool( 'show_item_count_badge', true ),
			'showContinueBtn'  => $s->get_bool( 'show_continue_btn',     true ),
			'showTaxNote'      => $s->get_bool( 'show_tax_note',         true ),

			// Branding / theming.
			'accentColor'      => sanitize_hex_color( $s->get_string( 'accent_color', '#7c3aed' ) ) ?: '#7c3aed',
			'iconStyle'        => $s->get_string( 'cart_icon_style', 'bag' ),
			'iconSize'         => $s->get_int( 'cart_icon_size', 22 ),

			// URLs.
			'cartUrl'          => esc_url( wc_get_cart_url() ),
			'checkoutUrl'      => esc_url( wc_get_checkout_url() ),

			// Mini-Cart block takeover (v1.0.3).
			'miniCartBlock'    => Block::is_mini_cart_takeover_enabled(),

			// Block page detection flags — used by JS Level 2 Block support.
			'isCartPage'       => is_cart(),
			'isCheckoutPage'   => is_checkout(),
			'hasCartBlock'     => self::page_has_block( 'woocommerce/cart' ),
			'hasCheckoutBlock' => self::page_has_block( 'woocommerce/checkout' ),
			'shopUrl'          => esc_url( wc_get_page_permalink( 'shop' ) ),

			// WooCommerce flags.
			'redirectToCart'   => $redirect_to_cart,

			// Skip the page-load cart request when WooCommerce reports an empty cart.
			/**
			 * Filter: return false to always refresh the cart on page load.
			 *
			 * @since 1.0.3
			 * @param bool $lazy Default true.
			 */
			'lazyInit'         => (bool) apply_filters( 'cartexa_lazy_initial_refresh', true ),

			// Debug.
			'debug'            => $s->get_bool( 'enable_debug_mode' ),

			// i18n strings (JS rendering).
			'i18n'             => array(
				'removing'         => esc_html__( 'Removing…',            'cartexa-smart-cart-for-woocommerce' ),
				'updating'         => esc_html__( 'Updating…',            'cartexa-smart-cart-for-woocommerce' ),
				'emptyCart'        => esc_html__( 'Your cart is empty.',  'cartexa-smart-cart-for-woocommerce' ),
				'continueShopping' => esc_html__( 'Continue Shopping',   'cartexa-smart-cart-for-woocommerce' ),
				'viewCart'         => esc_html( $view_cart_label ),
				'checkout'         => esc_html( $checkout_label ),
				'subtotal'         => esc_html__( 'Subtotal',             'cartexa-smart-cart-for-woocommerce' ),
				'outOfStock'       => esc_html__( 'Out of Stock',         'cartexa-smart-cart-for-woocommerce' ),
				'applyingCoupon'   => esc_html__( 'Applying…',           'cartexa-smart-cart-for-woocommerce' ),
				'addingToCart'     => esc_html__( 'Adding…',             'cartexa-smart-cart-for-woocommerce' ),
				'addedToCart'      => esc_html__( 'Added!',              'cartexa-smart-cart-for-woocommerce' ),
				'selectOptions'    => esc_html__( 'Select Options',      'cartexa-smart-cart-for-woocommerce' ),
				'errorNetwork'     => esc_html__( 'Connection error. Please try again.',           'cartexa-smart-cart-for-woocommerce' ),
				'errorGeneric'     => esc_html__( 'Something went wrong. Please refresh the page.','cartexa-smart-cart-for-woocommerce' ),
			),

			// ── Module configs ───────────────────────────────────────

			// Shipping Bar.
			'shippingBar'      => array(
				'enabled'     => $s->get_bool( 'enable_shipping_bar' ),
				'threshold'   => \Cartexa\Modules\Shipping_Bar::resolve_threshold(),
				'msgProgress' => wp_kses_post( $s->get_string( 'shipping_bar_msg_progress', '' ) ),
				'msgReached'  => wp_kses_post( $s->get_string( 'shipping_bar_msg_reached', '' ) ),
				'barColor'    => sanitize_hex_color( $s->get_string( 'shipping_bar_color', '#10b981' ) ) ?: '#10b981',
			),

			// Scarcity messages.
			'scarcity'         => array(
				'enabled'   => $s->get_bool( 'enable_scarcity' ),
				'threshold' => $s->get_int( 'scarcity_threshold', 5 ),
				'message'   => sanitize_text_field( $s->get_string( 'scarcity_message', '' ) ),
				'color'     => sanitize_hex_color( $s->get_string( 'scarcity_color', '#ef4444' ) ) ?: '#ef4444',
			),

			// Save for Later (v1.0.1).
			'saveForLater'     => array(
				'enabled'     => $s->get_bool( 'enable_save_for_later' ),
				'btnText'     => sanitize_text_field( $s->get_string( 'save_for_later_btn_text', '' ) )
									?: __( 'Save for Later', 'cartexa-smart-cart-for-woocommerce' ),
				'restoreText' => sanitize_text_field( $s->get_string( 'restore_btn_text', '' ) )
									?: __( 'Move to Cart', 'cartexa-smart-cart-for-woocommerce' ),
			),

			// Undo remove — read by the Undo module in cartexa.js.
			'undoRemove'       => array(
				'enabled'  => $s->get_bool( 'enable_undo_remove' ),
				'duration' => max( 3, min( 10, $s->get_int( 'undo_remove_duration', 5 ) ) ),
				'undoText' => __( 'Undo', 'cartexa-smart-cart-for-woocommerce' ),
				'message'  => __( 'Removed:', 'cartexa-smart-cart-for-woocommerce' ),
			),

			// Add-to-cart toast — read by the Toast module in cartexa.js.
			'toast'            => array(
				'enabled'   => $s->get_bool( 'enable_toast' ),
				'duration'  => max( 1, min( 15, $s->get_int( 'toast_duration', 3 ) ) ),
				'showThumb' => $s->get_bool( 'toast_show_thumb' ),
				'position'  => $s->get_string( 'toast_position', 'top-right' ),
				'addedText' => __( 'Added to cart', 'cartexa-smart-cart-for-woocommerce' ),
				'viewCart'  => __( 'View Cart', 'cartexa-smart-cart-for-woocommerce' ),
			),

			// Nav menu icon (markup is server-rendered; JS only needs the flag).
			'navMenu'          => $s->get_bool( 'enable_nav_menu_icon' ) ? array( 'enabled' => true ) : null,

			// Coupon Box (v1.0.1).
			'couponBox'        => array(
				'enabled'      => $s->get_bool( 'enable_coupon_box' ) && wc_coupons_enabled(),
				'placeholder'  => sanitize_text_field( $s->get_string( 'coupon_box_placeholder', '' ) )
									?: __( 'Coupon code', 'cartexa-smart-cart-for-woocommerce' ),
				'btnText'      => sanitize_text_field( $s->get_string( 'coupon_box_btn_text', '' ) )
									?: __( 'Apply', 'cartexa-smart-cart-for-woocommerce' ),
				'removeTitle'  => __( 'Remove coupon', 'cartexa-smart-cart-for-woocommerce' ),
				'savingLabel'  => __( 'You save', 'cartexa-smart-cart-for-woocommerce' ),
			),

		);

		/**
		 * Filter the JS config object.
		 * Pro add-ons inject their own keys here.
		 *
		 * @since 1.0.0
		 * @param array<string, mixed> $config
		 */
		$config = (array) apply_filters( 'cartexa_js_config', $config );

		wp_localize_script( 'cartexa-smart-cart', 'cartexaConfig', $config );
	}

	// ─── Admin ───────────────────────────────────────────────────

	/**
	 * Enqueue admin assets — only on the Cartexa settings page.
	 *
	 * Phase 4: no wp-color-picker dep — we use native <input type="color">
	 * with our own lightweight JS. Removes jQuery-UI dependency.
	 *
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin( string $hook ): void {
		if ( ! $this->is_cartexa_page( $hook ) ) {
			return;
		}

		wp_enqueue_style(
			'cartexa-admin',
			CARTEXA_URL . 'admin/css/cartexa-admin.css',
			array(),               // No wp-color-picker — vanilla color input.
			CARTEXA_VERSION
		);

		wp_enqueue_script(
			'cartexa-admin',
			CARTEXA_URL . 'admin/js/cartexa-admin.js',
			array(),               // Zero deps — pure vanilla JS.
			CARTEXA_VERSION,
			true
		);

		// Pass nonce, ajaxUrl, and i18n strings for the Export/Import tools tab
		// via wp_add_inline_script() — WP-compliant; no raw <script> tag in templates.
		$tools_config = array(
			'nonce'   => wp_create_nonce( 'cartexa_export_import' ),
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		);
		wp_add_inline_script(
			'cartexa-admin',
			'window.cartexaToolsConfig = ' . wp_json_encode( $tools_config ) . ';',
			'before'
		);

		// Localised strings for the export/import JS.
		$l10n = array(
			'exporting'     => esc_html__( 'Exporting…',                                    'cartexa-smart-cart-for-woocommerce' ),
			'exportSettings'=> esc_html__( 'Export Settings',                                     'cartexa-smart-cart-for-woocommerce' ),
			'importing'     => esc_html__( 'Importing…',                                    'cartexa-smart-cart-for-woocommerce' ),
			'importSettings'=> esc_html__( 'Import Settings',                                     'cartexa-smart-cart-for-woocommerce' ),
			'importSuccess' => esc_html__( '✓ Settings imported successfully. Reloading…', 'cartexa-smart-cart-for-woocommerce' ),
			'importFailed'  => esc_html__( 'Import failed. Please check the file format.',        'cartexa-smart-cart-for-woocommerce' ),
			'invalidJson'   => esc_html__( 'Invalid JSON file.',                                  'cartexa-smart-cart-for-woocommerce' ),
		);
		wp_add_inline_script(
			'cartexa-admin',
			'window.cartexaAdminL10n = ' . wp_json_encode( $l10n ) . ';',
			'before'
		);
	}

	/**
	 * @param  string $hook
	 * @return bool
	 */
	private function is_cartexa_page( string $hook ): bool {
		return false !== strpos( $hook, \Cartexa\Admin\Panel::MENU_SLUG );
	}

	/**
	 * Get URL of a plugin asset file.
	 *
	 * @param  string $path Path relative to plugin root.
	 * @return string
	 */
	public static function url( string $path ): string {
		return CARTEXA_URL . ltrim( $path, '/' );
	}
}
