<?php
/**
 * Cleanup plugin data when deleted from WordPress.
 *
 * @package SwiftDeliveryDate
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wedc_settings' );
delete_option( 'wedc_holidays' );