<?php
/*
 * Plugin Name: Product FAQs and Questions
 * Description:WooCommerce FAQs plugin enables your customers to ask product related questions exactly from product pages. This plugin creates an FAQ   tab under each product page as well as a separate faqs page for store questions.
 * Author: Extendons
 * Version: 1.0.3
 * TextDomain: product-faqs-and-questions
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * WC requires at least: 4.0.0
 * WC tested up to: 9.*.*
 * Requires PHP: 7.4.0
 * Requires at least: 5.0
 * Tested up to: 6.*.*
*/

namespace EXT_PFAQ;

require_once 'Core/Autoloader.php';

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
* Plugin Constants Definition
* These constants are used throughout the plugin for file paths and URLs
*/
if (!defined('EXT_PFAQ_VERSION')) {
	define('EXT_PFAQ_VERSION', '1.0.0'); // Current plugin version
}
if (!defined('EXT_PFAQ_FILE')) {
	define('EXT_PFAQ_FILE', __FILE__); // Main plugin file path
}
if (!defined('EXT_PFAQ_PLUGIN_DIR')) {
	define('EXT_PFAQ_PLUGIN_DIR', plugin_dir_path(__FILE__)); // Plugin directory path
}
if (!defined('EXT_PFAQ_PLUGIN_URL')) {
	define('EXT_PFAQ_PLUGIN_URL', plugin_dir_url(__FILE__)); // Plugin directory URL
}
if (!defined('EXT_PFAQ_PLUGIN_BASENAME')) {
	define('EXT_PFAQ_PLUGIN_BASENAME', plugin_basename(__FILE__)); // Plugin base name
}
if (!defined('EXT_PFAQ_ASSETS_DIR')) {
	define('EXT_PFAQ_ASSETS_DIR', EXT_PFAQ_PLUGIN_DIR . 'assets/'); // Assets directory path
}
if (!defined('EXT_PFAQ_ASSETS_URL')) {
	define('EXT_PFAQ_ASSETS_URL', EXT_PFAQ_PLUGIN_URL . 'assets/'); // Assets directory URL
}
if (!defined('EXT_PFAQ_TEMPLATES_DIR')) {
	define('EXT_PFAQ_TEMPLATES_DIR', EXT_PFAQ_PLUGIN_DIR . 'templates/'); // Templates directory path
}
if (!defined('EXT_PFAQ_INCLUDES_DIR')) {
	define('EXT_PFAQ_INCLUDES_DIR', EXT_PFAQ_PLUGIN_DIR . 'includes/'); // Includes directory path
}
if (!defined('EXT_PFAQ_LANG_DIR')) {
	define('EXT_PFAQ_LANG_DIR', basename(EXT_PFAQ_PLUGIN_DIR) . '/languages/'); // Language files directory
}
if (!defined('EXT_PFAQ_TEXT_DOMAIN')) {
	define('EXT_PFAQ_TEXT_DOMAIN', 'product-faqs-and-questions'); // Plugin text domain
}
if (!defined('EXT_PFAQ_DEBUG_MODE')) {
	define('EXT_PFAQ_DEBUG_MODE', false); // Debug mode flag
}

/**
* Plugin Activation Handler
* 
* Performs necessary setup when the plugin is activated:
* - Creates required database tables
* - Sets default options
* 
* @since 1.0.0
* @return void
*/
function ext_product_faq_activate() {

	// Check if WooCommerce is installed and activated
	if (!class_exists('WooCommerce')) {
		deactivate_plugins(plugin_basename(__FILE__));
		wp_die('This plugin requires WooCommerce to be installed and activated.', 'Plugin Dependency Error', array( 'back_link' => true ));
	}
}

// Register WordPress hooks for plugin lifecycle management
register_activation_hook(__FILE__, 'EXT_PFAQ\\ext_product_faq_activate');
// register_deactivation_hook(__FILE__, 'EXT_PFAQ\\ext_product_faq_deactivate');

/**
* Plugin Deactivation Handler
* 
* Cleanup operations when the plugin is deactivated:
* - Removes scheduled tasks
* - Performs cleanup operations
* 
* @since 1.0.0
* @return void
*/
function ext_product_faq_deactivate() {
	// Clear any scheduled hooks
	App\Plugin::onDeactivate();
}
add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), 'EXT_PFAQ\\ext_pfaq_settings_link' );


	/**
		 * Function to add custom columns in plugin action links (i.e. Activate or Delete)
		 * 
		 * @return array of links
		 */
function ext_pfaq_settings_link( $links ) {
		
	$settings_link = '<a href="' . esc_url(admin_url('admin.php?page=wc-settings&tab=extfaq_product_question')) . '">Settings</a>';
	array_unshift($links, $settings_link);
	return $links;
}


/**
* Initialize the plugin
* Boot the main plugin class and start the application
*/

// $exp = new \FME_SASC\App\Backend\SettingsExp();
// die();

$ext_pfaq_plugin = App\Plugin::boot();
