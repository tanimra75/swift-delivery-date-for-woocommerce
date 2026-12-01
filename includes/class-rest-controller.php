<?php
/**
 * REST API controller for cache-proof delivery estimates.
 *
 * Endpoint: GET /wp-json/wedc/v1/estimate?product_id=123
 *
 * @package SwiftDeliveryDate
 */

namespace SwiftDeliveryDate;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rest_Controller {

	/**
	 * REST API namespace.
	 */
	public const NAMESPACE = 'wedc/v1';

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
	 * Frontend display service (reused for product eligibility check).
	 *
	 * @var Frontend_Display
	 */
	private Frontend_Display $frontend;

	/**
	 * Constructor.
	 */
	public function __construct( Settings $settings, Date_Calculator $calculator, Frontend_Display $frontend ) {
		$this->settings   = $settings;
		$this->calculator = $calculator;
		$this->frontend   = $frontend;
	}

	/**
	 * Register WordPress REST hooks.
	 */
	public function register_hooks(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register /wp-json/wedc/v1/estimate route.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/estimate',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_estimate' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'product_id'   => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'validate_callback' => static function ( $param ): bool {
							return is_numeric( $param ) && (int) $param > 0;
						},
					),
					'variation_id' => array(
						'required'          => false,
						'type'              => 'integer',
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Return fresh server-calculated delivery estimate with strict no-store headers.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_estimate( WP_REST_Request $request ) {
		if ( ! $this->settings->get( 'enabled', true ) ) {
			return new WP_Error(
				'wedc_disabled',
				__( 'Delivery estimates are currently disabled.', 'swift-delivery-date-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		$product_id   = absint( $request->get_param( 'product_id' ) );
		$variation_id = absint( $request->get_param( 'variation_id' ) );

		$product = wc_get_product( $product_id );
		if ( ! $product instanceof \WC_Product || 'publish' !== $product->get_status() ) {
			return new WP_Error(
				'wedc_product_not_found',
				__( 'Product not found.', 'swift-delivery-date-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		if ( ! $this->frontend->is_product_eligible( $product ) ) {
			return $this->no_store_response(
				array(
					'eligible' => false,
				)
			);
		}

		// Optional variation eligibility validation.
		if ( $variation_id > 0 && $product->is_type( 'variable' ) ) {
			$variation = wc_get_product( $variation_id );
			if (
				! $variation instanceof \WC_Product_Variation ||
				$variation->get_parent_id() !== $product_id ||
				! $variation->is_in_stock() ||
				$variation->is_virtual() ||
				$variation->is_downloadable() ||
				$variation->is_on_backorder()
			) {
				return $this->no_store_response(
					array(
						'eligible' => false,
					)
				);
			}
		}

		$settings = $this->settings->get_all();
		$rule     = array_merge(
			$settings,
			array(
				'holidays' => $this->settings->get_holidays(),
			)
		);

		$filtered_rule = apply_filters( 'wedc_product_delivery_rule', $rule, $product_id, $product );
		if ( is_array( $filtered_rule ) ) {
			$rule = array_merge( $rule, $filtered_rule );
		}

		$estimate             = $this->calculator->calculate( $rule, null, $product_id );
		$estimate['eligible'] = true;

		return $this->no_store_response( $estimate );
	}

	/**
	 * Build a WP_REST_Response with strict no-cache / no-store headers.
	 */
	private function no_store_response( array $data, int $status = 200 ): WP_REST_Response {
		$response = new WP_REST_Response( $data, $status );
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'Expires', '0' );

		return $response;
	}
}