<?php
/**
 * Frontend Output Manager.
 *
 * Responsibilities:
 * - Inject drawer + overlay HTML into wp_footer.
 * - Register shortcodes and widget.
 * - Manage body classes for CSS/JS state.
 * - Provide the theme-override template loader.
 * - Hook into WooCommerce single product add_to_cart form.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Frontend
 *
 * @since 1.0.0
 */
class Frontend {

	/** @var Frontend|null */
	private static ?Frontend $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	// ─── WooCommerce Block Detection ─────────────────────────────

	/**
	 * Returns true when the current page is a Block-based Cart
	 * or Checkout page (as opposed to the classic shortcode version).
	 *
	 * Used by modules to avoid rendering floating UI (FAB, popup, sticky bar)
	 * that would conflict with the Block cart/checkout experience.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function is_block_cart_or_checkout(): bool {
		if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
			return false;
		}

		if ( is_cart() && \Cartexa\Assets::page_has_block( 'woocommerce/cart' ) ) {
			return true;
		}

		if ( is_checkout() && \Cartexa\Assets::page_has_block( 'woocommerce/checkout' ) ) {
			return true;
		}

		return false;
	}

	// ─── Hooks ───────────────────────────────────────────────────

	/**
	 * Register all frontend hooks.
	 *
	 * @return void
	 */
	private function hooks(): void {
		// Drawer + overlay HTML.
		add_action( 'wp_footer', array( $this, 'render_drawer' ),  5 );
		add_action( 'wp_footer', array( $this, 'render_overlay' ), 5 );

		// Body classes.
		add_filter( 'body_class', array( $this, 'add_body_classes' ) );

		// Shortcodes.
		Shortcodes::instance();

		// Widget.
		add_action( 'widgets_init', array( Widget::class, 'register' ) );

		// Single product — AJAX add to cart attribute injection.
		// Ensures WC fires the JS `added_to_cart` event on single pages.
		add_filter( 'woocommerce_loop_add_to_cart_args', array( $this, 'add_ajax_class_to_loop_btn' ), 10, 2 );
	}

	// ─── Rendering ───────────────────────────────────────────────

	/**
	 * Render the cart drawer in wp_footer.
	 *
	 * @return void
	 */
	public function render_drawer(): void {
		// Print markup only where the matching CSS/JS is loaded.
		if ( ! Settings::fetch_bool( 'enable_drawer' ) || ! Assets::should_load_frontend() ) {
			return;
		}

		/** @since 1.0.0 */
		do_action( 'cartexa_before_drawer' );

		self::get_template( 'cart-drawer.php' );

		/** @since 1.0.0 */
		do_action( 'cartexa_after_drawer' );
	}

	/**
	 * Render the overlay backdrop.
	 *
	 * @return void
	 */
	public function render_overlay(): void {
		// Print markup only where the matching CSS/JS is loaded.
		if ( ! Settings::fetch_bool( 'enable_drawer' ) || ! Assets::should_load_frontend() ) {
			return;
		}
		self::get_template( 'cart-overlay.php' );
	}

	// ─── Loop Add-to-Cart AJAX Class ─────────────────────────────

	/**
	 * Ensure AJAX add-to-cart class is present on loop buttons.
	 *
	 * WooCommerce fires the JS `added_to_cart` event only on buttons
	 * that have the `ajax_add_to_cart` class. This filter ensures
	 * all loop add-to-cart buttons trigger the Cartexa drawer.
	 *
	 * @param  array<string, mixed> $args    Button args.
	 * @param  \WC_Product          $product Product object.
	 * @return array<string, mixed>
	 */
	public function add_ajax_class_to_loop_btn( array $args, \WC_Product $product ): array {
		if ( $product->supports( 'ajax_add_to_cart' ) ) {
			$args['class'] = isset( $args['class'] )
				? $args['class'] . ' ajax_add_to_cart'
				: 'ajax_add_to_cart';
		}
		return $args;
	}

	// ─── Body Classes ────────────────────────────────────────────

	/**
	 * Add Cartexa-specific classes to <body>.
	 *
	 * Used for CSS state targeting and theme compatibility.
	 *
	 * @param  string[] $classes
	 * @return string[]
	 */
	public function add_body_classes( array $classes ): array {
		$s = Settings::instance();

		if ( $s->get_bool( 'enable_drawer' ) ) {
			$classes[] = 'cartexa-enabled';
			$classes[] = 'cartexa-drawer-' . $s->get_string( 'drawer_position', 'right' );
			$classes[] = 'cartexa-anim-'   . $s->get_string( 'animation_style',  'slide' );
		}

		return $classes;
	}

	// ─── Template Loader ─────────────────────────────────────────

	/**
	 * Load a Cartexa frontend template with theme-override support.
	 *
	 * Resolution order (first match wins):
	 * 1. {active-theme}/cartexa-smart-cart/{template}
	 * 2. {plugin}/frontend/templates/{template}
	 *
	 * @param  string               $template Filename (e.g. 'cart-drawer.php').
	 * @param  array<string, mixed> $args     Variables extracted into template scope.
	 * @param  bool                 $return   If true, return HTML string.
	 * @return string|void
	 */
	public static function get_template( string $template, array $args = array(), bool $return = false ) {
		// Security: basename only — no directory traversal.
		$template = basename( $template );
		if ( ! str_ends_with( $template, '.php' ) ) {
			return;
		}

		$theme_path  = get_stylesheet_directory() . '/cartexa-smart-cart/' . $template;
		$plugin_path = CARTEXA_PATH . 'frontend/templates/' . $template;

		if ( file_exists( $theme_path ) ) {
			$file = $theme_path;
		} elseif ( file_exists( $plugin_path ) ) {
			$file = $plugin_path;
		} else {
			return;
		}

		if ( ! empty( $args ) ) {
			// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
			extract( $args, EXTR_SKIP );
		}

		if ( $return ) {
			ob_start();
			include $file;
			return ob_get_clean();
		}

		include $file;
	}

	// ─── Template Helpers ────────────────────────────────────────

	/**
	 * Get a setting string — convenient for template use.
	 *
	 * @param  string $key
	 * @param  string $default
	 * @return string
	 */
	public static function setting( string $key, string $default = '' ): string {
		return Settings::instance()->get_string( $key, $default );
	}

	/**
	 * Build drawer CSS class string from current settings.
	 *
	 * @return string
	 */
	public static function get_drawer_classes(): string {
		$s       = Settings::instance();
		$classes = array( 'cartexa-drawer' );

		// v1.0.2: popup layout replaces the side position class.
		if ( 'popup' === $s->get_string( 'drawer_layout', 'side' ) ) {
			$classes[] = 'cartexa-drawer--popup';
		} else {
			$classes[] = 'cartexa-drawer--' . $s->get_string( 'drawer_position', 'right' );
		}
		$classes[] = 'cartexa-drawer--anim-' . $s->get_string( 'animation_style', 'slide' );

		/**
		 * Filter drawer element CSS classes.
		 *
		 * @since 1.0.0
		 * @param string[] $classes
		 */
		$classes = (array) apply_filters( 'cartexa_drawer_classes', $classes );

		return implode( ' ', array_map( 'sanitize_html_class', $classes ) );
	}
}
