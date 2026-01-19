<?php

namespace EXT_PFAQ\App;

use EXT_PFAQ\Core\AjaxRouter;

use EXT_PFAQ\App\PostTypes\FAQPostType;
use EXT_PFAQ\App\Backend\SettingsTab;
use EXT_PFAQ\App\Controllers\FrontendController;
use EXT_PFAQ\App\Controllers\FaqController;
use EXT_PFAQ\App\AutoGenerate;
use EXT_PFAQ\App\Cron\CronManager;


/**
 * Main plugin class that handles core functionality and initialization.
 * 
 * @package EXT_PFAQ\App
 * @since 1.0.0
 */ 
class Plugin extends \EXT_PFAQ\Core\BasePlugin {

	/**
	 * Singleton instance of the plugin.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;
	
	/**
	 * Constructor for the Plugin class.
	 * 
	 * Initializes the plugin with name and version and sets up the settings tab.
	 *
	 * @param string $pluginName The name of the plugin
	 * @param string $version The version number of the plugin
	 * @since 1.0.0
	 */
	private function __construct( $pluginName, $version ) {
		add_action('before_woocommerce_init', array( $this, 'hposCompatibility' ));
		parent::__construct($pluginName, $version);
		// Register settings tab
		SettingsTab::init();
		// Register frontend controller
		FrontendController::init();
	}

	/**
	* Show notice on PHP ini status
	* 
	* @since 1.0.0
	* @return void
	*/
	public function hposCompatibility() {
		if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', EXT_PFAQ_PLUGIN_DIR, true);
		}
	}

	/**
	 * Initializes and returns the singleton instance of the plugin.
	 * 
	 * Creates a new instance if one doesn't exist, ensuring only one instance
	 * of the plugin is running at any time.
	 *
	 * @since 1.0.0
	 * @return Plugin The singleton instance of the plugin
	 */
	public static function boot() {
		if (null === self::$instance) {
			self::$instance = new self('EXT Product FAQ', '1.0.0');
		}
 
		return self::$instance;
	}

	/**
	 * Initializes core plugin functionality.
	 * 
	 * Handles initialization tasks like retrieving Facebook settings.
	 * This method is called during plugin bootstrap.
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function onInit() {
		// Initialize Cron Manager
		CronManager::getInstance();

		// Register custom post type for carts
		FAQPostType::registerPostType();
		$faqPostType = new FAQPostType(
			array(
				'against_product' => array(
					'label' => 'Against Product',
					'callback' => function ( $post_id ) {
						$product_ids = get_post_meta($post_id, '_extpfaq_product_ids', true);
						if ( empty($product_ids) ) {
							return '—';
						}
						foreach ($product_ids as $product_id) {
													$product = wc_get_product($product_id);
							if (!$product) {
								continue;
							}
													$product_name = $product->get_name();                           
							echo '<a href="' . esc_url(get_permalink($product_id)) . '">' . esc_html($product_name) . '</a><br>';
						}
						return;
					},
					'sortable' => true,
				),
				'public_private' => array(
					'label' => 'Public/Private',
					'callback' => function ( $post_id ) {
						$public_private = get_post_meta($post_id, '_extpfaq_public_private', true);
						return '' !==  $public_private ? $public_private : '—';
					},
					'sortable' => true,
				),
				'customer_name' => array(
					'label' => 'Customer Name',
					'callback' => function ( $post_id ) {
						$customer_name = get_post_meta($post_id, '_extpfaq_customer_name', true);
						return '' !== $customer_name ? $customer_name : '—';
					},
					'sortable' => true,
				),
				'customer_email' => array(
					'label' => 'Customer Email',
					'callback' => function ( $post_id ) {
						$customer_email = get_post_meta($post_id, '_extpfaq_customer_email', true);
						return '' !== $customer_email ? $customer_email : '—';
					},
					'sortable' => true,
				),
			)           
		);
		// Register AJAX routes
		$ajaxRouter = new \EXT_PFAQ\Core\AjaxRouter();

		// Register frontend AJAX routes
		$ajaxRouter->registerRoute('ext_save_question', FaqController::class, 'saveQuestion');
		$ajaxRouter->registerRoute('ext_insert_comment', FaqController::class, 'insertComment');
		$ajaxRouter->registerRoute('ext_get_faqs', FaqController::class, 'getFaqs');
		$ajaxRouter->registerRoute('ext_current_user_comments', FaqController::class, 'getCurrentUserComments');
		$ajaxRouter->registerRoute('ext_like_dislike_faq', FaqController::class, 'likeDislikeFaq');
		$ajaxRouter->registerRoute('ext_pfaq_ajax_based_products', FaqController::class, 'getAjaxBasedProducts');
		$ajaxRouter->registerRoute('ext_pfaq_ajax_based_categories', FaqController::class, 'getAjaxBasedCategories');

		

		// Register admin AJAX routes for auto-generation
		$ajaxRouter->registerAdminRoute('ext_validate_openai_connection', Controllers\AutoGenerateController::class, 'validateConnection');
		$ajaxRouter->registerAdminRoute('ext_generate_faqs', Controllers\AutoGenerateController::class, 'generateFaqs');
		$ajaxRouter->registerAdminRoute('ext_get_generation_status', Controllers\AutoGenerateController::class, 'getGenerationStatus');
		$ajaxRouter->registerAdminRoute('ext_cancel_generation_job', Controllers\AutoGenerateController::class, 'cancelGenerationJob');
		$ajaxRouter->registerAdminRoute('ext_get_available_models', Controllers\AutoGenerateController::class, 'getAvailableModels');

		$ajaxRouter->init();
	}
 
	/**
	 * Enqueues required admin scripts.
	 * 
	 * Loads jQuery and WordPress media scripts in the admin area.
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function onAdminEnqueueScripts() {
		// phpcs:ignore
		wp_enqueue_script('select2', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js', array( 'jquery' ), '4.0.13', true ); // phpcs:ignore

		// phpcs:ignore
		wp_enqueue_style('select2-css', 'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css', array(), '4.0.13' ); // phpcs:ignore
		
		wp_enqueue_script('jquery');
		$assetManager = new \EXT_PFAQ\Core\AssetManager();
		$assetManager->createAdminAsset('admin.js', array( 'jquery' ), true);
		$assetManager->createAdminAsset('admin.css');
		$assetManager->registerAssets();
		$assetManager->enqueueAdminAssets();
  
		wp_enqueue_media();
	}
}
