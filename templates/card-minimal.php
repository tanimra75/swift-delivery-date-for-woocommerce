<?php
/**
 * Frontend Preset 1: Minimal Delivery Estimate Card.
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
?>
<div
	class="wedc-card wedc-card--minimal"
	style="--wedc-accent: <?php echo esc_attr( $accent_color ); ?>;"
	data-wedc-card="true"
	data-wedc-payload="<?php echo esc_attr( wp_json_encode( $js_payload ) ); ?>"
>
	<div class="wedc-card__row">
		<div class="wedc-card__icon" aria-hidden="true">
			<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
				<path d="M10 17h4V5H2v12h3" />
				<path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1" />
				<circle cx="7.5" cy="17.5" r="2.5" />
				<circle cx="17.5" cy="17.5" r="2.5" />
			</svg>
		</div>

		<div class="wedc-card__content">
			<div class="wedc-card__headline">
				<span class="wedc-card__label"><?php echo esc_html( $label_prefix ); ?></span>
				<strong class="wedc-card__date" data-wedc-delivery-range>
					<?php echo esc_html( (string) $estimate['delivery_range_text'] ); ?>
				</strong>
			</div>

			<div class="wedc-card__meta">
				<span class="wedc-card__dispatch">
					<?php
					printf(
						/* translators: %s: estimated dispatch date */
						esc_html__( 'Dispatches by %s', 'swift-delivery-date-for-woocommerce' ),
						'<span data-wedc-dispatch-date>' . esc_html( (string) $estimate['dispatched_date'] ) . '</span>'
					);
					?>
				</span>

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
		</div>
	</div>
</div>