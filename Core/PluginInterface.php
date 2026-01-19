<?php

/**
 * Plugin Interface
 *
 * Defines the contract for plugin functionality and lifecycle hooks.
 */
namespace EXT_PFAQ\Core;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

interface PluginInterface {
	/**
	 * Hook for plugins_loaded action.
	 *
	 * @return void
	 */
	public function onPluginsLoaded();

	/**
	 * Hook for init action.
	 *
	 * @return void
	 */
	public function onInit();

	/**
	 * Hook for wp_enqueue_scripts action.
	 *
	 * @return void
	 */
	public function onEnqueueScripts();

	/**
	 * Hook for admin_enqueue_scripts action.
	 *
	 * @return void
	 */
	public function onAdminEnqueueScripts();

	/**
	 * Hook for wp_head action.
	 *
	 * @return void
	 */
	public function onWpHead();

	/**
	 * Hook for wp_footer action.
	 *
	 * @return void
	 */
	public function onWpFooter();

	/**
	 * Hook for admin_menu action.
	 *
	 * @return void
	 */
	public function onAdminMenu();

	/**
	 * Hook for admin_init action.
	 *
	 * @return void
	 */
	public function onAdminInit();

	/**
	 * Filter for the_content.
	 *
	 * @param string $content The post content
	 * @return string Modified content
	 */
	public function onTheContent( $content );

	/**
	 * Hook for AJAX custom actions.
	 *
	 * @return void
	 */
	public function onAjaxCustomAction();

	/**
	 * Plugin activation hook.
	 *
	 * @return void
	 */
	public function onActivate();

	/**
	 * Plugin deactivation hook.
	 *
	 * @return void
	 */
	public function onDeactivate();

	/**
	 * Plugin uninstall method.
	 *
	 * @return void
	 */
	public function uninstall();
}
