<?php

namespace EXT_PFAQ\Core;

/**
 * Plugn.json Json Parser
 *
 * @package FME\Core
 * @since 1.0.0
 */
class Plugin {
	
	/**
	 * Stores the plugin configuration.
	 *
	 * @var array|null
	 */
	private static $config = null;
	
	/**
	 * Get the plugin namespace.
	 *
	 * This method retrieves the namespace of the plugin from the plugin.json file.
	 * It performs the following steps:
	 * 1. Determines the plugin directory path.
	 * 2. Extracts the plugin name from the path.
	 * 3. Constructs the path to the plugin.json file.
	 * 4. Reads and parses the plugin.json file if it exists.
	 * 5. Retrieves the namespace from the parsed data.
	 * 6. Returns the namespace with a trailing backslash.
	 *
	 * @since 1.0.0
	 * @return string The plugin namespace.
	 */
	public static function namespace() {
		// Step 1 & 2: Get the plugin path and name
		$plugin_path = explode('/plugins/', __DIR__);
		$plugin_name = explode('/', end($plugin_path))[0];

		// Step 3: Initialize namespace and construct path to plugin.json
		$namespace = '';
		$namespace_file = WP_PLUGIN_DIR . '/' . $plugin_name . '/plugin.json';

		// Step 4 & 5: Read and parse plugin.json if it exists
		if (file_exists($namespace_file)) {
			$namespace_data = json_decode(file_get_contents($namespace_file), true);
			if (isset($namespace_data['namespace'])) {
				$namespace = $namespace_data['namespace'] . '\\';
			}
		}

		// Step 6: Return the namespace
		return $namespace;
	}


	public static function prefix() {
		return self::getConfig('prefix');
	}


	/**
	 * Get the plugin configuration.
	 *
	 * @since 1.0.0
	 * @param string|null $key Optional. The specific configuration key to retrieve.
	 * @return mixed|null The configuration value or null if not found.
	 */
	public static function getConfig( $key = null ) {
		if (null === self::$config) {
			$plugin_path = explode('/plugins/', __DIR__);
			$plugin_name = explode('/', end($plugin_path))[0];
			$config_file = WP_PLUGIN_DIR . '/' . $plugin_name . '/plugin.json';
			
			if (file_exists($config_file)) {
				self::$config = json_decode(file_get_contents($config_file), true);
			} else {
				self::$config = array();
			}
		}

		if (null === $key) {
			return self::$config;
		}

		return isset(self::$config[$key]) ? self::$config[$key] : null;
	}

	/**
	 * Get the plugin name.
	 *
	 * @since 1.0.0
	 * @return string The plugin name.
	 */
	public static function getPluginName() {
		$plugin_path = explode('/plugins/', __DIR__);
		return explode('/', end($plugin_path))[0];
	}

	/**
	 * Get the plugin path.
	 *
	 * @since 1.0.0
	 * @return string The full path to the plugin directory.
	 */
	public static function getPluginPath() {
		return WP_PLUGIN_DIR . '/' . self::getPluginName();
	}

	/**
	 * Get the plugin URL.
	 *
	 * @since 1.0.0
	 * @return string The URL to the plugin directory.
	 */
	public static function getPluginUrl() {
		return plugins_url('', self::getPluginPath() . '/plugin.php');
	}

	public static function getVersion() {
		return self::getConfig('version');
	}
}
