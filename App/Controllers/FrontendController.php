<?php

namespace EXT_PFAQ\App\Controllers;

use EXT_PFAQ\Core\AssetManager;
use EXT_PFAQ\Core\View;

use EXT_PFAQ\App\Blocks\QuestionForm;
use EXT_PFAQ\App\Blocks\ProductFaqQuestions;
use EXT_PFAQ\App\Blocks\DisplayUserQuestions;
use EXT_PFAQ\App\Blocks\DisplayUserAnswers;
use EXT_PFAQ\App\Blocks\DisplayUserCommentsModal;

use EXT_PFAQ\App\Models\FaqModel;
use EXT_PFAQ\App\Models\Settings;

/**
 * Class FrontendController
 * Handles the rendering of plugin settings in the WordPress admin area
 * 
 * This class is responsible for generating the HTML output of plugin settings
 * in the WordPress admin interface. It processes configuration arrays and converts
 * them into properly formatted form fields with proper styling and layout.
 * 
 * @package EXT_PFAQ
 * @subpackage App\Controllers
 */
class FrontendController {
	/**
	 * Singleton instance
	 * 
	 * @var FrontendController|null
	 */
	private static $instance = null;

	/**
	 * Question form block instance
	 * 
	 * @var QuestionForm
	 */
	private $questionForm;

	/**
	 * Display user questions block instance
	 * 
	 * @var DisplayUserQuestions
	 */
	private $displayUserQuestions;

	/**
	 * Display user answers block instance
	 * 
	 * @var DisplayUserAnswers
	 */
	private $displayUserAnswers;

	/**
	 * Product FAQ questions block instance
	 * 
	 * @var ProductFaqQuestions
	 */
	private $productFaqQuestions;

	/**
	 * Display user comments modal instance
	 * 
	 * @var DisplayUserCommentsModal
	 */
	private $displayUserCommentsModal;

	/**
	 * General settings model instance
	 * 
	 * @var Settings
	 */
	private $generalSettingsModel;

	/**
	 * Google Recaptcha settings
	 * 
	 * @var array
	 */
	private $captchaSettingsModel;

	/**
	 * Plugin settings configuration array
	 * Contains all settings fields with their default values, labels, descriptions and types
	 *
	 * @var array
	 */
	public function __construct() {
		// Initialize the question form block
		$this->questionForm = new QuestionForm();
		// Initialize the product FAQ questions block
		$this->productFaqQuestions = new ProductFaqQuestions();
		// Initialize the display user questions block
		$this->displayUserQuestions = new DisplayUserQuestions();
		// Initialize the display user answers block
		$this->displayUserAnswers = new DisplayUserAnswers();
		// Initialize the general settings model
		$this->generalSettingsModel = Settings::getGeneralSettings();
		// Initialize the Google Recaptcha settings
		$this->captchaSettingsModel = Settings::getCaptchaSettings();
		// Initialize the display user comments modal
		$this->displayUserCommentsModal = new DisplayUserCommentsModal();

		/**
		* Hook: Enqueue frontend scripts and styles
		*/
		add_action('wp_enqueue_scripts', array( $this, 'enqueueScripts' ));
		add_action( 'woocommerce_before_add_to_cart_form', array( $this, 'renderFaqButton' ) );
		add_filter( 'woocommerce_product_tabs', array( $this, 'addFaqQuestionsTab' ) );
		add_action( 'init', array( $this, 'ac_add_my_custom_endpoint' ) );
		add_filter( 'query_vars', array( $this, 'ac_add_custom_query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'ac_add_custom_menu_item_my_account' ), 40 );
		add_action( 'woocommerce_account_product-questions_endpoint', array( $this, 'ac_custom_tab_content_my_account' ) );
		add_filter( 'the_title', array( $this, 'extendons_product_question_endpoint_title' ));
	}

	/**
	 * Enqueue frontend scripts and styles for the cart and account pages
	 * 
	 * Loads required CSS and JavaScript files including:
	 * - front.css for styling
	 * - front.js for frontend functionality 
	 * - chart.js library for charts and graphs
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueueScripts() {
		// phpcs:ignore 
		wp_enqueue_script('datatables', 'https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/js/jquery.dataTables.min.js', array( 'jquery' ), '1.10.21', true
		); // phpcs:ignore 
	
		// phpcs:ignore
		wp_enqueue_style('datatables-css', 'https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.21/css/jquery.dataTables.min.css', array(), '1.10.21'
		); // phpcs:ignore

		// phpcs:ignore
		wp_enqueue_script('google-recaptcha', 'https://www.google.com/recaptcha/api.js', array(), null, true);// phpcs:ignore 

		$assetManager = new AssetManager();
		$assetManager->createFrontendAsset('front.css');
		$assetManager->createFrontendAsset('front.js', array( 'jquery' ), true);
		$assetManager->setLocalizedData('front', array(
			'total_question_per_page' => $this->generalSettingsModel['total_question_per_page'] ?? 10,
			'account_question_section_setting' => $this->generalSettingsModel['account_question_section_setting'] ?? 10,
			'account_answer_section_setting' => $this->generalSettingsModel['account_answer_section_setting'] ?? 10,
			'google_captcha' => $this->captchaSettingsModel['google_captcha'] ?? 'off',
			'buttons_color' => $this->generalSettingsModel['buttons_color'] ?? '#000000',
			'buttons_text_color' => $this->generalSettingsModel['buttons_text_color'] ?? '#ffffff',
			'nonce' => wp_create_nonce('ext-pfaq-nonce'),
		));
		$assetManager->registerAssets();
		$assetManager->enqueueFrontendAssets();
	}

	/**
	 * Get the singleton instance of the class
	 * 
	 * @return FrontendController
	 */
	public static function init() {
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Render the FAQ button on the product page
	 * 
	 * @return void
	 */
	public function renderFaqButton() {
		$hideOrShowButton = $this->generalSettingsModel['have_a_question'] ?? 'off';
		$buttonText = $this->generalSettingsModel['button_text'] ?? 'Have a Question';
		$button_color = $this->generalSettingsModel['buttons_color'] ?? '#000000';
		$button_text_color = $this->generalSettingsModel['buttons_text_color'] ?? '#ffffff';
		$buttonStyle = 'background-color: ' . $button_color . '; color: ' . $button_text_color . ';';
		
		if (in_array($hideOrShowButton, array( 'on', 'true', 1 ))) {
			echo '<button id="faq-button" style="display: block;' . esc_attr($buttonStyle) . ';" class="ext-pfaq-buttons-style">' . esc_html($buttonText) . '</button>';
		}   
	}

	/**
	 * Add the FAQ questions tab to the product page
	 * 
	 * @param array $tabs Array of product tabs
	 * @return array
	 */
	public function addFaqQuestionsTab( $tabs ) {
		$tabTitleSingleProduct = $this->generalSettingsModel['tab_title_product_single_page'] ?? 'Product questions';
		$tabs['faq'] = array(
			'title'    => $tabTitleSingleProduct,
			'priority' => 50,
			'callback' => array( $this, 'renderFaqQuestionsTabContent' ),
		);
		return $tabs;
	}

	/**
	 * Render the FAQ questions tab on the product page
	 * 
	 * @return void
	 */
	public function renderFaqQuestionsTabContent() {
		$this->questionForm->toHtml();
		$this->productFaqQuestions->toHtml();
	}

	/**
	 * Add the My Account tab to the WooCommerce account page
	 * 
	 * @return void
	 */
	public function ac_add_my_custom_endpoint() {
		add_rewrite_endpoint( 'product-questions', EP_ROOT | EP_PAGES );
	}

	/**
	 * Add the My Account tab to the WooCommerce account page
	 * 
	 * @param array $vars Array of query variables
	 * @return array
	 */
	public function ac_add_custom_query_vars( $vars ) {
		$vars[] = 'product-questions';
		return $vars;
	}

	/**
	 * Add the My Account tab to the WooCommerce account page
	 * 
	 * @param array $items Array of account menu items
	 * @return array
	 */
	public function ac_add_custom_menu_item_my_account( $items ) {
		$myAccountTabTitle = $this->generalSettingsModel['account_tab_title'] ?? 'My Questions';

		// Insert the custom tab at a specific position (e.g., after 'orders')
		$new_items = array();

		foreach ($items as $key => $title) {
			$new_items[$key] = $title;

			// Insert 'product-questions' after 'orders'
			if ('edit-account' === $key) {
				$new_items['product-questions'] = $myAccountTabTitle;
			}
		}

		return $new_items;
	}

	/**
	 * Add the My Account tab to the WooCommerce account page
	 * 
	 * @return void
	 */
	public function ac_custom_tab_content_my_account() {
		$this->displayUserQuestions->toHtml();
		$this->displayUserAnswers->toHtml();
		$this->displayUserCommentsModal->toHtml();
	}

	/**
	 * Add the My Account tab to the WooCommerce account page
	 * 
	 * @param string $title The title of the page
	 * @return string
	 */
	public function extendons_product_question_endpoint_title( $title ) {
		global $wp_query;

		$is_endpoint           = isset( $wp_query->query_vars['product-questions'] );
		$myAccountPageTabTitle = $this->generalSettingsModel['account_tab_title'] ?? 'My Questions';

		if ( $is_endpoint && ! is_admin() && is_main_query() && in_the_loop() && is_account_page() ) {

			$title = $myAccountPageTabTitle;
			remove_filter( 'the_title', array( $this, 'extendons_product_question_endpoint_title' ));
			
		}
		return $title;
	}
}
