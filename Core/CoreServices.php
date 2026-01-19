<?php

namespace EXT_PFAQ\Core;

/**
 * Class CoreServices
 * 
 * This class handles general product and order queries for the EXT_PFAQ plugin.
 * It provides methods to get products and orders with search functionality. 
 * 
 * @package EXT_PFAQ
 * @subpackage Core
 */
class CoreServices {
	/**
	 * Singleton instance
	 * 
	 * @var CoreServices|null
	 */
	private static $instance = null;

	/**
	 * Constructor
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance of the class
	 * 
	 * @return CoreServices
	 */
	public static function boot() {
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Get Post Date
	 * 
	 * Retrieves the post date for a given post ID
	 * 
	 * @param int $post_id The ID of the post
	 * @return string The post date in 'Y-m-d H:i:s' format
	 */
	public function getPostDate( $post_id ) {
		return get_post_field( 'post_date', $post_id );
	}

	/**
	 * Get Post Modified Date
	 * 
	 * Retrieves the post modified date for a given post ID
	 * 
	 * @param int $post_id The ID of the post
	 * @return string The post modified date in 'Y-m-d H:i:s' format
	 */
	public function getPostModified( $post_id ) {
		return get_post_field( 'post_modified', $post_id );
	}
	
	/**
	 * Check if Product is Variable
	 * 
	 * Determines if a product is of type 'variable'
	 * 
	 * @param int $product_id The ID of the product
	 * @return bool True if the product is variable, false otherwise
	 */
	public function isVariableProduct( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $product && $product->is_type( 'variable' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Get Variable Product Variations
	 * 
	 * Retrieves the variation IDs for a variable product
	 * 
	 * @param int $product_id The ID of the variable product
	 * @return array List of variation IDs
	 */
	public function getProductVariations( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $product && $product->is_type( 'variable' ) ) {
			return $product->get_children();
		}
		return array();
	}

	/**
	 * Get All Orders
	 * 
	 * Retrieves all orders with specific statuses
	 * 
	 * @return array List of WC_Order objects
	 */
	public function getAllOrders() {
		// Get all orders with specific statuses
		$orders = wc_get_orders(array(
			'limit' => -1,
			'status' => array( 'completed', 'processing', 'on-hold', 'pending' ),
		));
		return $orders;
	}

	/**
	 * Get All Products
	 * 
	 * Retrieves all published products
	 * 
	 * @return array List of WC_Product objects
	 */
	public function getAllProducts() {
		// Get all products
		$products = wc_get_products(array(
			'limit' => -1,
			'status' => 'publish',
		));
		return $products;
	}

	/**
	 * Get Batch of Products
	 * 
	 * Retrieves a batch of products with pagination
	 * 
	 * @param int $limit Number of products to retrieve
	 * @param int $offset Offset for pagination
	 * @return array List of WC_Product objects
	 */
	public function getProductsBatch( $limit, $offset ) {
		// Get products with pagination
		$products = wc_get_products(array(
			'limit' => $limit,
			'offset' => $offset,
			'status' => 'publish',
			'return' => 'ids',
		));
		return $products;
	}

	/**
	 * Get Batch of Orders
	 * 
	 * Retrieves a batch of orders with pagination
	 * 
	 * @param int $limit Number of orders to retrieve
	 * @param int $offset Offset for pagination
	 * @return array List of WC_Order objects
	 */
	public function getOrdersBatch( $limit, $offset ) {
		// Get orders with pagination
		$orders = wc_get_orders(array(
			'limit' => $limit,
			'offset' => $offset,
			'status' => array( 'completed', 'processing', 'on-hold', 'pending' ),
			'return' => 'ids',
		));
		return $orders;
	}

	/**
	 * Get Total Products Count by IDs
	 * 
	 * Retrieves the total count of products based on an array of product IDs
	 * 
	 * @param array $product_ids Array of product IDs
	 * @return int Total number of products matching the IDs
	 */
	public function getTotalProductsCountByIds( $product_ids ) {
		return count($product_ids);
	}

	/**
	 * Get Products by Category IDs
	 * 
	 * Retrieves products that belong to specified category IDs
	 * 
	 * @param array $category_ids Array of category IDs
	 * @return array List of product IDs in the specified categories
	 */
	public function getProductsByCategoryIds( $category_ids ) {
		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		$args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'tax_query'      => array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $category_ids,
					'operator' => 'IN',
				),
			),
			'fields'         => 'ids',
		);
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_tax_query

		$query = new \WP_Query( $args );

		return $query->posts;
	}

	/**
	 * Get Total Products Count by Categories
	 * 
	 * Retrieves the total count of products within specified categories
	 * 
	 * @param array|int $category_ids Array or single category ID
	 * @return int Total number of products in the specified categories
	 */
	public function getTotalProductsCountByCategories( $category_ids ) {
		// Return 0 if no categories provided
		if ( empty( $category_ids ) ) {
			return 0;
		}

		// Normalize category IDs to an array of integers
		if ( ! is_array( $category_ids ) ) {
			$category_ids = array( $category_ids );
		}
		$category_ids = array_map( 'intval', $category_ids );

		// Use WP_Query with posts_per_page = 1 and no_found_rows = false so that
		// WP computes the total count (found_posts) without loading all IDs.
		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		$query_args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => false,
			'tax_query'      => array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $category_ids,
					'operator' => 'IN',
				),
			),
		);
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_tax_query

		$query = new \WP_Query( $query_args );

		return (int) $query->found_posts;
	}

	/**
	 * Get Total Products Count
	 * 
	 * Retrieves the total count of published products
	 * 
	 * @return int Total number of published products
	 */
	public function getTotalProductsCount() {
		// Get total count of published products
		$count_data = wc_get_products(array(
			'limit' => -1,
			'status' => 'publish',
			'return' => 'ids',
		));
		return count($count_data);
	}

	/**
	 * Get Total Orders Count
	 * 
	 * Retrieves the total count of orders with specific statuses
	 * 
	 * @return int Total number of orders with specified statuses
	 */
	public function getTotalOrdersCount() {
		// Get total count of orders with specific statuses
		$count_data = wc_get_orders(array(
			'limit' => -1,
			'status' => array( 'completed', 'processing', 'on-hold', 'pending' ),
			'return' => 'ids',
		));
		return count($count_data);
	}

	/**
	 * Get Product Categories
	 * 
	 * Retrieves all product categories
	 * 
	 * @return array List of WP_Term objects for product categories
	 */
	public function getTerms() {
		$terms = get_terms(array(
			'taxonomy' => 'product_cat',
			'hide_empty' => false,
			'orderby' => 'name',
			'order' => 'ASC',
		));
		return $terms;
	}

	/**
	 * Get Products
	 * 
	 * Retrieves all products from the database
	 */
	public function getProducts( $search_term ) {
		$json = array();

		// Fetch products using WooCommerce function
		$products_args = array(
			'limit'  => 100,        // Get all products you can change this to a specific number if needed
			'status' => 'publish', // Only published products
			's'      => $search_term, // Search by product title
		);

		// Get products
		$products = wc_get_products( $products_args );

		// Loop through products and add to JSON array
		foreach ( $products as $product ) {
			$json[] = array(
				'id'   => $product->get_id(),
				'text' => $product->get_name(),
			);
		}

		// Return JSON
		echo wp_json_encode( $json );
	}

	/**
	 * Add Admin Notice
	 * 
	 * Adds an admin notice to be displayed in the WordPress admin area
	 * 
	 * @param string $message The message to display
	 * @param string $type The type of notice ('success', 'error', 'warning', 'info')
	 * @param string $id Optional unique identifier for the notice. If not provided, one will be generated.
	 */
	public function addAdminNotice( $message, $type = 'success', $id = '' ) {
		// Retrieve existing notices
		$notices = get_option('fme_admin_notices', array());
		
		// Generate unique ID if not provided
		if ( empty( $id ) ) {
			$id = 'notice_' . time() . '_' . wp_generate_password( 8, false );
		}
		
		// Add notice with ID as key
		$notices[ $id ] = array(
			'id'      => $id,
			'message' => $message,
			'type'    => $type,
		);
		
		update_option('fme_admin_notices', $notices);
		
		return $id;
	}

	/**
	 * Get Admin Notices
	 * 
	 * Retrieves admin notices from the database without clearing them
	 * 
	 * @return array List of admin notices
	 */
	public function getAdminNotices() {
		$notices = get_option('fme_admin_notices', array());
		return $notices;
	}

	/**
	 * Dismiss Admin Notice
	 * 
	 * Removes a specific admin notice from the database by ID
	 * 
	 * @param string $notice_id The ID of the notice to dismiss
	 * @return bool True if notice was found and removed, false otherwise
	 */
	public function dismissAdminNotice( $notice_id ) {
		$notices = get_option('fme_admin_notices', array());
		if ( isset( $notices[ $notice_id ] ) ) {
			unset( $notices[ $notice_id ] );
			update_option('fme_admin_notices', $notices);
			return true;
		}
		
		return false;
	}

	/**
	 * Get Orders
	 *
	 * Retrieves orders from the database based on search term
	 *
	 * @param string $search_term The search term for filtering orders
	 * @return void
	 */
	public function getOrders( $search_term, $page ) {
		$json = array();
		$per_page = 10;
		// Fetch orders using WooCommerce function
		$orders_args = array(
			'limit' => $per_page,
			'page' => $page,
			'orderby' => 'date',
			'order' => 'DESC',
			'return' => 'objects',
			'type' => array( 'shop_order' ),
			'status' => array( 'wc-completed', 'wc-processing', 'wc-on-hold', 'wc-pending' ),
			's' => $search_term,
		);

		// Get orders
		$orders = wc_get_orders($orders_args);

		// Loop through orders and add to JSON array
		foreach ($orders as $order) {
			$order_id = $order->get_id();
			$display_text = sprintf(
				'#%s - %s %s',
				$order_id,
				$order->get_billing_first_name(),
				$order->get_billing_last_name()
			);

			$json[] = array(
				'id'   => $order_id,
				'text' => $display_text,
			);
		}

		// Return JSON
		return $json;
	}

	/**
	 * Get product categories by product ID
	 *
	 * @param int $product_id Product ID
	 * @return array Array of category IDs
	 */
	public static function getProductCategories( $product_id ) {
		if ( empty( $product_id ) ) {
			return array();
		}

		$terms = get_the_terms( $product_id, 'product_cat' );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		// Return an array of category IDs
		return array_map( 'intval', wp_list_pluck( $terms, 'term_id' ) );
	}
}
