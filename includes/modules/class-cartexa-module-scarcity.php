<?php
/**
 * Module: Stock Scarcity Messages.
 *
 * Displays "Only X left in stock!" warnings on cart items
 * when stock falls at or below a configurable threshold.
 *
 * Creates urgency without being misleading — uses real WC stock data.
 *
 * Architecture:
 * - Hooks into cartexa_cart_item_after_meta (cart-item.php template).
 * - Also injects stock data into the AJAX cart payload so JS can
 *   re-render scarcity messages after qty changes.
 * - Message supports {qty} placeholder → replaced with actual stock.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa\Modules;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;

/**
 * Class Scarcity
 *
 * @since 1.0.0
 */
class Scarcity {

	/** @var Scarcity|null */
	private static ?Scarcity $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		if ( ! Settings::fetch_bool( 'enable_scarcity' ) ) {
			return;
		}

		// Render after item meta in the cart item template.
		add_action( 'cartexa_cart_item_after_meta', array( $this, 'render_for_item' ), 10, 3 );

		// Inject stock data into AJAX cart payload.
		add_filter( 'cartexa_js_config', array( $this, 'inject_js_config' ) );
	}

	/**
	 * Render a scarcity message for a single cart item.
	 *
	 * @param string      $cart_item_key
	 * @param array       $cart_item
	 * @param \WC_Product $product
	 * @return void
	 */
	public function render_for_item( string $cart_item_key, array $cart_item, \WC_Product $product ): void {
		echo self::get_message_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in get_message_html().
	}

	/**
	 * Low-stock message markup for a product, or '' when not applicable.
	 * Shared by the server-rendered drawer and the AJAX cart payload so the
	 * message survives every client-side refresh.
	 *
	 * @param  \WC_Product $product Product (or variation).
	 * @return string Escaped HTML.
	 */
	public static function get_message_html( \WC_Product $product ): string {
		if ( ! Settings::fetch_bool( 'enable_scarcity' ) || ! $product->managing_stock() ) {
			return '';
		}

		$stock     = (int) $product->get_stock_quantity();
		$threshold = (int) Settings::fetch( 'scarcity_threshold', '5' );

		if ( $stock > $threshold || $stock <= 0 ) {
			return '';
		}

		$message = Settings::fetch( 'scarcity_message', '' );
		if ( ! $message ) {
			/* translators: %d: stock quantity */
			$message = sprintf( __( 'Only %d left in stock!', 'cartexa-smart-cart-for-woocommerce' ), $stock );
		} else {
			$message = str_replace( '{qty}', (string) $stock, $message );
		}

		$color = sanitize_hex_color( Settings::fetch( 'scarcity_color', '#ef4444' ) ) ?: '#ef4444';

		ob_start();
		?>
		<p class="cartexa-scarcity-msg" style="color:<?php echo esc_attr( $color ); ?>;" aria-live="polite">
			<svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
				<circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/>
				<line x1="12" y1="8" x2="12" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
				<line x1="12" y1="16" x2="12.01" y2="16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
			</svg>
			<?php echo esc_html( $message ); ?>
		</p>
		<?php
		return trim( (string) ob_get_clean() );
	}

	/**
	 * Inject scarcity config into JS so client-side rendering
	 * can show/update messages after AJAX cart changes.
	 *
	 * @param  array<string, mixed> $config
	 * @return array<string, mixed>
	 */
	public function inject_js_config( array $config ): array {
		$config['scarcity'] = array(
			'enabled'   => true,
			'threshold' => (int) Settings::fetch( 'scarcity_threshold', '5' ),
			'message'   => sanitize_text_field( Settings::fetch( 'scarcity_message', '' ) ),
			'color'     => sanitize_hex_color( Settings::fetch( 'scarcity_color', '#ef4444' ) ) ?: '#ef4444',
		);
		return $config;
	}
}
