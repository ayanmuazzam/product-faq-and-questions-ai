<?php

namespace EXT_PFAQ\App\Helper;

use EXT_PFAQ\Core\CoreServices;

/**
 * Helper class for product selection based on settings
 * 
 * @package EXT_PFAQ\App\Helper
 */
class ProductSelectionHelper extends CoreServices {

	/**
	 * Singleton instance
	 * @var ProductSelectionHelper|null
	 */
    private static $instance = null;

	/**
	 * Private constructor to prevent direct instantiation
	 */
    private function __construct()
    {
        // Private constructor to prevent direct instantiation
    }

	/**
	 * Get the singleton instance of the class
	 * @return ProductSelectionHelper
	 */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

	/**
	 * Check if should be generated for this product
	 *
	 * @param WC_Product $product Product object
	 * @return bool
	 */
	private function shouldGenerateForProduct( $product, $settings ) {
		$productsSelection = $settings['product_categories_scope'] ?? 'all_products';

		if ('all_products' === $productsSelection) {
			return true;
		}

		return self::checkProductRestrictions($product, $settings);
	}

	/**
	 * Check product restrictions based on settings
	 */
	public static function checkProductRestrictions( $product, $settings ) {
		$criteria = self::parseSelectionCriteria($settings);
		
		if ('specific_products' === $criteria['category_selection']) {
			$is_matched = in_array($product->get_id(), $criteria['product_ids']);
			return 'apply_to' === $criteria['include_exclude'] ? $is_matched : !$is_matched;
		}
		
		if ('specific_categories' === $criteria['category_selection']) {
			$product_categories = $this->getProductCategories($product->get_id());
			$matched = array_intersect($criteria['category_ids'], $product_categories);
			return 'apply_to' === $criteria['include_exclude'] ? !empty($matched) : empty($matched);
		}
		
		return false;
	}

    /**
	 * Get total product count
	 * 
	 * @param array $settings Settings array
	 * @return int Total product count
	 */
	public function getTotalEntityCount( $settings = array() ) {
		$criteria = self::parseSelectionCriteria($settings);

		if (self::isApplyToProducts($criteria)) {
			return $this->getTotalProductsCountByIds($criteria['product_ids']);
		}
		
		if (self::isApplyToCategories($criteria)) {
			return $this->getTotalProductsCountByCategories($criteria['category_ids']);
		}
		
		return $this->getTotalProductsCount();
	}

	/**
	 * Get batch of products
	 */
	public function getEntityBatch( $batch_size, $offset, $settings = array() ) {
		$criteria = self::parseSelectionCriteria($settings);
		
		if (self::isApplyToProducts($criteria)) {
			return array_slice($criteria['product_ids'], $offset, $batch_size);
		}
		
		if (self::isApplyToCategories($criteria)) {
			$product_ids = $this->getProductsByCategoryIds($criteria['category_ids']);
			return array_slice($product_ids, $offset, $batch_size);
		}
		
		return $this->getProductsBatch($batch_size, $offset);
	}

    /**
	 * Parse selection criteria from settings
	 * 
	 * @param array $settings Settings array
	 * @return array Parsed criteria
	 */
	private static function parseSelectionCriteria( $settings ) {
		$category_selection = $settings['product_categories_scope'] ?? 'all_products';
		$include_exclude = $settings['include_exclude_products'] ?? 'apply_to';
		$product_restrictions = $settings['product_restriction'] ?? array();
		$category_restrictions = $settings['category_restriction'] ?? array();

		return array(
			'category_selection' => $category_selection,
			'include_exclude' => $include_exclude,
			'product_ids' => array_column($product_restrictions, 'value'),
			'category_ids' => array_column($category_restrictions, 'value'),
		);
	}

    /**
	 * Check if selection is for specific products with apply_to
	 * 
	 * @param array $criteria Selection criteria
	 * @return bool
	 */
	private static function isApplyToProducts( $criteria ) {
		return 'specific_products' === $criteria['category_selection'] && 'apply_to' === $criteria['include_exclude'];
	}

	/**
	 * Check if selection is for specific categories with apply_to
	 * 
	 * @param array $criteria Selection criteria
	 * @return bool
	 */
	private static function isApplyToCategories( $criteria ) {
		return 'specific_categories' === $criteria['category_selection'] && 'apply_to' === $criteria['include_exclude'];
	}

}