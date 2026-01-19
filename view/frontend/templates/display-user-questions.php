<div id="current-username">
	<?php esc_html_e('Dear ', 'product-faqs-and-questions'); ?><strong><?php echo esc_html($data['username']); ?></strong>
	<?php esc_html_e('All Your Questions Are Listed Below', 'product-faqs-and-questions'); ?>
</div>
<table id="user-questions-table" class="display" style="width:100%">
	<thead>
		<tr>
			<th><?php esc_html_e('Product', 'product-faqs-and-questions'); ?></th>
			<th><?php esc_html_e('My Questions', 'product-faqs-and-questions'); ?></th>
			<th><?php esc_html_e('Answers', 'product-faqs-and-questions'); ?></th>
			<th><?php esc_html_e('Status', 'product-faqs-and-questions'); ?></th>
			<th><?php esc_html_e('View Answers', 'product-faqs-and-questions'); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ($data['userQuestions'] as $questionData) : ?>
		<tr>
			<td>
				<?php
				if (!empty($questionData['againstProducts'])) {
					foreach ($questionData['againstProducts'] as $product_id) {
						$product = wc_get_product($product_id);
						if (!$product) {
							continue;
						}
						$product_name = $product->get_name();
						echo '<a href="' . esc_url(get_permalink($product_id)) . '">' . esc_html($product_name) . '</a><br>';
					}
				}
				if (empty($questionData['againstProducts'])) {
					echo esc_html__('Products not found', 'product-faqs-and-questions');
				}
				?>
			</td>
			<td><?php echo esc_html($questionData['question']); ?></td>
			<td>
				<?php echo esc_html(!empty($questionData['answer'])) ? 'Yes' : 'Not Yet'; ?>
			</td>
			<td><span
					class="<?php echo esc_attr('publish' == $questionData['postStatus']) ? 'publish' : 'pending'; ?>"></span>
			</td>
			<td><button type="button" id="openmodal_<?php echo esc_attr($questionData['id']); ?>"
					class="modal-link user-comments-view ext-pfaq-buttons-style"
					data-id="<?php echo esc_attr($questionData['id']); ?>"><?php esc_html_e('View', 'product-faqs-and-questions'); ?></button>
			</td>
		</tr>
		<?php endforeach; ?>
	<tbody>

	</tbody>

</table>