<?php
/**
 * Module: Cross-sell slider
 *
 * Suggests products inside the cart drawer. Source order:
 *   1. WooCommerce cross-sells of the items in the cart,
 *   2. upsells of those items (only when there are no cross-sells),
 *   3. related products (optional fallback, only when nothing curated applies).
 * Products already in the cart, hidden, out of stock or not purchasable
 * are skipped. Simple products get a one-click AJAX "Add" button; others
 * link to the product page.
 *
 * @package Cartexa
 * @since   1.0.2
 */

namespace Cartexa\Modules;

use Cartexa\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class Cross_Sells
 *
 * @since 1.0.2
 */
class Cross_Sells {

	/** @var self|null */
	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		if ( ! self::is_enabled() ) {
			return;
		}
		add_action( 'cartexa_drawer_after_items', array( $this, 'render_wrap' ) );
	}

	/**
	 * Whether the module is switched on.
	 */
	public static function is_enabled(): bool {
		return Settings::fetch_bool( 'enable_cross_sells' );
	}

	/**
	 * Wrapper that JS swaps after every cart change.
	 */
	public function render_wrap(): void {
		echo '<div class="cartexa-cross-sells-wrap">' . $this->get_html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_html().
	}

	/**
	 * Products to suggest for the current cart.
	 *
	 * @return \WC_Product[]
	 */
	public function get_products(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return array();
		}

		$cart  = WC()->cart;
		$limit = max( 1, min( 8, (int) Settings::fetch( 'cross_sells_limit', '4' ) ) );

		$in_cart = array();
		foreach ( $cart->get_cart() as $item ) {
			$in_cart[] = (int) $item['product_id'];
			if ( ! empty( $item['variation_id'] ) ) {
				$in_cart[] = (int) $item['variation_id'];
			}
		}

		// 1. Cross-sells (WooCommerce already leaves out items in the cart).
		$ids = array_map( 'intval', (array) $cart->get_cross_sells() );

		// 2. Upsells of the cart items (only when there are no cross-sells).
		if ( empty( $ids ) ) {
			foreach ( $cart->get_cart() as $item ) {
				$product = wc_get_product( (int) $item['product_id'] );
				if ( $product ) {
					$ids = array_merge( $ids, array_map( 'intval', $product->get_upsell_ids() ) );
				}
			}
		}

		// 3. Related products (only when nothing curated applies).
		if ( empty( $ids ) && Settings::fetch_bool( 'cross_sells_fallback' ) ) {
			foreach ( $cart->get_cart() as $item ) {
				$ids = array_merge( $ids, array_map( 'intval', wc_get_related_products( (int) $item['product_id'], $limit + 2 ) ) );
			}
		}

		$ids      = array_values( array_diff( array_unique( $ids ), $in_cart ) );
		$products = array();

		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product || ! $product->is_visible() || ! $product->is_in_stock() || ! $product->is_purchasable() ) {
				continue;
			}
			$products[] = $product;
			if ( count( $products ) >= $limit ) {
				break;
			}
		}

		/**
		 * Filter the products shown in the cross-sell slider.
		 *
		 * @since 1.0.2
		 * @param \WC_Product[] $products Products to show.
		 */
		return (array) apply_filters( 'cartexa_cross_sell_products', $products );
	}

	/**
	 * Whether a product can be added with the one-click button.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function can_quick_add( \WC_Product $product ): bool {
		return $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
	}

	/**
	 * Slider markup (escaped), or an empty string when there is nothing to show.
	 */
	public function get_html(): string {
		if ( ! self::is_enabled() ) {
			return '';
		}

		$products = $this->get_products();
		if ( empty( $products ) ) {
			return '';
		}

		$title = Settings::fetch( 'cross_sells_title', '' );
		if ( '' === $title ) {
			$title = __( 'You may also like', 'cartexa-smart-cart-for-woocommerce' );
		}

		ob_start();
		?>
		<section class="cartexa-cross-sells" aria-label="<?php echo esc_attr( $title ); ?>">
			<div class="cartexa-cross-sells__head">
				<h3 class="cartexa-cross-sells__title"><?php echo esc_html( $title ); ?></h3>
				<?php if ( count( $products ) > 1 ) : ?>
					<div class="cartexa-cross-sells__nav">
						<button type="button" class="cartexa-cross-sells__arrow" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous products', 'cartexa-smart-cart-for-woocommerce' ); ?>">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
						</button>
						<button type="button" class="cartexa-cross-sells__arrow" data-dir="1" aria-label="<?php esc_attr_e( 'Next products', 'cartexa-smart-cart-for-woocommerce' ); ?>">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
						</button>
					</div>
				<?php endif; ?>
			</div>

			<ul class="cartexa-cross-sells__list">
				<?php foreach ( $products as $product ) : ?>
					<li class="cartexa-cross-sell" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">
						<a class="cartexa-cross-sell__thumb" href="<?php echo esc_url( $product->get_permalink() ); ?>" tabindex="-1" aria-hidden="true">
							<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
						</a>
						<a class="cartexa-cross-sell__name" href="<?php echo esc_url( $product->get_permalink() ); ?>">
							<?php echo esc_html( $product->get_name() ); ?>
						</a>
						<span class="cartexa-cross-sell__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
						<?php if ( self::can_quick_add( $product ) ) : ?>
							<button
								type="button"
								class="cartexa-cross-sell__add"
								data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Add %s to cart', 'cartexa-smart-cart-for-woocommerce' ), $product->get_name() ) ); ?>"
							><?php esc_html_e( 'Add', 'cartexa-smart-cart-for-woocommerce' ); ?></button>
						<?php else : ?>
							<a class="cartexa-cross-sell__add cartexa-cross-sell__add--link" href="<?php echo esc_url( $product->get_permalink() ); ?>">
								<?php esc_html_e( 'Select options', 'cartexa-smart-cart-for-woocommerce' ); ?>
							</a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
