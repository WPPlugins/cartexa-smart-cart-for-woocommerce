<?php
/**
 * Admin Settings Panel — Left Sidebar Navigation (Linear/Vercel Style).
 *
 * Layout:
 * ┌─────────────────────────────────────────────────────┐
 * │  HEADER (brand + version + upgrade btn)             │
 * ├───────────────┬─────────────────────────────────────┤
 * │  LEFT SIDEBAR │  MAIN CONTENT AREA                  │
 * │  - Logo/Brand │  - Active module settings           │
 * │  - Nav items  │  - Cards with field rows            │
 * │  - Pro badge  │  - Save button                      │
 * └───────────────┴─────────────────────────────────────┘
 *
 * Navigation sections:
 * ── CART ──────────────────────
 *   Side Cart
 *   Floating Cart
 *   Sticky Cart Bar
 *   Popup Cart
 * ── CONVERSION ────────────────
 *   Free Shipping Bar
 *   Coupon Box
 *   Cross-Sells
 *   Frequently Bought Together
 *   Trust Badges
 *   Stock Scarcity
 *   Sticky Checkout
 * ── SETTINGS ──────────────────
 *   Display
 *   Cart Icon
 *   Advanced
 *
 * @package Cartexa\Admin
 * @since   1.0.0
 */

namespace Cartexa\Admin;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;

/**
 * Class Panel
 *
 * @since 1.0.0
 */
class Panel {

	const MENU_SLUG = 'cartexa-smart-cart';

	/**
	 * All navigation items.
	 * Groups → items → [ label, icon, section_key ]
	 */
	private function get_nav(): array {
		return array(
			array(
				'group' => __( 'Cart', 'cartexa-smart-cart-for-woocommerce' ),
				'items' => array(
					'side-cart' => array( 'label' => __( 'Side Cart',     'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'cart' ),
					'floating'  => array( 'label' => __( 'Floating Cart', 'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'floating' ),
					'style'     => array( 'label' => __( 'Style & Layout', 'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'style' ),
				),
			),
			array(
				'group' => __( 'Conversion', 'cartexa-smart-cart-for-woocommerce' ),
				'items' => array(
					'modules'   => array( 'label' => __( 'Sales Modules', 'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'cross' ),
				),
			),
			array(
				'group' => __( 'Settings', 'cartexa-smart-cart-for-woocommerce' ),
				'items' => array(
					'triggers'      => array( 'label' => __( 'Cart Icons',       'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'icon' ),
					'notifications' => array( 'label' => __( 'Notifications',    'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'toast' ),
					'tools'         => array( 'label' => __( 'Advanced & Tools', 'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'advanced' ),
				),
			),
		);
	}

	/** @var string[] Setting keys rendered in the current section (posted as __keys). */
	private array $rendered_keys = array();

	/** @var Panel|null */
	private static ?Panel $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . CARTEXA_BASENAME, array( $this, 'add_plugin_action_links' ) );

		// Export / Import AJAX endpoints.
		add_action( 'wp_ajax_cartexa_export_settings', array( $this, 'ajax_export_settings' ) );
		add_action( 'wp_ajax_cartexa_import_settings', array( $this, 'ajax_import_settings' ) );
	}

	public function register_menu(): void {
		$icon = 'data:image/svg+xml;base64,' . base64_encode(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">' .
			'<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>' .
			'<line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>' .
			'<path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>' .
			'</svg>'
		);

		add_menu_page(
			esc_html__( 'Cartexa – Smart Cart', 'cartexa-smart-cart-for-woocommerce' ),
			esc_html__( 'Cartexa', 'cartexa-smart-cart-for-woocommerce' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' ),
			$icon,
			58
		);
	}

	public function register_settings(): void {
		register_setting(
			Settings::OPTION_GROUP,
			Settings::OPTION_KEY,
			array(
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::get_defaults(),
			)
		);
	}

	/**
	 * Old (pre-menu-redesign) section keys => [ new section, sub-tab / module ].
	 * Keeps bookmarked or documented links such as ?section=nav-menu working.
	 *
	 * @return array<string, array{0:string,1:string}>
	 */
	private function get_legacy_sections(): array {
		return array(
			'nav-menu'       => array( 'triggers', 'menu' ),
			'shipping-bar'   => array( 'modules', 'shipping-bar' ),
			'cross-sells'    => array( 'modules', 'cross-sells' ),
			'coupon-box'     => array( 'modules', 'coupon-box' ),
			'save-for-later' => array( 'modules', 'save-for-later' ),
			'trust'          => array( 'modules', 'trust' ),
			'scarcity'       => array( 'modules', 'scarcity' ),
			'display'        => array( 'side-cart', 'display' ),
			'icon-tab'       => array( 'style', 'icon' ),
			'toast-tab'      => array( 'notifications', '' ),
			'undo-tab'       => array( 'notifications', '' ),
			'advanced'       => array( 'tools', 'advanced' ),
			'export-import'  => array( 'tools', 'backup' ),
		);
	}

	/**
	 * Sub-tab (or module) that should be open on load, from ?tab= or a legacy link.
	 *
	 * @var string
	 */
	private string $initial_tab = '';

	private function get_active_section(): string {
		// Admin navigation — read-only parameters, no state change.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'side-cart';
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable

		$legacy = $this->get_legacy_sections();
		if ( isset( $legacy[ $section ] ) ) {
			list( $section, $legacy_tab ) = $legacy[ $section ];
			if ( '' === $tab ) {
				$tab = $legacy_tab;
			}
		}

		$all = array();
		foreach ( $this->get_nav() as $group ) {
			foreach ( $group['items'] as $key => $item ) {
				$all[] = $key;
			}
		}

		if ( ! in_array( $section, $all, true ) ) {
			$section = 'side-cart';
			$tab     = '';
		}

		$this->initial_tab = $tab;
		return $section;
	}

	// ─── Page Render ──────────────────────────────────────────────

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'cartexa-smart-cart-for-woocommerce' ) );
		}

		$active = $this->get_active_section();
		?>
		<div class="cartexa-admin-wrap">

			<!-- ── APP SHELL ──────────────────────────────────────── -->
			<div class="cartexa-app">

				<!-- Left Sidebar -->
				<aside class="cartexa-sidebar" role="navigation" aria-label="<?php esc_attr_e( 'Cartexa settings navigation', 'cartexa-smart-cart-for-woocommerce' ); ?>">

					<!-- Brand -->
					<div class="cartexa-sidebar__brand">
						<div class="cartexa-sidebar__logo">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
								<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								<line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
								<path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</div>
						<div class="cartexa-sidebar__brand-text">
							<span class="cartexa-sidebar__brand-name">Cartexa</span>
							<span class="cartexa-sidebar__brand-version">v<?php echo esc_html( CARTEXA_VERSION ); ?></span>
						</div>
					</div>

					<!-- Navigation -->
					<nav class="cartexa-sidebar__nav">
						<?php foreach ( $this->get_nav() as $group ) : ?>
							<div class="cartexa-sidebar__group">
								<span class="cartexa-sidebar__group-label">
									<?php echo esc_html( $group['group'] ); ?>
								</span>
								<?php foreach ( $group['items'] as $key => $item ) : ?>
									<a
										href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&section=' . $key ) ); ?>"
										class="cartexa-sidebar__item<?php echo $active === $key ? esc_attr( ' is-active' ) : ''; ?>"
										aria-current="<?php echo $active === $key ? 'page' : 'false'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static strings. ?>"
									>
										<span class="cartexa-sidebar__item-icon" aria-hidden="true">
											<?php echo $this->get_nav_icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</span>
										<span class="cartexa-sidebar__item-label"><?php echo esc_html( $item['label'] ); ?></span>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>
					</nav>

				</aside><!-- /.cartexa-sidebar -->

				<!-- Main Content -->
				<main class="cartexa-main" role="main">

					<!-- Page Title Bar -->
					<div class="cartexa-main__titlebar">
						<div class="cartexa-main__titlebar-left">
							<h1 class="cartexa-main__title">
								<?php echo esc_html( $this->get_section_title( $active ) ); ?>
							</h1>
							<p class="cartexa-main__subtitle">
								<?php echo esc_html( $this->get_section_subtitle( $active ) ); ?>
							</p>
						</div>

						<!-- Save (submits the settings form below via the form attribute) -->
						<div class="cartexa-savebar">
							<span class="cartexa-save-status" aria-live="polite"></span>
							<button type="submit" form="cartexa-settings-form" class="button button-primary cartexa-save-btn">
								<?php esc_html_e( 'Save Changes', 'cartexa-smart-cart-for-woocommerce' ); ?>
							</button>
						</div>
					</div>

					<!-- Notices -->
					<div class="cartexa-main__notices">
						<?php settings_errors( Settings::OPTION_KEY ); ?>
					</div>

					<!-- Settings Form -->
					<form
						method="post"
						action="options.php"
						class="cartexa-settings-form"
						id="cartexa-settings-form"
						data-section="<?php echo esc_attr( $active ); ?>"
					>
						<?php settings_fields( Settings::OPTION_GROUP ); ?>
						<input type="hidden" name="cartexa_active_section" value="<?php echo esc_attr( $active ); ?>">

						<?php $this->render_section( $active ); ?>
						<input type="hidden" name="<?php echo esc_attr( Settings::OPTION_KEY ); ?>[__keys]" value="<?php echo esc_attr( implode( ',', array_unique( $this->rendered_keys ) ) ); ?>">


					</form>

				</main><!-- /.cartexa-main -->

			</div><!-- /.cartexa-app -->
		</div><!-- /.cartexa-admin-wrap -->
		<?php
	}

	// ─── Section Router ───────────────────────────────────────────

	private function render_section( string $key ): void {
		// switch (not match) keeps the file valid on PHP 7.4.
		switch ( $key ) {
			case 'floating':
				$this->section_floating_cart();
				break;
			case 'style':
				$this->page_style();
				break;
			case 'modules':
				$this->section_modules();
				break;
			case 'triggers':
				$this->page_triggers();
				break;
			case 'notifications':
				$this->section_notifications();
				break;
			case 'tools':
				$this->page_tools();
				break;
			case 'side-cart':
			default:
				$this->page_side_cart();
				break;
		}
	}

	private function get_section_title( string $key ): string {
		$titles = array(
			'side-cart'     => __( 'Side Cart',        'cartexa-smart-cart-for-woocommerce' ),
			'floating'      => __( 'Floating Cart',    'cartexa-smart-cart-for-woocommerce' ),
			'style'         => __( 'Style & Layout',   'cartexa-smart-cart-for-woocommerce' ),
			'modules'       => __( 'Sales Modules',    'cartexa-smart-cart-for-woocommerce' ),
			'triggers'      => __( 'Cart Icons',       'cartexa-smart-cart-for-woocommerce' ),
			'notifications' => __( 'Notifications',    'cartexa-smart-cart-for-woocommerce' ),
			'tools'         => __( 'Advanced & Tools', 'cartexa-smart-cart-for-woocommerce' ),
		);
		return $titles[ $key ] ?? __( 'Settings', 'cartexa-smart-cart-for-woocommerce' );
	}

	private function get_section_subtitle( string $key ): string {
		$subs = array(
			'side-cart'     => __( 'Behaviour, display and button labels of the slide-in cart.', 'cartexa-smart-cart-for-woocommerce' ),
			'floating'      => __( 'A persistent floating button that opens the cart.', 'cartexa-smart-cart-for-woocommerce' ),
			'style'         => __( 'Drawer layout, colours and cart icon style.', 'cartexa-smart-cart-for-woocommerce' ),
			'modules'       => __( 'Switch features on or off here. Click a card to open its settings.', 'cartexa-smart-cart-for-woocommerce' ),
			'triggers'      => __( 'Add the cart icon to your menu, widgets and block-theme templates.', 'cartexa-smart-cart-for-woocommerce' ),
			'notifications' => __( 'Feedback shown after a cart action.', 'cartexa-smart-cart-for-woocommerce' ),
			'tools'         => __( 'Performance, debugging and backups.', 'cartexa-smart-cart-for-woocommerce' ),
		);
		return $subs[ $key ] ?? '';
	}

	// ─── Section: Side Cart ───────────────────────────────────────

	private function section_side_cart(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Side Cart', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_drawer',    __( 'Enable module',       'cartexa-smart-cart-for-woocommerce' ), __( 'Show slide-in drawer instead of redirecting to cart page.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_select( 'drawer_position',  __( 'Drawer position',     'cartexa-smart-cart-for-woocommerce' ), array( 'right' => __( 'Right', 'cartexa-smart-cart-for-woocommerce' ), 'left' => __( 'Left', 'cartexa-smart-cart-for-woocommerce' ) ) );
				$this->row_select( 'drawer_trigger',   __( 'Open drawer on',      'cartexa-smart-cart-for-woocommerce' ), array(
					'both'        => __( 'Add to Cart + Icon Click', 'cartexa-smart-cart-for-woocommerce' ),
					'add_to_cart' => __( 'Add to Cart only',         'cartexa-smart-cart-for-woocommerce' ),
					'icon_click'  => __( 'Icon Click only',          'cartexa-smart-cart-for-woocommerce' ),
				) );
				$this->row_select( 'animation_style',  __( 'Open animation',      'cartexa-smart-cart-for-woocommerce' ), array(
					'slide' => __( 'Slide', 'cartexa-smart-cart-for-woocommerce' ),
					'fade'  => __( 'Fade',  'cartexa-smart-cart-for-woocommerce' ),
					'none'  => __( 'None',  'cartexa-smart-cart-for-woocommerce' ),
				) );
				$this->row_range(  'drawer_width',     __( 'Drawer width',        'cartexa-smart-cart-for-woocommerce' ), 280, 680, 10, 'px' );
				$this->row_toggle( 'overlay_close',    __( 'Close on overlay click','cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>

		</div>
		<?php
	}

	// ─── Section: Floating Cart ───────────────────────────────────

	private function section_floating_cart(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Floating Cart Button', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_floating_cart',   __( 'Enable module',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_select( 'floating_cart_position', __( 'Bubble position',  'cartexa-smart-cart-for-woocommerce' ), array(
					'bottom-right' => __( 'Bottom Right', 'cartexa-smart-cart-for-woocommerce' ),
					'bottom-left'  => __( 'Bottom Left',  'cartexa-smart-cart-for-woocommerce' ),
				) );
				$this->row_select( 'floating_cart_icon',     __( 'Icon style',       'cartexa-smart-cart-for-woocommerce' ), array(
					'bag'     => __( 'Shopping Bag',    'cartexa-smart-cart-for-woocommerce' ),
					'basket'  => __( 'Shopping Basket', 'cartexa-smart-cart-for-woocommerce' ),
					'trolley' => __( 'Trolley',         'cartexa-smart-cart-for-woocommerce' ),
				) );
				$this->row_text( 'floating_cart_label',      __( 'Button label (optional)', 'cartexa-smart-cart-for-woocommerce' ), '', __( 'Leave blank to show icon only.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range( 'floating_cart_offset_x',  __( 'Horizontal offset', 'cartexa-smart-cart-for-woocommerce' ), 8, 120, 4, 'px' );
				$this->row_range( 'floating_cart_offset_y',  __( 'Vertical offset',   'cartexa-smart-cart-for-woocommerce' ), 8, 120, 4, 'px' );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Free Shipping Bar ───────────────────────────────

	private function section_shipping_bar(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Free Shipping Bar', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_shipping_bar',       __( 'Enable shipping bar',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_threshold',        __( 'Manual threshold (optional)', 'cartexa-smart-cart-for-woocommerce' ), '0', __( 'Leave at 0 to auto-detect from your WooCommerce free shipping method.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_bar_msg_progress', __( 'Message before threshold', 'cartexa-smart-cart-for-woocommerce' ), __( 'Spend {amount} more for free shipping!', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_bar_msg_reached',  __( 'Message after threshold',  'cartexa-smart-cart-for-woocommerce' ), __( '🎉 You\'ve unlocked free shipping!',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_color(  'shipping_bar_color',        __( 'Bar fill color',            'cartexa-smart-cart-for-woocommerce' ), '#10b981' );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Style & Layout (v1.0.2) ────────────────────────────────

	private function section_style(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Layout', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_select(
					'drawer_layout',
					__( 'Cart layout', 'cartexa-smart-cart-for-woocommerce' ),
					array(
						'side'  => __( 'Side drawer (slides in from the edge)', 'cartexa-smart-cart-for-woocommerce' ),
						'popup' => __( 'Centered popup', 'cartexa-smart-cart-for-woocommerce' ),
					),
					__( 'The popup layout opens the same cart in the middle of the screen.', 'cartexa-smart-cart-for-woocommerce' )
				);
				$this->row_toggle(
					'mobile_full_width',
					__( 'Full width on mobile', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'Use the whole screen width on phones.', 'cartexa-smart-cart-for-woocommerce' )
				);
				?>
			</div>

			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Appearance', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_color( 'accent_color', __( 'Accent colour', 'cartexa-smart-cart-for-woocommerce' ), '#7c3aed', true );
				$this->row_range( 'style_drawer_radius', __( 'Corner radius', 'cartexa-smart-cart-for-woocommerce' ), 0, 28, 2, 'px' );
				$this->row_select(
					'style_btn_shape',
					__( 'Button shape', 'cartexa-smart-cart-for-woocommerce' ),
					array(
						'pill'    => __( 'Pill', 'cartexa-smart-cart-for-woocommerce' ),
						'rounded' => __( 'Rounded', 'cartexa-smart-cart-for-woocommerce' ),
						'square'  => __( 'Square', 'cartexa-smart-cart-for-woocommerce' ),
					)
				);
				$this->row_select(
					'style_shadow',
					__( 'Shadow', 'cartexa-smart-cart-for-woocommerce' ),
					array(
						'soft'   => __( 'Soft', 'cartexa-smart-cart-for-woocommerce' ),
						'strong' => __( 'Strong', 'cartexa-smart-cart-for-woocommerce' ),
						'none'   => __( 'None', 'cartexa-smart-cart-for-woocommerce' ),
					)
				);
				$this->row_select(
					'style_font',
					__( 'Font', 'cartexa-smart-cart-for-woocommerce' ),
					array(
						'system' => __( 'System font', 'cartexa-smart-cart-for-woocommerce' ),
						'theme'  => __( 'Inherit from my theme', 'cartexa-smart-cart-for-woocommerce' ),
					)
				);
				?>
			</div>

			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Live preview', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartexa-preview" id="cartexa-style-preview" data-layout="side">
					<div class="cartexa-preview__stage">
						<div class="cartexa-preview__panel">
							<div class="cartexa-preview__head">
								<strong><?php esc_html_e( 'Your cart', 'cartexa-smart-cart-for-woocommerce' ); ?></strong>
								<span class="cartexa-preview__count">2</span>
							</div>
							<div class="cartexa-preview__item">
								<span class="cartexa-preview__thumb"></span>
								<span class="cartexa-preview__meta"><b><?php esc_html_e( 'Sample product', 'cartexa-smart-cart-for-woocommerce' ); ?></b><small>$29.00</small></span>
							</div>
							<span class="cartexa-preview__btn"><?php esc_html_e( 'Checkout', 'cartexa-smart-cart-for-woocommerce' ); ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	// ─── Section: Cross-sell Slider (v1.0.2) ─────────────────────────────

	private function section_cross_sells(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Cross-sell Slider', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle(
					'enable_cross_sells',
					__( 'Enable cross-sell slider', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'Shows the cross-sells you set on your products (Product data → Linked products), then upsells.', 'cartexa-smart-cart-for-woocommerce' )
				);
				$this->row_text( 'cross_sells_title', __( 'Section title', 'cartexa-smart-cart-for-woocommerce' ), __( 'You may also like', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range( 'cross_sells_limit', __( 'Products to show', 'cartexa-smart-cart-for-woocommerce' ), 1, 8, 1 );
				$this->row_toggle(
					'cross_sells_fallback',
					__( 'Fall back to related products', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'When your cart items have no cross-sells or upsells, suggest related products instead.', 'cartexa-smart-cart-for-woocommerce' )
				);
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Coupon Box (v1.0.1) ──────────────────────────────────

	private function section_coupon_box(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Coupon Box', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_coupon_box',      __( 'Enable coupon box',  'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'coupon_box_placeholder', __( 'Input placeholder',  'cartexa-smart-cart-for-woocommerce' ), __( 'Coupon code', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'coupon_box_btn_text',    __( 'Button label',       'cartexa-smart-cart-for-woocommerce' ), __( 'Apply',       'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Save for Later (v1.0.1) ───────────────────────────────

	private function section_save_for_later(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Save for Later', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_save_for_later',   __( 'Enable Save for Later',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'save_for_later_btn_text', __( '"Save" button label',       'cartexa-smart-cart-for-woocommerce' ), __( 'Save for Later', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'restore_btn_text',        __( '"Move to Cart" label',      'cartexa-smart-cart-for-woocommerce' ), __( 'Move to Cart',   'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Trust Badges ────────────────────────────────────

	private function section_trust_badges(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Trust Badges', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_trust_badges',  __( 'Enable module',      'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_select( 'trust_badges_position',__( 'Position',           'cartexa-smart-cart-for-woocommerce' ), array(
					'after_actions' => __( 'After action buttons', 'cartexa-smart-cart-for-woocommerce' ),
					'drawer_bottom' => __( 'Drawer bottom',        'cartexa-smart-cart-for-woocommerce' ),
				) );
				?>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Default Badges', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'trust_badge_secure',   __( '🔒 Secure Checkout', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'trust_badge_returns',  __( '🔄 Easy Returns',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'trust_badge_shipping', __( '🚚 Fast Shipping',   'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'trust_badge_support',  __( '💬 24/7 Support',    'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Custom Badges', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_text( 'trust_custom_text_1', __( 'Custom badge 1', 'cartexa-smart-cart-for-woocommerce' ), __( 'e.g. Money-back guarantee', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text( 'trust_custom_text_2', __( 'Custom badge 2', 'cartexa-smart-cart-for-woocommerce' ), __( 'e.g. Free gift wrapping',   'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Scarcity ────────────────────────────────────────

	private function section_scarcity(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Stock Scarcity Messages', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_scarcity',    __( 'Enable module',      'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range(  'scarcity_threshold', __( 'Show when stock ≤',  'cartexa-smart-cart-for-woocommerce' ), 1, 50, 1, '' );
				$this->row_text(   'scarcity_message',   __( 'Message template',   'cartexa-smart-cart-for-woocommerce' ), __( 'Only {qty} left in stock!', 'cartexa-smart-cart-for-woocommerce' ), __( 'Use {qty} as placeholder for actual stock number.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_color(  'scarcity_color',     __( 'Message color',      'cartexa-smart-cart-for-woocommerce' ), '#ef4444' );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Display ─────────────────────────────────────────

	private function section_display_footer(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Drawer Footer', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'show_subtotal',          __( 'Show cart subtotal',         'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_tax_note',          __( 'Show tax note',              'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_checkout_btn',      __( 'Show checkout button',       'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_view_cart_btn',     __( 'Show view cart button',      'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_continue_btn',      __( 'Show continue shopping',     'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_item_count_badge',  __( 'Show item count badge',      'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
		</div>
		<?php
	}

	private function section_display_labels(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Button Labels', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_text( 'checkout_btn_text',  __( 'Checkout button', 'cartexa-smart-cart-for-woocommerce' ), __( 'Checkout',  'cartexa-smart-cart-for-woocommerce' ), __( 'Leave blank for default.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text( 'view_cart_btn_text', __( 'View Cart button', 'cartexa-smart-cart-for-woocommerce' ), __( 'View Cart', 'cartexa-smart-cart-for-woocommerce' ), __( 'Leave blank for default.', 'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
		</div>
		<?php
	}

	private function section_display_empty(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Empty Cart State', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_text( 'empty_cart_message',  __( 'Empty cart message', 'cartexa-smart-cart-for-woocommerce' ), __( 'Your cart is empty.',  'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text( 'empty_cart_btn_text', __( 'CTA button text',    'cartexa-smart-cart-for-woocommerce' ), __( 'Start Shopping',       'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_url(  'empty_cart_btn_url',  __( 'CTA button URL',     'cartexa-smart-cart-for-woocommerce' ), wc_get_page_permalink( 'shop' ) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Cart Icon ───────────────────────────────────────

	private function section_icon(): void {
		$current_icon  = Settings::fetch( 'cart_icon_style', 'bag' );
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Icon Style', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartexa-card__body">

					<?php $this->row_toggle( 'enable_mini_cart', __( 'Enable cart icon', 'cartexa-smart-cart-for-woocommerce' ), __( 'Required for the [cartexa_cart_icon] shortcode, the widget and the Cartexa Cart Icon block.', 'cartexa-smart-cart-for-woocommerce' ) ); ?>

					<!-- Icon Picker -->
					<div class="cartexa-row">
						<div class="cartexa-row__label">
							<label><?php esc_html_e( 'Icon style', 'cartexa-smart-cart-for-woocommerce' ); ?></label>
						</div>
						<div class="cartexa-row__control">
							<div class="cartexa-icon-picker">
								<?php
								$icons = array(
									'bag'     => array( 'label' => __( 'Bag', 'cartexa-smart-cart-for-woocommerce' ), 'svg' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>' ),
									'basket'  => array( 'label' => __( 'Basket', 'cartexa-smart-cart-for-woocommerce' ), 'svg' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M5.757 7.757L9 4.515M18.243 7.757L15 4.515" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M2 9h20l-2 10H4L2 9z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="14" r="1" fill="currentColor"/><circle cx="15" cy="14" r="1" fill="currentColor"/></svg>' ),
									'trolley' => array( 'label' => __( 'Trolley', 'cartexa-smart-cart-for-woocommerce' ), 'svg' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M1 1h4l2.68 13.39a2 2 0 001.99 1.61h9.72a2 2 0 001.98-1.73L23 6H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="21" r="1.5" fill="currentColor"/><circle cx="20" cy="21" r="1.5" fill="currentColor"/></svg>' ),
								);
								foreach ( $icons as $val => $icon ) :
								?>
									<label class="cartexa-icon-option<?php echo $current_icon === $val ? // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static string comparison.
											' is-selected' : ''; ?>">
										<input type="radio" name="<?php echo esc_attr( Settings::OPTION_KEY . '[cart_icon_style]' ); ?>" value="<?php echo esc_attr( $val ); ?>" <?php checked( $current_icon, $val ); ?> class="cartexa-icon-option__input">
										<span class="cartexa-icon-option__icon"><?php echo $icon['svg']; // phpcs:ignore ?></span>
										<span class="cartexa-icon-option__label"><?php echo esc_html( $icon['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
					</div>

					<?php $this->row_range( 'cart_icon_size', __( 'Icon size', 'cartexa-smart-cart-for-woocommerce' ), 16, 40, 2, 'px' ); ?>

				</div>
			</div>
		</div>
		<?php
	}

	// ─── Section: Advanced ────────────────────────────────────────

	private function section_advanced(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Performance', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php $this->row_toggle( 'load_assets_globally', __( 'Load assets on all pages', 'cartexa-smart-cart-for-woocommerce' ), __( 'Enable if the cart icon appears on non-WooCommerce pages Cartexa doesn\'t detect automatically.', 'cartexa-smart-cart-for-woocommerce' ) ); ?>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Developer Tools', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php $this->row_toggle( 'enable_debug_mode', __( 'Debug mode', 'cartexa-smart-cart-for-woocommerce' ), __( 'Logs AJAX requests and responses to the browser console. Disable in production.', 'cartexa-smart-cart-for-woocommerce' ) ); ?>
			</div>
			<div class="cartexa-card cartexa-card--muted">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'System Information', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartexa-card__body">
					<table class="cartexa-sys-table">
						<?php
						$sys = array(
							__( 'Cartexa Version', 'cartexa-smart-cart-for-woocommerce' )      => CARTEXA_VERSION,
							__( 'WordPress Version', 'cartexa-smart-cart-for-woocommerce' )   => get_bloginfo( 'version' ),
							__( 'WooCommerce Version', 'cartexa-smart-cart-for-woocommerce' ) => defined( 'WC_VERSION' ) ? WC_VERSION : '—',
							__( 'PHP Version', 'cartexa-smart-cart-for-woocommerce' )         => PHP_VERSION,
							__( 'Active Theme', 'cartexa-smart-cart-for-woocommerce' )        => wp_get_theme()->get( 'Name' ),
							__( 'HPOS Active', 'cartexa-smart-cart-for-woocommerce' )         => class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? __( 'Yes', 'cartexa-smart-cart-for-woocommerce' ) : __( 'No', 'cartexa-smart-cart-for-woocommerce' ),
						);
						foreach ( $sys as $label => $value ) :
						?>
							<tr>
								<td class="cartexa-sys-table__label"><?php echo esc_html( $label ); ?></td>
								<td class="cartexa-sys-table__value"><?php echo esc_html( $value ); ?></td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	// ─── Pages with sub-tabs / module cards (menu redesign) ───────

	/**
	 * Render a set of sub-tabs. Every panel is rendered inside the same form,
	 * so all fields are saved together; the tabs only show/hide panels.
	 *
	 * @param string                                                          $label Accessible name of the tab list.
	 * @param array<string, array{label:string, render:callable, nosave?:bool}> $tabs  Tab slug => definition.
	 * @return void
	 */
	private function render_tabs( string $label, array $tabs ): void {
		$slugs   = array_keys( $tabs );
		$current = in_array( $this->initial_tab, $slugs, true ) ? $this->initial_tab : $slugs[0];
		?>
		<div class="cartexa-tabs-page">
			<div class="cartexa-subtabs" role="tablist" aria-label="<?php echo esc_attr( $label ); ?>">
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<?php $is_current = $slug === $current; ?>
					<button
						type="button"
						role="tab"
						class="cartexa-subtabs__tab<?php echo $is_current ? ' is-active' : ''; ?>"
						id="cartexa-tab-<?php echo esc_attr( $slug ); ?>"
						aria-controls="cartexa-panel-<?php echo esc_attr( $slug ); ?>"
						aria-selected="<?php echo $is_current ? 'true' : 'false'; ?>"
						tabindex="<?php echo $is_current ? '0' : '-1'; ?>"
						data-tab="<?php echo esc_attr( $slug ); ?>"
						<?php echo ! empty( $tab['nosave'] ) ? 'data-nosave="1"' : ''; ?>
					><?php echo esc_html( $tab['label'] ); ?></button>
				<?php endforeach; ?>
			</div>

			<?php foreach ( $tabs as $slug => $tab ) : ?>
				<div
					class="cartexa-subpanel"
					role="tabpanel"
					id="cartexa-panel-<?php echo esc_attr( $slug ); ?>"
					aria-labelledby="cartexa-tab-<?php echo esc_attr( $slug ); ?>"
					<?php echo $slug === $current ? '' : 'hidden'; ?>
				>
					<?php call_user_func( $tab['render'] ); ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private function page_side_cart(): void {
		$this->render_tabs(
			__( 'Side cart settings', 'cartexa-smart-cart-for-woocommerce' ),
			array(
				'general' => array( 'label' => __( 'General', 'cartexa-smart-cart-for-woocommerce' ),       'render' => array( $this, 'section_side_cart' ) ),
				'display' => array( 'label' => __( 'Display', 'cartexa-smart-cart-for-woocommerce' ),       'render' => array( $this, 'section_display_footer' ) ),
				'labels'  => array( 'label' => __( 'Button labels', 'cartexa-smart-cart-for-woocommerce' ), 'render' => array( $this, 'section_display_labels' ) ),
				'empty'   => array( 'label' => __( 'Empty cart', 'cartexa-smart-cart-for-woocommerce' ),    'render' => array( $this, 'section_display_empty' ) ),
			)
		);
	}

	private function page_style(): void {
		$this->render_tabs(
			__( 'Style settings', 'cartexa-smart-cart-for-woocommerce' ),
			array(
				'layout' => array( 'label' => __( 'Layout & colours', 'cartexa-smart-cart-for-woocommerce' ), 'render' => array( $this, 'section_style' ) ),
				'icon'   => array( 'label' => __( 'Cart icon', 'cartexa-smart-cart-for-woocommerce' ),        'render' => array( $this, 'section_icon' ) ),
			)
		);
	}

	private function page_triggers(): void {
		$this->render_tabs(
			__( 'Cart icon settings', 'cartexa-smart-cart-for-woocommerce' ),
			array(
				'menu'     => array( 'label' => __( 'Menu icon', 'cartexa-smart-cart-for-woocommerce' ),       'render' => array( $this, 'section_nav_menu' ) ),
				'shortcode' => array( 'label' => __( 'Shortcode, widget & block', 'cartexa-smart-cart-for-woocommerce' ),                  'render' => array( $this, 'section_shortcode_block' ) ),
			)
		);
	}

	private function page_tools(): void {
		$this->render_tabs(
			__( 'Advanced and tools', 'cartexa-smart-cart-for-woocommerce' ),
			array(
				'advanced' => array( 'label' => __( 'Advanced', 'cartexa-smart-cart-for-woocommerce' ),        'render' => array( $this, 'section_advanced' ) ),
				'backup'   => array( 'label' => __( 'Export / Import', 'cartexa-smart-cart-for-woocommerce' ), 'render' => array( $this, 'section_export_import' ), 'nosave' => true ),
			)
		);
	}

	/**
	 * Notifications page: toast + undo, stacked.
	 */
	private function section_notifications(): void {
		?>
		<div class="cartexa-stack">
			<?php
			$this->section_toast();
			$this->section_undo_remove();
			?>
		</div>
		<?php
	}

	/**
	 * Sales modules: a grid of cards (icon, description, on/off switch,
	 * "Configure"). Configure swaps the grid for that module's settings.
	 */
	private function section_modules(): void {
		$modules = array(
			'shipping-bar'   => array( 'key' => 'enable_shipping_bar',   'icon' => 'shipping', 'title' => __( 'Free Shipping Bar', 'cartexa-smart-cart-for-woocommerce' ),       'desc' => __( 'Show progress toward free shipping inside the drawer.', 'cartexa-smart-cart-for-woocommerce' ),                         'render' => array( $this, 'section_shipping_bar' ) ),
			'cross-sells'    => array( 'key' => 'enable_cross_sells',    'icon' => 'cross',    'title' => __( 'Cross-sell Slider', 'cartexa-smart-cart-for-woocommerce' ),       'desc' => __( 'Recommend products inside the cart and let shoppers add them in one click.', 'cartexa-smart-cart-for-woocommerce' ), 'render' => array( $this, 'section_cross_sells' ) ),
			'coupon-box'     => array( 'key' => 'enable_coupon_box',     'icon' => 'coupon',   'title' => __( 'Coupon Box', 'cartexa-smart-cart-for-woocommerce' ),              'desc' => __( 'Let customers apply coupon codes inside the drawer.', 'cartexa-smart-cart-for-woocommerce' ),                            'render' => array( $this, 'section_coupon_box' ) ),
			'save-for-later' => array( 'key' => 'enable_save_for_later', 'icon' => 'save',     'title' => __( 'Save for Later', 'cartexa-smart-cart-for-woocommerce' ),          'desc' => __( 'Allow shoppers to save items and restore them anytime.', 'cartexa-smart-cart-for-woocommerce' ),                         'render' => array( $this, 'section_save_for_later' ) ),
			'trust'          => array( 'key' => 'enable_trust_badges',   'icon' => 'trust',    'title' => __( 'Trust Badges', 'cartexa-smart-cart-for-woocommerce' ),            'desc' => __( 'Reassurance badges to reduce checkout hesitation.', 'cartexa-smart-cart-for-woocommerce' ),                              'render' => array( $this, 'section_trust_badges' ) ),
			'scarcity'       => array( 'key' => 'enable_scarcity',       'icon' => 'scarcity', 'title' => __( 'Stock Scarcity Messages', 'cartexa-smart-cart-for-woocommerce' ), 'desc' => __( 'Show low-stock warnings to create urgency.', 'cartexa-smart-cart-for-woocommerce' ),                                    'render' => array( $this, 'section_scarcity' ) ),
		);

		$open = array_key_exists( $this->initial_tab, $modules ) ? $this->initial_tab : '';
		?>
		<div class="cartexa-modules" data-open="<?php echo esc_attr( $open ); ?>">

			<!-- Overview: one card per module -->
			<div class="cartexa-modules__grid" <?php echo '' === $open ? '' : 'hidden'; ?>>
				<?php foreach ( $modules as $slug => $module ) : ?>
					<?php $is_on = Settings::fetch_bool( $module['key'] ); ?>
					<div class="cartexa-modcard cartexa-modcard--<?php echo esc_attr( $slug ); ?><?php echo $is_on ? ' is-on' : ''; ?>">
						<div class="cartexa-modcard__main">
							<span class="cartexa-modcard__icon" aria-hidden="true"><?php echo $this->get_nav_icon( $module['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
							<div class="cartexa-modcard__text">
								<h3 class="cartexa-modcard__title"><?php echo esc_html( $module['title'] ); ?></h3>
								<p class="cartexa-modcard__desc"><?php echo esc_html( $module['desc'] ); ?></p>
							</div>
							<?php $this->module_switch( $module['key'], $module['title'], $is_on ); ?>
						</div>
						<div class="cartexa-modcard__foot">
							<button type="button" class="cartexa-modcard__configure" data-open="<?php echo esc_attr( $slug ); ?>" aria-controls="cartexa-moddetail-<?php echo esc_attr( $slug ); ?>">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
								<?php
								/* translators: %s: module name. */
								echo esc_html( sprintf( __( 'Configure %s', 'cartexa-smart-cart-for-woocommerce' ), $module['title'] ) );
								?>
							</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Detail: one panel per module (all stay in the form so every field is saved) -->
			<?php foreach ( $modules as $slug => $module ) : ?>
				<?php $is_on = Settings::fetch_bool( $module['key'] ); ?>
				<div class="cartexa-moddetail cartexa-modcard--<?php echo esc_attr( $slug ); ?>" id="cartexa-moddetail-<?php echo esc_attr( $slug ); ?>" data-slug="<?php echo esc_attr( $slug ); ?>" <?php echo $slug === $open ? '' : 'hidden'; ?>>
					<div class="cartexa-moddetail__bar">
						<button type="button" class="cartexa-moddetail__back">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<?php esc_html_e( 'All modules', 'cartexa-smart-cart-for-woocommerce' ); ?>
						</button>
						<span class="cartexa-moddetail__title">
							<span class="cartexa-modcard__icon cartexa-modcard__icon--sm" aria-hidden="true"><?php echo $this->get_nav_icon( $module['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
							<?php echo esc_html( $module['title'] ); ?>
						</span>
						<?php $this->module_switch( $module['key'], $module['title'], $is_on ); ?>
					</div>
					<div class="cartexa-moddetail__body">
						<?php call_user_func( $module['render'] ); ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Header on/off switch for a module. It drives the module's real checkbox
	 * (kept in the form) so saving works exactly as before.
	 */
	private function module_switch( string $key, string $title, bool $is_on ): void {
		?>
		<label class="cartexa-toggle cartexa-modswitch">
			<input
				type="checkbox"
				class="cartexa-mod__proxy"
				data-target="cartexa_field_<?php echo esc_attr( $key ); ?>"
				aria-label="<?php /* translators: %s: module name. */ echo esc_attr( sprintf( __( 'Enable %s', 'cartexa-smart-cart-for-woocommerce' ), $title ) ); ?>"
				<?php checked( $is_on ); ?>
			>
			<span class="cartexa-toggle__track"><span class="cartexa-toggle__thumb"></span></span>
		</label>
		<?php
	}

	/**
	 * Shortcode / widget (and, from 1.0.3, block-theme) information.
	 */
	private function section_shortcode_block(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Shortcode & widget', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartexa-card__body">
					<div class="cartexa-row cartexa-row--highlight">
						<div class="cartexa-row__label">
							<label><?php esc_html_e( 'Shortcode', 'cartexa-smart-cart-for-woocommerce' ); ?></label>
						</div>
						<div class="cartexa-row__control">
							<div class="cartexa-shortcode-row">
								<code class="cartexa-copy-code" data-copy="[cartexa_cart_icon]">[cartexa_cart_icon]</code>
								<button type="button" class="cartexa-copy-btn" data-target="[cartexa_cart_icon]">
									<svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1" stroke="currentColor" stroke-width="2"/></svg>
									<?php esc_html_e( 'Copy', 'cartexa-smart-cart-for-woocommerce' ); ?>
								</button>
							</div>
							<p class="cartexa-row__desc"><?php esc_html_e( 'The cart icon must be enabled under Style & Layout → Cart icon.', 'cartexa-smart-cart-for-woocommerce' ); ?></p>
						</div>
					</div>
					<?php $this->row_info( __( 'Widget', 'cartexa-smart-cart-for-woocommerce' ), __( 'Appearance → Widgets → "Cartexa Cart Icon".', 'cartexa-smart-cart-for-woocommerce' ) ); ?>
				</div>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Block themes', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartexa-card__body">
					<?php
					$this->row_toggle( 'enable_mini_cart_block', __( 'Use Cartexa for the WooCommerce Mini-Cart block', 'cartexa-smart-cart-for-woocommerce' ), __( 'Block themes: clicking the Mini-Cart block in your header opens the Cartexa side cart instead of the WooCommerce drawer. Requires the side cart to be enabled.', 'cartexa-smart-cart-for-woocommerce' ) );
					$this->row_info( __( 'Cartexa Cart Icon block', 'cartexa-smart-cart-for-woocommerce' ), __( 'In the Site Editor, add the "Cartexa Cart Icon" block to your header or any template.', 'cartexa-smart-cart-for-woocommerce' ) );
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Read-only information row (no field).
	 */
	private function row_info( string $label, string $desc ): void {
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<span class="cartexa-row__name"><?php echo esc_html( $label ); ?></span>
				<p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p>
			</div>
		</div>
		<?php
	}


	// ─── Reusable Field Renderers ─────────────────────────────────

	private function row_toggle( string $key, string $label, string $desc = '' ): void {
		$this->rendered_keys[] = $key;
		$id    = 'cartexa_field_' . $key;
		$name  = Settings::OPTION_KEY . '[' . $key . ']';
		$value = Settings::fetch_bool( $key );
		?>
		<div class="cartexa-row cartexa-row--toggle">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?><p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<div class="cartexa-row__control">
				<label class="cartexa-toggle">
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="yes" <?php checked( $value ); ?>>
					<span class="cartexa-toggle__track"><span class="cartexa-toggle__thumb"></span></span>
				</label>
			</div>
		</div>
		<?php
	}

	private function row_select( string $key, string $label, array $opts, string $desc = '' ): void {
		$this->rendered_keys[] = $key;
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = Settings::fetch( $key );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?><p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<div class="cartexa-row__control">
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="cartexa-select">
					<?php foreach ( $opts as $val => $lbl ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $cur, $val ); ?>><?php echo esc_html( $lbl ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<?php
	}

	private function row_text( string $key, string $label, string $placeholder = '', string $desc = '' ): void {
		$this->rendered_keys[] = $key;
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = Settings::fetch( $key, '' );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?><p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<div class="cartexa-row__control">
				<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $cur ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" class="cartexa-text-input">
			</div>
		</div>
		<?php
	}

	private function row_url( string $key, string $label, string $placeholder = '', string $desc = '' ): void {
		$this->rendered_keys[] = $key;
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = Settings::fetch( $key, '' );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?><p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<div class="cartexa-row__control">
				<input type="url" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_url( $cur ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" class="cartexa-text-input">
			</div>
		</div>
		<?php
	}

	private function row_range( string $key, string $label, int $min, int $max, int $step, string $unit = '' ): void {
		$this->rendered_keys[] = $key;
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = (int) Settings::fetch( $key, (string) $min );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			</div>
			<div class="cartexa-row__control">
				<div class="cartexa-range-wrap">
					<input type="range" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $cur ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" class="cartexa-range">
					<span class="cartexa-range-value"><span class="cartexa-range-value__num"><?php echo esc_html( $cur ); ?></span><?php if ( $unit ) echo '<span class="cartexa-range-value__unit">' . esc_html( $unit ) . '</span>'; ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	private function row_color( string $key, string $label, string $default = '#7c3aed', bool $presets = false ): void {
		$this->rendered_keys[] = $key;
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = Settings::fetch( $key, $default );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			</div>
			<div class="cartexa-row__control">
				<div class="cartexa-color-wrap">
					<input type="color" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $cur ); ?>" class="cartexa-color-input">
					<input type="text" class="cartexa-color-hex" value="<?php echo esc_attr( $cur ); ?>" maxlength="7" aria-label="<?php esc_attr_e( 'Hex color code', 'cartexa-smart-cart-for-woocommerce' ); ?>">
					<button type="button" class="cartexa-color-reset" data-default="<?php echo esc_attr( $default ); ?>" aria-label="<?php esc_attr_e( 'Reset', 'cartexa-smart-cart-for-woocommerce' ); ?>">↺</button>
				</div>
				<?php if ( $presets ) : ?>
					<div class="cartexa-color-presets">
						<?php
						$swatches = array( '#7c3aed' => 'Violet', '#2563eb' => 'Blue', '#16a34a' => 'Green', '#dc2626' => 'Red', '#d97706' => 'Amber', '#0f172a' => 'Slate', '#db2777' => 'Pink', '#0891b2' => 'Cyan' );
						foreach ( $swatches as $hex => $swatch_name ) :
							?>
							<button type="button" class="cartexa-color-preset<?php echo strtolower( $cur ) === strtolower( $hex ) ? ' is-active' : ''; ?>" data-color="<?php echo esc_attr( $hex ); ?>" style="background:<?php echo esc_attr( $hex ); ?>;" aria-label="<?php echo esc_attr( $swatch_name ); ?>" title="<?php echo esc_attr( $swatch_name ); ?>"></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	// ─── Nav SVG Icons ────────────────────────────────────────────

	// ─── Section: Nav Menu ──────────────────────────────────────

	private function section_nav_menu(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head"><h2><?php esc_html_e( 'Nav Menu Cart Icon', 'cartexa-smart-cart-for-woocommerce' ); ?></h2></div>
				<?php
				$this->row_toggle( 'enable_nav_menu_icon', __( 'Enable module', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'Automatically add the cart icon to your navigation menu — no shortcode needed.', 'cartexa-smart-cart-for-woocommerce' ) );

				// Build dynamic location options.
				$locations = array( 'all' => __( 'All menus', 'cartexa-smart-cart-for-woocommerce' ) );
				foreach ( get_registered_nav_menus() as $slug => $label ) {
					$locations[ $slug ] = $label;
				}

				$this->row_select( 'nav_menu_location', __( 'Menu location', 'cartexa-smart-cart-for-woocommerce' ), $locations,
					__( 'Which registered menu location to inject the cart icon into.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_select( 'nav_menu_position', __( 'Icon position', 'cartexa-smart-cart-for-woocommerce' ), array(
					'last'  => __( 'Last item (recommended)', 'cartexa-smart-cart-for-woocommerce' ),
					'first' => __( 'First item', 'cartexa-smart-cart-for-woocommerce' ),
				) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Toast ───────────────────────────────────────────

	private function section_toast(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head"><h2><?php esc_html_e( 'Toast Notification', 'cartexa-smart-cart-for-woocommerce' ); ?></h2></div>
				<?php
				$this->row_toggle( 'enable_toast', __( 'Enable toasts', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'Show a non-blocking notification when a product is added to the cart.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'toast_show_thumb', __( 'Show product thumbnail', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range(  'toast_duration', __( 'Auto-dismiss after', 'cartexa-smart-cart-for-woocommerce' ), 1, 10, 1, 's' );
				$this->row_select( 'toast_position', __( 'Position', 'cartexa-smart-cart-for-woocommerce' ), array(
					'top-right'    => __( 'Top Right (recommended)', 'cartexa-smart-cart-for-woocommerce' ),
					'top-left'     => __( 'Top Left',    'cartexa-smart-cart-for-woocommerce' ),
					'bottom-right' => __( 'Bottom Right','cartexa-smart-cart-for-woocommerce' ),
					'bottom-left'  => __( 'Bottom Left', 'cartexa-smart-cart-for-woocommerce' ),
				) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Undo Remove ─────────────────────────────────────

	private function section_undo_remove(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head"><h2><?php esc_html_e( 'Undo Remove Item', 'cartexa-smart-cart-for-woocommerce' ); ?></h2></div>
				<?php
				$this->row_toggle( 'enable_undo_remove', __( 'Enable undo remove', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'When a customer removes an item, show an "Undo" toast so they can restore it.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range( 'undo_remove_duration', __( 'Undo window', 'cartexa-smart-cart-for-woocommerce' ), 3, 10, 1, 's' );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Export / Import ─────────────────────────────────

	private function section_export_import(): void {
		$nonce = wp_create_nonce( 'cartexa_export_import' );
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Export Settings', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartly-row">
					<div class="cartly-row__label">
						<span><?php esc_html_e( 'Download settings', 'cartexa-smart-cart-for-woocommerce' ); ?></span>
						<small><?php esc_html_e( 'Export all Cartexa settings as a JSON file. Use this to back up your configuration or copy it to another site.', 'cartexa-smart-cart-for-woocommerce' ); ?></small>
					</div>
					<div class="cartly-row__control">
						<button
							type="button"
							class="button button-secondary cartexa-export-btn"
							data-nonce="<?php echo esc_attr( $nonce ); ?>"
						>
							<?php esc_html_e( 'Export Settings', 'cartexa-smart-cart-for-woocommerce' ); ?>
						</button>
					</div>
				</div>
			</div>

			<div class="cartexa-card" style="margin-top:16px">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Import Settings', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartly-row">
					<div class="cartly-row__label">
						<span><?php esc_html_e( 'Upload settings file', 'cartexa-smart-cart-for-woocommerce' ); ?></span>
						<small><?php esc_html_e( 'Import a previously exported Cartexa settings JSON file. This will overwrite your current settings.', 'cartexa-smart-cart-for-woocommerce' ); ?></small>
					</div>
					<div class="cartly-row__control">
						<div class="cartexa-import-wrap">
							<input
								type="file"
								id="cartexa-import-file"
								class="cartexa-import-file"
								accept=".json"
								style="display:none"
							/>
							<button
								type="button"
								class="button button-secondary cartexa-import-select-btn"
							>
								<?php esc_html_e( 'Choose File', 'cartexa-smart-cart-for-woocommerce' ); ?>
							</button>
							<span class="cartexa-import-filename" style="margin-left:10px;font-size:13px;color:#64748b">
								<?php esc_html_e( 'No file chosen', 'cartexa-smart-cart-for-woocommerce' ); ?>
							</span>
							<button
								type="button"
								class="button button-primary cartexa-import-btn"
								data-nonce="<?php echo esc_attr( $nonce ); ?>"
								style="margin-left:12px;display:none"
							>
								<?php esc_html_e( 'Import Settings', 'cartexa-smart-cart-for-woocommerce' ); ?>
							</button>
						</div>
						<div class="cartexa-import-result" style="margin-top:10px;font-size:13px;display:none"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
		// Export/Import JS logic is loaded via cartexa-admin.js
		// (enqueued in Assets::enqueue_admin) using cartexaToolsConfig
		// injected by wp_add_inline_script() — no inline <script> needed.
	}

	// ─── AJAX: Export Settings ────────────────────────────────────

	public function ajax_export_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'cartexa-smart-cart-for-woocommerce' ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'cartexa_export_import' ) ) {
			wp_send_json_error( __( 'Invalid nonce.', 'cartexa-smart-cart-for-woocommerce' ), 403 );
		}

		$settings = Settings::instance()->get_all();

		wp_send_json_success( $settings );
	}

	// ─── AJAX: Import Settings ────────────────────────────────────

	public function ajax_import_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'cartexa-smart-cart-for-woocommerce' ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'cartexa_export_import' ) ) {
			wp_send_json_error( __( 'Invalid nonce.', 'cartexa-smart-cart-for-woocommerce' ), 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_textarea_field preserves valid JSON.
		$raw = isset( $_POST['settings'] )
			? sanitize_textarea_field( wp_unslash( $_POST['settings'] ) )
			: '';
		// phpcs:enable

		if ( empty( $raw ) ) {
			wp_send_json_error( __( 'No settings data received.', 'cartexa-smart-cart-for-woocommerce' ) );
		}

		$imported = json_decode( $raw, true );
		if ( ! is_array( $imported ) ) {
			wp_send_json_error( __( 'Invalid settings format. Expected a JSON object.', 'cartexa-smart-cart-for-woocommerce' ) );
		}

		// Sanitize through the same pipeline as the settings form.
		$sanitized = Settings::sanitize( $imported );

		update_option( Settings::OPTION_KEY, $sanitized, 'no' );

		wp_send_json_success( __( 'Settings imported.', 'cartexa-smart-cart-for-woocommerce' ) );
	}

	private function get_nav_icon( string $name ): string {
		$icons = array(
			'cart'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'floating' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/><line x1="12" y1="8" x2="12" y2="16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="8" y1="12" x2="16" y2="12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'bar'      => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="2" y="14" width="20" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/><path d="M6 14V8a6 6 0 0112 0v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'style'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="13.5" cy="6.5" r="1.5" fill="currentColor"/><circle cx="17.5" cy="10.5" r="1.5" fill="currentColor"/><circle cx="8.5" cy="7.5" r="1.5" fill="currentColor"/><circle cx="6.5" cy="12.5" r="1.5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.9 0 1.5-.7 1.5-1.5 0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1 0-.8.7-1.5 1.5-1.5H16c3.3 0 6-2.7 6-6 0-4.9-4.5-9-10-9z" stroke="currentColor" stroke-width="1.8"/></svg>',
			'cross'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="3" y="6" width="7" height="12" rx="1.5" stroke="currentColor" stroke-width="1.8"/><rect x="14" y="6" width="7" height="12" rx="1.5" stroke="currentColor" stroke-width="1.8"/></svg>',
			'coupon'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="7" y1="7" x2="7.01" y2="7" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
			'save'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'shipping' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="1" y="3" width="15" height="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="5.5" cy="18.5" r="2.5" stroke="currentColor" stroke-width="1.8"/><circle cx="18.5" cy="18.5" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>',
			'trust'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			'scarcity' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/><line x1="12" y1="8" x2="12" y2="12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="12" y1="16" x2="12.01" y2="16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
			'display'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M3 9h18M9 21V9" stroke="currentColor" stroke-width="1.8"/></svg>',
			'icon'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>',
			'nav'      => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><line x1="3" y1="12" x2="21" y2="12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="3" y1="18" x2="21" y2="18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'toast'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			'undo'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><polyline points="1 4 1 10 7 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			'export'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><polyline points="7 10 12 15 17 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="12" y1="15" x2="12" y2="3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'advanced' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z" stroke="currentColor" stroke-width="1.8"/></svg>',
		);
		return $icons[ $name ] ?? '';
	}

	// ─── Plugin Action Links ──────────────────────────────────────

	public function add_plugin_action_links( array $links ): array {
		$new = array(
			'settings' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ),
				esc_html__( 'Settings', 'cartexa-smart-cart-for-woocommerce' )
			),
		);
		return array_merge( $new, $links );
	}
}
