<?php

namespace EXT_PFAQ\App\Blocks;

use EXT_PFAQ\Core\BaseBlock;
use EXT_PFAQ\Core\View;

use EXT_PFAQ\App\Models\FaqModel;
use EXT_PFAQ\App\Models\Settings;
use EXT_PFAQ\App\Models\UserModel;

/**
 * Class ProductFaqQuestions
 * Handles the rendering of the product FAQ questions block
 * 
 * This class is responsible for generating the HTML output of the product FAQ questions block
 * in the WordPress editor. It processes configuration arrays and converts
 * them into properly formatted form fields with proper styling and layout.
 * 
 * @package EXT_PFAQ
 * @subpackage App\Blocks
 * @since 1.0.0
 */
class ProductFaqQuestions extends BaseBlock {
	/**
	 * The user model instance.
	 *
	 * @var UserModel
	 */
	private $userModel;

	/**
	 * The FaqModel instance.
	 *
	 * @var FaqModel
	 */
	private $faqModel;

	/**
	 * The general settings model instance.
	 *
	 * @var Settings
	 */
	private $generalSettingsModel;

	/**
	 * The total question per page.
	 *
	 * @var int
	 */
	private $total_question_per_page;

	/**
	 * Constructor for the DisplaySettings class.
	 */
	public function __construct() {
		// Initialize the user model
		$this->userModel = UserModel::init();
		// Load the FaqModel instance.
		$this->faqModel = FaqModel::boot();
		// Load the general settings model instance.
		$this->generalSettingsModel = Settings::getGeneralSettings();
		// Load the total question per page.
		$this->total_question_per_page = $this->generalSettingsModel['total_question_per_page'] ?? 10;
	}

	/**
	 * Renders the HTML for the admin mini cart settings.
	 *
	 * @return void
	 */
	public function toHtml( $params = array() ) {
		View::frontEcho('product-faqs-and-questions', empty($params) ? $this->productAllFaqs() : $params);
	}

	/**
	 * Get all product faqs.
	 *
	 * @return array
	 */
	public function productAllFaqs() {
		$productFaq = $this->faqModel->getFaqs($this->total_question_per_page, 1, get_the_ID(), array( 'date', 'DESC' ));
		$productFaqQuestionsData = array(
			'product_faq' => $productFaq,
			'product_ID' => get_the_ID(),
			'current_user_id' => $this->userModel->getCurrentUserDetails()['current_user_id'] ?? '',
			'likes_dislikes' => $this->generalSettingsModel['likes_dislikes'] ?? 'off',
			'comment_open_closed' =>  $this->generalSettingsModel['comment_open_closed'] ?? 'off',
		);
		return $productFaqQuestionsData;
	}
}
