<?php

namespace EXT_PFAQ\Core;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

// require_once 'plugin-interface.php';


abstract class BasePlugin implements PluginInterface {
	protected $plugin_name;
	protected $version;

	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
	   
		$this->init_hooks();
	}

	protected function init_hooks() {
		add_action('plugins_loaded', array( $this, 'onPluginsLoaded' ));
		add_action('init', array( $this, 'onInit' ));
		add_action('wp_enqueue_scripts', array( $this, 'onEnqueueScripts' ));
		add_action('admin_enqueue_scripts', array( $this, 'onAdminEnqueueScripts' ));
		add_action('wp_head', array( $this, 'onWpHead' ));
		add_action('wp_footer', array( $this, 'onWpFooter' ));
		add_action('admin_menu', array( $this, 'onAdminMenu' ));
		add_action('admin_init', array( $this, 'onAdminInit' ));
		add_filter('the_content', array( $this, 'onTheContent' ));
		add_action('wp_ajax_custom_action', array( $this, 'onAjaxCustomAction' ));
		add_action('wp_ajax_nopriv_custom_action', array( $this, 'onAjaxCustomAction' ));
	}

	public function onActivate() {
		// Override this method in child class if needed
	}

	public function onDeactivate() {
		// Override this method in child class if needed
	}

	public function onPluginsLoaded() {
		// Override this method in child class if needed
	}

	public function onInit() {
		// Override this method in child class if needed
	}
 
	public function onEnqueueScripts() {
		// Override this method in child class if needed
	}

	public function onAdminEnqueueScripts() {
		// Override this method in child class if needed
	}

	public function onWpHead() {
		// Override this method in child class if needed
	}

	public function onWpFooter() {
		// Override this method in child class if needed
	}

	public function onAdminMenu() {
		// Override this method in child class if needed
	}

	public function onAdminInit() {
		// Override this method in child class if needed
	}

	public function onTheContent( $content ) {
		// Override this method in child class if needed
		return $content;
	}

	public function onAjaxCustomAction() {
		// Override this method in child class if needed
		wp_die();
	}

	protected function registerPostType( $post_type, $args ) {
		register_post_type($post_type, $args);
	}

	protected function registerTaxonomy( $taxonomy, $object_type, $args ) {
		register_taxonomy($taxonomy, $object_type, $args);
	}

	protected function addShortcode( $tag, $callback ) {
		add_shortcode($tag, $callback);
	}

	protected function getOption( $option_name, $default = false ) {
		return get_option($option_name, $default);
	}

	protected function updateOption( $option_name, $value ) {
		update_option($option_name, $value);
	}

	protected function deleteOption( $option_name ) {
		delete_option($option_name);
	}

	protected function addAction( $hook, $function_to_add, $priority = 10, $accepted_args = 1 ) {
		add_action($hook, $function_to_add, $priority, $accepted_args);
	}

	protected function addFilter( $tag, $function_to_add, $priority = 10, $accepted_args = 1 ) {
		add_filter($tag, $function_to_add, $priority, $accepted_args);
	}

	protected function loadTextDomain( $domain, $plugin_rel_path ) {
		load_plugin_textdomain($domain, false, $plugin_rel_path);
	}

   
	public function uninstall() {
		// Override this method in child class if needed
	}
}
