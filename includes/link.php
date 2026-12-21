<?php
/**
 * Finds the chatbot id in what the owner pasted: their chat link, their
 * website code, or the id itself.
 *
 * @package Hoopak_Australian_Business_Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a value is a chatbot id.
 *
 * @param string $value The value to check.
 * @return bool
 */
function aubizchat_is_id( $value ) {
	return strlen( $value ) <= AUBIZCHAT_ID_MAX
		&& 1 === preg_match( '#' . AUBIZCHAT_ID_PATTERN . '#D', $value );
}

/**
 * The chatbot id in the pasted text, or '' when there isn't one. Links and
 * code count only when they name our own address.
 *
 * @param string $typed What the owner pasted.
 * @return string
 */
function aubizchat_id_from( $typed ) {
	$typed = trim( $typed );
	if ( '' === $typed || strlen( $typed ) > 2000 ) {
		return '';
	}

	$host = preg_quote( (string) preg_replace( '#^https?://#', '', AUBIZCHAT_APP_ORIGIN ), '#' );
	$id   = $typed;
	if ( false !== strpos( $typed, '<' ) ) {
		// The website code: our script's address, and the id in data-bot.
		$ours = '#\ssrc\s*=\s*["\']?https?://' . $host . '/widget\.js["\'\s>?]#i';
		if ( ! preg_match( $ours, $typed ) || ! preg_match( '#\sdata-bot\s*=\s*["\']?([a-z0-9-]+)["\'\s>]#', $typed, $found ) ) {
			return '';
		}
		$id = $found[1];
	} elseif ( preg_match( '#^(?:https?://)?' . $host . '/c/([a-z0-9-]+)/?(?:[?\#].*)?$#iD', $typed, $found ) ) {
		$id = strtolower( $found[1] );
	}
	return aubizchat_is_id( $id ) ? $id : '';
}
