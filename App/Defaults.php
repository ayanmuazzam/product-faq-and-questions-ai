<?php

namespace EXT_PFAQ\App;

/**
 * Default configuration settings for the Save & Share Cart functionality
 * 
 * This class contains the default configuration values, labels, descriptions
 * and input types for all settings related to the Save & Share Cart module.
 * Settings are organized into sections like general settings, button settings etc.
 * 
 * @package EXT_PFAQ
 * @subpackage App
 */
 
/**
 * Get available OpenAI models for the dropdown
 * This function will try to fetch live models from OpenAI API if API key is available,
 * otherwise it returns a default set of models
 */
function getAvailableModels() {
	// Default models that are commonly available
	$defaultModels = array(
		'' => '-- Select Model --',
		'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
		'gpt-4' => 'GPT-4',
		'gpt-4-turbo' => 'GPT-4 Turbo',
		'gpt-4o-mini' => 'GPT-4o Mini',
		'gpt-4o' => 'GPT-4o (Latest)',
	);

	$models = get_option( 'ext_pfaq_available_models', array() );

	if ( ! empty( $models ) ) {
		$formattedModels = array();
		foreach ( $models as $model ) {
			$modelId = $model['id'] ?? '';
			$modelName = formatModelName( $modelId );
			$formattedModels[ $modelId ] = $modelName;
		}
		return $formattedModels;
	}
	
	// Return default models as fallback
	return $defaultModels;
}

/**
 * Format model name for display
 */
function formatModelName( $modelId ) {
	$modelNames = array(
		'gpt-4o' => 'GPT-4o (Latest)',
		'gpt-4o-mini' => 'GPT-4o Mini',
		'gpt-4-turbo' => 'GPT-4 Turbo',
		'gpt-4' => 'GPT-4',
		'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
		'gpt-3.5-turbo-16k' => 'GPT-3.5 Turbo 16K',
	);

	// Check for exact matches first
	if ( isset( $modelNames[ $modelId ] ) ) {
		return $modelNames[ $modelId ];
	}

	// Handle versioned models (e.g., gpt-4-0613)
	foreach ( $modelNames as $baseModel => $displayName ) {
		if ( strpos( $modelId, $baseModel ) === 0 ) {
			$version = str_replace( $baseModel . '-', '', $modelId );
			return $displayName . ' (' . strtoupper( $version ) . ')';
		}
	}

	// Fallback: convert dashes to spaces and capitalize
	return ucwords( str_replace( '-', ' ', $modelId ) );
}

function getDefaults() {
	
 
	$ext_pfaq_settings = array(
		'general_settings' => array(
			
			'tab_title_product_single_page' => array(
				'value' => 'Product questions',
				'label' => __('Tab Title on Product Page', 'product-faqs-and-questions'),
				'description' => __('Single Product Tab Title', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('This is the title that will appear on the FAQ tab on the single product page.', 'product-faqs-and-questions'),
			),
			'total_question_per_page' => array(
				'value' => '10',
				'label' => __('Total Question Per Page', 'product-faqs-and-questions'),
				'description' => __('Total Question display on Single page. Default 10', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Set the number of questions to display per page on the single product FAQ section. The default is 10.', 'product-faqs-and-questions'),
			),
			'question_publish_pending' => array(
				'value' => false,
				'label' => __('Question Publish/Pending', 'product-faqs-and-questions'),
				'description' => __('Status of Question Publish or Pending. Default is Publish', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, new questions will be set to "Pending" status and will require admin approval before being published.', 'product-faqs-and-questions'),
			),
			'frontend_question_open' => array(
				'value' => false,
				'label' => __('Frontend Question Open', 'product-faqs-and-questions'),
				'description' => __('If enabled, users will be able to submit questions from the frontend.', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, users will be able to submit questions from the frontend. If disabled, the question submission form will be hidden.', 'product-faqs-and-questions'),
			),
			'likes_dislikes' => array(
				'value' => false,
				'label' => __('Likes/Dislikes', 'product-faqs-and-questions'),
				'description' => __('If enabled, users will be able to like or dislike questions and answers.', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, users will be able to like or dislike questions and answers.', 'product-faqs-and-questions'),
			),
			'account_question_section_setting' => array(
				'value' => '10',
				'label' => __('My Account Question Section Setting', 'product-faqs-and-questions'),
				'description' => __('How many Questions you want to display in My Account. Default listing is 10', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Set the number of questions to display in the "My Account" section. The default is 10.', 'product-faqs-and-questions'),
			),
			'account_answer_section_setting' => array(
				'value' => '10',
				'label' => __('My Account Answer Section Setting', 'product-faqs-and-questions'),
				'description' => __('How many Answers you want to display in My Account. Default listing is 10', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Set the number of answers to display in the "My Account" section. The default is 10.', 'product-faqs-and-questions'),
			),
			'comments_approved_unapproved' => array(
				'value' => false,
				'label' => __('Comments Approved/Unapproved', 'product-faqs-and-questions'),
				'description' => __('Comments Approved/Unapproved Default is Approved', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, comments on FAQ questions will require admin approval before being published. Default is auto-approved.', 'product-faqs-and-questions'),
			),
			'account_tab_title' => array(
				'value' => 'My Questions',
				'label' => __('Tab Title on Account Page', 'product-faqs-and-questions'),
				'description' => __('My Account Tab Title', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('This is the title that will appear on the FAQ tab in the "My Account" section.', 'product-faqs-and-questions'),
			),
			'comment_open_closed' => array(
				'value' => false,
				'label' => __('Comment Open/Closed', 'product-faqs-and-questions'),
				'description' => __('Allow comments', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, users will be able to comment on FAQ questions. If disabled, comments will be closed.', 'product-faqs-and-questions'),
			),
			'button_text' => array(
				'value' => 'Have A Question',
				'label' => __('Button Text', 'product-faqs-and-questions'),
				'description' => __('Text for button under product price for adding new question. Default Have A Question', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('This is the text that will appear on the button for adding a new question under the product price.', 'product-faqs-and-questions'),
			),
			'have_a_question' => array(
				'value' => false,
				'label' => __('Have A Question', 'product-faqs-and-questions'),
				'description' => __('If enabled, the "Have A Question" button will be displayed under the product price.', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, the "Have A Question" button will be displayed under the product price. If disabled, it will be hidden.', 'product-faqs-and-questions'),
			),
			'buttons_color' => array(
				'value' => '#000000',
				'label' => __('Buttons Color', 'product-faqs-and-questions'),
				'description' => __('Buttons Color', 'product-faqs-and-questions'),
				'type' => 'color',
				'tooltip' => __('Set the background color for buttons in the FAQ section.', 'product-faqs-and-questions'),
			),
			'buttons_text_color' => array(
				'value' => '#ffffff',
				'label' => __('Buttons Text Color', 'product-faqs-and-questions'),
				'description' => __('Buttons Text Color', 'product-faqs-and-questions'),
				'type' => 'color',
				'tooltip' => __('Set the text color for buttons in the FAQ section.', 'product-faqs-and-questions'),
			),
			'allow_guest_question' => array(
				'value' => false,
				'label' => __('Allow Guest Question', 'product-faqs-and-questions'),
				'description' => __('If enabled, guests will be able to submit questions without logging in.', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, guests will be able to submit questions without logging in. If disabled, only logged-in users can submit   questions. In order to show the question form, you must also enable the "Frontend Question Open" setting.', 'product-faqs-and-questions'),
			),
		),
		'email_settings' => array(
			'notification_for_client' => array(
				'value' => false,
				'label' => __('Notification for Customer', 'product-faqs-and-questions'),
				'description' => __('For Customer Notificaiton about Question. Default is Disabled', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, customers will receive an email notification when a new question is submitted.', 'product-faqs-and-questions'),
			),
			'admin_email_subject' => array(
				'value' => 'New Answer To Your Question',
				'label' => __('Answer Email Subject', 'product-faqs-and-questions'),
				'description' => __('Subject of the email sent to the customer when a new answer is submitted by admin.', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Enter the subject line for the email notification sent to the admin when a new answer is submitted.', 'product-faqs-and-questions'),
			),
			'client_email_subject' => array(
				'value' => '',
				'label' => __('Question Email Subject', 'product-faqs-and-questions'),
				'description' => __('Subject of the email sent to the customer when a new question is submitted by customer.', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Enter the subject line for the email notification sent to the customer when a new question is submitted.', 'product-faqs-and-questions'),
			),
			'email_content' => array(
				'value' => '',
				'label' => __('Email Content', 'product-faqs-and-questions'),
				'description' => __('Content For Email When a Question is Submitted', 'product-faqs-and-questions'),
				'type' => 'textarea',
				'tooltip' => __('Enter the content of the email notification sent to clients. You can use placeholders like {question} to dynamically insert the question text.', 'product-faqs-and-questions'),
			),
			'add_admin_emails' => array(
				'value' => '',
				'label' => __('Add Admin Emails', 'product-faqs-and-questions'),
				'description' => __('Add Admin Emails to get notification about Question', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Enter additional admin email addresses separated by commas to receive notifications about new questions.', 'product-faqs-and-questions'),
			),
		),
		'google_captcha_settings' => array(
			'google_captcha' => array(
				'value' => false,
				'label' => __('Google Captcha', 'product-faqs-and-questions'),
				'description' => __('Enable Google Captcha for Question Submission', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, Google reCAPTCHA will be added to the question submission form to prevent spam.', 'product-faqs-and-questions'),
			),
			'google_captcha_site_key' => array(
				'value' => '',
				'label' => __('Google Captcha Site Key', 'product-faqs-and-questions'),
				'description' => __('Google Captcha Site Key', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Enter your Google reCAPTCHA site key here. You can obtain this key from the Google reCAPTCHA admin console.', 'product-faqs-and-questions'),
			),
			'google_captcha_secret_key' => array(
				'value' => '',
				'label' => __('Google Captcha Secret Key', 'product-faqs-and-questions'),
				'description' => __('Google Captcha Secret Key', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Enter your Google reCAPTCHA secret key here. This key is used for communication between your site and Google reCAPTCHA.', 'product-faqs-and-questions'),
			),
		),
		'auto_generate_faqs' => array(
			'enable_auto_generate_faqs' => array(
				'value' => false,
				'label' => __('Enable Auto Generate FAQs', 'product-faqs-and-questions'),
				'description' => __('If enabled, FAQs will be automatically generated based on product data.', 'product-faqs-and-questions'),
				'type' => 'checkbox',
				'tooltip' => __('If enabled, the system will automatically generate FAQs for products based on their descriptions and attributes.', 'product-faqs-and-questions'),
			),
			'open_ai_api_key' => array(
				'value' => '',
				'label' => __('OpenAI API Key', 'product-faqs-and-questions'),
				'description' => __('Enter your OpenAI API key to enable FAQ generation.', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('You can obtain an API key from the OpenAI platform. This key is required to access the AI services for generating FAQs.', 'product-faqs-and-questions'),
			),
			'generation_models' => array(
				'value' => '',
				'label' => __('Generation Models', 'product-faqs-and-questions'),
				'description' => __('Select the AI model to use for FAQ generation.', 'product-faqs-and-questions'),
				'type' => 'select',
				'options' => getAvailableModels(),
				'tooltip' => __('Choose the AI model that will be used to generate FAQs. Different models may produce varying quality and styles of responses. The list shows models available with your API key.', 'product-faqs-and-questions'),
			),
			'validate_connection' => array(
				'value' => false,
				'label' => __('Validate Connection', 'product-faqs-and-questions'),
				'description' => __('Test the connection to the OpenAI API using the provided API key.', 'product-faqs-and-questions'),
				'classes' => 'ext-pfaq-validate-connection-button',
				'type' => 'button',
				'tooltip' => __('Click this button to validate the connection to the OpenAI API. This will ensure that your API key is correct and that the service is reachable.', 'product-faqs-and-questions'),
			),
			'per_questions_against_product' => array(
				'value' => '10',
				'label' => __('Number of Questions per Product', 'product-faqs-and-questions'),
				'description' => __('Set the number of FAQs to generate for each product.', 'product-faqs-and-questions'),
				'type' => 'text',
				'tooltip' => __('Specify how many FAQs should be generated for each product. The default is 10 questions per product.', 'product-faqs-and-questions'),
			),
			'product_categories_scope' => array(
				'value' => 'all_products',
				'label' => __('Product / Categories Scope', 'product-faqs-and-questions'),
				'description' => __('Select the scope of products for FAQ generation.', 'product-faqs-and-questions'),
				'type' => 'select',
				'options' => array(
					'all_products' => __('All Products', 'product-faqs-and-questions'),
					'specific_categories' => __('Specific Categories', 'product-faqs-and-questions'),
					'specific_products' => __('Specific Products', 'product-faqs-and-questions'),
				),
				'tooltip' => __('Choose whether to generate FAQs for all products or only for products in specific categories.', 'product-faqs-and-questions'),
			),
			'include_exclude_products' => array(
				'value' => 'apply_to',
				'options' => array(
					'apply_to' => __('Include', 'bar-and-qr-codes'),
					'exclude_from' => __('Exclude', 'bar-and-qr-codes'),
				),
				'label' => __('Include / Exclude ', 'product-faqs-and-questions'),
				'description' => __('Decide whether to apply quick buy to the selected products or exclude them.', 'product-faqs-and-questions'),
				'type' => 'radio',
				'tooltip' => __('Choose to include or exclude specific products and categories.', 'product-faqs-and-questions'),
			),
			'product_restriction' => array(
				'value' => array(),
				'ajaxbased' => true, 
				'data_type' => 'products', // or 'orders' // or 'products' // or 'categories'
				'action' => 'ext_pfaq_ajax_based_products',
				'placeholder' => 'Empty will not restrict any product',
				'label' => __('Select Products', 'product-faqs-and-questions'),
				'description' => __('Select specific products for FAQ generation.', 'product-faqs-and-questions'),
				'type' => 'multi-select',
				'tooltip' => __('Choose products to include or exclude from FAQ generation.', 'product-faqs-and-questions'),
			),
			'category_restriction' => array(
				'value' => array(),
				'ajaxbased' => true, 
				'data_type' => 'categories', // or 'orders' // or 'products' // or 'categories'
				'action' => 'ext_pfaq_ajax_based_categories',
				'placeholder' => 'Empty will not restrict any category',
				'label' => __('Select Categories', 'product-faqs-and-questions'),
				'description' => __('Select specific categories for FAQ generation.', 'product-faqs-and-questions'),
				'type' => 'multi-select',
				'tooltip' => __('Choose categories to include or exclude from FAQ generation.', 'product-faqs-and-questions'),
			),
			'generate_faqs_cancel_generation' => array(
				'value' => false,
				'label' => __('Generate FAQs - Cancel Generation', 'product-faqs-and-questions'),
				'description' => __('Click the button to cancel ongoing FAQ generation and generate FAQs.', 'product-faqs-and-questions'),
				'type' => 'button_group',
				'buttons' => array(
					array(
						'label'       => __('Generate FAQs Now', 'product-faqs-and-questions'),
						'classes'     => 'button button-primary ext-pfaq-generate-faqs-button',
						'disabled'    => false,
					),
					array(
						'label'       => __('Cancel Generation', 'product-faqs-and-questions'),
						'classes'     => 'button button-secondary ext-pfaq-cancel-generation-button',
						'disabled'    => false,
					),
				),
				'tooltip' => __('Click "Generate FAQs Now" to start generating FAQs for your products. If you need to stop the process, click "Cancel Generation".', 'product-faqs-and-questions'),
			),
		)
	);
	// $logger = \wc_get_logger();
	// $logger->info('Loading default settings', array('source' => 'xyz'));
	
	return $ext_pfaq_settings;
}

/**
 * Gets the default values from settings
 * Purpose: Extracts and returns just the values from the default settings array
 */
function getDefaultsValues() {

	/** Don't remove this code
	 * This is the format returned by extractValues()
	 */
	$sample_returned_values = array(
		'general_settings' => array(
			'activate_save_share_cart' => array(
				'value' => true,
			),
				'text3' => array(
				'value' => 'Save Cart',
			),
				'background_color3' => array(
				'value' => '#FF0000',
			),
		),
		'save_cart_button_settings' => array(
			'activate_button' => array(
				'value' => true,
			),
				'text' => array(
				'value' => 'Save Cart',
			),
				'background_color' => array(
				'value' => '#FF0000',
			),
				'hover_background_color' => array(
				'value' => '#333333',
			),
				'text_color' => array(
				'value' => '#333333',
			),
				'hover_text_color' => array(
				'value' => '#FFFFFF',
			),
				'border_radius' => array(
				'value' => true,
			),
		),
		'share_cart_button_settings' => array(
			'activate_button' => array(
				'value' => true,
			),
			'text' => array(
				'value' => 'Share Cart',
			),
			'background_color' => array(
				'value' => '#FFFFFF',
			),
			'hover_background_color' => array(
				'value' => '#333333',
			),
			'text_color' => array(
				'value' => '#333333',
			),
			'hover_text_color' => array(
				'value' => '#FFFFFF',
			),
			'border_radius' => array(
				'value' => '10px 10px 10px 10px',
			),
		),
		'popup_options' => array(
			'save_cart_popup' => array(
				'heading_text' => array(
					'value' => 'Save Your Cart',
				),
					'wrapper_background_color' => array(
					'value' => 'rgba(0,0,0,0.6)',
				),
					'header_background_color' => array(
					'value' => '#FFFFFF',
				),
					'header_text_color' => array(
					'value' => '#333333',
				),
					'body_background_color' => array(
					'value' => '#FFFFFF',
				),
					'body_text_color' => array(
					'value' => '#333333',
				),
					'border_radius' => array(
					'value' => '10px 10px 10px 10px',
				),
					'animation' => array(
					'value' => 'fade-in',
				),
			),
		),
		'share_options' => array(
			'platform_buttons' => array(
				'facebook' => array(

					'text' => array(
						'value' => 'Facebook',
					),
					'icon' => array(
						'value' => 'https://cdn.icon-icons.com/icons2/642/PNG/512/facebook_icon-icons.com_59205.png',
					),
				),

				'x' => array(
					'text' => array(
						'value' => 'X',
					),
					'icon' => array(
						'value' => 'https://upload.wikimedia.org/wikipedia/commons/5/57/X_logo_2023_%28white%29.png',
					),
				),
				'instagram' => array(
					'text' => array(
						'value' => 'Instagram',
					),
					'icon' => array(
						'value' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/2048px-Instagram_icon.png',
					),
				),
				'whatsapp' => array(
					'text' => array(
						'value' => 'WhatsApp',
					),
					'icon' => array(
						'value' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6b/WhatsApp.svg/767px-WhatsApp.svg.png',
					),
				),
			),

			'share_text' => array(
				'value' => 'Recover your cart',
			),
		),
	);


	$values = extractValues( getDefaults() );
	return $values;
}

/**
 * Updates default settings with new values
 * Purpose: Takes new values and injects them into the default settings structure
 *
 * @param array $values The new values to inject
 * @return array Updated settings array
 */
function getRenderableSettings( $values ) {
	
	
	// $pathsFromValues = traverseFromValus( $values );

	/**Don't remove this code
	 * This is the format returned by traverseFromValues()
	 */
	$sample_PathsFromValues = array(
		'general_settings.activate_save_share_cart' => true,
		'save_cart_button_settings.activate_button' => true,
		'save_cart_button_settings.text' => 'Save Cart',
		'save_cart_button_settings.background_color' => '#FFFFFF',
		'save_cart_button_settings.hover_background_color' => '#333333',
		'save_cart_button_settings.text_color' => '#333333',
		'save_cart_button_settings.hover_text_color' => '#FFFFFF',
		'save_cart_button_settings.border_radius' => true,
		'share_cart_button_settings.activate_button' => true,
		'share_cart_button_settings.text' => 'Share Cart',
		'share_cart_button_settings.background_color' => '#FFFFFF',
		'share_cart_button_settings.hover_background_color' => '#333333',
		'share_cart_button_settings.text_color' => '#333333',
		'share_cart_button_settings.hover_text_color' => '#FFFFFF',
		'share_cart_button_settings.border_radius' => '10px 10px 10px 10px',
		'popup_options.save_cart_popup.heading_text' => 'Save Your Cart',
		'popup_options.save_cart_popup.wrapper_background_color' => 'rgba(0,0,0,0.6)',
		'popup_options.save_cart_popup.header_background_color' => '#FFFFFF',
		'popup_options.save_cart_popup.header_text_color' => '#333333',
		'popup_options.save_cart_popup.body_background_color' => '#FFFFFF',
		'popup_options.save_cart_popup.body_text_color' => '#333333',
		'popup_options.save_cart_popup.border_radius' => '10px 10px 10px 10px',
		'popup_options.save_cart_popup.animation' => 'fade-in',
		'share_options.platform_buttons.facebook.text' => 'Facebook',
		'share_options.platform_buttons.facebook.icon' => 'https://cdn.icon-icons.com/icons2/642/PNG/512/facebook_icon-icons.com_59205.png',
		'share_options.platform_buttons.x.text' => 'X',
		'share_options.platform_buttons.x.icon' => 'https://upload.wikimedia.org/wikipedia/commons/5/57/X_logo_2023_%28white%29.png',
		'share_options.platform_buttons.instagram.text' => 'Instagram',
		'share_options.platform_buttons.instagram.icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/2048px-Instagram_icon.png',
		'share_options.platform_buttons.whatsapp.text' => 'WhatsApp',
		'share_options.platform_buttons.whatsapp.icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6b/WhatsApp.svg/767px-WhatsApp.svg.png',
		'share_options.share_text' => 'Recover your cart Testtt',
	);
		
	$pathsFromValues = traverse( $values );

	// echo "<br/>getRenderableSettings called<br/>";
	// echo "<br/>pathsFromValues: <pre>";
	// print_r($pathsFromValues);
	// echo "<br/>";
	// die();


	/**This will return the Full default settings wiht
	 * values passed in $pathsFromValues 
	 * */
	$renderableArray = injectValue( getDefaults(), $pathsFromValues, $values);


	// echo "<br/>renderableArray called<br/>";
	// echo "<br/>renderableArray: <pre>";
	// print_r($renderableArray);
	// echo "<br/>";
	// die();


	return $renderableArray;
}

/**
 * Flattens a nested array into dot notation paths
 * Purpose: Converts nested settings array into flat array with dot-separated keys
 *
 * @param array $array The array to traverse
 * @param string $path Current path
 * @param array $paths Reference to store paths
 * @return array Flattened array with dot notation paths
 */
function traverse( $array, $path = '', &$paths = array() ) {
	foreach ($array as $key => $value) {
		$currentPath = $path ? $path . '.' . $key : $key;
		
		if (is_array($value)) {
			if (isset($value['value'])) {
				$paths[$currentPath] = $value['value'];
			} else {
				traverse($value, $currentPath, $paths);
			}
		}
	}
	return $paths;
}

/**
 * Flattens a values array into dot notation paths
 * Purpose: Similar to traverse() but specifically for value arrays
 *
 * @param array $array The array to traverse
 * @param string $path Current path
 * @param array $paths Reference to store paths
 * @return array Flattened array with dot notation paths
 */
function traverseFromValus( $array, $path = '', &$paths = array() ) {
	foreach ($array as $key => $value) {
		$currentPath = $path ? $path . '.' . $key : $key;
		
		if (is_array($value)) {
			traverseFromValus($value, $currentPath, $paths);
		} else {
			$paths[$currentPath] = $value;
		}
	}
	return $paths;
}

/**
 * Extracts values from settings array
 * Purpose: Creates a new array containing only the value fields from settings
 *
 * @param array $settings The settings array to extract from
 * @return array Array containing only values
 */
function extractValues( $settings ) {
	$values = array();
	$extractRecursive = function ( $array ) use ( &$extractRecursive ) {
		if (isset($array['value'])) {
			// return $array['value'];
			return array( 'value' => $array['value'] );
		}
		
		$result = array();
		foreach ($array as $key => $item) {
			if (is_array($item)) {
				$result[$key] = $extractRecursive($item);
			}
		}
		return $result;
	};
	
	foreach ($settings as $section_key => $section) {
		$values[$section_key] = $extractRecursive($section);
	}
  
	return $values;
}

/** Works similar to extractValues and is working
*/
function extractValuesCustom( $settings ) {
	$newSettings = array();
	recurisiveSettings( $settings, $newSettings);
	return $newSettings;
}

/**Recursive methods */
function recurisiveSettings( $settings, &$newSettings ) {

	foreach ($settings as $section_key => $section) {
		 
		if (is_array($section )) {

			if ( isset($section['value']) ) {

				$newSettings[$section_key]['value'] = $section['value'];
				 

			} else {
				$newSettings[$section_key] = extractValuesCustom($section);
			}

		} 
	 
	}

	return $newSettings;
}

/**
 * Injects values into default settings
 * Purpose: Updates the default settings array with new values while maintaining structure
 *
 * @param array $defaults Original defaults array
 * @param array $paths Flattened paths array
 * @param array $values New values to inject
 * @return array Updated defaults array
 */
function injectValue( $defaults, $paths, $values ) {
	$updatedDefaults = $defaults;
	foreach ($paths as $path => $value) {
		$pathParts = explode('.', $path);
		$sectionKey = $pathParts[0];
		
		// Only proceed if section exists in defaults
		if (isset($defaults[$sectionKey])) {
			$current = &$values;
			
			foreach ($pathParts as $key) {
				if (!isset($current[$key])) {
					$current[$key] = array();
				}
				$current = &$current[$key];
			}
			
			$current = array( 'value' => $value );
			
			// Update the defaults array with the new value
			$defaultCurrent = &$updatedDefaults;

			foreach ($pathParts as $key) {
				if (!isset($defaultCurrent[$key])) {
					$defaultCurrent[$key] = array();
				}
				$defaultCurrent = &$defaultCurrent[$key];
			}
			$defaultCurrent['value'] = $value;
		}
	}

	return $updatedDefaults;
}

/**
 * Injects values into default settings
 * Purpose: Updates the default settings array with new values while maintaining structure
 *
 * @param array $defaults Original defaults array
 * @param array $paths Flattened paths array
 * @param array $values New values to inject
 * @return array Updated defaults array
 */
function injectValue_( $defaults, $paths, $values ) {

	$updatedDefaults = $defaults;
	// _ with variable denotes that these are sample values
	foreach ($paths as $path => $value) {
		$path_ = 'share_cart_button_settings.hover_background_color';
		
		// what i want is that to have a key like [share_cart_button_settings][hover_background_color]
		// so i can access it like $values['share_cart_button_settings']['hover_background_color']
		// and assign this to $defaults['share_cart_button_settings']['hover_background_color']['value]

		$pathParts = explode('.', $path);
		$current = &$values;
		
		foreach ($pathParts as $key) {
			if (!isset($current[$key])) {
				$current[$key] = array();
			}
			$current = &$current[$key];
		}
		
		$current = array( 'value' => $value );
		
		// Update the defaults array with the new value
		$defaultCurrent = &$updatedDefaults;

		foreach ($pathParts as $key) {
			if (!isset($defaultCurrent[$key])) {
				$defaultCurrent[$key] = array();
			}
			$defaultCurrent = &$defaultCurrent[$key];
		}
		$defaultCurrent['value'] = $value;
  
	}

	return $updatedDefaults;
}

/**
 * Extracts values from settings array
 * Purpose: Creates a new array containing only the value fields from settings
 *
 * @param array $settings The settings array to extract from
 * @return array Array containing only values
 */
function extractValues__( $settings ) {
	$values = array();
	
	function extractRecursive( $array ) {
		if (isset($array['value'])) {
			// return $array['value'];
			return array( 'value' => $array['value'] );
		}
		
		$result = array();
		foreach ($array as $key => $item) {
			if (is_array($item)) {
				$result[$key] = extractRecursive($item);
			}
		}
		return $result;
	}
	
	foreach ($settings as $section_key => $section) {
		$values[$section_key] = extractRecursive($section);
	}
	
	return $values;
}
