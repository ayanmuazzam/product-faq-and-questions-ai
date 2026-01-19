<?php

namespace EXT_PFAQ\Core;

/**
 * Concrete base class for views.
 *
 * @package FME\Core
 * @since 1.0.0
 */
class View {

	/**
	 * The view file path.
	 *
	 * @var string
	 */
	protected $viewFile;

	/**
	 * Constructor that accepts the view name and type.
	 *
	 * @since 1.0.0
	 *
	 * @param string $viewName The name of the view.
	 * @param string $viewType The type of view ('admin' or 'frontend').
	 *
	 * @return void
	 */
	public function __construct( $viewName, $viewType = 'frontend' ) {
		if ('frontend' == $viewType) {
			$this->viewFile = $this->getFrontendViewFile($viewName);
		} else if ('admin' == $viewType) {
			$this->viewFile = $this->getAdminViewFile($viewName);
		}
	}

	/**
	 * Build the view with the given data.
	 *
	 * @since 1.0.0
	 *
	 * @param array $data The data to be passed to the view.
	 *
	 * @return string The parsed view content.
	 * @throws \Exception If the view file is not found.
	 */
	public function build( $data = array() ) {
		if (!file_exists($this->viewFile)) {
			throw new \Exception(esc_html("View file not found: {$this->viewFile}"));
		}

		ob_start();
		extract($data);
		include $this->viewFile;
		return ob_get_clean();
	}

	/**
	 * Get the admin view file path.
	 *
	 * @since 1.0.0
	 *
	 * @param string $viewName The name of the view.
	 *
	 * @return string The full path to the admin view file.
	 */
	protected static function getAdminViewFile( $viewName ) {
		$viewPath = str_replace('.', '/', $viewName);
		return plugin_dir_path(__DIR__) . 'view/adminhtml/templates/' . $viewPath . '.php';
	}

	/**
	 * Get the frontend view file path.
	 *
	 * @since 1.0.0
	 *
	 * @param string $viewName The name of the view.
	 *
	 * @return string The full path to the frontend view file.
	 */
	protected static function getFrontendViewFile( $viewName ) {
		$viewPath = str_replace('.', '/', $viewName);
		// return plugin_dir_path(__DIR__) . 'view/frontend/templates/' . $viewPath . '.php';
		return EXT_PFAQ_PLUGIN_DIR . 'view/frontend/templates/' . $viewPath . '.php';
	}

	/**
	 * Parse the admin view and pass data to it (Static Method).
	 *
	 * @since 1.0.0
	 *
	 * @param string $viewName The name of the view.
	 * @param array $data The data to be passed to the view.
	 *
	 * @return string The parsed view content.
	 * @throws \Exception If the admin view file is not found.
	 */
	public static function admin( $viewName, $data = array() ) {
		$viewFile = self::getAdminViewFile($viewName);
		if (!file_exists($viewFile)) {
			throw new \Exception(esc_html("Admin view file not found: {$viewFile}"));
		}

		ob_start();
		extract((array) $data);
		include $viewFile;
		return ob_get_clean();
	}

	/**
	 * Parse the frontend view and pass data to it (Static Method).
	 *
	 * @since 1.0.0
	 *
	 * @param string $viewName The name of the view.
	 * @param array $data The data to be passed to the view.
	 *
	 * @return string The parsed view content.
	 * @throws \Exception If the frontend view file is not found.
	 */
	public static function front( $viewName, $data = array() ) {
		$viewFile = self::getFrontendViewFile($viewName);
		if (!file_exists($viewFile)) {
			throw new \Exception(esc_html("Frontend view file not found: {$viewFile}"));
		}

		ob_start();
		extract((array) $data);
		include $viewFile;
		return ob_get_clean();
	}

	/**
	 * Parse the admin view, pass data to it, and  the result (Static Method).
	 *
	 * @since 1.0.0
	 *
	 * @param string $viewName The name of the view.
	 * @param array $data The data to be passed to the view.
	 *
	 * @return void
	 * @throws \Exception If the admin view file is not found.
	 */
	public static function adminEcho( $viewName, $data = array() ) {
		$viewFile = self::getAdminViewFile($viewName);
		if (!file_exists($viewFile)) {
			throw new \Exception(esc_html("Admin view file not found: {$viewFile}"));
		}

		extract((array) $data);
		include $viewFile;
	}

	
	/**
	 * Parse the frontend view, pass data to it, and echo the result (Static Method).
	 *
	 * @since 1.0.0
	 *
	 * @param string $viewName The name of the view.
	 * @param array $data The data to be passed to the view.
	 *
	 * @return void
	 * @throws \Exception If the frontend view file is not found.
	 */
	public static function frontEcho( $viewName, $data = array() ) {
		$viewFile = self::getFrontendViewFile($viewName);
		if (!file_exists($viewFile)) {
			throw new \Exception(esc_html("Frontend view file not found: {$viewFile}"));
		}

		extract((array) $data);
		include $viewFile;
	}
}
