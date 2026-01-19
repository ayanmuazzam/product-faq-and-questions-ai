<?php

namespace EXT_PFAQ\App\Controllers;

use EXT_PFAQ\App\Blocks\ProductFaqQuestions;
use EXT_PFAQ\Core\View;

use EXT_PFAQ\App\Models\FaqModel;
use EXT_PFAQ\App\Models\Settings;
use EXT_PFAQ\App\Models\UserModel;

class FaqController {
	/**
	 * Faq model instance
	 * 
	 * @var FaqModel
	 */
	private $faqModel;

	/**
	 * Question form block instance
	 * 
	 * @var QuestionForm
	 */
	private $productFaqQuestions;

	/**
	 * Plugin settings configuration array
	 * Contains all settings fields with their default values, labels, descriptions and types
	 *
	 * @var array
	 */
	private $generalSettingsModel;

	/**
	 * Google Recaptcha settings
	 * 
	 * @var array
	 */
	private $captchaSettingsModel;

	/**
	 * Email settings model instance
	 * 
	 * @var EmailSettings
	 */
	private $emailSettingsModel;

	/**
	 * User model instance
	 * 
	 * @var UserModel
	 */
	private $userModel;

	/**
	 * Constructor for the FaqController class.
	 * 
	 * Initializes the controller with name and version and sets up the settings tab.
	 *
	 * @param string $pluginName The name of the plugin
	 * @param string $version The version number of the plugin
	 * @since 1.0.0
	 */
	public function __construct() {
		// Initialize the FAQ model
		 $this->faqModel             = FaqModel::boot();
		 // Initialize the user model
		 $this->userModel            = UserModel::init();
		 // Initialize the product FAQ questions block
		 $this->productFaqQuestions  = new ProductFaqQuestions();
		 // Initialize the general settings model
		 $this->generalSettingsModel = Settings::getGeneralSettings();
		 // Initialize the Google Recaptcha settings
		 $this->captchaSettingsModel = Settings::getCaptchaSettings();
		 // Initialize the email settings model
		 $this->emailSettingsModel   = Settings::getEmailSettings();
	}

	/**
	 * Get all FAQs
	 * 
	 * @return void
	 */
	public function getFaqs() {
		check_ajax_referer( 'ext-pfaq-nonce', 'nonce' );
		$sortTypeArray = array();
		$page      = isset($_REQUEST['paged']) ? sanitize_text_field(wp_unslash($_REQUEST['paged'])) : '1';
		$limit     = isset($_REQUEST['limit']) ? sanitize_text_field(wp_unslash($_REQUEST['limit'])) : '10';
		$productID = isset($_REQUEST['productID']) ? sanitize_text_field(wp_unslash($_REQUEST['productID'])) : '';
		$sortType  = isset($_REQUEST['sortBy']) ? sanitize_text_field(wp_unslash($_REQUEST['sortBy'])) : 'most-recent';   
		$sortTypeArray = ( 'most-recent' === $sortType ) ? array( 'date', 'DESC' ) :
						 ( 'a-to-z' === $sortType ? array( 'title', 'ASC' ) :
						 ( 'z-to-a' === $sortType ? array( 'title', 'DESC' ) :
						 ( 'date-high-to-low' === $sortType ? array( 'date', 'DESC' ) :
						 ( 'date-low-to-high' === $sortType ? array( 'date', 'ASC' ) : array() ) ) ) );

		$faqQuestions            = $this->faqModel->getFaqs($limit, $page, $productID, $sortTypeArray);
		$productFaqQuestionsData = array(
		'product_faq' => $faqQuestions,
		'likes_dislikes' => $this->generalSettingsModel['likes_dislikes'] ?? 'off',
		'comment_open_closed' =>  $this->generalSettingsModel['comment_open_closed'] ?? 'off',
		'current_user_id' => $this->userModel->getCurrentUserDetails()['current_user_id'] ?? '',
		);
		$template                = View::front('product-faqs-and-questions', $productFaqQuestionsData);
		wp_send_json_success($template);
	}

	/**
	 * Create a new FAQ
	 * 
	 * @return void
	 */
	public function saveQuestion() {
		check_ajax_referer( 'ext-pfaq-nonce', 'nonce' );
		$data                   = $_REQUEST;
		$customerUserName       = $data['customerUsername'] ?? '';
		$customerEmail          = $data['customerEmail'] ?? '';
		$question               = $data['question'] ?? '';
		$questionType           = $data['questionType'] ?? '';
		$productID              = $data['productID'] ?? '';
		$googleRecaptcha        = $data['googleRecaptcha'] ?? '';
		$currentUserID          = $this->userModel->getCurrentUserDetails()['current_user_id'] ?? '';
		$notificationForClient  = $this->emailSettingsModel['notification_for_client'] ?? 'off';
		$adminEmails            = $this->emailSettingsModel['add_admin_emails'] ?? '';
		$captchaEnable          = $this->captchaSettingsModel['google_captcha'] ?? 'off';

		if (in_array($captchaEnable, array( 'on', 'true', 1 )) && empty($googleRecaptcha)) {
			wp_send_json_error();
		}

		if (empty($customerUserName) || empty($customerEmail) || empty($question) || empty($questionType) || empty($productID) || ( empty($currentUserID) && 'off' === $this->generalSettingsModel['allow_guest_question'] ) ) {
			wp_send_json_error();
		}

		if (!empty($googleRecaptcha)) {
			$googleRecaptchaSecretKey = $this->captchaSettingsModel['google_captcha_secret_key'] ?? '';
			$response                 = wp_remote_get('https://www.google.com/recaptcha/api/siteverify?secret=' . $googleRecaptchaSecretKey . '&response=' . $googleRecaptcha);
			$response                 = json_decode($response['body']);
			if (!$response->success) {
				wp_send_json_error();
			}
		}
		if (in_array($notificationForClient, array( 'on', 'true', 1 ))) {
			$this->sendEmailToClient($customerEmail);
		}

		$response = $this->saveFaqQuestion($customerUserName, $customerEmail, $question, $questionType, $productID, $currentUserID);

		if (is_wp_error($response)) {
			wp_send_json_error();
		} else {
			if (!empty($adminEmails)) {
				$productName   = get_the_title($productID);
				$adminEmails = explode(',', $adminEmails);
				foreach ($adminEmails as $adminEmail) {
					$this->sendEmailToAdmin($adminEmail, $question, $questionType, $productName);
				}
			}
			wp_send_json_success();
		}
	}

	/**
	 * Save FAQ question
	 * 
	 * @param string $customerUserName
	 * @param string $customerEmail
	 * @param string $question
	 * @param string $questionType
	 * @param int $productID
	 * @param int $currentUserID
	 * @return int|WP_Error Inserted FAQ ID or WP_Error on failure
	 */
	public function saveFaqQuestion($customerUserName, $customerEmail, $question, $questionType = 'public', $productID, $currentUserID) {
		$questionPublishPending = $this->generalSettingsModel['question_publish_pending'] ?? 'off';
		$post_status = ( in_array($questionPublishPending, array( 'on', 'true', 1 )) ) ? 'pending' : ( ( 'private' === $questionType ) ? 'pending' : 'publish' );
		return $this->faqModel->saveQuestion($customerUserName, $customerEmail, $question, $questionType, $productID, $currentUserID, $post_status);
	}

	/**
	 * Insert comment
	 * 
	 * @return void
	 */
	public function insertComment() {
		check_ajax_referer( 'ext-pfaq-nonce', 'nonce' );
		$data           = $_REQUEST;
		$faqID          = $data['faqID'] ?? '';
		$comment        = $data['comment'] ?? '';
		$commenter      = $data['commenter'] ?? '';
		$commenterEmail = $data['commenterEmail'] ?? '';
		$productID      = $data['productID'] ?? '';
		if (empty($faqID) || empty($comment) || empty($commenter) || empty($commenterEmail) || empty($productID)) {
			wp_send_json_error();
		}
		$commentsApprovedUnApproved = $this->generalSettingsModel['comments_approved_unapproved'] ?? 'off';

		$commentStatus = ( in_array($commentsApprovedUnApproved, array( 'on', 'true', 1 )) ) ? '0' : '1';
		$currentUserID = $this->userModel->getCurrentUserDetails()['current_user_id'] ?? '';
		$productName   = get_the_title($productID);
		$this->faqModel->insertComment($faqID, $comment, $commenter, $commenterEmail, $commentStatus, $currentUserID, $productName);
	}

	public function sendEmailToAdmin( $adminEmail, $question, $questionType, $productName ) {
		$subject = sprintf( __( 'Question has been submitted for the product %s', 'product-faqs-and-questions' ), $productName );
		$email_content  = sprintf(
			__( 'A %s question has been submitted for the product %s.', 'product-faqs-and-questions' ),
			$questionType ?? 'public',
			$productName
		);
		$email_content .= '<br><br>';
		$email_content .= sprintf( __( 'Question: %s', 'product-faqs-and-questions' ), $question );
		$email_content .= '<br><br>';
		
		$message = View::front('email-template-front', array(
			'subject' => $subject,
			'body' => $email_content,
			'headerFooterColor' => '#6b46c1',
			'headerFooterFontColor' => '#ffffff',
		));
		wp_mail($adminEmail, $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ));
	}

	/**
	 * Send email to client
	 * 
	 * @param string $customerEmail
	 * @param string $question
	 * @return void
	 */
	public function sendEmailToClient( $customerEmail ) {
		$subject     = $this->emailSettingsModel['client_email_subject'] ?? 'You Question Has Been Submitted';
		$email_content    = $this->emailSettingsModel['email_content'] ?? 'Your question has been submitted successfully. we will get back to you soon.';   
		$message = View::front('email-template-front', array(
			'subject' => $subject,
			'body' => $email_content,
			'headerFooterColor' => '#6b46c1',
			'headerFooterFontColor' => '#ffffff',
		));
		wp_mail($customerEmail, $subject, $message, array( 'Content-Type: text/html; charset=UTF-8' ));
	}
	
	/**
	 * Get current user comments in modal
	 * 
	 * @return void
	 */
	public function getCurrentUserComments() {
		check_ajax_referer( 'ext-pfaq-nonce', 'nonce' );
		$data = $_REQUEST;
		if (empty($data['faqID'])) {
			wp_send_json_error();
		}
		$faqComments['comments'] = $this->faqModel->getCommentsByPostID($data['faqID']);
		$faqComments['admin_answer'] = $this->faqModel->getAdminAnswer($data['faqID']);
		$template    = View::front('display-user-comments-modal', $faqComments);
		wp_send_json_success($template);
	}

	/**
	 * Like Dislike FAQ
	 * 
	 * @return void
	 */
	public function likeDislikeFaq() {
		check_ajax_referer( 'ext-pfaq-nonce', 'nonce' );
		$data          = $_REQUEST;
		$faqID         = $data['faqID'] ?? '';
		$action_type   = $data['action_type'] ?? '';
		$currentUserID = $this->userModel->getCurrentUserDetails()['current_user_id'] ?? '';
		if (!$faqID || !$currentUserID || !$action_type) {
			wp_send_json_error();
			return;
		}
		( 'ext_like_faq' == $action_type ) ? $this->faqModel->likeFaq($faqID, $currentUserID) :
			( ( 'ext_dislike_faq' == $action_type ) ? $this->faqModel->dislikeFaq($faqID, $currentUserID) : wp_send_json_error() );
	}

	/**
	 * Get AJAX based products
	 * 
	 * @return void
	 */
	public function getAjaxBasedProducts() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		// Get search term and sanitize input
		$search_term = isset( $_REQUEST['term'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['term'] ) ) : '';

		if ( empty( $search_term ) ) {
			echo wp_json_encode( $json );
			wp_die();
		}
		$this->faqModel->getAjaxBasedProducts( $search_term );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * Get AJAX based categories
	 * 
	 * @return void
	 */
	public function getAjaxBasedCategories() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		// Get search term and sanitize input
		$search_term = isset( $_REQUEST['term'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['term'] ) ) : '';

		if ( empty( $search_term ) ) {
			echo wp_json_encode( $json );
			wp_die();
		}
		$this->faqModel->getAjaxBasedCategories( $search_term );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}
}