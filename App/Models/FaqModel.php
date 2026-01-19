<?php

namespace EXT_PFAQ\App\Models;

class FaqModel {
	/**
	 * Singleton instance
	 *
	 * @var self
	 */
	private static $instance = null;

	/**
	 * Constructor for the FaqModel class.
	 */
	private function __construct() {}

	/**
	 * Initializes and returns the singleton instance of the FaqModel.
	 *
	 * Creates a new instance if one doesn't exist, ensuring only one instance
	 * of the FaqModel is running at any time.
	 *
	 * @return FaqModel The singleton instance of the FaqModel
	 */
	public static function boot() {
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Save question
	 *
	 * @param array $data
	 * @return void
	 */
	public function saveQuestion( $customerUserName, $customerEmail, $question, $questionType, $productID, $currentUserID, $post_status ) {

		$saveQuestionPost = array(
			'post_author' => $currentUserID,
			'post_title'  => $question,
			'post_type'   => 'ext_product_faq',
			'post_status' => $post_status,
		);

		$postID      = wp_insert_post($saveQuestionPost);
		$productName = get_the_title($productID);
		$productIDs  = array( $productID );

		if ($postID) {
			update_post_meta($postID, '_ext_product_name', $productName);
			update_post_meta($postID, '_extpfaq_product_ids', $productIDs);
			update_post_meta($postID, '_extpfaq_customer_name', $customerUserName);
			update_post_meta($postID, '_extpfaq_customer_email', $customerEmail);
			update_post_meta($postID, '_extpfaq_public_private', $questionType);
			update_post_meta($postID, '_extpfaq_current_user_id', $currentUserID);
		} else {
			return wp_send_json_error();
		}
	}

	/**
	 * Get comments by post ID
	 *
	 * @param int $postID
	 * @return array
	 */
	public function getFaqCommentsByPostID( $postID ) {
		if (null === $postID || empty($postID)) {
			return array();
		}
		$postID = (int) $postID;
		$comments = $this->getCommentsByPostID($postID);

		$commentsFaqData = array();
		foreach ($comments as $comment) {
			$commentData = array(
				'id'             => $comment->comment_ID,
				'comment'        => $comment->comment_content,
				'commenter'      => $comment->comment_author,
				'commenterEmail' => $comment->comment_author_email,
				'commentDate' => get_comment_date('M d, Y h:i:s A', $comment),
			);
			$commentsFaqData[] = $commentData;
		}
		return $commentsFaqData;
	} 

	/**
	 * Insert comment
	 *
	 * @param array $data
	 * @return void
	 */
	public function insertComment( $faqID, $comment, $commenter, $commenterEmail, $commentStatus, $currentUserID, $productName ) {

		$commentData = array(
			'comment_post_ID'      => $faqID,
			'comment_author'       => $commenter,
			'comment_author_email' => $commenterEmail,
			'comment_content'      => $comment,
			'comment_approved'     => $commentStatus,
			'comment_type'         => 'pfaq_comment',
			'user_id'              => $currentUserID,
		);
		$commentID = wp_insert_comment($commentData);
		if ($commentID) {
			update_post_meta($faqID, '_ext_product_name', $productName);
			$comment = $this->getCommentByCommentID($commentID);
			wp_send_json_success($comment);
		}
	}

	/**
	 * Get FAQs
	 *
	 * @param int $limit
	 * @param int $page
	 * @param int $productID
	 * @param array $sortTypeArray
	 * @return array
	 */
	public function getFaqs( $limit, $page, $productID, $sortTypeArray ) {
		$sampleData = array(
			0 => array(
				'id' => 1,
				'question' => 'What is the return policy?',
				'questionType' => 'public',
				'comments' => array(
					0 => array(
						'id' => 1,
						'comment' => 'The return policy is 30 days from the date of purchase.',
						'commenter' => 'John Doe',
						'commenterEmail' => 'abc@mail.com',
						'commentDate' => '2021-01-01 12:00:00',
					),
					1 => array(
						'id' => 2,
						'comment' => 'The return policy is 30 days from the date of purchase.',
						'commenter' => 'John Doe',
						'commenterEmail' => 'bcd@gmail.com',
						'commentDate' => '2021-01-01 12:00:00',
					),

				),
			),

			1 => array(
				'id' => 2,
				'question' => 'What is the return policy?',
				'questionType' => 'public',
				'comments' => array(
					0 => array(
						'id' => 1,
						'comment' => 'The return policy is 30 days from the date of purchase.',
						'commenter' => 'John Doe',
						'commenterEmail' => 'dfad@mail.com',
						'commentDate' => '2021-01-01 12:00:00',
					),
					1 => array(
						'id' => 2,
						'comment' => 'The return policy is 30 days from the date of purchase.',
						'commenter' => 'John Doe',
						'commenterEmail' => 'adfda@auul.com',
						'commentDate' => '2021-01-01 12:00:00',
					),
				),

				),
			'pagination_links' => array(
				'total'     => 'totalPages',
				'current'   => 'page',
				'format'    => '?paged=%#%',
				'prev_text' => '« Previous',
				'next_text' => 'Next »',
			),
		);

		$current_user_id = get_current_user_id();
		
		$args = array(
			'post_type'      => 'ext_product_faq',
			'posts_per_page' => $limit,
			'paged'          => $page,
			'orderby'        => $sortTypeArray[0],
			'order'          => $sortTypeArray[1],
			'post_status'    => array( 'publish', 'private' ), // Include public & private posts
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'     => '_extpfaq_product_ids',
					'value'   => $productID,
					'compare' => 'LIKE',
				),
				array(
					'relation' => 'OR',
					// Public posts (visible to everyone)
					array(
						'key'     => '_extpfaq_public_private',
						'value'   => 'public',
						'compare' => 'LIKE',
					),
					// Private posts (only from the current user)
					array(
						'relation' => 'AND',
						array(
							'key'     => '_extpfaq_public_private',
							'value'   => 'private',
							'compare' => 'LIKE',
						),
						array(
							'key'     => '_extpfaq_current_user_id',
							'value'   => $current_user_id,
							'compare' => '=',
						),
					),
				),
			),
		);

		$faqs = get_posts($args);
		// Get all posts without pagination for total count
		$total_posts = count(get_posts(array_merge($args, array( 'posts_per_page' => -1 ))));
		$totalPages  = $limit > 0 ? ceil((int) $total_posts / ( (int) $limit )) : 0; // Calculate max number of pages

		$faqsData = array();
		foreach ($faqs as $faq) {
			$faqData = array(
				'id'           => $faq->ID,
				'question'     => $faq->post_title,
				'likesOnPost'  => get_post_meta($faq->ID, 'like_count', true),
				'dislikesOnPost' => get_post_meta($faq->ID, 'dislike_count', true),
				'content'      => $faq->post_content,
				'questionType' => get_post_meta($faq->ID, '_extpfaq_public_private', true),
				'ansewerBy'    => !empty(get_post_meta($faq->ID, '_extpfaq_customer_name', true))? get_post_meta($faq->ID, '_extpfaq_customer_name', true) . ' on ' . get_the_date('M d, Y h:i:s A', $faq->ID):'',
				'comments'     => $this->getFaqCommentsByPostID($faq->ID),
			);
			$faqsData[] = $faqData;
		}
		$faqsData['pagination_links'] = $this->createPaginationLinks($page, $totalPages);
		return $faqsData;
	}

	/**
	 * Create pagination links
	 *
	 * @param int $page
	 * @param int $totalPages
	 * @return array
	 */
	public function createPaginationLinks( $page, $totalPages ) {
		return array(
			'total'     => $totalPages,   // Numeric value, no quotes needed
			'current'   => $page,         // Numeric value, no quotes needed
			'format'    => '?paged=%#%',   // String value
			'prev_text' => '« Previous',   // String value
			'next_text' => 'Next »',       // String value
		);
	}

	/**
	 * Get current user questions
	 *
	 * @return array
	 */
	public function getCurrentUserQuestions( $currentUserID ) {
		$args = array(
			'post_type'      => 'ext_product_faq',
			'posts_per_page' => -1,
			'post_status'    => array( 'publish', 'pending', 'private' ),
			'author'         => $currentUserID,
		);
		$faqs = get_posts($args);
		$faqsData = array();
		foreach ($faqs as $faq) {
			$faqData = array(
				'id'             => $faq->ID,
				'question'       => $faq->post_title,
				'answer'        => $faq->post_content,
				'againstProducts' => get_post_meta($faq->ID, '_extpfaq_product_ids', true),
				'postStatus'     => $faq->post_status,
				'comments'       => $this->getFaqCommentsByPostID($faq->ID),
			);
			$faqsData[] = $faqData;
		}
		return $faqsData;
	}

	/**
	 * Get current user answers
	 *
	 * @return array
	 */
	public function getCurrentUserAnswers( $currentUserID ) {

		$getCurrentUserAnswers = $this->getCommentsbyUserID($currentUserID);
		$answersData           = array();

		foreach ($getCurrentUserAnswers as $answer) {
			$productID = get_post_meta($answer->comment_post_ID, '_extpfaq_product_ids', true);
			empty($productID) ? $productID = array() : $productID;
			
			$answerData = array(
				'id'             => $answer->comment_ID,
				'answer'         => $answer->comment_content,
				'comment_status' => $answer->comment_approved,
				'question'       => get_the_title($answer->comment_post_ID),
				'againstProduct' => get_post_meta($answer->comment_post_ID, '_ext_product_name', true),
				'productURL'     => get_permalink(reset($productID)),
			);
			$answersData[] = $answerData;
		}
		return $answersData;
	}

	/**
	 * Get comments by user ID
	 *
	 * @param int $userID
	 * @return array
	 */
	public function getCommentsbyUserID( $userID ) {
		$args = array(
			'user_id' => $userID,
			'status'  => 'all',
			'type'    => 'pfaq_comment',
		);
		$comments = get_comments($args);
		return $comments;
	}

	/**
	 * Get comments by post ID
	 *
	 * @param int $postID
	 * @return array
	 */
	public function getCommentsByPostID( $postID ) {
		$args = array(
			'post_id' => $postID,
			'status'  => 'approve',
			'type'    => 'pfaq_comment',
		);
		$comments = get_comments($args);
		return $comments;
	}

	
	/**
	 * Retrieves the details of a comment by its ID.
	 *
	 * @param int $commentID The ID of the comment to retrieve.
	 * @return array An associative array containing the comment details:
	 *               - 'answer' (string): The content of the comment.
	 *               - 'author_name' (string): The name of the comment author.
	 *               - 'publishDate' (string): The formatted date and time when the comment was published.
	 *               Returns an empty array if the comment does not exist.
	 */
	public function getCommentByCommentID( $commentID ) {
		// Get the comment object
		$comment = get_comment($commentID);
	
		if (!$comment) {
			return array(); // Return an empty array if the comment doesn't exist
		}
	
		// Prepare the comment details array
		$commentDetails = array(
			'answer' => $comment->comment_content,
			'author_name' => $comment->comment_author,
			'publishDate' => gmdate('M d, Y h:i:s A', strtotime($comment->comment_date)),
		);
	
		return $commentDetails;
	}

	/**
	 * Like faq
	 *
	 * @param int $faqID
	 * @param int $currentUserID
	 * 
	 * @return void
	 */
	public function likeFaq( $faqID, $currentUserID ) {
		// Get the user's liked and disliked posts
		$liked_posts = get_user_meta($currentUserID, 'liked_posts', true);
		$liked_posts = $liked_posts ? (array) $liked_posts : array();

		$disliked_posts = get_user_meta($currentUserID, 'disliked_posts', true);
		$disliked_posts = $disliked_posts ? (array) $disliked_posts : array();

		if (in_array($faqID, $liked_posts)) {
			// Unlike the post
			$liked_posts = array_diff($liked_posts, array( $faqID ));
			update_user_meta($currentUserID, 'liked_posts', $liked_posts);

			// Decrease the like count
			$like_count = (int) get_post_meta($faqID, 'like_count', true);
			$like_count = max(0, $like_count - 1);
			update_post_meta($faqID, 'like_count', $like_count);
		} else {
			// Like the post
			$liked_posts[] = $faqID;
			update_user_meta($currentUserID, 'liked_posts', $liked_posts);

			// Remove dislike if present
			if (in_array($faqID, $disliked_posts)) {
				$disliked_posts = array_diff($disliked_posts, array( $faqID ));
				update_user_meta($currentUserID, 'disliked_posts', $disliked_posts);

				// Decrease the dislike count
				$dislike_count = (int) get_post_meta($faqID, 'dislike_count', true);
				$dislike_count = max(0, $dislike_count - 1);
				update_post_meta($faqID, 'dislike_count', $dislike_count);
			}

			// Increase the like count
			$like_count = (int) get_post_meta($faqID, 'like_count', true);
			++$like_count;
			update_post_meta($faqID, 'like_count', $like_count);
		}

		$dislike_count = (int) get_post_meta($faqID, 'dislike_count', true); // Get latest dislike count
		wp_send_json_success(array(
			'like_count' => $like_count,
			'dislike_count' => $dislike_count,
		));
	}


	/**
	 * Dislike faq
	 *
	 * @param int $faqID
	 * @param int $currentUserID
	 * 
	 * @return void
	 */
	public function dislikeFaq( $faqID, $currentUserID ) {
		// Get the user's liked and disliked posts
		$liked_posts = get_user_meta($currentUserID, 'liked_posts', true);
		$liked_posts = $liked_posts ? (array) $liked_posts : array();

		$disliked_posts = get_user_meta($currentUserID, 'disliked_posts', true);
		$disliked_posts = $disliked_posts ? (array) $disliked_posts : array();

		if (in_array($faqID, $disliked_posts)) {
			// Remove dislike
			$disliked_posts = array_diff($disliked_posts, array( $faqID ));
			update_user_meta($currentUserID, 'disliked_posts', $disliked_posts);

			// Decrease the dislike count
			$dislike_count = (int) get_post_meta($faqID, 'dislike_count', true);
			$dislike_count = max(0, $dislike_count - 1);
			update_post_meta($faqID, 'dislike_count', $dislike_count);
		} else {
			// Add dislike
			$disliked_posts[] = $faqID;
			update_user_meta($currentUserID, 'disliked_posts', $disliked_posts);

			// Remove like if present
			if (in_array($faqID, $liked_posts)) {
				$liked_posts = array_diff($liked_posts, array( $faqID ));
				update_user_meta($currentUserID, 'liked_posts', $liked_posts);

				// Decrease the like count
				$like_count = (int) get_post_meta($faqID, 'like_count', true);
				$like_count = max(0, $like_count - 1);
				update_post_meta($faqID, 'like_count', $like_count);
			}

			// Increase the dislike count
			$dislike_count = (int) get_post_meta($faqID, 'dislike_count', true);
			++$dislike_count;
			update_post_meta($faqID, 'dislike_count', $dislike_count);
		}

		$like_count = (int) get_post_meta($faqID, 'like_count', true); // Get latest like count
		wp_send_json_success(array(
			'like_count' => $like_count,
			'dislike_count' => $dislike_count,
		));
	}

	/**
	 * Get admin answer
	 *
	 * @param int $postID
	 * @return string
	 */
	public function getAdminAnswer( $postID ) {
		
		$post = get_post($postID);
			return $post->post_content;
	}

	/**
	 * Get ajax based products
	 *
	 * @param string $search_term
	 * @return array
	 */
	public function getAjaxBasedProducts( $search_term ) {
		$json = array();

		// Fetch products using WooCommerce function
		$products_args = array(
			'limit'  => -1,        // Get all products
			'status' => 'publish', // Only published products
			's'      => $search_term, // Search by product title
		);

		// Get products
		$products = wc_get_products( $products_args );

		// Loop through products and add to JSON array
		foreach ( $products as $product ) {
			$json[] = array(
				'id'   => $product->get_id(),
				'text' => $product->get_name(),
			);
		}

		// Return JSON
		echo wp_json_encode( $json );
		wp_die(); // Ensures proper JSON output in AJAX requests
	}
}
