<?php
/**
 * Admin settings page, secure form handler, and conditional asset loader.
 *
 * @package SwiftDeliveryDate
 */

namespace SwiftDeliveryDate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Settings {

	/**
	 * Admin page slug under WooCommerce menu.
	 */
	public const PAGE_SLUG = 'wedc-settings';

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
	 * Register WordPress admin hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wedc_save_settings', array( $this, 'handle_form_save' ) );
		add_filter( 'plugin_action_links_' . WEDC_PLUGIN_BASENAME, array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Register submenu under WooCommerce.
	 */
	public function register_menu_page(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Swift Delivery Date', 'swift-delivery-date-for-woocommerce' ),
			__( 'Swift Delivery', 'swift-delivery-date-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Add a direct Settings link on the Installed Plugins page.
	 *
	 * @param array $links Existing action links.
	 */
	public function add_plugin_action_links( array $links ): array {
		$url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );

		array_unshift(
			$links,
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $url ),
				esc_html__( 'Settings', 'swift-delivery-date-for-woocommerce' )
			)
		);

		return $links;
	}

	/**
	 * Enqueue admin dashboard CSS/JS and frontend card CSS strictly on our settings page.
	 *
	 * @param string $hook_suffix Current WP Admin page hook.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'woocommerce_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		// Reuse exact frontend card styles inside the live preview box.
		wp_enqueue_style(
			'wedc-frontend',
			WEDC_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			WEDC_VERSION
		);

		wp_enqueue_style(
			'wedc-admin',
			WEDC_PLUGIN_URL . 'assets/css/admin.css',
			array( 'wedc-frontend' ),
			WEDC_VERSION
		);

		wp_enqueue_script(
			'wedc-admin-preview',
			WEDC_PLUGIN_URL . 'assets/js/admin-preview.js',
			array(),
			WEDC_VERSION,
			true
		);

		$store_now = $this->calculator->get_store_datetime( null, wp_timezone() );

		wp_localize_script(
			'wedc-admin-preview',
			'wedcAdminPreview',
			array(
				'storeDateParts' => array(
					'year'   => (int) $store_now->format( 'Y' ),
					'month'  => (int) $store_now->format( 'n' ),
					'day'    => (int) $store_now->format( 'j' ),
					'hour'   => (int) $store_now->format( 'G' ),
					'minute' => (int) $store_now->format( 'i' ),
					'second' => (int) $store_now->format( 's' ),
				),
				'holidays'       => $this->settings->get_holidays(),
				'copiedText'     => __( 'Copied!', 'swift-delivery-date-for-woocommerce' ),
				'copyText'       => __( 'Copy', 'swift-delivery-date-for-woocommerce' ),
			)
		);
	}

	/**
	 * Render the split-screen SaaS settings template.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'swift-delivery-date-for-woocommerce' ) );
		}

		$settings       = $this->settings->get_all();
		$timezone_label = wp_timezone_string();
		$rule           = array_merge(
			$settings,
			array(
				'holidays' => $this->settings->get_holidays(),
			)
		);
		$estimate       = $this->calculator->calculate( $rule );
		$saved_notice   = isset( $_GET['wedc_saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['wedc_saved'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$accent_color      = sanitize_hex_color( (string) $settings['accent_color'] ) ?: '#0f766e';
		$label_prefix      = (string) $settings['label_prefix'];
		$countdown_prefix  = (string) $settings['countdown_prefix'];
		$initial_countdown = $this->format_countdown_duration(
			(int) $estimate['server_timestamp'],
			(int) $estimate['next_cutoff_timestamp']
		);

		include WEDC_PLUGIN_DIR . 'templates/admin-dashboard.php';
	}

	/**
	 * Validate, sanitize, and save submitted settings via admin-post.php (PRG pattern).
	 */
	public function handle_form_save(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to save these settings.', 'swift-delivery-date-for-woocommerce' ) );
		}

		check_admin_referer( 'wedc_save_settings', 'wedc_nonce' );

		$raw_input = array(
			'enabled'             => isset( $_POST['enabled'] ) ? 1 : 0,
			'processing_days'     => isset( $_POST['processing_days'] ) ? absint( wp_unslash( $_POST['processing_days'] ) ) : 1,
			'transit_min_days'    => isset( $_POST['transit_min_days'] ) ? absint( wp_unslash( $_POST['transit_min_days'] ) ) : 2,
			'transit_max_days'    => isset( $_POST['transit_max_days'] ) ? absint( wp_unslash( $_POST['transit_max_days'] ) ) : 4,
			'cutoff_time'         => isset( $_POST['cutoff_time'] ) ? sanitize_text_field( wp_unslash( $_POST['cutoff_time'] ) ) : '14:00',
			'weekend_days'        => isset( $_POST['weekend_days'] ) && is_array( $_POST['weekend_days'] ) ? array_map( 'absint', wp_unslash( $_POST['weekend_days'] ) ) : array(),
			'count_order_day'     => isset( $_POST['count_order_day'] ) ? 1 : 0,
			'show_countdown'      => isset( $_POST['show_countdown'] ) ? 1 : 0,
			'cache_mode'          => isset( $_POST['cache_mode'] ) ? 1 : 0,
			'template_style'      => isset( $_POST['template_style'] ) ? sanitize_key( wp_unslash( $_POST['template_style'] ) ) : 'timeline',
			'display_position'    => isset( $_POST['display_position'] ) ? sanitize_key( wp_unslash( $_POST['display_position'] ) ) : 'after_cart',
			'accent_color'        => isset( $_POST['accent_color'] ) ? sanitize_text_field( wp_unslash( $_POST['accent_color'] ) ) : '#0f766e',
			'label_prefix'        => isset( $_POST['label_prefix'] ) ? sanitize_text_field( wp_unslash( $_POST['label_prefix'] ) ) : 'Estimated Delivery:',
			'countdown_prefix'    => isset( $_POST['countdown_prefix'] ) ? sanitize_text_field( wp_unslash( $_POST['countdown_prefix'] ) ) : 'Order within',
			'save_order_snapshot' => isset( $_POST['save_order_snapshot'] ) ? 1 : 0,
		);

		$this->settings->save( $raw_input );

		$redirect_url = add_query_arg(
			array(
				'page'       => self::PAGE_SLUG,
				'wedc_saved' => '1',
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Format initial countdown duration for server-rendered admin preview.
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