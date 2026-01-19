<?php

namespace EXT_PFAQ\App\Models;

class PostFaqModel {
	/**
	 * Singleton instance
	 *
	 * @var self
	 */
	private static $instance = null;

	/**
	 * Custom post type name for product faq
	 *
	 * @var string
	 */
	public static $post_type = 'ext_product_faq';

	/**
	 * Meta key for the customer name
	 *
	 * @var string
	 */
	public $meta_key_customer_name = '_extpfaq_customer_name';

	/**
	 * Meta key for the customer email
	 *
	 * @var string
	 */
	public $meta_key_customer_email = '_extpfaq_customer_email';

	/**
	 * Meta key for the against product
	 *
	 * @var string
	 */
	public $meta_key_product_ids = '_extpfaq_product_ids';

	/**
	 * Meta key for the public/private
	 *
	 * @var string
	 */
	public $meta_key_public_private = '_extpfaq_public_private';

	/**
	 * Meta key for the product name
	 *
	 * @var string
	 */
	public $meta_key_product_name = '_ext_product_name';

	/**
	 * Constructor for the PostFaqModel class.
	 */
	private function __construct() {
		// add_action( 'save_post', array( $this, 'saveCustomerDetails' ));
	}

	/**
	 * Initializes and returns the singleton instance of the PostFaqModel.
	 *
	 * Creates a new instance if one doesn't exist, ensuring only one instance
	 * of the PostFaqModel is running at any time.
	 *
	 * @return PostFaqModel The singleton instance of the PostFaqModel
	 */
	public static function boot() {
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Get the customer name for the FAQ
	 *
	 * @param int $post_id
	 * @return string
	 */
	public function getCustomerName( $post_id ) {
		return get_post_meta($post_id, $this->meta_key_customer_name, true);
	}

	/**
	 * Get the customer email for the FAQ
	 *
	 * @param int $post_id
	 * @return string
	 */
	public function getCustomerEmail( $post_id ) {
		return get_post_meta($post_id, $this->meta_key_customer_email, true);
	}

	/**
	 * Get the product IDs for the FAQ
	 *
	 * @param int $post_id
	 * @return array
	 */
	public function getProductIds( $post_id ) {
		return get_post_meta($post_id, $this->meta_key_product_ids, true);
	}

	/**
	 * Get the public/private status for the FAQ
	 *
	 * @param int $post_id
	 * @return string
	 */
	public function getPublicPrivate( $post_id ) {
		return get_post_meta($post_id, $this->meta_key_public_private, true);
	}

	/**
	 * Set the product name for the FAQ
	 *
	 * @param int $post_id
	 * @return string
	 */
	public function getProductName( $post_id ) {
		return get_post_meta($post_id, $this->meta_key_product_name, true);
	}

	/**
	 * Set the customer name for the FAQ
	 *
	 * @param int $post_id
	 * @param string $customer_name
	 * @return void
	 */
	public function setCustomerName( $post_id, $customer_name ) {
		update_post_meta($post_id, $this->meta_key_customer_name, $customer_name);
	}

	/**
	 * Set the customer email for the FAQ
	 *
	 * @param int $post_id
	 * @param string $customer_email
	 * @return void
	 */
	public function setCustomerEmail( $post_id, $customer_email ) {
		update_post_meta($post_id, $this->meta_key_customer_email, $customer_email);
	}

	/**
	 * Set the product IDs for the FAQ
	 *
	 * @param int $post_id
	 * @param array $product_ids
	 * @return void
	 */
	public function setProductIds( $post_id, $product_ids ) {
		update_post_meta($post_id, $this->meta_key_product_ids, $product_ids);
	}

	/**
	 * Set the public/private status for the FAQ
	 *
	 * @param int $post_id
	 * @param string $public_private
	 * @return void
	 */
	public function setPublicPrivate( $post_id, $public_private ) {
		update_post_meta($post_id, $this->meta_key_public_private, $public_private);
	}

	/**
	 * Set the product name for the FAQ
	 *
	 * @param int $post_id
	 * @param string $product_name
	 * @return void
	 */
	public function setProductName( $post_id, $product_name ) {
		update_post_meta($post_id, $this->meta_key_product_name, $product_name);
	}
}
