<?php

namespace EXT_PFAQ\App\Blocks;

use EXT_PFAQ\Core\BaseBlock;
use EXT_PFAQ\Core\View;

use EXT_PFAQ\App\Models\FaqModel;
use EXT_PFAQ\App\Models\Settings;
use EXT_PFAQ\App\Models\UserModel;

/**
 * Class DisplayUserAnswers
 * Handles the rendering of the product FAQ Answers block
 * 
 * This class is responsible for generating the HTML output of the product FAQ Answers block
 * in the WordPress editor. It processes configuration arrays and converts
 * them into properly formatted form fields with proper styling and layout.
 * 
 * @package EXT_PFAQ
 * @subpackage App\Blocks
 * @since 1.0.0
 */
class DisplayUserAnswers extends BaseBlock {
	/**
	 * Faq model instance
	 * 
	 * @var FaqModel
	 */
	private $faqModel;

	/**
	 * General settings model instance
	 * 
	 * @var Settings
	 */
	private $generalSettingsModel;

	/**
	 * User model instance
	 * 
	 * @var UserModel
	 */
	private $userModel;

	/**
	 * Constructor for the DisplaySettings class.
	 */
	public function __construct() {
		// Initialize the FaqModel
		$this->faqModel = FaqModel::boot();
		// Initialize the general settings model
		$this->generalSettingsModel = Settings::getGeneralSettings();
		// Initialize the user model
		$this->userModel = UserModel::init();
	}

	/**
	 * Renders the HTML for the admin mini cart settings.
	 *
	 * @return void
	 */
	public function toHtml( $params = array() ) {
		View::frontEcho('display-user-answers', empty($params) ? $this->displayUserAnswersData() : $params);
	}

	/**
	 * Get all user Answers
	 * 
	 * @return array
	 */
	public function displayUserAnswersData() {
		$currentUserID = $this->userModel->getCurrentUserDetails()['current_user_id'] ?? '';
		$userAnswers= $this->faqModel->getCurrentUserAnswers($currentUserID);

		$displayUserAnswersData = array(
			'userAnswers' => $userAnswers,
			'username' => $this->userModel->getCurrentUserDetails()['username'] ?? '',
		);
		return $displayUserAnswersData;
	}
}
