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
		$cart  = WC()->cart;
		$state = self::get_state( $cart ? (float) $cart->get_subtotal() : 0.0 );
		if ( $state['threshold'] <= 0 ) {
			return;
		}

		$threshold    = $state['threshold'];
		$subtotal     = $state['subtotal'];
		$progress     = $state['progress'];
		$reached      = $state['reached'];
		$msg_progress = $state['msg_progress_html'];
		$msg_reached  = $state['msg_reached_html'];
		$bar_color    = $state['bar_color'];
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
	 * Free-shipping threshold in store currency.
	 *
	 * A manual value in the settings wins. With 0 (the default) the lowest
	 * "minimum order amount" of an enabled WooCommerce Free Shipping method in
	 * the shopper's shipping zone is used. Returns 0.0 when none applies.
	 *
	 * @return float
	 */
	public static function resolve_threshold(): float {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}

		$manual = (float) Settings::fetch( 'shipping_threshold', '0' );
		if ( $manual > 0 ) {
			$cache = $manual;
			return $cache;
		}

		$cache = 0.0;
		if ( ! class_exists( '\WC_Shipping_Zones' ) || ! function_exists( 'WC' ) || ! WC()->customer ) {
			return $cache;
		}

		$customer = WC()->customer;
		$package  = array(
			'destination' => array(
				'country'   => $customer->get_shipping_country(),
				'state'     => $customer->get_shipping_state(),
				'postcode'  => $customer->get_shipping_postcode(),
				'city'      => $customer->get_shipping_city(),
				'address'   => $customer->get_shipping_address(),
				'address_2' => $customer->get_shipping_address_2(),
			),
		);

		$zone = \WC_Shipping_Zones::get_zone_matching_package( $package );
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' !== $method->id ) {
				continue;
			}
			// "min_amount" or "either" qualify on the amount alone; "both" also needs a coupon.
			if ( ! in_array( $method->get_option( 'requires' ), array( 'min_amount', 'either' ), true ) ) {
				continue;
			}
			$amount = (float) $method->get_option( 'min_amount', 0 );
			if ( $amount > 0 && ( 0.0 === $cache || $amount < $cache ) ) {
				$cache = $amount;
			}
		}

		return $cache;
	}

	/**
	 * Everything needed to draw the bar for a given subtotal.
	 *
	 * @param  float $subtotal Current cart subtotal.
	 * @return array<string, mixed>
	 */
	public static function get_state( float $subtotal ): array {
		$threshold = self::resolve_threshold();
		$progress  = $threshold > 0 ? (int) min( 100, round( ( $subtotal / $threshold ) * 100 ) ) : 100;
		$reached   = $threshold > 0 && $subtotal >= $threshold;
		$formatted = wc_price( max( 0.0, $threshold - $subtotal ) );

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

		return array(
			'threshold'         => $threshold,
			'subtotal'          => $subtotal,
			'progress'          => $progress,
			'reached'           => $reached,
			'msg_progress_html' => $msg_progress,
			'msg_reached_html'  => $msg_reached,
			'bar_color'         => sanitize_hex_color( Settings::fetch( 'shipping_bar_color', '#10b981' ) ) ?: '#10b981',
		);
	}

	/**
	 * Shipping bar data for the AJAX cart payload.
	 *
	 * @param  float $subtotal Current cart subtotal.
	 * @return array<string, mixed>
	 */
	public static function get_bar_data( float $subtotal ): array {
		$state = self::get_state( $subtotal );

		return array(
			'enabled'   => Settings::fetch_bool( 'enable_shipping_bar' ) && $state['threshold'] > 0,
			'progress'  => $state['progress'],
			'reached'   => $state['reached'],
			'message'   => wp_kses_post( $state['reached'] ? $state['msg_reached_html'] : $state['msg_progress_html'] ),
			'bar_color' => $state['bar_color'],
		);
	}
}
