<?php
/**
 * Core PHP date, business day, and cut-off calculation engine.
 *
 * @package SwiftDeliveryDate
 */

namespace SwiftDeliveryDate;

use DateTimeImmutable;
use DateTimeZone;
use Exception;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Date_Calculator {

	/**
	 * Maximum loop iterations to guard against invalid calendar configurations.
	 */
	private const MAX_LOOKAHEAD_DAYS = 366;

	/**
	 * Calculate full delivery estimate payload for a given rule and reference time.
	 *
	 * @param array                  $rule       Calculation settings/rule array.
	 * @param DateTimeImmutable|null $now        Optional reference datetime (for testing).
	 * @param int                    $product_id Optional WooCommerce product ID for filters.
	 * @return array
	 */
	public function calculate( array $rule, ?DateTimeImmutable $now = null, int $product_id = 0 ): array {
		$timezone        = $this->resolve_timezone( $rule['timezone'] ?? null );
		$store_now       = $this->get_store_datetime( $now, $timezone );
		$cutoff_time     = $this->normalize_cutoff_time( (string) ( $rule['cutoff_time'] ?? '14:00' ) );
		$weekend_days    = $this->normalize_weekend_days( $rule['weekend_days'] ?? array( 5, 6 ) );
		$holidays        = $this->normalize_holidays( $rule['holidays'] ?? array() );
		$processing_days = max( 0, (int) ( $rule['processing_days'] ?? 1 ) );
		$transit_min     = max( 0, (int) ( $rule['transit_min_days'] ?? 2 ) );
		$transit_max     = max( $transit_min, (int) ( $rule['transit_max_days'] ?? 4 ) );
		$count_order_day = ! empty( $rule['count_order_day'] );
		$show_countdown  = ! isset( $rule['show_countdown'] ) || ! empty( $rule['show_countdown'] );
		$date_format     = ! empty( $rule['date_format'] ) && is_string( $rule['date_format'] ) ? $rule['date_format'] : 'M j';

		$today_is_business_day = $this->is_business_day( $store_now, $weekend_days, $holidays );
		$after_cutoff_today    = $this->is_after_cutoff( $store_now, $cutoff_time );
		$is_after_cutoff       = ! $today_is_business_day || $after_cutoff_today;

		// Step 1: Determine effective business day when order enters processing queue.
		$effective_start = $is_after_cutoff
			? $this->get_next_business_day( $store_now->modify( '+1 day' ), $weekend_days, $holidays )
			: $store_now;

		// Step 2: Add processing business days to get dispatched date.
		$processing_steps = $processing_days;
		if ( $count_order_day && $processing_steps > 0 ) {
			$processing_steps--;
		}
		$dispatched_dt = $this->add_business_days( $effective_start, $processing_steps, $weekend_days, $holidays );

		// Step 3: Add transit business days (min and max) to get delivery window.
		$delivery_min_dt = $this->add_business_days( $dispatched_dt, $transit_min, $weekend_days, $holidays );
		$delivery_max_dt = $this->add_business_days( $dispatched_dt, $transit_max, $weekend_days, $holidays );

		// Step 4: Determine next upcoming cut-off timestamp for live countdown timer.
		$next_cutoff_timestamp = $this->get_next_cutoff_timestamp(
			$store_now,
			$cutoff_time,
			$weekend_days,
			$holidays
		);

		$ordered_text      = $store_now->format( $date_format );
		$dispatched_text   = $dispatched_dt->format( $date_format );
		$delivery_min_text = $delivery_min_dt->format( $date_format );
		$delivery_max_text = $delivery_max_dt->format( $date_format );

		$delivery_range_text = ( $delivery_min_text === $delivery_max_text )
			? $delivery_min_text
			: sprintf( '%s – %s', $delivery_min_text, $delivery_max_text );

		$estimate = array(
			'ordered_date'          => $ordered_text,
			'dispatched_date'       => $dispatched_text,
			'delivery_min_date'     => $delivery_min_text,
			'delivery_max_date'     => $delivery_max_text,
			'delivery_range_text'   => $delivery_range_text,
			'ordered_iso'           => $store_now->format( 'Y-m-d' ),
			'dispatched_iso'        => $dispatched_dt->format( 'Y-m-d' ),
			'delivery_min_iso'      => $delivery_min_dt->format( 'Y-m-d' ),
			'delivery_max_iso'      => $delivery_max_dt->format( 'Y-m-d' ),
			'server_timestamp'      => $store_now->getTimestamp(),
			'next_cutoff_timestamp' => $next_cutoff_timestamp,
			'is_after_cutoff'       => $is_after_cutoff,
			'timezone'              => $timezone->getName(),
			'show_countdown'        => $show_countdown,
		);

		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'wedc_delivery_estimate', $estimate, $product_id, $rule );
			return $this->validate_estimate( $filtered, $estimate );
		}

		return $estimate;
	}

	/**
	 * Convert a reference datetime (or current time) into the store timezone.
	 */
	public function get_store_datetime( ?DateTimeImmutable $now, DateTimeZone $timezone ): DateTimeImmutable {
		if ( null === $now ) {
			return new DateTimeImmutable( 'now', $timezone );
		}

		return $now->setTimezone( $timezone );
	}

	/**
	 * Check whether the given datetime is at or past the daily cut-off time.
	 * Boundary rule: exact cut-off time (e.g., 14:00:00) counts as after cut-off.
	 */
	public function is_after_cutoff( DateTimeImmutable $datetime, string $cutoff_time ): bool {
		$parts     = explode( ':', $cutoff_time );
		$hour      = (int) $parts[0];
		$minute    = (int) $parts[1];
		$cutoff_dt = $datetime->setTime( $hour, $minute, 0 );

		return $datetime->getTimestamp() >= $cutoff_dt->getTimestamp();
	}

	/**
	 * Check whether a calendar date is a working business day.
	 */
	public function is_business_day( DateTimeImmutable $date, array $weekend_days, array $holidays = array() ): bool {
		$day_of_week = (int) $date->format( 'w' ); // 0 (Sun) through 6 (Sat).
		if ( in_array( $day_of_week, $weekend_days, true ) ) {
			return false;
		}

		if ( ! empty( $holidays ) && in_array( $date->format( 'Y-m-d' ), $holidays, true ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Find the earliest business day on or after the given date.
	 */
	public function get_next_business_day( DateTimeImmutable $date, array $weekend_days, array $holidays = array() ): DateTimeImmutable {
		$current = $date;
		$steps   = 0;

		while ( ! $this->is_business_day( $current, $weekend_days, $holidays ) && $steps < self::MAX_LOOKAHEAD_DAYS ) {
			$current = $current->modify( '+1 day' );
			$steps++;
		}

		return $current;
	}

	/**
	 * Add a specific number of business days to a starting date.
	 */
	public function add_business_days( DateTimeImmutable $start_date, int $days, array $weekend_days, array $holidays = array() ): DateTimeImmutable {
		$current = $start_date;
		if ( $days <= 0 ) {
			return $current;
		}

		$added = 0;
		$guard = 0;

		while ( $added < $days && $guard < self::MAX_LOOKAHEAD_DAYS ) {
			$current = $current->modify( '+1 day' );
			if ( $this->is_business_day( $current, $weekend_days, $holidays ) ) {
				$added++;
			}
			$guard++;
		}

		return $current;
	}

	/**
	 * Get the Unix timestamp of the next upcoming business-day cut-off.
	 */
	public function get_next_cutoff_timestamp(
		DateTimeImmutable $store_now,
		string $cutoff_time,
		array $weekend_days,
		array $holidays = array()
	): int {
		$parts  = explode( ':', $cutoff_time );
		$hour   = (int) $parts[0];
		$minute = (int) $parts[1];

		if ( $this->is_business_day( $store_now, $weekend_days, $holidays ) && ! $this->is_after_cutoff( $store_now, $cutoff_time ) ) {
			return $store_now->setTime( $hour, $minute, 0 )->getTimestamp();
		}

		$next_business_day = $this->get_next_business_day(
			$store_now->modify( '+1 day' ),
			$weekend_days,
			$holidays
		);

		return $next_business_day->setTime( $hour, $minute, 0 )->getTimestamp();
	}

	/**
	 * Resolve a valid DateTimeZone instance.
	 *
	 * @param mixed $timezone_input Optional DateTimeZone or timezone string.
	 */
	private function resolve_timezone( $timezone_input ): DateTimeZone {
		if ( $timezone_input instanceof DateTimeZone ) {
			return $timezone_input;
		}

		if ( is_string( $timezone_input ) && '' !== $timezone_input ) {
			try {
				return new DateTimeZone( $timezone_input );
			} catch ( Exception $e ) {
				// Fall back to WordPress timezone or UTC below.
			}
		}

		if ( function_exists( 'wp_timezone' ) ) {
			return wp_timezone();
		}

		return new DateTimeZone( 'UTC' );
	}

	/**
	 * Validate HH:MM 24-hour cut-off string.
	 */
	private function normalize_cutoff_time( string $cutoff_time ): string {
		if ( 1 === preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $cutoff_time ) ) {
			return $cutoff_time;
		}

		return '14:00';
	}

	/**
	 * Normalize weekend day integers (0-6) and guard against all 7 days closed.
	 *
	 * @param mixed $days Raw weekend days.
	 */
	private function normalize_weekend_days( $days ): array {
		if ( ! is_array( $days ) ) {
			return array();
		}

		$clean = array();
		foreach ( $days as $day ) {
			$day_int = (int) $day;
			if ( $day_int >= 0 && $day_int <= 6 ) {
				$clean[] = $day_int;
			}
		}

		$clean = array_values( array_unique( $clean ) );

		return ( count( $clean ) >= 7 ) ? array() : $clean;
	}

	/**
	 * Normalize holiday list into valid Y-m-d strings.
	 *
	 * @param mixed $holidays Raw holiday dates.
	 */
	private function normalize_holidays( $holidays ): array {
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
	 * Ensure external filter callbacks cannot corrupt the estimate contract.
	 *
	 * @param mixed $filtered Output from wedc_delivery_estimate filter.
	 * @param array $fallback Validated default estimate array.
	 */
	private function validate_estimate( $filtered, array $fallback ): array {
		if ( ! is_array( $filtered ) ) {
			return $fallback;
		}

		$string_keys = array(
			'ordered_date',
			'dispatched_date',
			'delivery_min_date',
			'delivery_max_date',
			'delivery_range_text',
			'ordered_iso',
			'dispatched_iso',
			'delivery_min_iso',
			'delivery_max_iso',
			'timezone',
		);

		$int_keys  = array( 'server_timestamp', 'next_cutoff_timestamp' );
		$bool_keys = array( 'is_after_cutoff', 'show_countdown' );

		$validated = $fallback;

		foreach ( $string_keys as $key ) {
			if ( isset( $filtered[ $key ] ) && is_string( $filtered[ $key ] ) && '' !== $filtered[ $key ] ) {
				$validated[ $key ] = $filtered[ $key ];
			}
		}

		foreach ( $int_keys as $key ) {
			if ( isset( $filtered[ $key ] ) && is_numeric( $filtered[ $key ] ) ) {
				$validated[ $key ] = (int) $filtered[ $key ];
			}
		}

		foreach ( $bool_keys as $key ) {
			if ( array_key_exists( $key, $filtered ) ) {
				$validated[ $key ] = (bool) $filtered[ $key ];
			}
		}

		return $validated;
	}
}