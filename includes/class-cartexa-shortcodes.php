<?php
/**
 * Shortcodes Manager.
 *
 * Registers all Cartexa frontend shortcodes.
 *
 * Available shortcodes:
 * - [cartexa_cart_icon] — Cart icon trigger with live badge.
 *
 * Shortcode attributes are filterable so Pro add-ons
 * can extend them without modifying this file.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Shortcodes
 *
 * @since 1.0.0
 */
class Shortcodes {

	/** @var Shortcodes|null */
	private static ?Shortcodes $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->register();
		}
		return self::$instance;
	}

	private function __construct() {}

	// ─── Registration ─────────────────────────────────────────────

	/**
	 * Register all shortcodes.
	 *
	 * @return void
	 */
	private function register(): void {
		add_shortcode( 'cartexa_cart_icon', array( $this, 'render_cart_icon' ) );
	}

	// ─── [cartexa_cart_icon] ───────────────────────────────────────

	/**
	 * Render the cart icon with live badge.
	 *
	 * Usage:
	 *   [cartexa_cart_icon]
	 *   [cartexa_cart_icon show_label="yes" label="Cart" icon="bag"]
	 *
	 * Attributes:
	 * - icon        (string) bag | basket | trolley. Default: setting value.
	 * - show_label  (string) yes | no. Default: 'no'.
	 * - label       (string) Custom text label. Default: 'Cart'.
	 * - class       (string) Additional CSS classes.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_cart_icon( $atts ): string {
		// The "Enable cart icon" setting switches the shortcode off.
		if ( ! Settings::fetch_bool( 'enable_mini_cart' ) ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'icon'       => Settings::fetch( 'cart_icon_style', 'bag' ),
				'show_label' => 'no',
				'label'      => esc_html__( 'Cart', 'cartexa-smart-cart-for-woocommerce' ),
				'class'      => '',
			),
			$atts,
			'cartexa_cart_icon'
		);

		$icon_style  = sanitize_key( $atts['icon'] );
		$show_label  = 'yes' === $atts['show_label'];
		$label       = sanitize_text_field( $atts['label'] );
		$extra_class = sanitize_html_class( $atts['class'] );

		// Cart item count (cached in WC session, not a DB query).
		$count = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;

		$badge_hidden = $count < 1 ? ' cartexa-badge--hidden' : '';

		ob_start();
		?>
		<div class="cartexa-cart-icon-wrap<?php echo $extra_class ? ' ' . esc_attr( $extra_class ) : ''; ?>">
			<button
				type="button"
				class="cartexa-cart-icon-trigger"
				aria-label="<?php
					printf(
						/* translators: %d: cart item count */
						esc_attr( _n( '%d item in cart', '%d items in cart', $count, 'cartexa-smart-cart-for-woocommerce' ) ),
						absint( $count )
					);
				?>"
				aria-expanded="false"
				aria-controls="cartexa-drawer"
			>
				<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG, no user input.
			echo $this->get_icon_svg( $icon_style );
			?>

				<span
					class="cartexa-badge<?php echo esc_attr( $badge_hidden ); ?>"
					aria-hidden="true"
					data-count="<?php echo esc_attr( $count ); ?>"
				><?php echo esc_html( $count ); ?></span>

				<?php if ( $show_label ) : ?>
					<span class="cartexa-cart-icon-label"><?php echo esc_html( $label ); ?></span>
				<?php endif; ?>
			</button>
		</div>
		<?php
		return ob_get_clean();
	}

	// ─── SVG Icons ────────────────────────────────────────────────

	/**
	 * Return sanitized inline SVG for a given icon style.
	 *
	 * All SVGs are hardcoded — no user input reaches the SVG output.
	 * Output is already safe; callers must not double-escape.
	 *
	 * @param  string $style Icon style slug.
	 * @return string SVG HTML.
	 */
	public function get_icon_svg( string $style ): string {
		$icons = array(

			// Shopping bag.
			'bag' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
				<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
				<line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
				<path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
			</svg>',

			// Shopping basket.
			'basket' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
				<path d="M5.757 7.757L9 4.515M18.243 7.757L15 4.515" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
				<path d="M2 9h20l-2 10H4L2 9z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
				<circle cx="9" cy="14" r="1" fill="currentColor"/>
				<circle cx="15" cy="14" r="1" fill="currentColor"/>
			</svg>',

			// Shopping trolley/cart.
			'trolley' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
				<path d="M1 1h4l2.68 13.39a2 2 0 001.99 1.61h9.72a2 2 0 001.98-1.73L23 6H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
				<circle cx="9" cy="21" r="1.5" fill="currentColor"/>
				<circle cx="20" cy="21" r="1.5" fill="currentColor"/>
			</svg>',
		);

		$allowed = array_keys( $icons );
		$style   = in_array( $style, $allowed, true ) ? $style : 'bag';

		return $icons[ $style ];
	}

	// ─── Static helper (used by Widget) ───────────────────────────

	/**
	 * Static proxy so Widget can call Shortcodes::cart_icon_html().
	 *
	 * @param  array<string, string> $args
	 * @return string
	 */
	public static function cart_icon_html( array $args = array() ): string {
		return self::instance()->render_cart_icon( $args );
	}
}
