<?php
/**
 * Split-Screen SaaS Admin Settings Dashboard & Live Preview.
 *
 * @package SwiftDeliveryDate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wedc_days_of_week = array(
	0 => __( 'Sun', 'swift-delivery-date-for-woocommerce' ),
	1 => __( 'Mon', 'swift-delivery-date-for-woocommerce' ),
	2 => __( 'Tue', 'swift-delivery-date-for-woocommerce' ),
	3 => __( 'Wed', 'swift-delivery-date-for-woocommerce' ),
	4 => __( 'Thu', 'swift-delivery-date-for-woocommerce' ),
	5 => __( 'Fri', 'swift-delivery-date-for-woocommerce' ),
	6 => __( 'Sat', 'swift-delivery-date-for-woocommerce' ),
);

$wedc_color_swatches = array(
	'#0f766e' => __( 'Teal', 'swift-delivery-date-for-woocommerce' ),
	'#2563eb' => __( 'Royal Blue', 'swift-delivery-date-for-woocommerce' ),
	'#4f46e5' => __( 'Indigo', 'swift-delivery-date-for-woocommerce' ),
	'#059669' => __( 'Emerald', 'swift-delivery-date-for-woocommerce' ),
	'#e11d48' => __( 'Rose', 'swift-delivery-date-for-woocommerce' ),
	'#0f172a' => __( 'Slate', 'swift-delivery-date-for-woocommerce' ),
);

$wedc_clean_heading = rtrim( trim( $label_prefix ), ':' );
?>
<div class="wrap wedc-admin-wrap">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wedc-settings-form">
		<input type="hidden" name="action" value="wedc_save_settings" />
		<?php wp_nonce_field( 'wedc_save_settings', 'wedc_nonce' ); ?>

		<!-- Top Sticky Header -->
		<header class="wedc-admin-header">
			<div class="wedc-admin-header__brand">
				<div class="wedc-admin-logo" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<path d="M10 17h4V5H2v12h3" />
						<path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1" />
						<circle cx="7.5" cy="17.5" r="2.5" />
						<circle cx="17.5" cy="17.5" r="2.5" />
					</svg>
				</div>
				<div>
					<div class="wedc-admin-title-row">
						<h1><?php esc_html_e( 'Swift Delivery Date', 'swift-delivery-date-for-woocommerce' ); ?></h1>
						<span class="wedc-badge">v<?php echo esc_html( WEDC_VERSION ); ?></span>
					</div>
					<p class="wedc-admin-subtitle">
						<?php
						printf(
							/* translators: %s: WordPress store timezone string */
							esc_html__( 'Store Timezone: %s (Configure in Settings → General)', 'swift-delivery-date-for-woocommerce' ),
							'<strong>' . esc_html( $timezone_label ? $timezone_label : 'UTC' ) . '</strong>'
						);
						?>
					</p>
				</div>
			</div>

			<div class="wedc-admin-header__actions">
				<button type="submit" class="wedc-btn wedc-btn--primary">
					<?php esc_html_e( 'Save Changes', 'swift-delivery-date-for-woocommerce' ); ?>
				</button>
			</div>
		</header>

		<?php if ( $saved_notice ) : ?>
			<div class="wedc-toast" role="status">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
					<polyline points="22 4 12 14.01 9 11.01" />
				</svg>
				<span><?php esc_html_e( 'Settings saved successfully. Your storefront delivery estimates are updated.', 'swift-delivery-date-for-woocommerce' ); ?></span>
			</div>
		<?php endif; ?>

		<!-- Split-Screen Main Layout -->
		<div class="wedc-admin-grid">
			<!-- Left Column: Settings Panels -->
			<div class="wedc-admin-panels">

				<!-- Panel 1: Delivery Schedule -->
				<section class="wedc-panel">
					<div class="wedc-panel__head">
						<h2><?php esc_html_e( '1. Delivery Schedule & Cut-off', 'swift-delivery-date-for-woocommerce' ); ?></h2>
						<label class="wedc-switch" title="<?php esc_attr_e( 'Enable or disable storefront delivery cards', 'swift-delivery-date-for-woocommerce' ); ?>">
							<input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?> data-wedc-input="enabled" />
							<span class="wedc-switch__track"></span>
							<span class="wedc-switch__label"><?php esc_html_e( 'Enabled', 'swift-delivery-date-for-woocommerce' ); ?></span>
						</label>
					</div>

					<div class="wedc-panel__body">
						<div class="wedc-field-row wedc-field-row--3">
							<div class="wedc-field">
								<label for="wedc-processing-days"><?php esc_html_e( 'Processing Days', 'swift-delivery-date-for-woocommerce' ); ?></label>
								<input
									type="number"
									id="wedc-processing-days"
									name="processing_days"
									min="0"
									max="30"
									value="<?php echo esc_attr( (string) $settings['processing_days'] ); ?>"
									data-wedc-input="processing_days"
								/>
								<span class="wedc-help"><?php esc_html_e( 'Business days to pack & dispatch', 'swift-delivery-date-for-woocommerce' ); ?></span>
							</div>

							<div class="wedc-field">
								<label for="wedc-transit-min"><?php esc_html_e( 'Transit Min Days', 'swift-delivery-date-for-woocommerce' ); ?></label>
								<input
									type="number"
									id="wedc-transit-min"
									name="transit_min_days"
									min="0"
									max="60"
									value="<?php echo esc_attr( (string) $settings['transit_min_days'] ); ?>"
									data-wedc-input="transit_min_days"
								/>
								<span class="wedc-help"><?php esc_html_e( 'Fastest courier shipping days', 'swift-delivery-date-for-woocommerce' ); ?></span>
							</div>

							<div class="wedc-field">
								<label for="wedc-transit-max"><?php esc_html_e( 'Transit Max Days', 'swift-delivery-date-for-woocommerce' ); ?></label>
								<input
									type="number"
									id="wedc-transit-max"
									name="transit_max_days"
									min="0"
									max="90"
									value="<?php echo esc_attr( (string) $settings['transit_max_days'] ); ?>"
									data-wedc-input="transit_max_days"
								/>
								<span class="wedc-help"><?php esc_html_e( 'Maximum courier shipping days', 'swift-delivery-date-for-woocommerce' ); ?></span>
							</div>
						</div>

						<div class="wedc-field-row wedc-field-row--2">
							<div class="wedc-field">
								<label for="wedc-cutoff-time"><?php esc_html_e( 'Daily Cut-off Time', 'swift-delivery-date-for-woocommerce' ); ?></label>
								<input
									type="time"
									id="wedc-cutoff-time"
									name="cutoff_time"
									value="<?php echo esc_attr( (string) $settings['cutoff_time'] ); ?>"
									data-wedc-input="cutoff_time"
								/>
								<span class="wedc-help"><?php esc_html_e( 'Orders placed at or after this time shift to the next working day.', 'swift-delivery-date-for-woocommerce' ); ?></span>
							</div>

							<div class="wedc-field wedc-field--toggle-box">
								<label class="wedc-switch wedc-switch--block">
									<input type="checkbox" name="count_order_day" value="1" <?php checked( ! empty( $settings['count_order_day'] ) ); ?> data-wedc-input="count_order_day" />
									<span class="wedc-switch__track"></span>
									<span class="wedc-switch__text">
										<strong><?php esc_html_e( 'Count Order Day as Day 1', 'swift-delivery-date-for-woocommerce' ); ?></strong>
										<small><?php esc_html_e( 'Enable if orders before cut-off begin processing the same day.', 'swift-delivery-date-for-woocommerce' ); ?></small>
									</span>
								</label>
							</div>
						</div>

						<div class="wedc-field">
							<label><?php esc_html_e( 'Non-Working Weekend Days', 'swift-delivery-date-for-woocommerce' ); ?></label>
							<div class="wedc-day-pills">
								<?php foreach ( $wedc_days_of_week as $wedc_day_num => $wedc_day_label ) : ?>
									<label class="wedc-day-pill">
										<input
											type="checkbox"
											name="weekend_days[]"
											value="<?php echo esc_attr( (string) $wedc_day_num ); ?>"
											<?php checked( in_array( $wedc_day_num, (array) $settings['weekend_days'], true ) ); ?>
											data-wedc-input="weekend_days"
										/>
										<span><?php echo esc_html( $wedc_day_label ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<span class="wedc-help"><?php esc_html_e( 'Selected days are automatically skipped during processing and transit calculations.', 'swift-delivery-date-for-woocommerce' ); ?></span>
						</div>
					</div>
				</section>

				<!-- Panel 2: Design & Placement -->
				<section class="wedc-panel">
					<div class="wedc-panel__head">
						<h2><?php esc_html_e( '2. Design, Labels & Placement', 'swift-delivery-date-for-woocommerce' ); ?></h2>
					</div>

					<div class="wedc-panel__body">
						<div class="wedc-field">
							<label><?php esc_html_e( 'Card Preset Style', 'swift-delivery-date-for-woocommerce' ); ?></label>
							<div class="wedc-preset-grid">
								<label class="wedc-preset-option">
									<input
										type="radio"
										name="template_style"
										value="timeline"
										<?php checked( 'timeline', $settings['template_style'] ); ?>
										data-wedc-input="template_style"
									/>
									<span class="wedc-preset-card">
										<strong><?php esc_html_e( '3-Step Visual Timeline', 'swift-delivery-date-for-woocommerce' ); ?></strong>
										<small><?php esc_html_e( 'Ordered → Dispatched → Est. Delivery tracker with countdown header.', 'swift-delivery-date-for-woocommerce' ); ?></small>
									</span>
								</label>

								<label class="wedc-preset-option">
									<input
										type="radio"
										name="template_style"
										value="minimal"
										<?php checked( 'minimal', $settings['template_style'] ); ?>
										data-wedc-input="template_style"
									/>
									<span class="wedc-preset-card">
										<strong><?php esc_html_e( 'Minimal Delivery Card', 'swift-delivery-date-for-woocommerce' ); ?></strong>
										<small><?php esc_html_e( 'Compact single-row card with truck icon, date range & timer pill.', 'swift-delivery-date-for-woocommerce' ); ?></small>
									</span>
								</label>
							</div>
						</div>

						<div class="wedc-field-row wedc-field-row--2">
							<div class="wedc-field">
								<label for="wedc-accent-color"><?php esc_html_e( 'Accent Color', 'swift-delivery-date-for-woocommerce' ); ?></label>
								<div class="wedc-color-control">
									<input
										type="color"
										id="wedc-accent-color"
										name="accent_color"
										value="<?php echo esc_attr( $accent_color ); ?>"
										data-wedc-input="accent_color"
									/>
									<input
										type="text"
										class="wedc-color-hex"
										value="<?php echo esc_attr( $accent_color ); ?>"
										maxlength="7"
										aria-label="<?php esc_attr_e( 'Accent Hex Code', 'swift-delivery-date-for-woocommerce' ); ?>"
										data-wedc-color-hex
									/>
									<div class="wedc-swatches">
										<?php foreach ( $wedc_color_swatches as $wedc_hex => $wedc_name ) : ?>
											<button
												type="button"
												class="wedc-swatch"
												style="background-color: <?php echo esc_attr( $wedc_hex ); ?>;"
												title="<?php echo esc_attr( $wedc_name ); ?>"
												data-wedc-swatch="<?php echo esc_attr( $wedc_hex ); ?>"
											></button>
										<?php endforeach; ?>
									</div>
								</div>
							</div>

							<div class="wedc-field">
								<label for="wedc-display-position"><?php esc_html_e( 'Product Page Position', 'swift-delivery-date-for-woocommerce' ); ?></label>
								<select id="wedc-display-position" name="display_position" data-wedc-input="display_position">
									<option value="after_cart" <?php selected( 'after_cart', $settings['display_position'] ); ?>>
										<?php esc_html_e( 'After Add to Cart Button (Recommended)', 'swift-delivery-date-for-woocommerce' ); ?>
									</option>
									<option value="before_cart" <?php selected( 'before_cart', $settings['display_position'] ); ?>>
										<?php esc_html_e( 'Before Add to Cart Button', 'swift-delivery-date-for-woocommerce' ); ?>
									</option>
									<option value="summary_25" <?php selected( 'summary_25', $settings['display_position'] ); ?>>
										<?php esc_html_e( 'Below Product Short Description', 'swift-delivery-date-for-woocommerce' ); ?>
									</option>
								</select>
							</div>
						</div>

						<div class="wedc-field-row wedc-field-row--2">
							<div class="wedc-field">
								<label for="wedc-label-prefix"><?php esc_html_e( 'Delivery Heading / Prefix', 'swift-delivery-date-for-woocommerce' ); ?></label>
								<input
									type="text"
									id="wedc-label-prefix"
									name="label_prefix"
									value="<?php echo esc_attr( $label_prefix ); ?>"
									data-wedc-input="label_prefix"
								/>
							</div>

							<div class="wedc-field">
								<label for="wedc-countdown-prefix"><?php esc_html_e( 'Countdown Text Prefix', 'swift-delivery-date-for-woocommerce' ); ?></label>
								<input
									type="text"
									id="wedc-countdown-prefix"
									name="countdown_prefix"
									value="<?php echo esc_attr( $countdown_prefix ); ?>"
									data-wedc-input="countdown_prefix"
								/>
							</div>
						</div>

						<div class="wedc-field">
							<label class="wedc-switch wedc-switch--block">
								<input type="checkbox" name="show_countdown" value="1" <?php checked( ! empty( $settings['show_countdown'] ) ); ?> data-wedc-input="show_countdown" />
								<span class="wedc-switch__track"></span>
								<span class="wedc-switch__text">
									<strong><?php esc_html_e( 'Show Live Order Cut-off Countdown', 'swift-delivery-date-for-woocommerce' ); ?></strong>
									<small><?php esc_html_e( 'Displays a real-time ticking timer until the next daily cut-off.', 'swift-delivery-date-for-woocommerce' ); ?></small>
								</span>
							</label>
						</div>
					</div>
				</section>

				<!-- Panel 3: Integration & Performance -->
				<section class="wedc-panel">
					<div class="wedc-panel__head">
						<h2><?php esc_html_e( '3. Orders, Caching & Shortcode', 'swift-delivery-date-for-woocommerce' ); ?></h2>
					</div>

					<div class="wedc-panel__body">
						<div class="wedc-field">
							<label class="wedc-switch wedc-switch--block">
								<input type="checkbox" name="save_order_snapshot" value="1" <?php checked( ! empty( $settings['save_order_snapshot'] ) ); ?> />
								<span class="wedc-switch__track"></span>
								<span class="wedc-switch__text">
									<strong><?php esc_html_e( 'Save Delivery Snapshot on Orders (HPOS Safe)', 'swift-delivery-date-for-woocommerce' ); ?></strong>
									<small><?php esc_html_e( 'Stores the exact estimated delivery window on each new WooCommerce order.', 'swift-delivery-date-for-woocommerce' ); ?></small>
								</span>
							</label>
						</div>

						<div class="wedc-field">
							<label class="wedc-switch wedc-switch--block">
								<input type="checkbox" name="cache_mode" value="1" <?php checked( ! empty( $settings['cache_mode'] ) ); ?> />
								<span class="wedc-switch__track"></span>
								<span class="wedc-switch__text">
									<strong><?php esc_html_e( 'Cache Compatibility Mode (REST API Sync)', 'swift-delivery-date-for-woocommerce' ); ?></strong>
									<small><?php esc_html_e( 'Enable if you use full-page caching (WP Rocket, LiteSpeed, Cloudflare) to refresh estimates dynamically.', 'swift-delivery-date-for-woocommerce' ); ?></small>
								</span>
							</label>
						</div>

						<div class="wedc-shortcode-box">
							<div>
								<strong><?php esc_html_e( 'Block Theme / Page Builder Shortcode', 'swift-delivery-date-for-woocommerce' ); ?></strong>
								<p><?php esc_html_e( 'Use this shortcode anywhere inside Elementor, Bricks, or WooCommerce Block templates.', 'swift-delivery-date-for-woocommerce' ); ?></p>
							</div>
							<div class="wedc-shortcode-copy">
								<code id="wedc-shortcode-code">[swift_delivery_date]</code>
								<button type="button" class="wedc-btn wedc-btn--ghost" data-wedc-copy="[swift_delivery_date]">
									<?php esc_html_e( 'Copy', 'swift-delivery-date-for-woocommerce' ); ?>
								</button>
							</div>
						</div>
					</div>
				</section>

				<div class="wedc-bottom-save">
					<button type="submit" class="wedc-btn wedc-btn--primary">
						<?php esc_html_e( 'Save Changes', 'swift-delivery-date-for-woocommerce' ); ?>
					</button>
				</div>
			</div>

			<!-- Right Column: Sticky Real-Time Live Preview -->
			<aside class="wedc-preview-column">
				<div class="wedc-preview-shell">
					<div class="wedc-preview-shell__bar">
						<span class="wedc-preview-dots" aria-hidden="true"><i></i><i></i><i></i></span>
						<span class="wedc-preview-shell__label"><?php esc_html_e( 'Live Storefront Preview', 'swift-delivery-date-for-woocommerce' ); ?></span>
						<span class="wedc-preview-status" data-wedc-preview-status>
							<?php echo ! empty( $settings['enabled'] ) ? esc_html__( 'Active', 'swift-delivery-date-for-woocommerce' ) : esc_html__( 'Paused', 'swift-delivery-date-for-woocommerce' ); ?>
						</span>
					</div>

					<div class="wedc-preview-canvas">
						<div class="wedc-mock-product">
							<div class="wedc-mock-product__title"><?php esc_html_e( 'Classic Cotton Hoodie', 'swift-delivery-date-for-woocommerce' ); ?></div>
							<div class="wedc-mock-product__price">$45.00</div>
							<div class="wedc-mock-product__cta">
								<span class="wedc-mock-qty">1</span>
								<span class="wedc-mock-btn"><?php esc_html_e( 'Add to cart', 'swift-delivery-date-for-woocommerce' ); ?></span>
							</div>
						</div>

						<!-- Preview Variant A: 3-Step Timeline -->
						<div
							class="wedc-preview-slot <?php echo ( 'timeline' !== $settings['template_style'] ) ? 'wedc-preview-hidden' : ''; ?>"
							data-wedc-preview-style="timeline"
						>
							<div class="wedc-card wedc-card--timeline" style="--wedc-accent: <?php echo esc_attr( $accent_color ); ?>;" data-wedc-preview-card>
								<div class="wedc-timeline-header">
									<div class="wedc-timeline-header__title">
										<span class="wedc-timeline-header__dot"></span>
										<span data-wedc-preview-heading><?php echo esc_html( '' !== $wedc_clean_heading ? $wedc_clean_heading : 'Estimated Delivery' ); ?></span>
									</div>
									<span class="wedc-card__countdown-pill <?php echo empty( $settings['show_countdown'] ) ? 'wedc-preview-hidden' : ''; ?>" data-wedc-preview-countdown-wrap>
										<span class="wedc-card__pulse"></span>
										<span data-wedc-preview-countdown-prefix><?php echo esc_html( $countdown_prefix ); ?></span>
										<strong class="wedc-card__countdown-time" data-wedc-preview-countdown><?php echo esc_html( $initial_countdown ); ?></strong>
									</span>
								</div>

								<div class="wedc-timeline">
									<div class="wedc-step wedc-step--active">
										<div class="wedc-step__icon">
											<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
												<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
												<line x1="3" y1="6" x2="21" y2="6" />
												<path d="M16 10a4 4 0 0 1-8 0" />
											</svg>
										</div>
										<div class="wedc-step__date" data-wedc-preview-ordered><?php echo esc_html( (string) $estimate['ordered_date'] ); ?></div>
										<div class="wedc-step__label"><?php esc_html_e( 'Ordered', 'swift-delivery-date-for-woocommerce' ); ?></div>
									</div>

									<div class="wedc-step wedc-step--mid">
										<div class="wedc-step__icon">
											<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
												<path d="M10 17h4V5H2v12h3" />
												<path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1" />
												<circle cx="7.5" cy="17.5" r="2.5" />
												<circle cx="17.5" cy="17.5" r="2.5" />
											</svg>
										</div>
										<div class="wedc-step__date" data-wedc-preview-dispatched><?php echo esc_html( (string) $estimate['dispatched_date'] ); ?></div>
										<div class="wedc-step__label"><?php esc_html_e( 'Dispatched', 'swift-delivery-date-for-woocommerce' ); ?></div>
									</div>

									<div class="wedc-step wedc-step--final">
										<div class="wedc-step__icon">
											<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
												<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
												<polyline points="3.27 6.96 12 12.01 20.73 6.96" />
												<line x1="12" y1="22.08" x2="12" y2="12" />
											</svg>
										</div>
										<div class="wedc-step__date wedc-step__date--highlight" data-wedc-preview-range><?php echo esc_html( (string) $estimate['delivery_range_text'] ); ?></div>
										<div class="wedc-step__label"><?php esc_html_e( 'Est. Delivery', 'swift-delivery-date-for-woocommerce' ); ?></div>
									</div>
								</div>
							</div>
						</div>

						<!-- Preview Variant B: Minimal Card -->
						<div
							class="wedc-preview-slot <?php echo ( 'minimal' !== $settings['template_style'] ) ? 'wedc-preview-hidden' : ''; ?>"
							data-wedc-preview-style="minimal"
						>
							<div class="wedc-card wedc-card--minimal" style="--wedc-accent: <?php echo esc_attr( $accent_color ); ?>;" data-wedc-preview-card>
								<div class="wedc-card__row">
									<div class="wedc-card__icon">
										<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
											<path d="M10 17h4V5H2v12h3" />
											<path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5v8h1" />
											<circle cx="7.5" cy="17.5" r="2.5" />
											<circle cx="17.5" cy="17.5" r="2.5" />
										</svg>
									</div>
									<div class="wedc-card__content">
										<div class="wedc-card__headline">
											<span class="wedc-card__label" data-wedc-preview-label><?php echo esc_html( $label_prefix ); ?></span>
											<strong class="wedc-card__date" data-wedc-preview-range><?php echo esc_html( (string) $estimate['delivery_range_text'] ); ?></strong>
										</div>
										<div class="wedc-card__meta">
											<span class="wedc-card__dispatch">
												<?php esc_html_e( 'Dispatches by', 'swift-delivery-date-for-woocommerce' ); ?>
												<span data-wedc-preview-dispatched><?php echo esc_html( (string) $estimate['dispatched_date'] ); ?></span>
											</span>
											<span class="wedc-card__countdown-pill <?php echo empty( $settings['show_countdown'] ) ? 'wedc-preview-hidden' : ''; ?>" data-wedc-preview-countdown-wrap>
												<span class="wedc-card__pulse"></span>
												<span data-wedc-preview-countdown-prefix><?php echo esc_html( $countdown_prefix ); ?></span>
												<strong class="wedc-card__countdown-time" data-wedc-preview-countdown><?php echo esc_html( $initial_countdown ); ?></strong>
											</span>
										</div>
									</div>
								</div>
							</div>
						</div>

						<p class="wedc-preview-note">
							<?php esc_html_e( 'Instant visual preview. Storefront calculations always run authoritatively via PHP in your store timezone.', 'swift-delivery-date-for-woocommerce' ); ?>
						</p>
					</div>
				</div>
			</aside>
		</div>
	</form>
</div>