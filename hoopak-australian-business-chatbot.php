<?php
/**
 * Plugin Name:       Hoopak Australian Business Chatbot
 * Description:       Answer your customers' common questions on your website, day or night. Adds your Hoopak chatbot to every page.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Hoopak
 * Author URI:        https://hoopak.com.au/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hoopak-australian-business-chatbot
 *
 * @package Hoopak_Australian_Business_Chatbot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AUBIZCHAT_FILE', __FILE__ );

require_once __DIR__ . '/includes/contract.php';
require_once __DIR__ . '/includes/link.php';
require_once __DIR__ . '/includes/pages.php';
require_once __DIR__ . '/includes/options.php';
require_once __DIR__ . '/includes/frontend.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/settings.php';
}
