<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template scope.
/**
 * Cart Item Row Template.
 *
 * Renders a single cart item inside the drawer.
 * This template is rendered server-side for the initial
 * PHP pass — the JS engine re-renders on AJAX updates.
 *
 * Theme override: {active-theme}/cartexa-smart-cart/cart-item.php
 *
 * Available variables (passed by get_template()):
 * - $cart_item_key  (string)      Cart item key.
 * - $cart_item      (array)       Raw WC cart item array.
 * - $product        (\WC_Product) Product object.
 *
 * @package Cartexa
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! $product instanceof WC_Product ) {
	return;
}

$is_in_stock = $product->is_in_stock();
$max_qty     = $product->managing_stock()
	? max( 1, (int) $product->get_stock_quantity() )
	: 99;

$meta_html = '';
if ( $product->is_type( 'variation' ) ) {
	$meta_html = wc_get_formatted_cart_item_data( $cart_item );
}

$item_classes = array( 'cartexa-cart-item' );
if ( ! $is_in_stock ) {
	$item_classes[] = 'cartexa-cart-item--oos';
}

/**
 * Filter classes applied to each cart item row.
 *
 * @since 1.0.0
 * @param string[] $item_classes
 * @param string   $cart_item_key
 * @param array    $cart_item
 */
$item_classes = (array) apply_filters( 'cartexa_cart_item_classes', $item_classes, $cart_item_key, $cart_item );
?>
<div class="<?php echo esc_attr( implode( ' ', $item_classes ) ); ?>"
	 data-key="<?php echo esc_attr( $cart_item_key ); ?>">

	<!-- Thumbnail -->
	<div class="cartexa-cart-item__thumb">
		<?php
		/**
		 * Hook: cartexa_cart_item_thumbnail
		 * @since 1.0.0
		 */
		do_action( 'cartexa_cart_item_thumbnail', $cart_item_key, $cart_item, $product );

		echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) );
		?>
	</div><!-- /.cartexa-cart-item__thumb -->

	<!-- Info -->
	<div class="cartexa-cart-item__info">

		<?php
		/**
		 * Hook: cartexa_cart_item_before_name
		 * @since 1.0.0
		 */
		do_action( 'cartexa_cart_item_before_name', $cart_item_key, $cart_item, $product );
		?>

		<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>"
		   class="cartexa-cart-item__name">
			<?php echo esc_html( $product->get_name() ); ?>
		</a>

		<?php if ( $meta_html ) : ?>
			<div class="cartexa-cart-item__meta">
				<?php echo wp_kses_post( $meta_html ); ?>
			</div>
		<?php endif; ?>

		<?php if ( ! $is_in_stock ) : ?>
			<span class="cartexa-oos-badge">
				<?php esc_html_e( 'Out of Stock', 'cartexa-smart-cart-for-woocommerce' ); ?>
			</span>
		<?php endif; ?>

		<?php
		/**
		 * Hook: cartexa_cart_item_after_meta
		 * Pro: renders item-level promo badges, gift-wrap option, etc.
		 * @since 1.0.0
		 */
		do_action( 'cartexa_cart_item_after_meta', $cart_item_key, $cart_item, $product );
		?>

		<!-- Qty + Price row -->
		<div class="cartexa-cart-item__qty-row">

			<div class="cartexa-qty-ctrl"
				 role="group"
				 aria-label="<?php
					printf(
						/* translators: %s: product name */
						esc_attr__( 'Quantity for %s', 'cartexa-smart-cart-for-woocommerce' ),
						esc_attr( $product->get_name() )
					);
				 ?>">

				<button
					type="button"
					class="cartexa-qty-btn"
					data-action="minus"
					data-key="<?php echo esc_attr( $cart_item_key ); ?>"
					aria-label="<?php esc_attr_e( 'Decrease quantity', 'cartexa-smart-cart-for-woocommerce' ); ?>"
					<?php echo $cart_item['quantity'] <= 1 ? 'disabled' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static string. ?>
				>−</button>

				<input
					class="cartexa-qty-input"
					type="number"
					inputmode="numeric"
					value="<?php echo esc_attr( $cart_item['quantity'] ); ?>"
					min="0"
					max="<?php echo esc_attr( $max_qty ); ?>"
					data-key="<?php echo esc_attr( $cart_item_key ); ?>"
					aria-label="<?php esc_attr_e( 'Quantity', 'cartexa-smart-cart-for-woocommerce' ); ?>"
					<?php echo ! $is_in_stock ? 'disabled' : ''; ?>
				>

				<button
					type="button"
					class="cartexa-qty-btn"
					data-action="plus"
					data-key="<?php echo esc_attr( $cart_item_key ); ?>"
					aria-label="<?php esc_attr_e( 'Increase quantity', 'cartexa-smart-cart-for-woocommerce' ); ?>"
					<?php echo $cart_item['quantity'] >= $max_qty ? 'disabled' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static string. ?>
				>+</button>

			</div><!-- /.cartexa-qty-ctrl -->

			<?php
			// ── Feature: Sale Price + Savings ─────────────────────────
			// Show regular (struck-through) price and savings badge
			// when the product has an active sale price.
			?>
			<span class="cartexa-cart-item__line-price">
				<?php echo wp_kses_post( wc_price( $cart_item['line_total'] ) ); ?>
			</span>

			<?php
			// Save for Later button — only when module is enabled.
			if ( \Cartexa\Settings::fetch_bool( 'enable_save_for_later' ) ) :
				$btn_text = \Cartexa\Settings::fetch( 'save_for_later_btn_text', '' )
					?: __( 'Save for Later', 'cartexa-smart-cart-for-woocommerce' );
				?>
				<button
					type="button"
					class="cartexa-save-for-later-btn"
					data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>"
					aria-label="<?php esc_attr_e( 'Save this item for later', 'cartexa-smart-cart-for-woocommerce' ); ?>"
				>
					<?php echo esc_html( $btn_text ); ?>
				</button>
				<?php
			endif;
			?>
		</div><!-- /.cartexa-cart-item__qty-row -->

		<?php
		/**
		 * Hook: cartexa_cart_item_after_price
		 * @since 1.0.0
		 */
		do_action( 'cartexa_cart_item_after_price', $cart_item_key, $cart_item, $product );
		?>

	</div><!-- /.cartexa-cart-item__info -->

	<!-- Remove button -->
	<button
		type="button"
		class="cartexa-cart-item__remove"
		data-key="<?php echo esc_attr( $cart_item_key ); ?>"
		aria-label="<?php
			printf(
				/* translators: %s: product name */
				esc_attr__( 'Remove %s from cart', 'cartexa-smart-cart-for-woocommerce' ),
				esc_attr( $product->get_name() )
			);
		?>"
	>
		<svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
			<line x1="18" y1="6" x2="6" y2="18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
			<line x1="6" y1="6" x2="18" y2="18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
		</svg>
	</button>

</div><!-- /.cartexa-cart-item -->
