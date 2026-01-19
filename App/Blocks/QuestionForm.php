<?php

namespace EXT_PFAQ\App\Blocks;

use EXT_PFAQ\Core\BaseBlock;
use EXT_PFAQ\Core\View;

use EXT_PFAQ\App\Models\UserModel;
use EXT_PFAQ\App\Models\Settings;


/**
 * Class QuestionForm
 * Handles the rendering of the question form block
 * 
 * This class is responsible for generating the HTML output of the question form block
 * in the WordPress editor. It processes configuration arrays and converts
 * them into properly formatted form fields with proper styling and layout.
 * 
 * @package EXT_PFAQ
 * @subpackage App\Blocks
 * @since 1.0.0
 */

class QuestionForm extends BaseBlock {
	/**
	 * The user model instance.
	 *
	 * @var UserModel
	 */
	private $userModel;

	/**
	 * The captcha settings model instance.
	 *
	 * @var Settings
	 */
	private $captchaSettingsModel;

	/**
	 * The general settings model instance.
	 *
	 * @var Settings
	 */
	private $generalSettingsModel;

	/**
	 * Constructor for the DisplaySettings class.
	 */
	public function __construct() {
		// Initialize the user model
		$this->userModel = UserModel::init();
		// Initialize the captcha settings model
		$this->captchaSettingsModel = Settings::getCaptchaSettings();
		// Initialize the general settings model
		$this->generalSettingsModel = Settings::getGeneralSettings();
	}

	/**
	 * Renders the HTML for the admin mini cart settings.
	 *
	 * @return void
	 */
	public function toHtml( $params = array() ) {
		View::frontEcho('question-form', $this->questionFormData());
	}

	/**
	 * Returns the question form data.
	 *
	 * @return array
	 */
	private function questionFormData() {
		$questionFormData = array(
			'product_ID' => get_the_ID(),
			'username' => $this->userModel->getCurrentUserDetails()['username'] ?? '',
			'email' => $this->userModel->getCurrentUserDetails()['email'] ?? '',
			'current_user_id' => $this->userModel->getCurrentUserDetails()['current_user_id'] ?? '',
			'google_captcha_site_key' => $this->captchaSettingsModel['google_captcha_site_key'] ?? '123',
			'google_captcha_enable' => $this->captchaSettingsModel['google_captcha'] ?? 'off',
			'block_title' => $this->generalSettingsModel['tab_title_product_single_page'] ?? 'Product Questions (FAQ)',
			'frontend_question_open' => $this->generalSettingsModel['frontend_question_open'] ?? 'off',
			'allow_guest_question' => $this->generalSettingsModel['allow_guest_question'] ?? 'off',
			'button_color' => $this->generalSettingsModel['buttons_color'] ?? '#000000',
			'button_text_color' => $this->generalSettingsModel['buttons_text_color'] ?? '#ffffff',
		);
		return $questionFormData;
	}
}
