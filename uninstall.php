<?php
// Runs only when WordPress deletes the plugin from the Plugins screen.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'cccc_api_settings' );
delete_option( 'cccc_api_cache_ver' );

global $wpdb;
$like_a = $wpdb->esc_like( '_transient_cccc_api_' ) . '%';
$like_b = $wpdb->esc_like( '_transient_timeout_cccc_api_' ) . '%';
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like_a, $like_b ) );
