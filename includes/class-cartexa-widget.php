<?php
/**
 * Cartexa Cart Icon Widget.
 *
 * Registers a classic WordPress widget that outputs the
 * Cartexa cart icon with live badge — identical to the shortcode
 * output but wrapped for widget areas.
 *
 * Registers on widgets_init so it appears in:
 * - Appearance → Widgets
 * - Elementor widget areas (via WP Widget block)
 * - Any sidebar that accepts classic widgets
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Widget
 *
 * Extends WP_Widget to integrate with classic widget system.
 *
 * @since 1.0.0
 */
class Widget extends \WP_Widget {

	/**
	 * Widget ID base — must be unique across all plugins.
	 *
	 * @var string
	 */
	const ID_BASE = 'cartexa_cart_icon';

	/**
	 * Constructor — registers widget metadata.
	 */
	public function __construct() {
		parent::__construct(
			self::ID_BASE,
			esc_html__( 'Cartexa Cart Icon', 'cartexa-smart-cart-for-woocommerce' ),
			array(
				'description'                 => esc_html__( 'Display the Cartexa cart icon with a live item count badge. Opens the slide-in cart drawer on click.', 'cartexa-smart-cart-for-woocommerce' ),
				'classname'                   => 'cartexa-cart-icon-widget',
				'customize_selective_refresh' => true,
				'show_instance_in_rest'       => true,
			)
		);
	}

	/**
	 * Register this widget with WordPress.
	 * Call from widgets_init action.
	 *
	 * @return void
	 */
	public static function register(): void {
		register_widget( static::class );
	}

	// ─── Frontend Output ──────────────────────────────────────────

	/**
	 * Front-end display of the widget.
	 *
	 * @param array<string, string> $args     Widget display args (before/after widget, etc).
	 * @param array<string, mixed>  $instance Saved widget option values.
	 * @return void
	 */
	public function widget( $args, $instance ): void {
		// Don't output if drawer or the cart icon is disabled.
		if ( ! Settings::fetch_bool( 'enable_drawer' ) || ! Settings::fetch_bool( 'enable_mini_cart' ) ) {
			return;
		}

		$title = ! empty( $instance['title'] )
			? apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base )
			: '';

		$icon_style  = sanitize_key( $instance['icon_style'] ?? Settings::fetch( 'cart_icon_style', 'bag' ) );
		$show_label  = ! empty( $instance['show_label'] ) ? 'yes' : 'no';
		$label_text  = sanitize_text_field( $instance['label_text'] ?? esc_html__( 'Cart', 'cartexa-smart-cart-for-woocommerce' ) );

		echo wp_kses_post( $args['before_widget'] );

		if ( $title ) {
			echo wp_kses_post( $args['before_title'] . $title . $args['after_title'] );
		}

		// Render via Shortcodes class to keep output in one place.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output sanitized inside Shortcodes::cart_icon_html() via esc_html/esc_attr/esc_url.
		// @codingStandardsIgnoreLine
		$cartexa_widget_html = Shortcodes::cart_icon_html(
			array(
				'icon'       => sanitize_key( $icon_style ),
				'show_label' => (bool) $show_label,
				'label'      => sanitize_text_field( $label_text ),
			)
		);
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized inside Shortcodes::cart_icon_html() via esc_html/esc_attr/esc_url.
		echo $cartexa_widget_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		echo wp_kses_post( $args['after_widget'] );
	}

	// ─── Widget Form (Admin) ──────────────────────────────────────

	/**
	 * Back-end widget form in Appearance → Widgets.
	 *
	 * @param array<string, mixed> $instance Current settings.
	 * @return void
	 */
	public function form( $instance ): void {
		$title      = sanitize_text_field( $instance['title']      ?? '' );
		$icon_style = sanitize_key( $instance['icon_style']         ?? 'bag' );
		$show_label = ! empty( $instance['show_label'] );
		$label_text = sanitize_text_field( $instance['label_text']  ?? esc_html__( 'Cart', 'cartexa-smart-cart-for-woocommerce' ) );
		?>

		<!-- Title -->
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
				<?php esc_html_e( 'Title (optional):', 'cartexa-smart-cart-for-woocommerce' ); ?>
			</label>
			<input
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				type="text"
				value="<?php echo esc_attr( $title ); ?>"
			>
		</p>

		<!-- Icon Style -->
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'icon_style' ) ); ?>">
				<?php esc_html_e( 'Icon Style:', 'cartexa-smart-cart-for-woocommerce' ); ?>
			</label>
			<select
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'icon_style' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'icon_style' ) ); ?>"
			>
				<?php
				$icon_options = array(
					'bag'     => esc_html__( 'Shopping Bag',    'cartexa-smart-cart-for-woocommerce' ),
					'basket'  => esc_html__( 'Shopping Basket', 'cartexa-smart-cart-for-woocommerce' ),
					'trolley' => esc_html__( 'Shopping Trolley','cartexa-smart-cart-for-woocommerce' ),
				);
				foreach ( $icon_options as $val => $label ) :
					?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $icon_style, $val ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<!-- Show Label -->
		<p>
			<input
				type="checkbox"
				id="<?php echo esc_attr( $this->get_field_id( 'show_label' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'show_label' ) ); ?>"
				value="1"
				<?php checked( $show_label ); ?>
			>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_label' ) ); ?>">
				<?php esc_html_e( 'Show text label next to icon', 'cartexa-smart-cart-for-woocommerce' ); ?>
			</label>
		</p>

		<!-- Label Text -->
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'label_text' ) ); ?>">
				<?php esc_html_e( 'Label text:', 'cartexa-smart-cart-for-woocommerce' ); ?>
			</label>
			<input
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'label_text' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'label_text' ) ); ?>"
				type="text"
				value="<?php echo esc_attr( $label_text ); ?>"
			>
		</p>

		<?php
	}

	// ─── Update (Save) ────────────────────────────────────────────

	/**
	 * Sanitize and save widget options.
	 *
	 * @param array<string, mixed> $new_instance New widget values from form.
	 * @param array<string, mixed> $old_instance Previous widget values.
	 * @return array<string, mixed> Sanitized instance to save.
	 */
	public function update( $new_instance, $old_instance ): array {
		return array(
			'title'      => sanitize_text_field( $new_instance['title']      ?? '' ),
			'icon_style' => sanitize_key( $new_instance['icon_style']         ?? 'bag' ),
			'show_label' => ! empty( $new_instance['show_label'] ) ? 1 : 0,
			'label_text' => sanitize_text_field( $new_instance['label_text']  ?? esc_html__( 'Cart', 'cartexa-smart-cart-for-woocommerce' ) ),
		);
	}
}
