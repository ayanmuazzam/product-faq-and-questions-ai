<div class="user-answers-container">
	<div id="current-username">
		<?php esc_html_e('Dear ', 'product-faqs-and-questions'); ?>
		<strong><?php echo esc_html($data['username']); ?></strong>
		<?php esc_html_e('All Your Comments/Answers Against Products Are Listed Below', 'product-faqs-and-questions'); ?>
	</div>
	<table id="user-answers-table" class="display" style="width:100%">
		<thead>
			<tr>
				<th><?php esc_html_e('Product', 'product-faqs-and-questions'); ?></th>
				<th><?php esc_html_e('Question', 'product-faqs-and-questions'); ?></th>
				<th><?php esc_html_e('Comments', 'product-faqs-and-questions'); ?></th>
				<th><?php esc_html_e('Status', 'product-faqs-and-questions'); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($data['userAnswers'] as $userAnswer) : ?>
			<tr>
				<td><a href="<?php echo esc_html($userAnswer['productURL']); ?>"><?php echo esc_html($userAnswer['againstProduct']); ?></a></td>
				<td><?php echo esc_html($userAnswer['question']); ?></td>
				<td><?php echo esc_html($userAnswer['answer']); ?></td>
				<td><span class="<?php echo esc_attr( 1 == $userAnswer['comment_status']) ? 'publish' : 'pending'; ?>"></span></td>
			</tr>
			<?php endforeach; ?>
		<tbody>

		</tbody>

	</table>
</div>