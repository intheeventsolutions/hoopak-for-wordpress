<?php
/**
 * The plugin's one saved option.
 *
 * @package Hoopak_Australian_Business_Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AUBIZCHAT_OPTION = 'aubizchat_settings';

/**
 * The saved settings, always complete and of the right types.
 *
 * @return array{link: string, show: bool, hide: string[]} The chatbot id, whether to show it, and the pages to hide it on.
 */
function aubizchat_settings() {
	$saved = get_option( AUBIZCHAT_OPTION );
	$saved = is_array( $saved ) ? $saved : array();
	$link  = isset( $saved['link'] ) && is_string( $saved['link'] ) ? $saved['link'] : '';
	$hide  = isset( $saved['hide'] ) && is_array( $saved['hide'] ) ? $saved['hide'] : array();
	return array(
		'link' => aubizchat_is_id( $link ) ? $link : '',
		'show' => ! isset( $saved['show'] ) || (bool) $saved['show'],
		'hide' => array_values( array_filter( $hide, 'is_string' ) ),
	);
}
