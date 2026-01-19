<?php

namespace EXT_PFAQ\Core\Interfaces;

/**
 * Interface ResourceInterface
 * 
 * Represents a generic resource post type and provides common methods for managing resource posts.
 * 
 * @since 1.0.0
 */
interface ResourceInterface {
	/**
	 * Gets the slug for the resource post type.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function SLUG();

	/**
	 * Gets the Icon for the resource post type.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function ICON();

	/**
	 * Registers the resource post type.
	 *
	 * @since 1.0.0
	 */
	public static function registerPostType();

	/**
	 * Adds a custom metabox with specified fields and options.
	 *
	 * @since 1.0.0
	 * @param string $id Metabox ID.
	 * @param string $title Metabox title.
	 * @param callable $callback Function to display metabox content.
	 * @param string $screen The screen or post type on which to show the metabox.
	 * @param string $context The context within the screen where the metabox should display.
	 * @param string $priority The priority within the context where the metabox should show.
	 * @param array $fields Array of field definitions for the metabox.
	 */
	public static function add_custom_metabox( $id, $title, $callback, $screen, $context = 'advanced', $priority = 'default', $fields = array() );

	/**
	 * Gets the title of the resource.
	 *
	 * @since 1.0.0
	 * @return string The title of the resource.
	 */
	public function get_title();

	/**
	 * Sets the title of the resource.
	 *
	 * @since 1.0.0
	 * @param string $title The new title for the resource.
	 */
	public function set_title( $title );

	/**
	 * Gets the content of the resource.
	 *
	 * @since 1.0.0
	 * @return string The content of the resource.
	 */
	public function get_content();

	/**
	 * Sets the content of the resource.
	 *
	 * @since 1.0.0
	 * @param string $content The new content for the resource.
	 */
	public function set_content( $content );

	/**
	 * Gets all resources based on the provided arguments.
	 *
	 * @since 1.0.0
	 * @param array $args The arguments for querying resources.
	 * @return array An array of resource posts.
	 */
	public static function get_all_resources( $args = array() );

	/**
	 * Deletes the resource post.
	 *
	 * @since 1.0.0
	 */
	public function delete();
}
