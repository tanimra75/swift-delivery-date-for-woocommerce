<?php
/**
 * Frontend Preset 2: 3-Step Visual Delivery Timeline Card.
 *
 * Expected variables from Frontend_Display::get_card_html():
 * - array  $estimate
 * - string $accent_color
 * - string $label_prefix
 * - string $countdown_prefix
 * - string $initial_countdown
 * - array  $js_payload
 *
 * @package SwiftDeliveryDate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wedc_clean_heading = rtrim( trim( $label_prefix ), ':' );
?>
<div
	class="wedc-card wedc-card--timeline"
	style="--wedc-accent: <?php echo esc_attr( $accent_color ); ?>;"
	data-wedc-card="true"
	data-wedc-payload="<?php echo esc_attr( wp_json_encode( $js_payload ) ); ?>"
>
	<div class="wedc-timeline-header">
		<div class="wedc-timeline-header__title">
			<span class="wedc-timeline-header__dot" aria-hidden="true"></span>
			<span><?php echo esc_html( '' !== $wedc_clean_heading ? $wedc_clean_heading : __( 'Estimated Delivery', 'swift-delivery-date-for-woocommerce' ) ); ?></span>
		</div>

		<?php if ( ! empty( $estimate['show_countdown'] ) ) : ?>
			<span class="wedc-card__countdown-pill" data-wedc-countdown-wrap>
				<span class="wedc-card__pulse" aria-hidden="true"></span>
				<span class="wedc-card__countdown-prefix"><?php echo esc_html( $countdown_prefix ); ?></span>
				<strong class="wedc-card__countdown-time" data-wedc-countdown>
					<?php echo esc_html( $initial_countdown ); ?>
				</strong>
			</span>
		<?php endif; ?>
	</div>

	<div class="wedc-timeline" role="list">
		<!-- Step 1: Ordered -->
		<div class="wedc-step wedc-step--active" role="listitem">
			<div class="wedc-step__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
					<line x1="3" y1="6" x2="21" y2="6" />
					<path d="M16 10a4 4 0 0 1-8 0" />
				</svg>
			</div>
			<div class="wedc-step__date" data-wedc-ordered-date>
				<?php echo esc_html( (string) $estimate['ordered_date'] ); ?>
			</div>
			<div class="wedc-step__label">
				<?php esc_html_e( 'Ordered', 'swift-delivery-date-for-woocommerce' ); ?>
			</div>
		</div>

		<!-- Step 2: Dispatched -->
		<div class="wedc-step wedc-step--mid" role="listitem">
			<div class="wedc-step__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M10 17h4V5H2v12h3" />
					<path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1" />
					<circle cx="7.5" cy="17.5" r="2.5" />
					<circle cx="17.5" cy="17.5" r="2.5" />
				</svg>
			</div>
			<div class="wedc-step__date" data-wedc-dispatch-date>
				<?php echo esc_html( (string) $estimate['dispatched_date'] ); ?>
			</div>
			<div class="wedc-step__label">
				<?php esc_html_e( 'Dispatched', 'swift-delivery-date-for-woocommerce' ); ?>
			</div>
		</div>

		<!-- Step 3: Estimated Delivery -->
		<div class="wedc-step wedc-step--final" role="listitem">
			<div class="wedc-step__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
					<polyline points="3.27 6.96 12 12.01 20.73 6.96" />
					<line x1="12" y1="22.08" x2="12" y2="12" />
				</svg>
			</div>
			<div class="wedc-step__date wedc-step__date--highlight" data-wedc-delivery-range>
				<?php echo esc_html( (string) $estimate['delivery_range_text'] ); ?>
			</div>
			<div class="wedc-step__label">
				<?php esc_html_e( 'Est. Delivery', 'swift-delivery-date-for-woocommerce' ); ?>
			</div>
		</div>
	</div>
</div>