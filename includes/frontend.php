<?php
/**
 * Adds the chatbot's script to the website.
 *
 * @package Hoopak_Australian_Business_Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AUBIZCHAT_HANDLE = 'aubizchat-widget';

/**
 * Loads the chatbot, unless it isn't connected, is turned off or is hidden on
 * this page. Its colours and behaviour come from the owner's account.
 */
function aubizchat_enqueue() {
	$settings = aubizchat_settings();
	if ( '' === $settings['link'] || ! $settings['show'] ) {
		return;
	}
	$path = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	if ( aubizchat_page_listed( $path, $settings['hide'] ) ) {
		return;
	}
	wp_enqueue_script(
		AUBIZCHAT_HANDLE,
		AUBIZCHAT_APP_ORIGIN . '/widget.js',
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The service versions its own script.
		array(
			'strategy'  => 'async',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'aubizchat_enqueue' );

/**
 * Puts the chatbot's id on our script tag, where the script looks for it.
 *
 * @param string $tag    The script tag.
 * @param string $handle The script's handle.
 * @return string
 */
function aubizchat_script_tag( $tag, $handle ) {
	if ( AUBIZCHAT_HANDLE !== $handle ) {
		return $tag;
	}
	$html = new WP_HTML_Tag_Processor( $tag );
	if ( $html->next_tag( 'script' ) ) {
		$html->set_attribute( 'data-bot', aubizchat_settings()['link'] );
		// LiteSpeed Cache would otherwise merge the script into another file, where it can't read its id.
		$html->set_attribute( 'data-no-optimize', '1' );
	}
	return $html->get_updated_html();
}
add_filter( 'script_loader_tag', 'aubizchat_script_tag', 10, 2 );
