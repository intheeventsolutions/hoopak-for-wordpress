<?php
/**
 * Removes everything the plugin saved, when it is deleted.
 *
 * @package Hoopak_Australian_Business_Chatbot
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$aubizchat_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $aubizchat_sites as $aubizchat_site ) {
		switch_to_blog( $aubizchat_site );
		delete_option( 'aubizchat_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'aubizchat_settings' );
}
