<?php

namespace EXT_PFAQ\Core;

/**
 * Class AssetManager
 *
 * Manages assets (scripts and styles) for the Lucky Draw plugin.
 *
 * @package FME\Core
 * @version 1.0.0
 * @since 1.0.0
 */
class AssetManager {
	private $rootDir;
	private $adminJsDir;
	private $adminCssDir;
	private $adminImagesDir;
	private $frontendJsDir;
	private $frontendCssDir;
	private $frontendImagesDir;
	private $adminAssets = array();
	private $frontendAssets = array();
	private $localizedData = array();
	private $ajaxUrl;

	/**
	 * AssetManager constructor.
	 *
	 * Initializes the AssetManager with directory paths and AJAX URL.
	 */
	public function __construct() {
		$this->rootDir = plugin_dir_url(__DIR__) . 'view/';

		// Admin directories
		$this->adminJsDir = $this->rootDir . 'adminhtml/web/js/';
		$this->adminCssDir = $this->rootDir . 'adminhtml/web/css/';
		$this->adminImagesDir = $this->rootDir . 'adminhtml/web/images/';

		// Frontend directories
		$this->frontendJsDir = $this->rootDir . 'frontend/web/js/';
		$this->frontendCssDir = $this->rootDir . 'frontend/web/css/';
		$this->frontendImagesDir = $this->rootDir . 'frontend/web/images/';

		$this->ajaxUrl = admin_url('admin-ajax.php');
	}

	/**
	 * Creates an admin asset.
	 *
	 * @param string $src The source file of the asset.
	 * @param array $deps An array of dependencies.
	 * @param bool $inFooter Whether to enqueue the script in the footer.
	 */
	public function createAdminAsset( $src, $deps = array(), $inFooter = false ) {
		$this->createAsset($src, $deps, $inFooter, true);
	}

	/**
	 * Creates a frontend asset.
	 *
	 * @param string $src The source file of the asset.
	 * @param array $deps An array of dependencies.
	 * @param bool $inFooter Whether to enqueue the script in the footer.
	 */
	public function createFrontendAsset( $src, $deps = array(), $inFooter = false ) {
		$this->createAsset($src, $deps, $inFooter, false);
	}

	/**
	 * Creates an asset.
	 *
	 * @param string $src The source file of the asset.
	 * @param array $deps An array of dependencies.
	 * @param bool $inFooter Whether to enqueue the script in the footer.
	 * @param bool $isAdmin Whether the asset is for admin or frontend.
	 */
	private function createAsset( $src, $deps, $inFooter, $isAdmin ) {
		$type = $this->getAssetType($src);
		$handle = $this->generateHandle($src);
		$version = $this->generateVersion();

		$asset = (object) array(
			'type'        => $type,
			'handle'      => $handle,
			'src'         => $src,
			'deps'        => $deps,
			'version'     => $version,
			'inFooter'   => $inFooter,
		);

		if ($isAdmin) {
			$this->adminAssets[] = $asset;
		} else {
			$this->frontendAssets[] = $asset;
		}
	}

	/**
	 * Registers all assets.
	 */
	public function registerAssets() {
		$this->registerAssetGroup($this->adminAssets, true);
		$this->registerAssetGroup($this->frontendAssets, false);
	}

	/**
	 * Registers a group of assets.
	 *
	 * @param array $assets An array of asset objects.
	 * @param bool $isAdmin Whether the assets are for admin or frontend.
	 */
	private function registerAssetGroup( $assets, $isAdmin ) {
		foreach ($assets as $asset) {
			$srcUrl = $this->getAssetUrl($asset->type, $asset->src, $isAdmin);
			
			if ('script' === $asset->type) {
				wp_register_script(
					$asset->handle,
					$srcUrl,
					$asset->deps,
					$asset->version,
					$asset->inFooter
				);

				$localizedData = isset($this->localizedData[$asset->handle])
					? array_merge($this->localizedData[$asset->handle], array( 'ajaxUrl' => $this->ajaxUrl ))
					: array( 'ajaxUrl' => $this->ajaxUrl );

				wp_localize_script(
					$asset->handle,
					'localizedData',
					$localizedData
				);
			} elseif ('style' === $asset->type) {
				wp_register_style(
					$asset->handle,
					$srcUrl,
					$asset->deps,
					$asset->version
				);
			}
		}
	}

	/**
	 * Enqueues admin assets.
	 */
	public function enqueueAdminAssets() {
		$this->enqueueAssetGroup($this->adminAssets);
	}

	/**
	 * Enqueues frontend assets.
	 */
	public function enqueueFrontendAssets() {
		$this->enqueueAssetGroup($this->frontendAssets);
	}

	/**
	 * Enqueues a group of assets.
	 *
	 * @param array $assets An array of asset objects.
	 */
	private function enqueueAssetGroup( $assets ) {
		foreach ($assets as $asset) {
			if ('script' === $asset->type) {
				wp_enqueue_script($asset->handle);
			} elseif ('style' === $asset->type) {
				wp_enqueue_style($asset->handle);
			}
		}
	}

	/**
	 * Gets the URL for an admin image.
	 *
	 * @param string $filename The filename of the image.
	 * @return string The URL of the admin image.
	 */
	public static function getAdminImageUrl( $filename ) {
		$assetManager = new self();
		return $assetManager->adminImagesDir . $filename;
	}

	/**
	 * Gets the URL for a frontend image.
	 *
	 * @param string $filename The filename of the image.
	 * @return string The URL of the frontend image.
	 */
	public static function getFrontendImageUrl( $filename ) {
		$assetManager = new self();
		return $assetManager->frontendImagesDir . $filename;
	}

	/**
	 * Gets the asset type based on file extension.
	 *
	 * @param string $src The source file of the asset.
	 * @return string|null The asset type ('script', 'style', or null).
	 */
	private function getAssetType( $src ) {
		$ext = pathinfo($src, PATHINFO_EXTENSION);
		return 'js' === $ext  ? 'script' : ( 'css' === $ext ? 'style' : null );
	}

	/**
	 * Gets the URL for an asset.
	 *
	 * @param string $type The asset type ('script' or 'style').
	 * @param string $src The source file of the asset.
	 * @param bool $isAdmin Whether the asset is for admin or frontend.
	 * @return string The URL of the asset.
	 */
	private function getAssetUrl( $type, $src, $isAdmin ) {
		if ($isAdmin) {
			return 'script'=== $type ? $this->adminJsDir . $src : $this->adminCssDir . $src;
		} else {
			return 'script' === $type ? $this->frontendJsDir . $src : $this->frontendCssDir . $src;
		}
	}

	/**
	 * Sets localized data for a script.
	 *
	 * @param string $handle The handle of the script.
	 * @param array $data The data to be localized.
	 */
	public function setLocalizedData( $handle, $data ) {
		$this->localizedData[$handle] = $data;
	}

	/**
	 * Generates a handle for an asset.
	 *
	 * @param string $src The source file of the asset.
	 * @return string The generated handle.
	 */
	private function generateHandle( $src ) {
		return sanitize_title(pathinfo($src, PATHINFO_FILENAME));
	}

	/**
	 * Generates a version for an asset.
	 *
	 * @return int The generated version (current timestamp).
	 */
	private function generateVersion() {
		return time();
	}

	/**
	 * Gets the handle of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return string The handle of the asset.
	 */
	public function getHandle( $asset ) {
		return $asset->handle;
	}

	/**
	 * Sets the handle of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param string $handle The new handle.
	 */
	public function setHandle( $asset, $handle ) {
		$asset->handle = $handle;
	}

	/**
	 * Gets the version of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return string The version of the asset.
	 */
	public function getVersion( $asset ) {
		return $asset->version;
	}

	/**
	 * Sets the version of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param string $version The new version.
	 */
	public function setVersion( $asset, $version ) {
		$asset->version = $version;
	}

	/**
	 * Gets the source of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return string The source of the asset.
	 */
	public function getSrc( $asset ) {
		return $asset->src;
	}

	/**
	 * Sets the source of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param string $src The new source.
	 */
	public function setSrc( $asset, $src ) {
		$asset->src = $src;
	}

	/**
	 * Gets the dependencies of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return array The dependencies of the asset.
	 */
	public function getDeps( $asset ) {
		return $asset->deps;
	}

	/**
	 * Sets the dependencies of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param array $deps The new dependencies.
	 */
	public function setDeps( $asset, $deps ) {
		$asset->deps = $deps;
	}

	/**
	 * Gets the in-footer status of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return bool Whether the asset is enqueued in the footer.
	 */
	public function getInFooter( $asset ) {
		return $asset->inFooter;
	}

	/**
	 * Sets the in-footer status of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param bool $inFooter Whether to enqueue the asset in the footer.
	 */
	public function setInFooter( $asset, $inFooter ) {
		$asset->inFooter = $inFooter;
	}

	/**
	 * Gets the root directory.
	 *
	 * @return string The root directory.
	 */
	public function getRootDir() {
		return $this->rootDir;
	}
}
