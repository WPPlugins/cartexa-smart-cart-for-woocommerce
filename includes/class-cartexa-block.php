<?php
/**
 * Block-theme integration (v1.0.3).
 *
 * 1. Registers the "Cartexa Cart Icon" Gutenberg block (server-side rendered).
 * 2. Optionally takes over the WooCommerce Mini-Cart block so its button opens
 *    the Cartexa drawer instead of WooCommerce's own drawer.
 *
 * @package Cartexa
 * @since   1.0.3
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Block
 *
 * @since 1.0.3
 */
class Block {

	/** Block name of the WooCommerce Mini-Cart block. */
	const WC_MINI_CART_BLOCK = 'woocommerce/mini-cart';

	/** @var Block|null */
	private static ?Block $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	private function hooks(): void {
		add_action( 'init', array( $this, 'register_block' ) );

		if ( self::is_mini_cart_takeover_enabled() ) {
			// Load Cartexa CSS/JS wherever the Mini-Cart block is rendered
			// (usually the header template part, i.e. on every page).
			add_filter( 'render_block_' . self::WC_MINI_CART_BLOCK, array( $this, 'on_mini_cart_render' ) );

			// Stop the Mini-Cart block from opening its own drawer after an
			// add-to-cart; Cartexa opens its drawer instead.
			add_filter( 'render_block_data', array( $this, 'filter_mini_cart_attributes' ) );
		}
	}

	/**
	 * Whether Cartexa should take over the WooCommerce Mini-Cart block.
	 *
	 * @return bool
	 */
	public static function is_mini_cart_takeover_enabled(): bool {
		return Settings::fetch_bool( 'enable_drawer' ) && Settings::fetch_bool( 'enable_mini_cart_block', true );
	}

	// ─── Cart Icon block ──────────────────────────────────────────

	/**
	 * Register the Cart Icon block from block.json.
	 *
	 * @return void
	 */
	public function register_block(): void {
		register_block_type(
			CARTEXA_PATH . 'blocks/cart-icon',
			array(
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Render callback for the Cart Icon block.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ): string {
		if ( ! Settings::fetch_bool( 'enable_drawer' ) ) {
			return '';
		}

		$attributes = is_array( $attributes ) ? $attributes : array();

		$icon = isset( $attributes['iconStyle'] ) ? sanitize_key( $attributes['iconStyle'] ) : '';
		if ( '' === $icon ) {
			$icon = (string) Settings::fetch( 'cart_icon_style', 'bag' );
		}

		$label = isset( $attributes['labelText'] ) ? sanitize_text_field( $attributes['labelText'] ) : '';
		if ( '' === $label ) {
			$label = __( 'Cart', 'cartexa-smart-cart-for-woocommerce' );
		}

		$icon_html = Shortcodes::cart_icon_html(
			array(
				'icon'       => $icon,
				'show_label' => ! empty( $attributes['showLabel'] ) ? 'yes' : 'no',
				'label'      => $label,
			)
		);

		if ( '' === $icon_html ) {
			return '';
		}

		// Make sure the drawer CSS/JS/markup are present on this page.
		Assets::force_load();

		// get_block_wrapper_attributes() returns already-escaped attributes;
		// $icon_html is escaped inside Shortcodes::render_cart_icon().
		return sprintf(
			'<div %1$s>%2$s</div>',
			get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$icon_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}

	// ─── WooCommerce Mini-Cart block takeover ─────────────────────

	/**
	 * Ensure Cartexa assets load wherever the Mini-Cart block is output.
	 *
	 * @param string $content Rendered block HTML.
	 * @return string
	 */
	public function on_mini_cart_render( $content ) {
		Assets::force_load();
		return $content;
	}

	/**
	 * Set the Mini-Cart block's "open drawer on add to cart" behaviour to
	 * "none" so only the Cartexa drawer opens.
	 *
	 * @param array<string, mixed> $parsed_block Parsed block data.
	 * @return array<string, mixed>
	 */
	public function filter_mini_cart_attributes( $parsed_block ) {
		if ( is_array( $parsed_block ) && isset( $parsed_block['blockName'] ) && self::WC_MINI_CART_BLOCK === $parsed_block['blockName'] ) {
			if ( ! isset( $parsed_block['attrs'] ) || ! is_array( $parsed_block['attrs'] ) ) {
				$parsed_block['attrs'] = array();
			}
			$parsed_block['attrs']['addToCartBehaviour'] = 'none';
		}
		return $parsed_block;
	}
}
