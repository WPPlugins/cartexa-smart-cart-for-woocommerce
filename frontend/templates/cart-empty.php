<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template scope.
/**
 * Empty Cart State Template.
 *
 * Displayed inside the drawer when the cart has no items.
 * Can be customized via Settings or theme override.
 *
 * Theme override: {active-theme}/cartexa-smart-cart/cart-empty.php
 *
 * @package Cartexa
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

$message  = \Cartexa\Settings::fetch( 'empty_cart_message', '' );
$btn_text = \Cartexa\Settings::fetch( 'empty_cart_btn_text', '' );
$btn_url  = \Cartexa\Settings::fetch( 'empty_cart_btn_url',  '' );

// Fallbacks.
if ( ! $message )  $message  = esc_html__( 'Your cart is empty.', 'cartexa-smart-cart-for-woocommerce' );
if ( ! $btn_text ) $btn_text = esc_html__( 'Start Shopping', 'cartexa-smart-cart-for-woocommerce' );
if ( ! $btn_url )  $btn_url  = wc_get_page_permalink( 'shop' );
?>
<div class="cartexa-empty">

	<?php
	/**
	 * Hook: cartexa_empty_cart_before_icon
	 * @since 1.0.0
	 */
	do_action( 'cartexa_empty_cart_before_icon' );
	?>

	<div class="cartexa-empty__icon" aria-hidden="true">
		<svg width="36" height="36" viewBox="0 0 24 24" fill="none">
			<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"
				  stroke="currentColor" stroke-width="1.6"
				  stroke-linecap="round" stroke-linejoin="round"/>
			<line x1="3" y1="6" x2="21" y2="6"
				  stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
			<path d="M16 10a4 4 0 01-8 0"
				  stroke="currentColor" stroke-width="1.6"
				  stroke-linecap="round" stroke-linejoin="round"/>
		</svg>
	</div>

	<p class="cartexa-empty__title">
		<?php echo esc_html( $message ); ?>
	</p>

	<?php
	/**
	 * Hook: cartexa_empty_cart_after_message
	 * Pro: renders featured/recommended products here.
	 * @since 1.0.0
	 */
	do_action( 'cartexa_empty_cart_after_message' );
	?>

	<?php if ( $btn_url ) : ?>
		<a href="<?php echo esc_url( $btn_url ); ?>"
		   class="cartexa-empty__cta">
			<?php echo esc_html( $btn_text ); ?>
		</a>
	<?php endif; ?>

	<?php
	/**
	 * Hook: cartexa_empty_cart_after_cta
	 * @since 1.0.0
	 */
	do_action( 'cartexa_empty_cart_after_cta' );
	?>

</div><!-- /.cartexa-empty -->
