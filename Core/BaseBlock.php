<?php

namespace EXT_PFAQ\Core;

/**
 * Interface for block rendering.
 *
 * @package FME\Core
 * @since 1.0.0
 */
abstract class BaseBlock {

	/**
	 * Render the block to HTML.
	 *
	 * @return string The HTML representation of the block.
	 */
	abstract public function toHtml( $params = array() );


	/**
	 * Render the block to HTML.
	 *
	 * @return string The HTML representation of the block.
	 */
	public function renderShortcode( $attrs ) {
		return '';
	}

	public function makeShortcode( $tag ) {
		\add_shortcode( $tag, array( $this, 'renderShortcode' ) );
	}
}
