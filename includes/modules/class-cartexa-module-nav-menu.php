<?php
/**
 * Module: Nav Menu Cart Icon.
 *
 * Injects the Cartexa cart icon (with live badge) into WordPress
 * navigation menus automatically — no shortcode or widget needed.
 *
 * Works with:
 * - Classic WordPress nav menus (Appearance → Menus).
 * - Any theme using wp_nav_menu() with a location.
 *
 * Configuration:
 * - Enable/disable toggle.
 * - Choose which menu location to inject into (or "All menus").
 * - Position: first or last item in menu.
 *
 * Architecture:
 * - Uses wp_nav_menu_items filter (no template override needed).
 * - Outputs the same .cartexa-cart-icon-trigger class as the shortcode
 *   so the core JS engine handles open/close automatically.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa\Modules;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;
use Cartexa\Shortcodes;

/**
 * Class Nav_Menu
 *
 * @since 1.0.0
 */
class Nav_Menu {

	/** @var Nav_Menu|null */
	private static ?Nav_Menu $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		if ( ! Settings::fetch_bool( 'enable_nav_menu_icon' ) ) {
			return;
		}
		add_filter( 'wp_nav_menu_items', array( $this, 'inject_into_menu' ), 10, 2 );
	}

	/**
	 * Inject cart icon into nav menu HTML.
	 *
	 * @param  string    $items Existing menu items HTML.
	 * @param  \stdClass $args  wp_nav_menu() args object.
	 * @return string
	 */
	public function inject_into_menu( string $items, \stdClass $args ): string {
		if ( ! isset( $args->theme_location ) ) {
			return $items;
		}

		$target = Settings::fetch( 'nav_menu_location', 'primary' );

		// 'all' means inject everywhere.
		if ( 'all' !== $target && $args->theme_location !== $target ) {
			return $items;
		}

		$icon_html = $this->build_icon_html();
		$position  = Settings::fetch( 'nav_menu_position', 'last' );

		return 'first' === $position
			? $icon_html . $items
			: $items . $icon_html;
	}

	/**
	 * Build the <li> cart icon HTML.
	 *
	 * @return string
	 */
	private function build_icon_html(): string {
		$count     = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
		$badge_cls = $count < 1 ? ' cartexa-badge--hidden' : '';
		$icon_svg  = Shortcodes::instance()->get_icon_svg(
			Settings::fetch( 'cart_icon_style', 'bag' )
		);

		ob_start();
		?>
		<li class="menu-item cartexa-nav-menu-item">
			<a
				href="<?php echo esc_url( wc_get_cart_url() ); ?>"
				class="cartexa-nav-icon cartexa-cart-icon-trigger"
				aria-label="<?php
					printf(
						/* translators: %d: cart item count */
						esc_attr( _n( 'Cart — %d item', 'Cart — %d items', $count, 'cartexa-smart-cart-for-woocommerce' ) ),
						absint( $count )
					);
				?>"
				aria-expanded="false"
				aria-controls="cartexa-drawer"
			>
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — hardcoded SVG.
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded trusted SVG.
				echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG string, no user input.
				?>
				<span
					class="cartexa-badge<?php echo esc_attr( $badge_cls ); ?>"
					aria-hidden="true"
					data-count="<?php echo esc_attr( $count ); ?>"
				><?php echo absint( $count ); ?></span>
			</a>
		</li>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get all registered nav menu locations for the settings dropdown.
	 *
	 * @return array<string, string>
	 */
	public static function get_menu_locations(): array {
		$locations = get_registered_nav_menus();
		$options   = array( 'all' => __( 'All menus', 'cartexa-smart-cart-for-woocommerce' ) );
		foreach ( $locations as $slug => $label ) {
			$options[ $slug ] = $label;
		}
		return $options;
	}
}
