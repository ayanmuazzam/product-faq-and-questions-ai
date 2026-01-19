<?php

namespace EXT_PFAQ\App\Blocks;

use EXT_PFAQ\Core\BaseBlock;
use EXT_PFAQ\Core\View;

use EXT_PFAQ\App\Models\FaqModel;
use EXT_PFAQ\App\Models\Settings;
use EXT_PFAQ\App\Models\UserModel;

/**
 * Class DisplayUserCommentsModal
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
class DisplayUserCommentsModal extends BaseBlock {

	/**
	 * Faq model instance
	 * 
	 * @var FaqModel
	 */
	private $faqModel;
	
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
		// Initialize the faq model
		$this->faqModel = FaqModel::boot();
		// Initialize the user model
		$this->userModel = UserModel::init();
	}

	/**
	 * Render the display user comments modal
	 * 
	 * @param array $params
	 * @return void
	 */
	public function toHtml( $params = array() ) {
		View::frontEcho('display-user-comments-modal');
	}
}
