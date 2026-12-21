<?php
/**
 * The pages the chatbot is hidden on. The rules are the same as the ones for
 * pages in the owner's account, and tests/unit.php checks that they agree.
 *
 * A page is kept as a path, such as "/blog". It covers its own page and every
 * page under it. The home page, "/", covers only itself.
 *
 * @package Hoopak_Australian_Business_Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A path in lower case, with no query, index file or trailing slash.
 *
 * @param string $path The path.
 * @return string
 */
function aubizchat_tidy_path( $path ) {
	$path = strtolower( '/' . preg_replace( '/[?#].*$/s', '', $path ) );
	$path = preg_replace( '#/{2,}#', '/', $path );
	$path = preg_replace( '#/index\.(html?|php)$#D', '', $path );
	$path = rtrim( $path, '/' );
	return '' === $path ? '/' : $path;
}

/**
 * The path to keep for what the owner typed, or null when it isn't a page.
 *
 * @param string $typed A path or a full address.
 * @return string|null
 */
function aubizchat_page_path( $typed ) {
	$text = trim( $typed );
	if ( '' === $text || preg_match( '/\s/', $text ) ) {
		return null;
	}
	$text = preg_replace( '#^https?://#i', '', $text );
	if ( '/' !== substr( $text, 0, 1 ) ) {
		// A website name before the first slash is dropped.
		$slash = strpos( $text, '/' );
		$first = false === $slash ? $text : substr( $text, 0, $slash );
		if ( false !== strpos( $first, '.' ) && ! preg_match( '/\.(html?|php)$/iD', $first ) ) {
			$text = false === $slash ? '/' : substr( $text, $slash );
		}
	}
	$path = aubizchat_tidy_path( $text );
	$ok   = strlen( $path ) <= AUBIZCHAT_PAGE_MAX && preg_match( '#' . AUBIZCHAT_PAGE_PATTERN . '#D', $path );
	return $ok ? $path : null;
}

/**
 * Whether a page is covered by one of the kept paths.
 *
 * @param string   $path  The page being opened.
 * @param string[] $pages The kept paths.
 * @return bool
 */
function aubizchat_page_listed( $path, $pages ) {
	$here = aubizchat_tidy_path( $path );
	foreach ( $pages as $page ) {
		if ( $here === $page || ( '/' !== $page && 0 === strpos( $here, $page . '/' ) ) ) {
			return true;
		}
	}
	return false;
}
