<div class="heading-tab">
	<h3><?php echo esc_html($data['block_title']); ?></h3>
	<?php if (in_array($data['frontend_question_open'], array( 'on', 'true', 1 ))) : ?>
		<?php if ('on' == $data['allow_guest_question'] || 0 < $data['current_user_id']) : ?>
			<button type="button" id="add-question" 
				class="ext-pfaq-buttons-style"><?php esc_html_e('ASK A Question', 'product-faqs-and-questions'); ?></button>
		<?php else : ?>
			<a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">
				<button type="button" id="redirect-login" 
					class="ext-pfaq-buttons-style"><?php esc_html_e('Login to Ask a Question', 'product-faqs-and-questions'); ?></button>
			</a>
		<?php endif; ?>
	<?php endif; ?>
</div>
<?php if (0 < $data['current_user_id'] || 'on' == $data['allow_guest_question'] ) : ?>
<div class="message-container" style="display: none;">
	<strong><?php esc_html_e('Success!', 'product-faqs-and-questions'); ?></strong>
	<h4><?php esc_html_e('Question Added Successfully', 'product-faqs-and-questions'); ?></h4>
</div>
<input type="hidden" id="ext-pfaq-product-id" name="ext-pfaq-product-id" class="ext-pfaq-input-styles"
			value="<?php echo esc_attr($data['product_ID']); ?>">
<div class="question-form-container">
	<div class="question-form">
		<input type="text" id="ext-pfaq-username" name="ext-pfaq-username" class="ext-pfaq-input-styles form-validation" placeholder="<?php esc_html_e('Your Name', 'product-faqs-and-questions'); ?>"
			value="<?php echo esc_attr($data['username']); ?>">
		<input type="text" id="ext-pfaq-useremail" name="ext-pfaq-useremail" placeholder="<?php esc_html_e('Your Email', 'product-faqs-and-questions'); ?>"
			class="ext-pfaq-input-styles form-validation" value="<?php echo esc_attr($data['email']); ?>">
		<textarea rows="4" id="ext-pfaq-yourquestion" name="ext-pfaq-yourquestion" placeholder="<?php esc_html_e('Your Question', 'product-faqs-and-questions'); ?>"
			class="ext-pfaq-input-styles form-validation"></textarea>
		<p>
			<label
				for="private-question"><?php esc_html_e('Private Question...?', 'product-faqs-and-questions'); ?></label>
			<input type="checkbox" id="private-question" name="private-question">
		</p>
		<?php if (in_array($data['google_captcha_enable'], array( 'on', 'true', 1 ))) : ?>
		<!-- Google reCAPTCHA widget -->
		<div id="g-recaptcha-response" class="g-recaptcha"
			data-sitekey="<?php echo esc_attr($data['google_captcha_site_key']); ?>"></div>
		<p id="ext-pfaq-captcha-error">
			<?php esc_html_e('Robot verification failed, please try again.', 'product-faqs-and-questions'); ?></p>
		<?php endif; ?>
		<button type="button" id="ext-submit-question"
			class="ext-pfaq-buttons-style"><?php esc_html_e('ADD QUESTION', 'product-faqs-and-questions'); ?></button>
	</div>
</div>
<?php endif; ?>