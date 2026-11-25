<?php
/**
 * Cart Drawer Template.
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template scope variables.
 *
 * Main drawer shell. Items are rendered both server-side (initial load)
 * and client-side (AJAX updates). The PHP pass seeds the drawer with
 * real data to avoid a visible skeleton flash on first open.
 *
 * Theme override: {active-theme}/cartexa-smart-cart/cart-drawer.php
 *
 * @package Cartexa
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

$position       = \Cartexa\Settings::fetch( 'drawer_position', 'right' );
$drawer_classes = \Cartexa\Frontend::get_drawer_classes();

// Seed the drawer with current server-side cart data.
$wc_cart      = WC()->cart;
$cart_items   = $wc_cart ? $wc_cart->get_cart() : array();
$item_count   = $wc_cart ? (int) $wc_cart->get_cart_contents_count() : 0;
$cart_subtotal = $wc_cart ? $wc_cart->get_cart_subtotal() : '';
$is_empty     = ! $wc_cart || $wc_cart->is_empty();
?>
<div
	id="cartexa-drawer"
	class="<?php echo esc_attr( $drawer_classes ); ?>"
	aria-hidden="true"
	aria-label="<?php esc_attr_e( 'Shopping Cart', 'cartexa-smart-cart-for-woocommerce' ); ?>"
	role="dialog"
	aria-modal="true"
	data-position="<?php echo esc_attr( $position ); ?>"
>

	<?php
	/**
	 * Hook: cartexa_drawer_before_header
	 * @since 1.0.0
	 */
	do_action( 'cartexa_drawer_before_header' );
	?>

	<!-- ── Header ──────────────────────────────────────────────── -->
	<div class="cartexa-drawer__header">
		<div class="cartexa-drawer__title-wrap">
			<h2 class="cartexa-drawer__title">
				<?php esc_html_e( 'Your Cart', 'cartexa-smart-cart-for-woocommerce' ); ?>
			</h2>
			<span
				class="cartexa-drawer__count"
				aria-live="polite"
				aria-atomic="true"
			>
				<span class="cartexa-drawer__count-num"><?php echo esc_html( $item_count ); ?></span>
				<span class="cartexa-drawer__count-label">
					<?php echo esc_html( _n( 'item', 'items', $item_count, 'cartexa-smart-cart-for-woocommerce' ) ); ?>
				</span>
			</span>
		</div>

		<button
			type="button"
			class="cartexa-drawer__close"
			aria-label="<?php esc_attr_e( 'Close cart', 'cartexa-smart-cart-for-woocommerce' ); ?>"
		>
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none"
				 aria-hidden="true" focusable="false">
				<line x1="18" y1="6" x2="6" y2="18"
					  stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
				<line x1="6" y1="6" x2="18" y2="18"
					  stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
			</svg>
		</button>
	</div><!-- /.cartexa-drawer__header -->

	<?php
	/**
	 * Hook: cartexa_drawer_after_header
	 * Pro: Free shipping progress bar renders here.
	 * Pro: Promo strip renders here.
	 * @since 1.0.0
	 */
	do_action( 'cartexa_drawer_after_header' );
	?>


	<!-- ── Body: Cart Items ────────────────────────────────────── -->
	<div
		class="cartexa-drawer__body"
		role="region"
		aria-label="<?php esc_attr_e( 'Cart items', 'cartexa-smart-cart-for-woocommerce' ); ?>"
		aria-live="polite"
		aria-atomic="false"
	>
		<div class="cartexa-drawer__items">
			<?php if ( $is_empty ) : ?>

				<?php \Cartexa\Frontend::get_template( 'cart-empty.php' ); ?>

			<?php else : ?>

				<?php foreach ( $cart_items as $cart_item_key => $cart_item ) : ?>
					<?php
					$product = $cart_item['data'] ?? null;
					if ( ! $product instanceof WC_Product ) {
						continue;
					}

					/**
					 * Hook: cartexa_cart_item_before
					 * @since 1.0.0
					 */
					do_action( 'cartexa_cart_item_before', $cart_item_key, $cart_item );

					\Cartexa\Frontend::get_template(
						'cart-item.php',
						array(
							'cart_item_key' => $cart_item_key,
							'cart_item'     => $cart_item,
							'product'       => $product,
						)
					);

					/**
					 * Hook: cartexa_cart_item_after
					 * @since 1.0.0
					 */
					do_action( 'cartexa_cart_item_after', $cart_item_key, $cart_item );
					?>
				<?php endforeach; ?>

			<?php endif; ?>
		</div><!-- /.cartexa-drawer__items -->

		<?php
		/**
		 * Hook: cartexa_drawer_after_items
		 * Cross-sell slider renders here (inside the scrolling body).
		 *
		 * @since 1.0.2
		 */
		do_action( 'cartexa_drawer_after_items' );
		?>
	</div><!-- /.cartexa-drawer__body -->

	<?php
	/**
	 * Save for Later section (v1.0.1).
	 * Populated on load; swapped via AJAX on save/restore.
	 */
	if ( \Cartexa\Settings::fetch_bool( 'enable_save_for_later' ) ) :
		?>
		<div class="cartexa-saved-items-wrap">
			<?php
			if ( class_exists( '\\Cartexa\\Modules\\Save_For_Later' ) ) {
				echo \Cartexa\Modules\Save_For_Later::instance()->get_rendered_saved_list(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</div>
		<?php
	endif;
	?>

	<?php
	/**
	 * Hook: cartexa_drawer_before_footer
	 * Pro: Cross-sell / upsell block renders here.
	 * @since 1.0.0
	 */
	do_action( 'cartexa_drawer_before_footer' );
	?>

	<!-- ── Footer ──────────────────────────────────────────────── -->
	<div class="cartexa-drawer__footer">

		<?php if ( \Cartexa\Settings::fetch_bool( 'show_subtotal' ) ) : ?>
			<div class="cartexa-drawer__subtotal">
				<span class="cartexa-drawer__subtotal-label">
					<?php esc_html_e( 'Subtotal', 'cartexa-smart-cart-for-woocommerce' ); ?>
				</span>
				<span
					class="cartexa-drawer__subtotal-value"
					aria-live="polite"
					aria-atomic="true"
				>
					<?php echo wp_kses_post( $cart_subtotal ); ?>
				</span>
			</div>

			<?php if ( wc_tax_enabled() && \Cartexa\Settings::fetch_bool( 'show_tax_note', true ) ) : ?>
				<p class="cartexa-drawer__tax-note">
					<?php
					echo 'incl' === get_option( 'woocommerce_tax_display_cart' )
						? esc_html__( 'Including tax', 'cartexa-smart-cart-for-woocommerce' )
						: esc_html__( 'Excluding tax', 'cartexa-smart-cart-for-woocommerce' );
					?>
				</p>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		/**
		 * Hook: cartexa_drawer_before_actions
		 * Pro: Coupon field renders here.
		 * @since 1.0.0
		 */
		do_action( 'cartexa_drawer_before_actions' );
		?>

		<div class="cartexa-drawer__actions">

			<?php if ( \Cartexa\Settings::fetch_bool( 'show_checkout_btn' ) ) :
					$checkout_label = \Cartexa\Settings::fetch( 'checkout_btn_text', '' ) ?: esc_html__( 'Checkout', 'cartexa-smart-cart-for-woocommerce' );
				?>
				<a
					href="<?php echo esc_url( wc_get_checkout_url() ); ?>"
					class="cartexa-btn cartexa-btn--checkout"
				>
					<?php echo esc_html( $checkout_label ); ?>
					<svg width="16" height="16" viewBox="0 0 24 24"
						 fill="none" aria-hidden="true">
						<path d="M5 12h14M12 5l7 7-7 7"
							  stroke="currentColor" stroke-width="2"
							  stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</a>
			<?php endif; ?>

			<?php if ( \Cartexa\Settings::fetch_bool( 'show_view_cart_btn' ) ) :
					$view_cart_label = \Cartexa\Settings::fetch( 'view_cart_btn_text', '' ) ?: esc_html__( 'View Cart', 'cartexa-smart-cart-for-woocommerce' );
				?>
				<a
					href="<?php echo esc_url( wc_get_cart_url() ); ?>"
					class="cartexa-btn cartexa-btn--view-cart"
				>
					<?php echo esc_html( $view_cart_label ); ?>
				</a>
			<?php endif; ?>

		</div><!-- /.cartexa-drawer__actions -->

		<?php
		/**
		 * Hook: cartexa_drawer_after_actions
		 * @since 1.0.0
		 */
		do_action( 'cartexa_drawer_after_actions' );
		?>

		<?php if ( \Cartexa\Settings::fetch_bool( 'show_continue_btn' ) ) : ?>
			<div class="cartexa-drawer__continue">
				<button type="button" class="cartexa-continue-shopping">
					<svg width="14" height="14" viewBox="0 0 24 24"
						 fill="none" aria-hidden="true">
						<path d="M19 12H5M12 19l-7-7 7-7"
							  stroke="currentColor" stroke-width="2"
							  stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
					<?php esc_html_e( 'Continue Shopping', 'cartexa-smart-cart-for-woocommerce' ); ?>
				</button>
			</div>
		<?php endif; ?>

	</div><!-- /.cartexa-drawer__footer -->

	<!-- AJAX loading overlay -->
	<div class="cartexa-drawer__loading-overlay" aria-hidden="true">
		<div class="cartexa-spinner">
			<svg width="28" height="28" viewBox="0 0 24 24"
				 fill="none" aria-hidden="true">
				<circle cx="12" cy="12" r="10"
						stroke="currentColor" stroke-width="2.5"
						stroke-linecap="round"
						stroke-dasharray="31.4 31.4"
						transform="rotate(-90 12 12)"/>
			</svg>
		</div>
	</div>

</div><!-- /#cartexa-drawer -->
<?php // phpcs:enable
