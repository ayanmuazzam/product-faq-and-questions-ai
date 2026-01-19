 <?php
 use EXT_PFAQ\Core\AssetManager;
 $paginationLinks = array_pop($data['product_faq']);
	?>
 <div class="ext-pfaq-sort-by">
	 <label for="sort-by"><?php esc_html_e('Sort by', 'product-faqs-and-questions'); ?></label>
	 <select id="sort-by" name="sort-by">
		 <option value="most-recent"><?php esc_html_e('Most Recent', 'product-faqs-and-questions'); ?></option>
		 <option value="a-to-z"><?php esc_html_e('Question A to Z', 'product-faqs-and-questions'); ?></option>
		 <option value="z-to-a"><?php esc_html_e('Question Z to A', 'product-faqs-and-questions'); ?></option>
		 <option value="date-high-to-low"><?php esc_html_e('Date High to Low', 'product-faqs-and-questions'); ?>
		 </option>
		 <option value="date-low-to-high"><?php esc_html_e('Date Low to High', 'product-faqs-and-questions'); ?>
		 </option>
	 </select>
 </div>
 <input type="hidden" id="ext-pfaq-product-id_comment" name="ext-pfaq-product-id" class="ext-pfaq-input-styles"
	 value="<?php echo esc_attr($data['product_ID'] ?? ''); ?>">
 <div class="ext-pfaq-faq-questions">
	 <div class="ext-pfaq-question-list">
		 <?php if (!empty($data['product_faq'])) : ?>
		 <ul class='pagination-container'>
				<?php foreach ($data['product_faq'] as $faq) : ?>
			 <li class="ext-faq-list-quesions" data-id="<?php echo esc_attr($faq['id']); ?>">
				 <div class="ext-pfaq-question-content">
					 <div class='ext-pfaq-question ext-pfaq-question-plus-symbol'>
						 <?php echo esc_html($faq['question']); ?></div>
					 <div class='ext-pfaq-answers'>
						 <p><?php echo esc_html($faq['content']) ?? ''; ?></p>
						 <?php if (in_array($data['likes_dislikes'], array( 'on', 'true', 1 )) && 0 < $data['current_user_id']) : ?>
						 <div class="ext-pfaq-likes-dislikes-buttons">
							 <div class="ext-pfaq-like-button" data-id="<?php echo esc_attr($faq['id']); ?>">
								 <img src="<?php echo esc_attr(AssetManager::getFrontendImageUrl('thumbs-up.svg')); //phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>"
									 alt="thumbs-up" class="thumbs-up" height="20" width="20">
								 <span
									 class="ext-pfaq-likes-count-span">(<?php echo esc_html(!empty($faq['likesOnPost']) ? $faq['likesOnPost'] : '0'); ?>)</span>
							 </div>
							 <div class="ext-pfaq-dislike-button" data-id="<?php echo esc_attr($faq['id']); ?>">
								 <img src="<?php echo esc_attr(AssetManager::getFrontendImageUrl('thumbs-down.svg')); //phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage ?>"
									 alt="thumbs-down" class="thumbs-down" height="20" width="20">
								 <span
									 class="ext-pfaq-dislikes-count-span">(<?php echo esc_html(!empty($faq['dislikesOnPost']) ? $faq['dislikesOnPost'] : '0'); ?>)</span>
							 </div>
						 </div>
						 <?php endif; ?>
						 <?php if (!empty($faq['ansewerBy'])) : ?>
						 <div class="ext-pfaq-answers-by">
							 <span><?php esc_html_e('By:', 'product-faqs-and-questions'); ?>
								 <?php echo esc_html($faq['ansewerBy']); ?></span>
						 </div>
						 <?php endif; ?>
						 <div class="public-comments">
							 <?php foreach ($faq['comments'] as $userComment) : ?>
							 <div class="comments-threads">
								 <p><?php echo esc_html($userComment['comment']); ?></p>
								 <div class="ext-pfaq-answers-by">
									 <?php esc_html_e('Comment by:', 'product-faqs-and-questions'); ?>
									 <?php echo esc_html($userComment['commenter'] . ' on ' . ( $userComment['commentDate'] )); ?>
								 </div>
							 </div>
							 <?php endforeach; ?>
						 </div>
						 <?php if (in_array($data['comment_open_closed'], array( 'on', 'true', 1 )) && 0 < $data['current_user_id']) : ?>
						 <textarea rows="4" cols="4" class="ext-pfaq-comment"
							 placeholder="Enter your answer here"></textarea>
						 <button
							 class="ext-pfaq-comment-submit ext-pfaq-buttons-style"><?php esc_html_e('ADD ANSWER', 'product-faqs-and-questions'); ?></button>
						 <?php else : ?>
							 <?php if (0 >= $data['current_user_id']) : ?>
						 <p>
							 <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
									<?php esc_html_e('Login to add your answer', 'product-faqs-and-questions'); ?>
							 </a>
						 </p>
						 <?php endif; ?>

						 <?php endif; ?>
					 </div>
				 </div>
			 </li>
			 <?php endforeach; ?>
		 </ul>
		 <?php else : ?>
		 <p><?php esc_html_e('This Product have no Question..!', 'product-faqs-and-questions'); ?></p>
		 <?php endif; ?>
	 </div>
	 <div class="pagination">
		 <?php
			echo wp_kses_post(paginate_links($paginationLinks) ?? '');
			?>
	 </div>
 </div>