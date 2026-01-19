<?php

namespace EXT_PFAQ\App\Models;

/**
 * Settings class for managing plugin configuration
 * 
 * This class handles all plugin settings operations including:
 * - Loading settings from WordPress options table
 * - Providing default settings when none exist
 * - Implementing singleton pattern for settings management
 * - Validating and sanitizing setting values
 * 
 * The class uses WordPress options API to persist settings and
 * provides methods to access and modify individual setting values.
 * It implements singleton pattern to ensure only one instance exists
 * throughout the application lifecycle.
 * 
 * Settings are stored in WordPress options table under the key
 * defined by EXT_PRODUCT_FAQ_SETTINGS constant.
 * 
 * Default values are loaded from the Defaults class to maintain
 * consistency across the plugin.
 * 
 * @package EXT_PFAQ
 * @subpackage App\Backend
 */

class Settings {
	/**
	* Stores the plugin settings array
	 *
	* @var array
	*/
	private $settings;

	/**
	* Singleton instance of this class
	 *
	* @var Settings|null
	*/
	private static $instance = null;

	/**
	* Default settings loaded from Defaults class
	 *
	* @var array 
	*/
	// private $plugin_default_settings =  \FME_SASC\App\Defaults::Settings;
	
	private $plugin_default_settings;

	/**
	* Option name used to store settings in WordPress database
	*/
	public const EXT_PRODUCT_FAQ_SETTINGS = 'ext_product_faq_settings';


	/**
	* Private constructor to prevent direct instantiation
	* Loads settings from WP options, falls back to defaults if none exist
	*/
	private function __construct() {

		// $this->plugin_default_settings = $fme_sacs_settings;
		$this->settings = get_option( self::EXT_PRODUCT_FAQ_SETTINGS , $this->getDefaultSettings());

		if (!$this->settings) {
			$this->settings = $this->getDefaultSettings();
			// update_option( self::EXT_PRODUCT_FAQ_SETTINGS, $this->settings);
		}
	}

	/**
	* Static method to get plugin settings
	* Retrieves settings from WP options or creates new instance with defaults
	* 
	* @return array Plugin settings array
	*/
	public static function getSettings() {

		$settings = get_option(self::EXT_PRODUCT_FAQ_SETTINGS);
		
		if (!$settings) {
			$settings = ( new self() )->getDefaultSettings();
		}
		return $settings;
	}   

	public static function getRenderableSettings() {
	
		require_once EXT_PFAQ_PLUGIN_DIR . 'App/Defaults.php';
		// $settings = get_option(self::EXT_PRODUCT_FAQ_SETTINGS);
		$settings = static::getSettings();
 
		$renderableSettings = \EXT_PFAQ\App\getRenderableSettings( $settings );

		return $renderableSettings;
	}

	/**
	* Gets singleton instance of Settings class
	* Creates new instance if one doesn't exist yet
	* 
	* @return Settings Singleton instance
	*/
	public static function getInstance() {

		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	* Resets all plugin settings back to default values
	* Updates WP option with default settings array
	*/
	public static function restoreDefaultSettings() {
		update_option( self::EXT_PRODUCT_FAQ_SETTINGS, self::getInstance()->getDefaultSettings());
	}

	/**
	* Gets the default settings array
	* 
	* @return array Default plugin settings
	*/
	public function getDefaultSettings() {
		require_once EXT_PFAQ_PLUGIN_DIR . 'App/Defaults.php';
		$this->plugin_default_settings = \EXT_PFAQ\App\getDefaultsValues();
		return $this->plugin_default_settings;
	}

	/**
	* Saves current settings to WordPress options table
	* 
	* @return bool True if settings were saved successfully
	*/
	public function saveSettings() {
		return update_option( self::EXT_PRODUCT_FAQ_SETTINGS, $this->settings);
	}

	/**
	* Gets complete settings array
	* 
	* @return array All plugin settings
	*/
	public function getAllSettings() {
		return $this->settings;
	}

	/**
	 * Updates settings for a specific section with new data
	 * Recursively traverses the settings array to update matching values
	 *
	 * @param string $section The settings section to update
	 * @param array $data The new data to update the section with
	 * @return bool True if settings were saved successfully
	 */
	public function updateSection( $section, $data ) {
		 
		// // Get the current settings for the specified section
		// $settings = $this->settings[$section];
		
		// // Define recursive closure to update nested settings
		// $updateSettings = function ( &$settings, $data ) use ( &$updateSettings ) {
		//  foreach ($data as $key => $value) {
		//      // Check if key exists in settings
		//      if (isset($settings[$key])) {
		//          // Recursively update nested arrays
		//          if (is_array($settings[$key]) && is_array($value)) {
		//              $updateSettings($settings[$key], $value);
		//          } else {
		//              // Update value for non-array settings
		//              $settings[$key]['value'] = $value;
		//          }
		//      }
		//  } 
		// };
		
		// // Update the settings with new data
		// $updateSettings($settings, $data);
		
		// Store updated settings back in main settings array
		// $this->settings[$section] = $settings;



		$this->settings[$section] = $data;

		// echo "<pre>";
		// print_r($this->settings);
		// echo "</pre>";
		// die();
		 
		// Save updated settings to database
		return $this->saveSettings();
	}

	/**
	 * Updates settings for a specific section with new data
	 * Recursively traverses the settings array to update matching values
	 *
	 * @param string $section The settings section to update
	 * @param array $data The new data to update the section with
	 * @return bool True if settings were saved successfully
	 */
	public function updateSection__( $section, $data ) {
  
		 
		// Get the current settings for the specified section
		$settings = $this->settings[$section];
		
		// Define recursive closure to update nested settings
		$updateSettings = function ( &$settings, $data ) use ( &$updateSettings ) {
			foreach ($data as $key => $value) {
				// Check if key exists in settings
				if (isset($settings[$key])) {
					// Recursively update nested arrays
					if (is_array($settings[$key]) && is_array($value)) {
						$updateSettings($settings[$key], $value);
					} else {
						// Update value for non-array settings
						$settings[$key]['value'] = $value;
					}
				}
			} 
		};
		
		// Update the settings with new data
		$updateSettings($settings, $data);
		
		// Store updated settings back in main settings array
		$this->settings[$section] = $settings;

		// echo "<pre>";
		// print_r($this->settings);
		// echo "</pre>";
		// die();
		 
		// Save updated settings to database
		return $this->saveSettings();
	}


	/**
	 * Updates settings for a specific section with new data
	 * Recursively traverses the settings array to update matching values
	 *
	 * @param string $section The settings section to update
	 * @param array $data The new data to update the section with
	 * @return bool True if settings were saved successfully
	 */
	public function updateSection_for_whole_settings( $section, $data ) {
  
		// echo "<pre>";
		// // print_r($this->plugin_settings);
		// print_r( [
		//  $section => $data 
		// ] );
		// echo "</pre>";
		// die();
		// Get the current settings for the specified section
		$settings = $this->settings[$section];
		
		// Define recursive closure to update nested settings
		$updateSettings = function ( &$settings, $data ) use ( &$updateSettings ) {
			foreach ($data as $key => $value) {
				// Check if key exists in settings
				if (isset($settings[$key])) {
					// Recursively update nested arrays
					if (is_array($settings[$key]) && is_array($value)) {
						$updateSettings($settings[$key], $value);
					} else {
						// Update value for non-array settings
						$settings[$key]['value'] = $value;
					}
				}
			} 
		};
		
		// Update the settings with new data
		$updateSettings($settings, $data);
		
		// Store updated settings back in main settings array
		$this->settings[$section] = $settings;

		// echo "<pre>";
		// print_r($this->settings);
		// echo "</pre>";
		// die();
		 
		// Save updated settings to database
		return $this->saveSettings();
	}

	/**
	 * Undocumented function
	 * 
	 * $key = ['facebook', 'text'];
	 * key can also be an array with multiple kesy, so you have to firlst find the item whose key matches the first item in array, then insdie that search the second key, and then inside that the third key and so on
	 *
	 * @param [type] $key
	 * @return void
	 */
	public static function ByKey( $key ) {
		// Get instance of settings
		$settings = self::getInstance();
		
		// Recursive function to find value by key(s)
		$findByKey = function ( $settings, $searchKey ) use ( &$findByKey ) {
			// Handle array of keys case
			if (is_array($searchKey)) {
				// Get first key from array
				$currentKey = array_shift($searchKey);
				foreach ($settings as $k => $value) {
					if ($k === $currentKey) {
						// If no more keys, return value, otherwise keep searching
						return count($searchKey) > 0 ? $findByKey($value, $searchKey) : $value;
					}
					if (is_array($value)) {
						// Recursively search nested arrays
						$result = $findByKey($value, array_merge(array( $currentKey ), $searchKey));
						if (null !== $result) {
							return $result;
						}
					}
				}
			} else {
				// Handle single key case
				foreach ($settings as $k => $value) {
					if ($k === $searchKey) {
						return $value;
					}
					if (is_array($value)) {
						// Recursively search nested arrays
						$result = $findByKey($value, $searchKey);
						if (null !== $result) {
							return $result;
						}
					}
				}
			}
			// Return null if key not found
			return null;
		};
		
		// Get all settings and search for key
		return $findByKey($settings->getAllSettings(), $key);        
	}

	/**
	 * Undocumented function
	 *
	 * @param [type] $key
	 * @return void
	 */
	public static function ByKey_( $key ) { 
		$settings = self::getInstance();
			$findByKey = function ( $settings, $searchKey ) use ( &$findByKey ) {
				foreach ($settings as $key => $value) {
					if ($key === $searchKey) {
						return $value;
					}
					if (is_array($value)) {
						$result = $findByKey($value, $searchKey);
						if (null !==$result) {
							return $result;
						}
					}
				}
				return null;
			};
			return $findByKey($settings->getAllSettings(), $key);        
	}

	/**
	 * Get settings for a specific section
	 * 
	 * @param string $section The settings section to retrieve
	 * @return array The settings for the specified section
	 */
	public static function getGeneralSettings() {
		$settings = get_option(self::EXT_PRODUCT_FAQ_SETTINGS);
	
		// Check if settings are not present or empty
		if (!$settings || empty($settings['general_settings'])) {
			return array();
		}
	
		$generalSettings = $settings['general_settings'];
		$validSettings = array();
	
		// Iterate through each setting and filter out empty, null, and undefined values
		foreach ($generalSettings as $key => $setting) {
			$value = $setting['value'] ?? null;
	
			// Use empty() to check if the value is empty, null, or undefined
			if (!empty($value)) {
				$validSettings[$key] = $value;
			}
		}
	
		return $validSettings;
	}

	/**
	 * Get valid settings for the email section
	 * 
	 * @return array The valid settings for the email section
	 */
	public static function getEmailSettings() {
		$settings = get_option(self::EXT_PRODUCT_FAQ_SETTINGS);

		// Check if settings are not present or empty
		if (!$settings || empty($settings['email_settings'])) {
			return array();
		}

		$emailSettings = $settings['email_settings'];
		$validSettings = array();

		// Iterate through each setting and filter out empty, null, and undefined values
		foreach ($emailSettings as $key => $setting) {
			$value = $setting['value'] ?? null;

			// Use empty() to filter out invalid values
			if (!empty($value)) {
				$validSettings[$key] = $value;
			}
		}

		return $validSettings;
	}
	
	/**
	 * Get valid settings for the Google Captcha section
	 * 
	 * @return array The valid settings for the Google Captcha section
	 */
	public static function getCaptchaSettings() {
		$settings = get_option(self::EXT_PRODUCT_FAQ_SETTINGS);

		// Check if settings are not present or empty
		if (!$settings || empty($settings['google_captcha_settings'])) {
			return array();
		}

		$captchaSettings = $settings['google_captcha_settings'];
		$validSettings = array();

		// Iterate through each setting and filter out empty, null, and undefined values
		foreach ($captchaSettings as $key => $setting) {
			$value = $setting['value'] ?? null;

			// Use empty() to filter out invalid values
			if (!empty($value)) {
				$validSettings[$key] = $value;
			}
		}

		return $validSettings;
	}

	public static function getAutoGenerateFaqs() {
		$settings = get_option(self::EXT_PRODUCT_FAQ_SETTINGS);

		// Check if settings are not present or empty
		if (!$settings || empty($settings['auto_generate_faqs'])) {
			return array();
		}

		$autoGenerateFaqsSettings = $settings['auto_generate_faqs'];
		$validSettings = array();

		// Iterate through each setting and filter out empty, null, and undefined values
		foreach ($autoGenerateFaqsSettings as $key => $setting) {
			$value = $setting['value'] ?? null;

			// Use empty() to filter out invalid values
			if (!empty($value)) {
				$validSettings[$key] = $value;
			}
		}

		return $validSettings;
	}
}
