<?php
/**
 * Plugin settings storage, defaults, and sanitization.
 *
 * @package SwiftDeliveryDate
 */

namespace SwiftDeliveryDate;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings {

	/**
	 * Main settings option key (autoloaded, small array).
	 */
	public const OPTION_KEY = 'wedc_settings';

	/**
	 * Holidays dataset option key (non-autoloaded for future expansion).
	 */
	public const HOLIDAYS_OPTION_KEY = 'wedc_holidays';

	/**
	 * Cached settings in memory for current request.
	 *
	 * @var array|null
	 */
	private ?array $cached = null;

	/**
	 * Return default plugin settings.
	 */
	public function get_defaults(): array {
		return array(
			'enabled'             => true,
			'processing_days'     => 1,
			'transit_min_days'    => 2,
			'transit_max_days'    => 4,
			'cutoff_time'         => '14:00',
			'weekend_days'        => array( 5, 6 ), // 0=Sun ... 5=Fri, 6=Sat.
			'count_order_day'     => false,
			'show_countdown'      => true,
			'cache_mode'          => false,
			'template_style'      => 'timeline',
			'display_position'    => 'after_cart',
			'accent_color'        => '#0f766e',
			'label_prefix'        => 'Estimated Delivery:',
			'countdown_prefix'    => 'Order within',
			'save_order_snapshot' => true,
		);
	}

	/**
	 * Get all settings merged with defaults.
	 */
	public function get_all(): array {
		if ( null !== $this->cached ) {
			return $this->cached;
		}

		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$this->cached = wp_parse_args( $saved, $this->get_defaults() );

		return $this->cached;
	}

	/**
	 * Get a single setting value by key.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value if key does not exist.
	 * @return mixed
	 */
	public function get( string $key, $default = null ) {
		$all = $this->get_all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Get stored holiday dates (Y-m-d strings).
	 */
	public function get_holidays(): array {
		$holidays = get_option( self::HOLIDAYS_OPTION_KEY, array() );
		if ( ! is_array( $holidays ) ) {
			return array();
		}

		$clean = array();
		foreach ( $holidays as $date ) {
			if ( is_string( $date ) && 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
				$clean[] = $date;
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Sanitize and persist settings to wp_options.
	 */
	public function save( array $raw_input ): bool {
		$sanitized    = $this->sanitize( $raw_input );
		$this->cached = $sanitized;

		return update_option( self::OPTION_KEY, $sanitized, true );
	}

	/**
	 * Strictly sanitize raw settings input.
	 */
	public function sanitize( array $input ): array {
		$defaults = $this->get_defaults();

		$processing_days  = isset( $input['processing_days'] ) ? min( 30, absint( $input['processing_days'] ) ) : $defaults['processing_days'];
		$transit_min_days = isset( $input['transit_min_days'] ) ? min( 60, absint( $input['transit_min_days'] ) ) : $defaults['transit_min_days'];
		$transit_max_days = isset( $input['transit_max_days'] ) ? min( 90, absint( $input['transit_max_days'] ) ) : $defaults['transit_max_days'];

		if ( $transit_max_days < $transit_min_days ) {
			$transit_max_days = $transit_min_days;
		}

		$cutoff_raw  = isset( $input['cutoff_time'] ) ? sanitize_text_field( (string) $input['cutoff_time'] ) : $defaults['cutoff_time'];
		$cutoff_time = ( 1 === preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $cutoff_raw ) ) ? $cutoff_raw : $defaults['cutoff_time'];

		$weekend_days = array();
		if ( isset( $input['weekend_days'] ) && is_array( $input['weekend_days'] ) ) {
			foreach ( $input['weekend_days'] as $day ) {
				$day_int = (int) $day;
				if ( $day_int >= 0 && $day_int <= 6 ) {
					$weekend_days[] = $day_int;
				}
			}
			$weekend_days = array_values( array_unique( $weekend_days ) );
			sort( $weekend_days );
		}

		// Prevent locking all 7 days as non-working days.
		if ( count( $weekend_days ) >= 7 ) {
			$weekend_days = $defaults['weekend_days'];
		}

		$allowed_styles = array( 'minimal', 'timeline' );
		$style_raw      = isset( $input['template_style'] ) ? sanitize_key( (string) $input['template_style'] ) : $defaults['template_style'];
		$template_style = in_array( $style_raw, $allowed_styles, true ) ? $style_raw : $defaults['template_style'];

		$allowed_positions = array( 'after_cart', 'before_cart', 'summary_25' );
		$pos_raw           = isset( $input['display_position'] ) ? sanitize_key( (string) $input['display_position'] ) : $defaults['display_position'];
		$display_position  = in_array( $pos_raw, $allowed_positions, true ) ? $pos_raw : $defaults['display_position'];

		$accent_raw   = isset( $input['accent_color'] ) ? sanitize_hex_color( (string) $input['accent_color'] ) : '';
		$accent_color = $accent_raw ? $accent_raw : $defaults['accent_color'];

		$label_prefix     = isset( $input['label_prefix'] ) ? sanitize_text_field( (string) $input['label_prefix'] ) : $defaults['label_prefix'];
		$countdown_prefix = isset( $input['countdown_prefix'] ) ? sanitize_text_field( (string) $input['countdown_prefix'] ) : $defaults['countdown_prefix'];

		return array(
			'enabled'             => ! empty( $input['enabled'] ),
			'processing_days'     => $processing_days,
			'transit_min_days'    => $transit_min_days,
			'transit_max_days'    => $transit_max_days,
			'cutoff_time'         => $cutoff_time,
			'weekend_days'        => $weekend_days,
			'count_order_day'     => ! empty( $input['count_order_day'] ),
			'show_countdown'      => ! empty( $input['show_countdown'] ),
			'cache_mode'          => ! empty( $input['cache_mode'] ),
			'template_style'      => $template_style,
			'display_position'    => $display_position,
			'accent_color'        => $accent_color,
			'label_prefix'        => '' !== $label_prefix ? $label_prefix : $defaults['label_prefix'],
			'countdown_prefix'    => '' !== $countdown_prefix ? $countdown_prefix : $defaults['countdown_prefix'],
			'save_order_snapshot' => ! empty( $input['save_order_snapshot'] ),
		);
	}
}