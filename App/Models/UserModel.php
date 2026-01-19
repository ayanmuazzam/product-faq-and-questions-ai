<?php

namespace EXT_PFAQ\App\Models;

class UserModel {
	/**
	 * Singleton instance
	 *
	 * @var self
	 */
	private static $instance = null;

	/**
	 * Initializes and returns the singleton instance of the PostFaqModel.
	 *
	 * Creates a new instance if one doesn't exist, ensuring only one instance
	 * of the PostFaqModel is running at any time.
	 *
	 * @return self
	 */
	public static function init() {
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor for the PostFaqModel class.
	 */
	private function __construct() {
	}

	/**
	 * Get the current user's username
	 *
	 * @return string
	 */
	public function getCurrentUserUsername() {
		$current_user = wp_get_current_user();
		return $current_user->user_login;
	}

	/**
	 * Get the current user's email
	 *
	 * @return string
	 */
	public function getCurrentUserEmail() {
		$current_user = wp_get_current_user();
		return $current_user->user_email;
	}

	/**
	 * Get the current user's ID
	 *
	 * @return int
	 */
	public function getCurrentUserID() {
		$current_user = wp_get_current_user();
		return $current_user->ID;
	}

	/**
	 * Get the admin email
	 *
	 * @return string
	 */
	public function getAdminEmail() {
		return get_option('admin_email');
	}

	/**
	 * Get the current user's details
	 *
	 * @return array
	 */
	public function getCurrentUserDetails() {
		return array(
			'username' => $this->getCurrentUserUsername(),
			'email' => $this->getCurrentUserEmail(),
			'current_user_id' => $this->getCurrentUserID(),
		);
	}
}
