<?php

namespace EXT_PFAQ\App\PostTypes;

use EXT_PFAQ\Core\View;

use EXT_PFAQ\Core\Resource;
use EXT_PFAQ\App\Models\PostFaqModel;
use EXT_PFAQ\App\Models\Settings;

/**
 * Handles registration of the custom post type and creation of metaboxes.
 */
class FAQPostType extends Resource {

	/**
	 * Columns for the custom post type
	 *
	 * @var array
	 */
	private $columns;

	/**
	 * PostFaqModel instance
	 *
	 * @var PostFaqModel
	 */
	protected $postFaqModel;

	/**
	 * Email settings model instance
	 * 
	 * @var EmailSettings
	 */
	private $emailSettingsModel;
	
	/**
	 * Custom post type name for carts
	 *
	 * @var string
	 */
	private static $post_type = 'ext_product_faq';

	/**
	 * Constructor for the FAQPostType class.
	 *
	 * @param array $columns
	 */
	public function __construct( $columns ) {

		// Set the columns
		$this->columns = $columns;

		// PostFaqModel instance
		$this->postFaqModel = PostFaqModel::boot();

		// Initialize the email settings model
		$this->emailSettingsModel   = Settings::getEmailSettings();


		// Register the custom post type
		add_action( 'save_post', array( $this, 'saveCustomerDetails' ));
		add_filter('manage_' . static::$post_type . '_posts_columns', array( $this, 'addColumns' ));
		add_action('manage_' . static::$post_type . '_posts_custom_column', array( $this, 'populateColumns' ), 10, 2);
		add_action('add_meta_boxes', array( $this, 'addFaqMetaBoxes' ));
		add_filter('tiny_mce_before_init', array( $this, 'remove_tinymce_formatting' ));
		add_action('admin_head', array( $this, 'remove_add_media_button' ));
		add_filter('user_can_richedit', array( $this, 'disable_visual_editor' ));
		add_filter('wp_editor_settings', array( $this, 'disable_quicktags_editor' ));
		add_filter('wp_insert_comment', array( $this, 'change_comment_type' ), 10, 2);
	}
	/**
	 * Removes TinyMCE formatting options and customizes the editor settings
	 *
	 * @param array $in The initial TinyMCE settings
	 * @return array Modified TinyMCE settings
	 */
	public function remove_tinymce_formatting( $in ) {
		global $post_type;
		if ('ext_product_faq' === $post_type) {
			$in['toolbar1'] = ''; // Remove all toolbar buttons
			$in['toolbar2'] = ''; // Ensure no second toolbar row
			$in['block_formats'] = 'Paragraph=p;'; // Limit formatting to only paragraph
			$in['wpautop'] = false; // Disable automatic formatting
		}
		return $in;
	}

	/**
	 * Removes the "Add Media" button from the editor
	 *
	 * @return void
	 */
	public function remove_add_media_button() {
		global $post_type;
		if ('ext_product_faq' === $post_type) {
			remove_action('media_buttons', 'media_buttons');
		}
	}
	
	/**
	 * Disables the visual editor
	 *
	 * @return bool Returns false to disable the visual editor for FAQ post type
	 */
	public function disable_visual_editor() {
		global $post_type;
		if ('ext_product_faq' === $post_type) {
			return false;
		}
		return true;
	}

	/**
	 * Disables the Quicktags editor buttons
	 *
	 * @param array $settings The editor settings
	 * @return array Modified editor settings
	 */
	public function disable_quicktags_editor( $settings ) {
		global $post_type;
		if ('ext_product_faq' === $post_type) {
			$settings['quicktags'] = false; // Disable Quicktags (HTML editor buttons)
		}
		return $settings;
	}   
	 // Add custom columns
	public function addColumns( $columns ) {
		// Remove the 'date' column temporarily
		if (isset($columns['date']) && isset($columns['title'])) {
			$date_column = $columns['date'];
			unset($columns['date']);
			$columns['title'] = __('Question', 'product-faqs-and-questions');
		}
		$columns = array_merge($columns, array_map(fn( $col ) => $col['label'], $this->columns));
		// Add the 'date' column back
		if (isset($date_column)) {
			$columns['date'] = __('Publish Date', 'product-faqs-and-questions');
		}
		return $columns;
	}

	// Populate column data
	public function populateColumns( $column, $post_id ) {
		if (isset($this->columns[$column]['callback'])) {
			echo esc_html(call_user_func($this->columns[$column]['callback'], $post_id));
		}
	}

	/**
	 * Change the comment type to 'pfaq_comment' for the product faq post type
	 *
	 * @param int $comment_ID
	 * @param WP_Comment $comment
	 * @return int
	 */
	public function change_comment_type( $comment_ID, $comment ) {
		if ('ext_product_faq' === get_post_type($comment->comment_post_ID)) {
			wp_update_comment(array(
				'comment_ID' => $comment_ID,
				'comment_type' => 'pfaq_comment',
			));
		}
		return $comment_ID;
	}
	
	/**
	 * Gets the slug for the resource post type.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function SLUG() {
		return self::$post_type;
	}

	/**
	 * Gets the Icon for the resource post type.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function ICON() {
		return 'dashicons-cart';
	}

	public static function registerPostType() {
	  
		$formatted_slug = ucwords(str_replace('_', ' ', static::SLUG()));
		$formatted_slug_plural = $formatted_slug . 's';

		$labels = array(
			'name'               => _x('Product Faqs', 'post type general name', 'product-faqs-and-questions'),
			'singular_name'      => _x('Product Faq', 'post type singular name', 'product-faqs-and-questions'),
			'menu_name'          => _x('Product Faqs', 'admin menu', 'product-faqs-and-questions'),
			'name_admin_bar'     => _x('Product Faq', 'add new on admin bar', 'product-faqs-and-questions'),
			'add_new'            => __('Add New Product Faq', 'product-faqs-and-questions'),
			'add_new_item'       => __('Add New Product Faq', 'product-faqs-and-questions'),
			'new_item'           => __('New Product Faq', 'product-faqs-and-questions'),
			'edit_item'          => __('Edit Product Faq', 'product-faqs-and-questions'),
			'view_item'          => __('View Product Faq', 'product-faqs-and-questions'),
			'all_items'          => __('All Product Faqs', 'product-faqs-and-questions'),
			'search_items'       => __('Search Product Faqs', 'product-faqs-and-questions'),
			'parent_item_colon'  => __('Parent Product Faqs:', 'product-faqs-and-questions'),
			'not_found'          => __('No Product Faqs found.', 'product-faqs-and-questions'),
			'not_found_in_trash' => __('No Product Faqs found in Trash.', 'product-faqs-and-questions'),
		);

		

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => 'woocommerce',
			'capability_type'     => 'post',
			'hierarchical'        => false,
			'supports'            => array( 'title', 'editor', 'comments' ), 
			'has_archive'         => false,
			'rewrite'             => array( 'slug' => static::SLUG() ),
			'query_var'           => false,
			'show_in_nav_menus'   => false,
			'menu_position'       => 56,
			'menu_icon'           => 'dashicons-cart',
		);

		register_post_type(static::SLUG(), $args);
	}
	public function addFaqMetaBoxes() {
		add_meta_box(
			'extpfaq_select_products',
			__('Select Product For Question', 'product-faqs-and-questions'),
			array( $this, 'renderProductsForQuestionsMetaBox' ),
			self::$post_type,
			'side',
			'default'
		);

		add_meta_box(
			'extpfaq_customer_name',
			__('Customer Name', 'product-faqs-and-questions'),
			array( $this, 'renderCustomerNameMetaBox' ),
			self::$post_type,
			'side',
			'default'
		);
		add_meta_box(
			'extpfaq_customer_email',
			__('Customer Email', 'product-faqs-and-questions'),
			array( $this, 'renderCustomerEmailMetaBox' ),
			self::$post_type,
			'side',
			'default'
		);
		add_meta_box(
			'extpfaq_send_email_to_user',
			__('Notify customer via email', 'product-faqs-and-questions'),
			array( $this, 'renderNotifyCustomerViaEmail' ),
			self::$post_type,
			'side',
			'default'
		);
		add_meta_box(
			'extpfaq_question_type',
			__('Question Type', 'product-faqs-and-questions'),
			array( $this, 'renderCustomerTypeMetaBox' ),
			self::$post_type,
			'side',
			'default'
		);
	}

	/**
	 * Render Products for Questions meta box content
	 *
	 * @param WP_Post $post
	 */
	public function renderProductsForQuestionsMetaBox( $post ) {
		$selectedProducts = $this->postFaqModel->getProductIds($post->ID);
		$selectedProducts = ( '' === $selectedProducts ) ? array() : $selectedProducts;
		$products = wc_get_products( array( 'status' => 'publish', 'limit' => -1 ) );
		echo "<select name='_extpfaq_product_ids[]' class='ext-pfaq-select-products' multiple>";
		foreach ($products as $product) {
			$product_id = $product->get_id();
			$product_name = $product->get_name(); 
			$selected = in_array($product_id, $selectedProducts) ? 'selected' : '';
			echo "<option value='" . esc_attr($product_id) . "' " . esc_attr($selected) . '>' . esc_html($product_name) . '</option>';
		}
		echo '</select>';
	}

	/** 
	 * Render Customer Name meta box content
	 *
	 * @param WP_Post $post
	 */
	public function renderCustomerNameMetaBox( $post ) {
		$customer_name = $this->postFaqModel->getCustomerName($post->ID) ?? '';
		echo '<input type="text" name="_extpfaq_customer_name" value=' . esc_attr($customer_name) . '>';
	}

	/** 
	 * Render Customer Email meta box content
	 *
	 * @param WP_Post $post
	 */
	public function renderCustomerEmailMetaBox( $post ) {
		$customer_email = $this->postFaqModel->getCustomerEmail($post->ID) ?? '';
		echo '<input type="email" name="_extpfaq_customer_email" value=' . esc_attr($customer_email) . ' >';
	}
	
	/** 
	 * Render Question Type meta box content
	 *
	 * @param WP_Post $post
	 */
	public function renderCustomerTypeMetaBox( $post ) {
		$question_type = $this->postFaqModel->getPublicPrivate($post->ID) ?? '';
		echo '<label>' . esc_html($question_type ) . '</label>';
	}

	public function renderNotifyCustomerViaEmail( $post ) {
		echo '<select name="_extpfaq_notify_customer" style="width: 100%;">
				<option value="no">No</option>
				<option value="yes">Yes</option>
				</select>';
	}
	/**
	 * Save the customer details when the post is saved
	 *
	 * @param int $post_id
	 * @return void
	 */
	public function saveCustomerDetails( $post_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if (array_key_exists($this->postFaqModel->meta_key_customer_name, $_REQUEST)) {
			$customer_name = sanitize_text_field(wp_unslash($_REQUEST[$this->postFaqModel->meta_key_customer_name]));
			$this->postFaqModel->setCustomerName($post_id, $customer_name);
		}
		
		if (array_key_exists($this->postFaqModel->meta_key_customer_email, $_REQUEST)) {
			$customer_email = sanitize_email(wp_unslash($_REQUEST[$this->postFaqModel->meta_key_customer_email]));
			$this->postFaqModel->setCustomerEmail($post_id, $customer_email);
			
		}
	
		if (array_key_exists($this->postFaqModel->meta_key_product_ids, $_REQUEST)) {
			$product_ids = array_map('sanitize_text_field', wp_unslash($_REQUEST[$this->postFaqModel->meta_key_product_ids]));
			$this->postFaqModel->setProductIds($post_id, $product_ids);
		}
		$public_private = $this->postFaqModel->getPublicPrivate($post_id);
		empty($public_private) ? $this->postFaqModel->setPublicPrivate($post_id, 'public') : 
		$this->postFaqModel->setPublicPrivate($post_id, $public_private);
		$notify_customer = isset($_REQUEST['_extpfaq_notify_customer']) ? sanitize_text_field(wp_unslash($_REQUEST['_extpfaq_notify_customer'])) : '';
		$answer = get_post_field('post_content', $post_id);
		if ('yes' === $notify_customer) {
			$this->sendEmailToClient($this->postFaqModel->getCustomerEmail( $post_id ), get_the_title($post_id), $answer);
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}  

	/**
	 * Send email to the client
	 * 
	 * @param string $customerEmail
	 * @param string $question
	 * 
	 * @return void
	 */
	public function sendEmailToClient( $customerEmail, $question, $answer ) {  
		$senderEmail   =  get_option('admin_email');
		$subject     = $this->emailSettingsModel['admin_email_subject'] ?? 'New Answer to your question';   
		$message = View::admin('email-template-admin', array(
			'subject' => $subject,
			'question' => $question,
			'body' => $answer,
			'headerFooterColor' => '#6b46c1',
			'headerFooterFontColor' => '#ffffff',
		));
		wp_mail($customerEmail, $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ));
	}
}
