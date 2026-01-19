<?php
$displayComments =$data['comments']??'';
$admin_answer=$data['admin_answer']??'';
?>
<!-- The Modal -->
<div id="ext-pfaq-myModal" class="modal">
	<!-- Modal content -->
	<div class="modal-content">
		<span class="close" id="close-comment-modal"> &times;</span>

		<div class="custom-modal-inner">
			<div>
				<h2><?php esc_html_e('Answer by Admin', 'product-faqs-and-questions'); ?></h2>
				<?php if (!empty($admin_answer)) : ?>
					<?php echo esc_html($admin_answer); ?>
				<?php else : ?>
					<p><?php esc_html_e('Currently This Question has no Answer', 'product-faqs-and-questions'); ?></p>
				<?php endif; ?>
			</div>
			<h2><?php esc_html_e('Comments', 'product-faqs-and-questions'); ?></h2>
			<?php if (!empty($displayComments)) : ?>
				<?php 
				wp_list_comments(array(
				'per_page' => 10, 
				'reverse_top_level' => false, 
				), $displayComments); 
				?>
			<?php else : ?>
			<p><?php esc_html_e('Currently This Question have no Comments', 'product-faqs-and-questions'); ?></p>
			<?php endif; ?>		</div>
	</div>
</div>