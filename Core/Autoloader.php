<?php
 
namespace EXT_PFAQ\Core;

require_once 'Plugin.php';
/**
 * Autoloader class for automatically loading classes.
 *
 * This class provides methods to register an autoloader and load classes
 * based on their namespace and file structure.
 *
 * @package FME\Core
 * @since 1.0.0
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 *
	 * @since 1.0.0
	 * @return void
	 */ 
	public static function register() {
		spl_autoload_register(array( self::class, 'autoload' ));
	}

	/**
	 * Autoload the given class.
	 *
	 * @since 1.0.0
	 * @param string $class The fully-qualified class name.
	 * @return void
	 */
	public static function autoload( $class ) {
		// echo "<br/> : Class to be loade : $class <br/>";
		// Overall objective: Autoload classes based on their namespace and file structure
		
	  
		// Step 1: Set up base directory and determine plugin information
		$base_dir = __DIR__ . '/';
		$plugin_path = explode('/plugins/', __DIR__);
		$plugin_name = explode('/', end($plugin_path))[0];
		
		
		   
		// Example: 
		// __DIR__ = '/var/www/html/wp-content/plugins/lucky-draw-for-woocommerce/Core'
		// $plugin_path = array('var/www/html/wp-content', 'lucky-draw-for-woocommerce/Core')
		// $plugin_name = 'lucky-draw-for-woocommerce'

		// Step 2: Determine the prefix and base directory based on the class namespace
		if (strpos($class, 'EXT_PFAQ\\Core\\') === 0) {
			// For Core classes
			$prefix = 'EXT_PFAQ\\Core\\';
			$base_dir = WP_PLUGIN_DIR . '/' . $plugin_name . '/Core/';
		} else {
			// For other plugin-specific classes
			// $prefix = 'EXT_PFAQ\\' . Plugin::namespace();
			$prefix = '' . Plugin::namespace();
			$base_dir = WP_PLUGIN_DIR . '/' . $plugin_name . '/';
		}

		 
		
		// Example:
		// For a Core class (e.g., FME\Core\SomeClass):
		// $prefix = 'FME\Core\'
		// $base_dir = '/var/www/html/wp-content/plugins/lucky-draw-for-woocommerce/Core/'
		
		// For a plugin-specific class (e.g., FME\LuckyDraw\SomeClass):
		// $prefix = 'FME\LuckyDraw\'
		// $base_dir = '/var/www/html/wp-content/plugins/lucky-draw-for-woocommerce/'

		// Step 3: Check if the class uses the determined prefix
		$len = strlen($prefix);
		if (strncmp($prefix, $class, $len) !== 0) {
			// If not, exit the function as this class is not managed by this autoloader
			return;
		}
		
		// Example:
		// $class = 'FME\Core\SomeClass'
		// $prefix = 'FME\Core\'
		// $len = 9
		// strncmp($prefix, $class, $len) === 0, so continue

		// Step 4: Get the relative class name (remove the prefix)
		$relative_class = substr($class, $len);
		
		// Example:
		// $class = 'FME\Core\SomeClass'
		// $len = 9
		// $relative_class = 'SomeClass'

		// Step 5: Convert the relative class name to a file path
		$file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
		
		// echo "<br/> file path : ". $file;
		// Example:
		// $base_dir = '/var/www/html/wp-content/plugins/lucky-draw-for-woocommerce/Core/'
		// $relative_class = 'SomeClass'
		// $file = '/var/www/html/wp-content/plugins/lucky-draw-for-woocommerce/Core/SomeClass.php'

	   
		// Step 6: If the file exists, require it
		if (file_exists($file)) {
			require $file;
		}
		
		// Example:
		// If '/var/www/html/wp-content/plugins/lucky-draw-for-woocommerce/Core/SomeClass.php' exists,
		// it will be included and the class will be available for use
	}
}
// Register the autoloader
Autoloader::register();
