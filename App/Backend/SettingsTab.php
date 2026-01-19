<?php

namespace EXT_PFAQ\App\Backend;

use EXT_PFAQ\App\Backend\SettingsRenderer;
use EXT_PFAQ\App\Models\Settings;

/**
 * Class SettingsTab
 * Handles the rendering of plugin settings in the WordPress admin area
 * 
 * This class is responsible for generating the HTML output of plugin settings
 * in the WordPress admin interface. It processes configuration arrays and converts
 * them into properly formatted form fields with proper styling and layout.
 * 
 * @package EXT_PFAQ
 * @subpackage App\Backend
 */
class SettingsTab {
	/**
	 * Singleton instance of the SettingsTab class.
	 *
	 * @var SettingsTab|null
	 */
	private static $instance = null;
 
	/**
	 * Settings renderer instance
	 * 
	 * @var object Settings renderer instance
	 */
	private $settingsRenderer;

	/**
	 * SettingsTab class handles the settings page functionality for the Product FAQ plugin
	 * 
	 * @var object Settings renderer instance
	 */
	private $settingsInstance;

	/**
	 * Plugin settings data
	 * 
	 * @var array Plugin settings data
	 */
	private $plugin_settings;

	/**
	 * Default settings data
	 * 
	 * @var array Plugin settings data
	 */
	private $default_settings;
	 
	/**
	 * Plugin Renderable settings data
	 * 
	 * @var array Plugin settings data
	 */
	private $plugin_renderable_settings;
	
	/**
	 * SettingsTab class handles the settings page functionality for the Save & Share Cart plugin
	 * 
	 * This class manages the plugin settings, including general settings and save cart button customization
	 * options. It uses a singleton pattern to ensure only one instance exists.
	 * 
	 * @package FME_SASC\App\Backend
	 * @since 1.0.0
	 */
	private $plugin_default_settings = array(    
		'general_settings' => array(
			'activate_save_share_cart' => array(
				'value' => true,
				'label' => 'Activate Save & Share Cart',
				'description' => 'Enable or disable the save and share cart functionality',
				'type' => 'checkbox',
			),
 
		),
		'save_cart_button_settings' => array(
			'activate_button' => array(
				'value' => true,
				'label' => 'Activate Save Button',
				'description' => 'Show/Hide save cart button',
				'type' => 'checkbox',
			),
			'text' => array(
				'value' => 'Save Cart',
				'label' => 'Button Text',
				'description' => 'Text to display on save cart button',
				'type' => 'text',
			),
			'background_color' => array(
				'value' => '#FFFFFF',
				'label' => 'Background Color',
				'description' => 'Button background color',
				'type' => 'color',
			),
			'hover_background_color' => array(
				'value' => '#333333',
				'label' => 'Hover Background Color',
				'description' => 'Button background color on hover',
				'type' => 'color',
			),
			'text_color' => array(
				'value' => '#333333',
				'label' => 'Text Color',
				'description' => 'Button text color',
				'type' => 'color',
			),
			'hover_text_color' => array(
				'value' => '#FFFFFF',
				'label' => 'Hover Text Color',
				'description' => 'Button text color on hover',
				'type' => 'color',
			),
			'border_radius' => array(
				'value' => true,
				'label' => 'Rounded Corners',
				'description' => 'Enable rounded corners for button',
				'type' => 'checkbox',
			),
			'font_settings' => array(
				
				'font_family' => array(
					'value' => 'Arial, sans-serif',
					'label' => 'Font Family',
					'description' => 'Button font family',
					'type' => 'text',
				),
				'font_size' => array(
					'value' => '14px',
					'label' => 'Font Size',
					'description' => 'Button font size',
					'type' => 'text',
				),
				'font_weight' => array(
					'value' => 'normal',
					'label' => 'Font Weight',
					'description' => 'Button font weight',
					'type' => 'text',
				),
			),
		),
		'share_cart_button_settings' => array(
			'activate_button' => array(
				'value' => true,
				'label' => 'Activate Share Button',
				'description' => 'Show/Hide share cart button',
				'type' => 'checkbox',
			),
			'text' => array(
				'value' => 'Share Cart',
				'label' => 'Button Text',
				'description' => 'Text to display on share cart button',
				'type' => 'text',
			),
			'background_color' => array(
				'value' => '#FFFFFF',
				'label' => 'Background Color',
				'description' => 'Button background color',
				'type' => 'color',
			),
			'hover_background_color' => array(
				'value' => '#333333',
				'label' => 'Hover Background Color',
				'description' => 'Button background color on hover',
				'type' => 'color',
			),
			'text_color' => array(
				'value' => '#333333',
				'label' => 'Text Color',
				'description' => 'Button text color',
				'type' => 'color',
			),
			'hover_text_color' => array(
				'value' => '#FFFFFF',
				'label' => 'Hover Text Color',
				'description' => 'Button text color on hover',
				'type' => 'color',
			),
			'border_radius' => array(
				'value' => '10px 10px 10px 10px',
				'label' => 'Border Radius',
				'description' => 'Button border radius',
				'type' => 'text',
			),
			'font_settings' => array(
				'font_family' => array(
					'value' => 'Arial, sans-serif',
					'label' => 'Font Family',
					'description' => 'Button font family',
					'type' => 'text',
				),
				'font_size' => array(
					'value' => '14px',
					'label' => 'Font Size',
					'description' => 'Button font size',
					'type' => 'text',
				),
				'font_weight' => array(
					'value' => 'normal',
					'label' => 'Font Weight',
					'description' => 'Button font weight',
					'type' => 'text',
				),
			),
		),
		'popup_options' => array(
			'save_cart_popup' => array(
				'heading_text' => array(
					'value' => 'Save Your Cart',
					'label' => 'Heading Text',
					'description' => 'Popup heading text',
					'type' => 'text',
				),
				'wrapper_background_color' => array(
					'value' => 'rgba(0,0,0,0.6)',
					'label' => 'Overlay Color',
					'description' => 'Popup overlay background color',
					'type' => 'color',
				),
				'header_background_color' => array(
					'value' => '#FFFFFF',
					'label' => 'Header Background',
					'description' => 'Popup header background color',
					'type' => 'color',
				),
				'header_text_color' => array(
					'value' => '#333333',
					'label' => 'Header Text Color',
					'description' => 'Popup header text color',
					'type' => 'color',
				),
				'body_background_color' => array(
					'value' => '#FFFFFF',
					'label' => 'Body Background',
					'description' => 'Popup body background color',
					'type' => 'color',
				),
				'body_text_color' => array(
					'value' => '#333333',
					'label' => 'Body Text Color',
					'description' => 'Popup body text color',
					'type' => 'color',
				),
				'border_radius' => array(
					'value' => '10px 10px 10px 10px',
					'label' => 'Border Radius',
					'description' => 'Popup border radius',
					'type' => 'text',
				),
				'animation' => array(
					'value' => 'fade-in',
					'label' => 'Animation',
					'description' => 'Popup animation style',
					'type' => 'select',
					'options' => array( 'fade-in', 'slide', 'zoom' ),
				),
			),
		),
		'share_options' => array(
			'platform_buttons' => array(
				'facebook' => array(
					'text' => array(
						'value' => 'Facebook',
						'label' => 'Facebook Button Text',
						'description' => 'Text for Facebook share button',
						'type' => 'text',
					),
					'icon' => array(
						'value' => 'fab fa-facebook-f',
						'label' => 'Facebook Button Icon',
						'description' => 'Icon for Facebook share button',
						'type' => 'media_image',
					),
				),
				'twitter' => array(
					'text' => array(
						'value' => 'Twitter',
						'label' => 'Twitter Button Text',
						'description' => 'Text for Twitter share button',
						'type' => 'text',
					),
					'icon' => array(
						'value' => 'fab fa-twitter',
						'label' => 'Twitter Button Icon',
						'description' => 'Icon for Twitter share button',
						'type' => 'media_image',
					),
				),
				'linkedin' => array(
					'text' => array(
						'value' => 'LinkedIn',
						'label' => 'LinkedIn Button Text',
						'description' => 'Text for LinkedIn share button',
						'type' => 'text',
					),
					'icon' => array(
						'value' => 'fab fa-linkedin-in',
						'label' => 'LinkedIn Button Icon',
						'description' => 'Icon for LinkedIn share button',
						'type' => 'media_image',
					),
				),
				'pinterest' => array(
					'text' => array(
						'value' => 'Pinterest',
						'label' => 'Pinterest Button Text',
						'description' => 'Text for Pinterest share button',
						'type' => 'text',
					),
					'icon' => array(
						'value' => 'fab fa-pinterest-p',
						'label' => 'Pinterest Button Icon',
						'description' => 'Icon for Pinterest share button',
						'type' => 'media_image',
					),
				),
				'whatsapp' => array(
					'text' => array(
						'value' => 'WhatsApp',
						'label' => 'WhatsApp Button Text',
						'description' => 'Text for WhatsApp share button',
						'type' => 'text',
					),
					'icon' => array(
						'value' => 'fab fa-whatsapp',
						'label' => 'WhatsApp Button Icon',
						'description' => 'Icon for WhatsApp share button',
						'type' => 'media_image',
					),
				),
				'telegram' => array(
					'text' => array(
						'value' => 'Telegram',
						'label' => 'Telegram Button Text',
						'description' => 'Text for Telegram share button',
						'type' => 'text',
					),
					'icon' => array(
						'value' => 'fab fa-telegram-plane',
						'label' => 'Telegram Button Icon',
						'description' => 'Icon for Telegram share button',
						'type' => 'media_image',
					),
				),
				'reddit' => array(
					'text' => array(
						'value' => 'Reddit',
						'label' => 'Reddit Button Text',
						'description' => 'Text for Reddit share button',
						'type' => 'text',
					),
					'icon' => array(
						'value' => 'fab fa-reddit-alien',
						'label' => 'Reddit Button Icon',
						'description' => 'Icon for Reddit share button',
						'type' => 'media_image',
					),
				),
				'email' => array(
					'text' => array(
						'value' => 'Email',
						'label' => 'Email Button Text',
						'description' => 'Text for email share button',
						'type' => 'text',
					),
					'icon' => array(
						'value' => 'fas fa-envelope',
						'label' => 'Email Button Icon',
						'description' => 'Icon for email share button',
						'type' => 'media_image',
					),
				),            
			),            
			'share_text' => array(
				'value' => 'Recover your cart',
				'label' => 'Share Message',
				'description' => 'Default share message text',
				'type' => 'textarea',
			),
		),
		'advanced_features' => array(
			'password_protected_carts' => array(
				'value' => false,
				'label' => 'Password Protection',
				'description' => 'Enable password protection for shared carts',
				'type' => 'checkbox',
			),
			'saved_cart_history' => array(
				'value' => true,
				'label' => 'Cart History',
				'description' => 'Enable saved cart history',
				'type' => 'checkbox',
			),
		),
	);

	/**
	 * Constructor for the SettingsTab class.
	 * Initializes settings renderer, loads plugin settings, and sets up WordPress hooks.
	 */
	public function __construct() {
		 
		
		// $this->plugin_settings = $this->plugin_default_settings;
		add_action('init', array( $this, 'load_plugin_textdomain' ));
		// Add WooCommerce settings tab and related actions
		add_filter('woocommerce_settings_tabs_array', array( $this, 'add_settings_tab' ), 50);
		add_action('woocommerce_settings_tabs_extfaq_product_question', array( $this, 'settings_tab' ));
		add_action('woocommerce_settings_save_extfaq_product_question', array( $this, 'save_settings' ));
	}
	
	public function load_plugin_textdomain() {
		load_plugin_textdomain('product-faqs-and-questions', false, EXT_PFAQ_LANG_DIR);
		$this->settingsRenderer = new SettingsRenderer();
		$this->plugin_settings  = Settings::getSettings();
	
		$this->default_settings  = Settings::getInstance()->getDefaultSettings();
		$this->plugin_renderable_settings  = Settings::getRenderableSettings();
	}
	/**
	 * Adds the Save & Share Cart tab to WooCommerce settings.
	 *
	 * @param array $settings_tabs Existing WooCommerce settings tabs
	 * @return array Modified settings tabs array
	 */
	public function add_settings_tab( $settings_tabs ) {
		
		$settings_tabs['extfaq_product_question'] = __('Product Question', 'product-faqs-and-questions');
		return $settings_tabs;
	}

	/**
	 * Renders the settings tab content including section navigation and settings fields.
	 * Handles section switching and displays appropriate settings for each section.
	 */
	public function settings_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		global $current_section;
		
		// echo "<h1>Save & Share Cart</h1>";
		// die();
		// Create sections array from plugin settings
		$sections = array();
		foreach (array_keys($this->plugin_renderable_settings) as $section) {
			$sections[$section] = ucwords(str_replace('_', ' ', $section));
		}

		// Render section navigation
		echo '<ul class="subsubsub">';
		$array_keys = array_keys($sections);

		// Get and validate current section
		$current_section = isset($_GET['section']) ? sanitize_title(wp_unslash($_GET['section'])) : '';
		// Default to 'general_settings' if the section is not valid
		if (!isset($sections[$current_section]) || empty($current_section)) {
			$current_section = 'general_settings';
		}
			
		// Generate section navigation links
		foreach ($sections as $id => $label) {
			echo '<li>';
			$url = admin_url('admin.php?page=wc-settings&tab=extfaq_product_question&section=' . sanitize_title($id));
			$class = ( $current_section == $id ) ? 'current' : '';
			echo '<a href="' . esc_url($url) . '" style="color: ' . ( $current_section == $id ? '#000000' : '#0073aa' ) . '" class="' . esc_attr($class) . '">' . esc_html($label) . '</a>';
			echo ( end($array_keys) !== $id ) ? ' |' : '';
			echo '</li>';
		}
		echo '</ul><br class="clear" />';

		if ($current_section) {
			$allowed_html = array(
				'table'   => array( 'class' => array() ),
				'tr'      => array( 'class' => array(), 'valign' => array() , 'id' => array() ),
				'th'      => array( 'scope' => array() ),
				'td'      => array(),
				'label'   => array( 'for' => array() ),
				'input'   => array(
					'type'    => array(),
					'name'    => array(),
					'value'   => array(),
					'checked' => array(),
					'class'   => array(),
					'id'      => array(),
				),
				'select'  => array( 'name' => array(), 'id' => array(), 'class' => array(), 'multiple' => array() ),
				'option'  => array( 'value' => array(), 'selected' => array() ),
				'textarea' => array( 'name' => array(), 'id' => array(), 'class' => array() ),
				'span'    => array( 'class' => array(), 'data-tip' => array() ),
				'p'       => array( 'class' => array() ),
				'br'      => array(),
				'div'     => array( 'class' => array(), 'id' => array() ),
				'img'     => array( 'src' => array(), 'class' => array(), 'style' => array() ),
				'button'  => array( 'type' => array(), 'class' => array() ),
				'svg'     => array( 'width' => array(), 'height' => array(), 'viewBox' => array(), 'fill' => array(), 'stroke' => array(), 'stroke-width' => array() ),
				'path'    => array( 'd' => array() ),
				'polyline' => array( 'points' => array() ),
				'line'    => array( 'x1' => array(), 'y1' => array(), 'x2' => array(), 'y2' => array() ),
				'script'  => array(), // Allow scripts if necessary, but be cautious
			);
			echo wp_kses(
				$this->settingsRenderer->renderSection($current_section, $this->plugin_renderable_settings[$current_section]),
				$allowed_html
			);
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}
 
	/**
	 * Placeholder method for outputting settings.
	 *
	 * @param string $current_section Current settings section
	 */
	private function output_settings( $current_section ) {
		// Empty callback for each section as requested
		// echo 'get_settings';
	}

	/**
	 * Saves settings from POST data for all sections.
	 */
	public function save_settings() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$data = $_REQUEST;

		$sample_data = array(
			'save_cart_button_settings' => array(
				'text' => 'Save Cart',
				'background_color' => '#ff0000',
				'hover_background_color' => '#333333',
				'text_color' => '#333333',
				'hover_text_color' => '#ffffff',
				'font_settings' => array(  
					'font_size' => '14px',
					'font_weight' => 'normals',
					'color_section' => array(
						'background_colorrr' => '#00ff2a',
					),
				),
			),
			'save' => 'Save changes',
			'_wpnonce' => '0bb5283e09',
			'_wp_http_referer' => '/wp-admin/admin.php?page=wc-settings&tab=extfaq_product_question§ion=save_cart_button_settings',
		);

		$required_format = array(
			'text' => array(
				'value' => 'Save Cart',
			),
			'background_color' => array(
				'value' => '#ff0000',
			),
			'hover_background_color' => array(
				'value' => '#333333',
			),
			'text_color' => array(
				'value' => '#333333',
			),
			'hover_text_color' => array(
				'value' => '#ffffff',
			),
			'font_settings' => array(
				'font_size' => array(
					'value' => '14px',
				),
				'font_weight' => array(
					'value' => 'normals',
				),
				'color_section' => array(
					'background_colorrr' => array(
						'value' => '#00ff2a',
					),
				),
			),
		);

		// echo '<pre>';
		// print_r($data);
		// echo "<h1>plugin_settings</h1><br/>";
		// print_r($this->plugin_settings);
		// echo "<h1>plugin_renderable_settings</h1><br/>";
		// print_r($this->plugin_renderable_settings );
		// echo '</pre>';
		// die();
		
		foreach ($this->default_settings as $section => $settings) {
			if ( isset($data[$section]) ) {
				$formatted = $this->changeIntoValueKey( $data[$section] );
				 
				$this->saveSection($section, $formatted);
			}
		}

		$this->plugin_settings  = Settings::getSettings();
		$this->plugin_renderable_settings  = Settings::getRenderableSettings();

		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Recursively transforms a flat array structure into a nested array with 'value' keys
	 * 
	 * This function takes an array of settings and converts each value into a nested array
	 * structure where the original value is placed under a 'value' key. For nested arrays,
	 * it recursively applies the same transformation.
	 *
	 * @param array $section_settings The input array to transform
	 * @return array The transformed array with nested 'value' keys
	 * 
	 * Example Input:
	 * [
	 *     'text' => 'Save Cart',
	 *     'font_settings' => [
	 *         'font_size' => '14px'
	 *     ]
	 * ]
	 * 
	 * Example Output:
	 * [
	 *     'text' => ['value' => 'Save Cart'],
	 *     'font_settings' => [
	 *         'font_size' => ['value' => '14px']
	 *     ]
	 * ]
	 */
	private function changeIntoValueKey( $section_settings ) {


		/**Don't Remove this code */
		$sample_section_settings = array(
			 
			'text' => 'Save Cart',
			'background_color' => '#ff0000',
			'hover_background_color' => '#333333',
			'text_color' => '#333333',
			'hover_text_color' => '#ffffff',
			'font_settings' => array(  
				'font_size' => '14px',
				'font_weight' => 'normals',
				'color_section' => array(
					'background_colorrr' => '#00ff2a',
				),
			),
			
		);

 

		/**Don't Remove this code */
		$required_format = array(
			'text' => array(
				'value' => 'Save Cart',
			),
			'background_color' => array(
				'value' => '#ff0000',
			),
			'hover_background_color' => array(
				'value' => '#333333',
			),
			'text_color' => array(
				'value' => '#333333',
			),
			'hover_text_color' => array(
				'value' => '#ffffff',
			),
			'font_settings' => array(
				'font_size' => array(
					'value' => '14px',
				),
				'font_weight' => array(
					'value' => 'normals',
				),
				'color_section' => array(
					'background_colorrr' => array(
						'value' => '#00ff2a',
					),
				),
			),
		);
		
		foreach ($section_settings as $key => $value) {
			if (is_array($value)) {
				$section_settings[$key] = array( 'value' => $this->changeIntoValueKey($value) );
			} else {
				$section_settings[$key] = array( 'value' => $value );
			}
		}
		return $section_settings;
	}

	/**
	 * Placeholder method for updating settings.
	 */
	public function update_settings() {
		// Empty update settings method
	}

	/**
	 * Initializes the SettingsTab singleton instance.
	 *
	 * @return SettingsTab Single instance of this class
	 */
	public static function init() {
		static $instance = null;
		if (null === $instance) {
			$instance = new self();
		}
		return $instance;
	} 

	/**
	 * Saves settings for a specific section.
	 *
	 * @param string $key Section key
	 * @param array $sectionSettings Settings data for the section
	 */
	public function saveSection( $key, $sectionSettings ) {
		 
		Settings::getInstance()->updateSection($key, $sectionSettings);
	}
}
