<?php
/**
 * Zero-setup CLI test runner for Swift Delivery Date Date_Calculator.
 *
 * Run from plugin root via LocalWP Site Shell:
 * php tests/run-tests.php
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once dirname( __DIR__ ) . '/includes/class-date-calculator.php';

use SwiftDeliveryDate\Date_Calculator;

$calculator = new Date_Calculator();
$passed     = 0;
$failed     = 0;

/**
 * Simple assertion helper.
 */
function wedc_assert_same( string $test_name, $expected, $actual, int &$passed, int &$failed ): void {
	if ( $expected === $actual ) {
		echo "[PASS] {$test_name}\n";
		$passed++;
	} else {
		echo "[FAIL] {$test_name}\n";
		echo "       Expected: " . var_export( $expected, true ) . "\n";
		echo "       Actual:   " . var_export( $actual, true ) . "\n";
		$failed++;
	}
}

$base_rule = array(
	'timezone'         => 'Asia/Dhaka',
	'cutoff_time'      => '14:00',
	'processing_days'  => 1,
	'transit_min_days' => 2,
	'transit_max_days' => 4,
	'weekend_days'     => array( 5, 6 ), // Friday & Saturday.
	'holidays'         => array(),
	'count_order_day'  => false,
);

$dhaka = new DateTimeZone( 'Asia/Dhaka' );

echo "=== Swift Delivery Date Engine: Edge-Case Test Suite ===\n\n";

// 1. Monday 10:00 AM (Before 14:00 cut-off).
$res1 = $calculator->calculate( $base_rule, new DateTimeImmutable( '2026-11-30 10:00:00', $dhaka ) );
wedc_assert_same( '1. Before cut-off (is_after_cutoff = false)', false, $res1['is_after_cutoff'], $passed, $failed );
wedc_assert_same( '1. Before cut-off (Dispatched Tue Dec 1)', '2026-12-01', $res1['dispatched_iso'], $passed, $failed );
wedc_assert_same( '1. Before cut-off (Delivery Thu Dec 3 – Mon Dec 7)', '2026-12-03|2026-12-07', $res1['delivery_min_iso'] . '|' . $res1['delivery_max_iso'], $passed, $failed );

// 2. Monday 14:00:00 (Exact cut-off boundary -> treated as after cut-off).
$res2 = $calculator->calculate( $base_rule, new DateTimeImmutable( '2026-11-30 14:00:00', $dhaka ) );
wedc_assert_same( '2. Exact cut-off boundary (is_after_cutoff = true)', true, $res2['is_after_cutoff'], $passed, $failed );
wedc_assert_same( '2. Exact cut-off boundary (Dispatched Wed Dec 2)', '2026-12-02', $res2['dispatched_iso'], $passed, $failed );
wedc_assert_same( '2. Exact cut-off boundary (Delivery Sun Dec 6 – Tue Dec 8)', '2026-12-06|2026-12-08', $res2['delivery_min_iso'] . '|' . $res2['delivery_max_iso'], $passed, $failed );

// 3. Monday 15:30:00 (After cut-off -> next cut-off is Tuesday 14:00).
$res3 = $calculator->calculate( $base_rule, new DateTimeImmutable( '2026-11-30 15:30:00', $dhaka ) );
$expected_tue_cutoff = ( new DateTimeImmutable( '2026-12-01 14:00:00', $dhaka ) )->getTimestamp();
wedc_assert_same( '3. After cut-off (Next cut-off is Tue 14:00)', $expected_tue_cutoff, $res3['next_cutoff_timestamp'], $passed, $failed );

// 4. Friday order (Weekend Fri-Sat skipped -> starts Sunday Dec 6).
$rule4 = array_merge( $base_rule, array( 'transit_max_days' => 3 ) );
$res4  = $calculator->calculate( $rule4, new DateTimeImmutable( '2026-12-04 10:00:00', $dhaka ) );
wedc_assert_same( '4. Friday weekend order (Dispatched Mon Dec 7)', '2026-12-07', $res4['dispatched_iso'], $passed, $failed );
wedc_assert_same( '4. Friday weekend order (Delivery Wed Dec 9 – Thu Dec 10)', '2026-12-09|2026-12-10', $res4['delivery_min_iso'] . '|' . $res4['delivery_max_iso'], $passed, $failed );

// 5. Consecutive 2-day holidays right after weekend (Sun Dec 6 & Mon Dec 7).
$rule5 = array_merge(
	$base_rule,
	array(
		'transit_min_days' => 1,
		'transit_max_days' => 2,
		'holidays'         => array( '2026-12-06', '2026-12-07' ),
	)
);
$res5 = $calculator->calculate( $rule5, new DateTimeImmutable( '2026-12-03 10:00:00', $dhaka ) );
wedc_assert_same( '5. Weekend + 2 holidays skipped (Dispatched Tue Dec 8)', '2026-12-08', $res5['dispatched_iso'], $passed, $failed );
wedc_assert_same( '5. Weekend + 2 holidays skipped (Delivery Wed Dec 9 – Thu Dec 10)', '2026-12-09|2026-12-10', $res5['delivery_min_iso'] . '|' . $res5['delivery_max_iso'], $passed, $failed );

// 6. Count order day enabled + single delivery day formatting.
$rule6 = array_merge(
	$base_rule,
	array(
		'count_order_day'  => true,
		'transit_min_days' => 2,
		'transit_max_days' => 2,
	)
);
$res6 = $calculator->calculate( $rule6, new DateTimeImmutable( '2026-11-30 10:00:00', $dhaka ) );
wedc_assert_same( '6. Count order day (Dispatched same day Nov 30)', '2026-11-30', $res6['dispatched_iso'], $passed, $failed );
wedc_assert_same( '6. Single date format without dash (Dec 2)', 'Dec 2', $res6['delivery_range_text'], $passed, $failed );

// 7. Year rollover (Dec 30, 2026 -> Jan 2027).
$rule7 = array_merge( $base_rule, array( 'transit_max_days' => 3 ) );
$res7  = $calculator->calculate( $rule7, new DateTimeImmutable( '2026-12-30 11:00:00', $dhaka ) );
wedc_assert_same( '7. Year rollover (Dispatched Dec 31, 2026)', '2026-12-31', $res7['dispatched_iso'], $passed, $failed );
wedc_assert_same( '7. Year rollover (Delivery Jan 4 – Jan 5, 2027)', '2027-01-04|2027-01-05', $res7['delivery_min_iso'] . '|' . $res7['delivery_max_iso'], $passed, $failed );

// 8. Leap year (Feb 28, 2028 -> Feb 29, 2028 -> Mar 1-2, 2028).
$rule8 = array(
	'timezone'         => 'UTC',
	'cutoff_time'      => '14:00',
	'processing_days'  => 1,
	'transit_min_days' => 1,
	'transit_max_days' => 2,
	'weekend_days'     => array( 0, 6 ), // Sun & Sat.
);
$res8 = $calculator->calculate( $rule8, new DateTimeImmutable( '2028-02-28 10:00:00', new DateTimeZone( 'UTC' ) ) );
wedc_assert_same( '8. Leap year (Dispatched Feb 29, 2028)', '2028-02-29', $res8['dispatched_iso'], $passed, $failed );
wedc_assert_same( '8. Leap year (Delivery Mar 1 – Mar 2, 2028)', '2028-03-01|2028-03-02', $res8['delivery_min_iso'] . '|' . $res8['delivery_max_iso'], $passed, $failed );

// 9. DST spring-forward transition (America/New_York: Mar 8, 2026 loses 1 hour).
$ny    = new DateTimeZone( 'America/New_York' );
$rule9 = array(
	'timezone'         => 'America/New_York',
	'cutoff_time'      => '14:00',
	'processing_days'  => 1,
	'transit_min_days' => 2,
	'transit_max_days' => 3,
	'weekend_days'     => array( 0, 6 ), // Sun & Sat.
);
$res9               = $calculator->calculate( $rule9, new DateTimeImmutable( '2026-03-07 10:00:00', $ny ) );
$sat_cutoff_est     = ( new DateTimeImmutable( '2026-03-07 14:00:00', $ny ) )->getTimestamp();
$hours_until_monday = ( $res9['next_cutoff_timestamp'] - $sat_cutoff_est ) / 3600;
wedc_assert_same( '9. DST spring-forward (Sat 14:00 EST -> Mon 14:00 EDT = 47h, not 48h)', 47, $hours_until_monday, $passed, $failed );
wedc_assert_same( '9. DST transition dates (Delivery Mar 12 – Mar 13)', '2026-03-12|2026-03-13', $res9['delivery_min_iso'] . '|' . $res9['delivery_max_iso'], $passed, $failed );

echo "\n--------------------------------------------------\n";
echo "Total Passed: {$passed} | Failed: {$failed}\n";
echo "Live Sample Output (Now in Asia/Dhaka):\n";
print_r( $calculator->calculate( $base_rule ) );

exit( $failed > 0 ? 1 : 0 );