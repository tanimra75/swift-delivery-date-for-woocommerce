<?php
/**
 * Main plugin bootstrap controller.
 *
 * @package SwiftDeliveryDate
 */

namespace SwiftDeliveryDate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Core date calculation engine.
	 *
	 * @var Date_Calculator
	 */
	private Date_Calculator $calculator;

	/**
	 * Frontend renderer and order integration.
	 *
	 * @var Frontend_Display
	 */
	private Frontend_Display $frontend;

	/**
	 * Admin settings controller.
	 *
	 * @var Admin_Settings|null
	 */
	private ?Admin_Settings $admin = null;

	/**
	 * REST API controller.
	 *
	 * @var Rest_Controller
	 */
	private Rest_Controller $rest;

	/**
	 * Get the single plugin instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_modules();
	}

	/**
	 * Load required class files.
	 */
	private function load_dependencies(): void {
		require_once WEDC_PLUGIN_DIR . 'includes/class-settings.php';
		require_once WEDC_PLUGIN_DIR . 'includes/class-date-calculator.php';
		require_once WEDC_PLUGIN_DIR . 'includes/class-frontend-display.php';
		require_once WEDC_PLUGIN_DIR . 'includes/class-admin-settings.php';
		require_once WEDC_PLUGIN_DIR . 'includes/class-rest-controller.php';
	}

	/**
	 * Initialize plugin modules.
	 */
	private function init_modules(): void {
		$this->settings   = new Settings();
		$this->calculator = new Date_Calculator();
		$this->frontend   = new Frontend_Display( $this->settings, $this->calculator );
		$this->frontend->register_hooks();

		$this->rest = new Rest_Controller( $this->settings, $this->calculator, $this->frontend );
		$this->rest->register_hooks();

		if ( is_admin() ) {
			$this->admin = new Admin_Settings( $this->settings, $this->calculator );
			$this->admin->register_hooks();
		}
	}

	/**
	 * Access plugin settings instance.
	 */
	public function settings(): Settings {
		return $this->settings;
	}

	/**
	 * Access date calculator instance.
	 */
	public function calculator(): Date_Calculator {
		return $this->calculator;
	}

	/**
	 * Prevent cloning of singleton.
	 */
	private function __clone() {}
}