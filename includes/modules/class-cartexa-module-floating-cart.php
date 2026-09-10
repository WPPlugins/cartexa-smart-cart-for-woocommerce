<?php
/**
 * Module: Floating Cart Button.
 *
 * Renders a persistent floating action button (FAB) in the
 * bottom corner of the page that opens the side drawer.
 * Useful when the theme doesn't have a cart icon in the header.
 *
 * Features:
 * - Position: bottom-right or bottom-left
 * - Icon: bag / basket / trolley
 * - Optional text label
 * - Configurable offset from page edge
 * - Live item count badge on the FAB
 * - Smooth slide-up entrance animation
 * - Hidden on cart and checkout pages (not needed there)
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa\Modules;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;
use Cartexa\Shortcodes;

/**
 * Class Floating_Cart
 *
 * @since 1.0.0
 */
class Floating_Cart {

	/** @var Floating_Cart|null */
	private static ?Floating_Cart $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		if ( ! Settings::fetch_bool( 'enable_floating_cart' ) ) {
			return;
		}

		add_action( 'wp_footer',          array( $this, 'render' ), 15 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_inline_styles' ) );
	}

	/**
	 * Render the floating cart button HTML.
	 *
	 * @return void
	 */
	public function render(): void {
		// Skip on cart / checkout pages (classic and Block).
		// On Block cart/checkout pages, the Block UI handles the cart.
		if ( is_cart() || is_checkout() ) {
			return;
		}
		// Also hide on Block-based cart/checkout pages.
		if ( \Cartexa\Frontend::is_block_cart_or_checkout() ) {
			return;
		}

		$position   = Settings::fetch( 'floating_cart_position', 'bottom-right' );
		$icon_style = Settings::fetch( 'floating_cart_icon', 'bag' );
		$label      = Settings::fetch( 'floating_cart_label', '' );
		$count      = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
		$badge_cls  = $count < 1 ? ' cartexa-badge--hidden' : '';

		?>
		<div
			class="cartexa-fab cartexa-fab--<?php echo esc_attr( $position ); ?>"
			id="cartexa-fab"
			role="complementary"
			aria-label="<?php esc_attr_e( 'Floating cart', 'cartexa-smart-cart-for-woocommerce' ); ?>"
		>
			<button
				type="button"
				class="cartexa-fab__btn cartexa-cart-icon-trigger"
				aria-label="<?php
					printf(
						/* translators: %d: cart item count */
						esc_attr( _n( 'Open cart, %d item', 'Open cart, %d items', $count, 'cartexa-smart-cart-for-woocommerce' ) ),
						absint( $count )
					);
				?>"
				aria-controls="cartexa-drawer"
				aria-expanded="false"
			>
				<?php
				// Reuse Shortcodes SVG method — single source of truth for icons.
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded trusted SVG markup.
				echo \Cartexa\Shortcodes::instance()->get_icon_svg( $icon_style );
				?>

				<span
					class="cartexa-badge<?php echo esc_attr( $badge_cls ); ?>"
					aria-hidden="true"
					data-count="<?php echo absint( $count ); ?>"
				><?php echo absint( $count ); ?></span>
			</button>

			<?php if ( $label ) : ?>
				<span class="cartexa-fab__label"><?php echo esc_html( $label ); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Enqueue inline CSS for FAB position offsets via wp_add_inline_style().
	 *
	 * Attaches to the already-registered 'cartexa-smart-cart' handle so WP
	 * outputs it correctly without a raw <style> tag.
	 *
	 * @return void
	 */
	public function enqueue_inline_styles(): void {
		if ( ! Settings::fetch_bool( 'enable_floating_cart' ) ) {
			return;
		}

		// Ensure the parent handle is registered before attaching inline CSS.
		if ( ! wp_style_is( 'cartexa-smart-cart', 'enqueued' ) ) {
			return;
		}

		$offset_x = (int) Settings::fetch( 'floating_cart_offset_x', '24' );
		$offset_y = (int) Settings::fetch( 'floating_cart_offset_y', '24' );
		$position = Settings::fetch( 'floating_cart_position', 'bottom-right' );

		// Determine which edge (right/left) the FAB is anchored to.
		$x_prop = str_contains( $position, 'right' ) ? 'right' : 'left';

		$css = sprintf(
			'.cartexa-fab{--%s:%dpx;--cartexa-fab-bottom:%dpx;}',
			esc_attr( 'cartexa-fab-' . $x_prop ),
			intval( $offset_x ),
			intval( $offset_y )
		);

		wp_add_inline_style( 'cartexa-smart-cart', $css );
	}
}
