<?php
/**
 * Frontend product delivery display, shortcode, and HPOS-safe order snapshot.
 *
 * @package SwiftDeliveryDate
 */

namespace SwiftDeliveryDate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Frontend_Display {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Core date calculator.
	 *
	 * @var Date_Calculator
	 */
	private Date_Calculator $calculator;

	/**
	 * Constructor.
	 */
	public function __construct( Settings $settings, Date_Calculator $calculator ) {
		$this->settings   = $settings;
		$this->calculator = $calculator;
	}

	/**
	 * Wire up WooCommerce frontend, shortcode, and order hooks.
	 */
	public function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_and_enqueue_assets' ) );
		add_shortcode( 'swift_delivery_date', array( $this, 'render_shortcode' ) );

		if ( ! $this->settings->get( 'enabled', true ) ) {
			return;
		}

		$hook_config = $this->get_display_hook_config();
		add_action( $hook_config['hook'], array( $this, 'render_product_card' ), $hook_config['priority'] );

		if ( $this->settings->get( 'save_order_snapshot', true ) ) {
			add_action( 'woocommerce_checkout_create_order', array( $this, 'save_order_delivery_snapshot' ), 10, 2 );
			add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'display_admin_order_snapshot' ), 10, 1 );
		}
	}

/**
	 * Register frontend assets and enqueue conditionally on product pages.
	 */
	public function register_and_enqueue_assets(): void {
		wp_register_style(
			'wedc-frontend',
			WEDC_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			WEDC_VERSION
		);

		wp_register_script(
			'wedc-frontend',
			WEDC_PLUGIN_URL . 'assets/js/frontend-timer.js',
			array(),
			WEDC_VERSION,
			true
		);

		wp_localize_script(
			'wedc-frontend',
			'wedcFrontend',
			array(
				'restUrl' => esc_url_raw( rest_url( Rest_Controller::NAMESPACE . '/estimate' ) ),
			)
		);

		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_enqueue_style( 'wedc-frontend' );
			wp_enqueue_script( 'wedc-frontend' );
		}
	}

	/**
	 * Render delivery card on single product page hooks.
	 */
	public function render_product_card(): void {
		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		echo $this->get_card_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Shortcode handler: [swift_delivery_date] or [swift_delivery_date product_id="123"].
	 *
	 * @param array|string $atts Shortcode attributes.
	 */
	public function render_shortcode( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
			),
			is_array( $atts ) ? $atts : array(),
			'swift_delivery_date'
		);

		$product_id = absint( $atts['product_id'] );
		$product    = $product_id > 0 ? wc_get_product( $product_id ) : null;

		if ( ! $product instanceof \WC_Product ) {
			global $product;
		}

		if ( ! $product instanceof \WC_Product ) {
			return '';
		}

        wp_enqueue_style( 'wedc-frontend' );
		wp_enqueue_script( 'wedc-frontend' );

		return $this->get_card_html( $product );
	}

	/**
	 * Build rendered HTML for an eligible product.
	 */
	public function get_card_html( \WC_Product $product ): string {
		if ( ! $this->is_product_eligible( $product ) ) {
			return '';
		}

		$settings = $this->settings->get_all();
		$rule     = $this->build_rule_for_product( $product, $settings );
		$estimate = $this->calculator->calculate( $rule, null, $product->get_id() );

		$template_file = $this->resolve_template_path( (string) $settings['template_style'] );
		if ( ! file_exists( $template_file ) ) {
			return '';
		}

		$accent_color      = sanitize_hex_color( (string) $settings['accent_color'] ) ?: '#0f766e';
		$label_prefix      = (string) $settings['label_prefix'];
		$countdown_prefix  = (string) $settings['countdown_prefix'];
		$initial_countdown = $this->format_countdown_duration(
			(int) $estimate['server_timestamp'],
			(int) $estimate['next_cutoff_timestamp']
		);

		$js_payload = array(
			'product_id'            => $product->get_id(),
			'product_type'          => $product->get_type(),
			'server_timestamp'      => (int) $estimate['server_timestamp'],
			'next_cutoff_timestamp' => (int) $estimate['next_cutoff_timestamp'],
			'is_after_cutoff'       => (bool) $estimate['is_after_cutoff'],
			'show_countdown'        => (bool) $estimate['show_countdown'],
			'cache_mode'            => ! empty( $settings['cache_mode'] ),
			'countdown_prefix'      => $countdown_prefix,
		);

		ob_start();
		include $template_file;

		return (string) ob_get_clean();
	}

	/**
	 * Determine whether the delivery estimate card should show for a product.
	 * MVP Matrix: Simple & Variable in-stock physical products only.
	 */
	public function is_product_eligible( \WC_Product $product ): bool {
		$eligible = true;

		if ( ! $product->is_type( array( 'simple', 'variable' ) ) ) {
			$eligible = false;
		} elseif ( $product->is_virtual() || $product->is_downloadable() ) {
			$eligible = false;
		} elseif ( ! $product->is_in_stock() || $product->is_on_backorder() ) {
			$eligible = false;
		}

		return (bool) apply_filters( 'wedc_is_product_eligible', $eligible, $product );
	}

	/**
	 * Save immutable estimated delivery snapshot on newly created WooCommerce orders.
	 * WooCommerce persists the order immediately after this hook (HPOS compatible).
	 *
	 * @param \WC_Order $order Order being created.
	 * @param array     $data  Posted checkout data.
	 */
	public function save_order_delivery_snapshot( $order, $data ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$has_physical_item = false;
		$first_product_id  = 0;

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			$product = $item->get_product();
			if ( $product instanceof \WC_Product && ! $product->is_virtual() ) {
				$has_physical_item = true;
				if ( 0 === $first_product_id ) {
					$first_product_id = $product->get_id();
				}
				break;
			}
		}

		if ( ! $has_physical_item ) {
			return;
		}

		$settings = $this->settings->get_all();
		$rule     = array_merge(
			$settings,
			array(
				'holidays' => $this->settings->get_holidays(),
			)
		);

		$estimate = $this->calculator->calculate( $rule, null, $first_product_id );

		$order->update_meta_data( '_wedc_estimated_delivery', sanitize_text_field( (string) $estimate['delivery_range_text'] ) );
		$order->update_meta_data( '_wedc_estimated_dispatch', sanitize_text_field( (string) $estimate['dispatched_date'] ) );
		$order->update_meta_data( '_wedc_estimated_delivery_min_iso', sanitize_text_field( (string) $estimate['delivery_min_iso'] ) );
		$order->update_meta_data( '_wedc_estimated_delivery_max_iso', sanitize_text_field( (string) $estimate['delivery_max_iso'] ) );
	}

	/**
	 * Display saved estimated delivery snapshot inside WP Admin WooCommerce Order screen.
	 *
	 * @param \WC_Order $order WooCommerce order object.
	 */
	public function display_admin_order_snapshot( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$delivery_range = (string) $order->get_meta( '_wedc_estimated_delivery', true );
		if ( '' === $delivery_range ) {
			return;
		}

		$dispatch_date = (string) $order->get_meta( '_wedc_estimated_dispatch', true );

		echo '<div class="wedc-admin-order-snapshot" style="margin-top:12px;padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;">';
		echo '<p style="margin:0 0 4px;"><strong>' . esc_html__( 'Estimated Delivery (Snapshot):', 'swift-delivery-date-for-woocommerce' ) . '</strong> ' . esc_html( $delivery_range ) . '</p>';
		if ( '' !== $dispatch_date ) {
			echo '<p style="margin:0;color:#64748b;font-size:12px;">' . esc_html__( 'Estimated Dispatch:', 'swift-delivery-date-for-woocommerce' ) . ' ' . esc_html( $dispatch_date ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Assemble calculation rule for a product with extension filter support.
	 */
	private function build_rule_for_product( \WC_Product $product, array $settings ): array {
		$rule = array_merge(
			$settings,
			array(
				'holidays' => $this->settings->get_holidays(),
			)
		);

		$filtered = apply_filters( 'wedc_product_delivery_rule', $rule, $product->get_id(), $product );

		return is_array( $filtered ) ? array_merge( $rule, $filtered ) : $rule;
	}

	/**
	 * Resolve active template file with automatic fallback to card-minimal.php.
	 */
	private function resolve_template_path( string $style ): string {
		$allowed = array( 'minimal', 'timeline' );
		$style   = in_array( $style, $allowed, true ) ? $style : 'minimal';
		$path    = WEDC_PLUGIN_DIR . 'templates/card-' . $style . '.php';

		if ( file_exists( $path ) ) {
			return $path;
		}

		return WEDC_PLUGIN_DIR . 'templates/card-minimal.php';
	}

	/**
	 * Map display_position setting to a WooCommerce hook and priority.
	 */
	private function get_display_hook_config(): array {
		$position = (string) $this->settings->get( 'display_position', 'after_cart' );

		switch ( $position ) {
			case 'before_cart':
				return array(
					'hook'     => 'woocommerce_before_add_to_cart_button',
					'priority' => 20,
				);

			case 'summary_25':
				return array(
					'hook'     => 'woocommerce_single_product_summary',
					'priority' => 25,
				);

			case 'after_cart':
			default:
				return array(
					'hook'     => 'woocommerce_after_add_to_cart_button',
					'priority' => 20,
				);
		}
	}

	/**
	 * Format initial countdown duration in PHP so SSR output looks complete before JS hydrates.
	 */
	private function format_countdown_duration( int $server_ts, int $cutoff_ts ): string {
		$diff = max( 0, $cutoff_ts - $server_ts );

		$days    = (int) floor( $diff / 86400 );
		$hours   = (int) floor( ( $diff % 86400 ) / 3600 );
		$minutes = (int) floor( ( $diff % 3600 ) / 60 );
		$seconds = $diff % 60;

		if ( $days > 0 ) {
			return sprintf( '%dd %02dh %02dm', $days, $hours, $minutes );
		}

		return sprintf( '%02dh %02dm %02ds', $hours, $minutes, $seconds );
	}
}