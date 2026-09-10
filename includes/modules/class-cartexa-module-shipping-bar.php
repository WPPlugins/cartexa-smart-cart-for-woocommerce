<?php
/**
 * Module: Free Shipping Progress Bar.
 *
 * Shows a progress bar inside the cart drawer indicating how
 * close the customer is to qualifying for free shipping.
 *
 * Architecture:
 * - Hooks into cartexa_drawer_after_header action.
 * - PHP renders initial state; JS updates on every cart change
 *   via the cartexa:cart:refreshed DOM event.
 * - Threshold read from settings (admin-configurable).
 * - Respects WooCommerce currency formatting.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa\Modules;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;

/**
 * Class Shipping_Bar
 *
 * @since 1.0.0
 */
class Shipping_Bar {

	/** @var Shipping_Bar|null */
	private static ?Shipping_Bar $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		if ( ! Settings::fetch_bool( 'enable_shipping_bar' ) ) {
			return;
		}

		// Render inside the drawer after the header.
		add_action( 'cartexa_drawer_after_header', array( $this, 'render' ) );

		// Also render inside popup cart.
		add_action( 'cartexa_popup_after_header',  array( $this, 'render' ) );
	}

	/**
	 * Build the progress bar HTML.
	 *
	 * @return void
	 */
	public function render(): void {
		$threshold = (float) Settings::fetch( 'shipping_threshold', '50' );
		if ( $threshold <= 0 ) {
			return;
		}

		$cart     = WC()->cart;
		$subtotal = $cart ? (float) $cart->get_subtotal() : 0.0;
		$progress = $threshold > 0 ? min( 100, round( ( $subtotal / $threshold ) * 100 ) ) : 100;
		$reached  = $subtotal >= $threshold;

		// Resolve messages.
		$amount_needed = $threshold - $subtotal;
		$formatted     = wc_price( $amount_needed );

		$msg_progress = Settings::fetch( 'shipping_bar_msg_progress', '' );
		$msg_reached  = Settings::fetch( 'shipping_bar_msg_reached', '' );

		if ( ! $msg_progress ) {
			/* translators: %s: formatted currency amount */
			$msg_progress = sprintf( __( 'Add %s more to get <strong>free shipping!</strong>', 'cartexa-smart-cart-for-woocommerce' ), $formatted );
		} else {
			$msg_progress = str_replace( '{amount}', $formatted, $msg_progress );
		}

		if ( ! $msg_reached ) {
			$msg_reached = __( '🎉 You\'ve unlocked <strong>free shipping!</strong>', 'cartexa-smart-cart-for-woocommerce' );
		}

		$bar_color = sanitize_hex_color( Settings::fetch( 'shipping_bar_color', '#10b981' ) ) ?: '#10b981';
		$accent    = sanitize_hex_color( Settings::fetch( 'accent_color', '#7c3aed' ) ) ?: '#7c3aed';
		?>
		<div
			class="cartexa-shipping-bar<?php echo $reached ? esc_attr( ' cartexa-shipping-bar--reached' ) : ''; ?>"
			id="cartexa-shipping-bar"
			data-threshold="<?php echo esc_attr( $threshold ); ?>"
			data-subtotal="<?php echo esc_attr( $subtotal ); ?>"
			aria-label="<?php esc_attr_e( 'Free shipping progress', 'cartexa-smart-cart-for-woocommerce' ); ?>"
			role="status"
			aria-live="polite"
			aria-atomic="true"
		>
			<!-- Message -->
			<p class="cartexa-shipping-bar__msg">
				<?php echo $reached ? wp_kses_post( $msg_reached ) : wp_kses_post( $msg_progress ); ?>
			</p>

			<!-- Track -->
			<div class="cartexa-shipping-bar__track" role="progressbar"
				aria-valuenow="<?php echo esc_attr( $progress ); ?>"
				aria-valuemin="0"
				aria-valuemax="100"
			>
				<div
					class="cartexa-shipping-bar__fill"
					style="width:<?php echo esc_attr( $progress ); ?>%;background:<?php echo esc_attr( $bar_color ); ?>;"
				></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Build updated shipping bar data for AJAX response.
	 * Called by Ajax class to append to cart payload.
	 *
	 * @param  float $subtotal Current cart subtotal.
	 * @return array<string, mixed>
	 */
	public static function get_bar_data( float $subtotal ): array {
		$threshold = (float) Settings::fetch( 'shipping_threshold', '50' );
		$progress  = $threshold > 0 ? min( 100, round( ( $subtotal / $threshold ) * 100 ) ) : 100;
		$reached   = $subtotal >= $threshold;
		$remaining = max( 0.0, $threshold - $subtotal );

		return array(
			'enabled'       => Settings::fetch_bool( 'enable_shipping_bar' ),
			'threshold'     => $threshold,
			'subtotal'      => $subtotal,
			'progress'      => $progress,
			'reached'       => $reached,
			'remaining'     => $remaining,
			'remaining_fmt' => wp_kses_post( wc_price( $remaining ) ),
			'msg_progress'  => wp_kses_post( Settings::fetch( 'shipping_bar_msg_progress', '' ) ),
			'msg_reached'   => wp_kses_post( Settings::fetch( 'shipping_bar_msg_reached', '' ) ),
			'bar_color'     => sanitize_hex_color( Settings::fetch( 'shipping_bar_color', '#10b981' ) ) ?: '#10b981',
		);
	}
}
