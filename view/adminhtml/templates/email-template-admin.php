<?php
echo '<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<style>
				.email-wrapper {
					max-width: 600px;
					margin: 0 auto;
					font-family: Arial, sans-serif;
					background-color: #ffffff;
				}
				.email-header {
					background-color: ' . esc_attr($data['headerFooterColor']) . ';
					padding: 20px;
					text-align: center;
					border-bottom: 2px solid ' . esc_attr($data['headerFooterColor']) . ';
				}
				.email-subject {
					color: ' . esc_attr($data['headerFooterFontColor']) . ';
					font-size: 24px;
					margin: 0;
					padding: 10px 0;
				}
				.email-content {
					padding: 30px;
					line-height: 1.6;
					color: #444444;
				}
				.email-footer {
					background-color: ' . esc_attr($data['headerFooterColor']) . ';
					padding: 10px;
					text-align: center;
					color: ' . esc_attr($data['headerFooterFontColor']) . ';
					font-size: 12px;
					border-top: 2px solid ' . esc_attr($data['headerFooterColor']) . ';
				}
				.email-footer p {
					margin: 0;
				}
			</style>
		</head>
		<body>
			<div class="email-wrapper">
				<div class="email-header">
					<h1 class="email-subject">' . esc_html($data['subject']) . '</h1>
				</div>
				<div class="email-content">
					<span><strong>Question:</strong> ' . esc_html($data['question']) . '</span>
					<br>
					<br>
					<span><strong>Answer:</strong> ' . esc_html($data['body']) . '</span>
					
				</div>				<div class="email-footer">
					<p>© ' . esc_html(gmdate('Y')) . ' ' . esc_html(get_bloginfo('name')) . '. All rights reserve.</p>
				</div>
			</div>
		</body>
		</html>';
