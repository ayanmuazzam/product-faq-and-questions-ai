<?php

namespace EXT_PFAQ\App\Backend;
	
/**
 * Class SettingsRenderer
 * Handles the rendering of plugin settings in the WordPress admin area
 * 
 * This class is responsible for generating the HTML output of plugin settings
 * in the WordPress admin interface. It processes configuration arrays and converts
 * them into properly formatted form fields with proper styling and layout.
 * 
 * @package EXT_PFAQ
 * @subpackage App\Backend
 * @since 1.0.0
 */
class SettingsRenderer {
	/**
	 * Plugin settings configuration array
	 * Contains all settings fields with their default values, labels, descriptions and types
	 *
	 * @var array
	 */
	private $plugin_settings = array(
		// ... [existing settings array remains unchanged]
	);

	/**
	 * Renders a complete section of settings fields
	 *
	 * @param string $section_key The key identifier for the section
	 * @param array $section_fields Array of fields to be rendered in the section
	 * @return string HTML output of the rendered section
	 */
	public function renderSection( $section_key, $section_fields ) {
		if (!is_array($section_fields)) {
			return '';
		}

		$html = '<table class="form-table">';
		foreach ($section_fields as $field_key => $field) {
			if (!is_array($field)) {
				continue;
			}

			if (isset($field['type'])) {
				$html .= $this->renderFieldRow($section_key, $field_key, $field);
			} else {
				$field_path = $section_key . '[' . $field_key . ']';
				foreach ($field as $nested_key => $nested_field) {
					if (!is_array($nested_field)) {
						continue;
					}

					if (isset($nested_field['type'])) {
						$html .= $this->renderFieldRow($field_path, $nested_key, $nested_field);
					} else {
						$html .= $this->renderSection($field_path . '[' . $nested_key . ']', $nested_field);
					}
				}
			}
		}
		
		$html .= '</table>';
		return $html;
	}

	/**
	 * Renders the complete settings form
	 *
	 * @return string HTML output of the rendered settings form
	 */
	private function normalizeBoolean( $value ) {
		if (empty($value)) {
			return false;
		}
		if (is_bool($value)) {
			return $value;
		}
		return in_array(strtolower($value), array( '1', 'true', 'on', 'yes' ), true);
	}

	/**
	 * Renders a single row containing a field label and input
	 *
	 * @param string $section_key The section identifier
	 * @param string $field_key The field identifier
	 * @param array $field Field configuration array
	 * @return string HTML output of the rendered field row
	 */
	private function renderFieldRow( $section_key, $field_key, $field ) {
		if (!isset($field['label'])) {
			return '';
		}

		$html  = '<tr valign="top">';
		$html .= '<th scope="row">';
		$html .= '<label for="' . esc_attr($section_key . '_' . $field_key) . '">' . esc_html($field['label']) . '</label>';
		$html .= '<span class="woocommerce-help-tip" data-tip="' . esc_attr($field['tooltip']) . '"></span>';
		$html .= '</th>';
		$html .= '<td>';
		$html .= '<div class="field-wrapper-' . esc_attr($field['type']) . '">';
		$html .= $this->renderField($section_key, $field_key, $field);
		
		if (!empty($field['description'])) {
			$html .= '<p class="description">' . esc_html($field['description']) . '</p>';
		}
		$html .= '</div>';
		$html .= '</td></tr>';
		return $html;
	}
	/**
	 * Renders an individual form field based on its type
	 *
	 * Supports multiple field types:
	 * - checkbox: Boolean toggle field
	 * - text: Single line text input
	 * - color: Color picker input
	 * - textarea: Multi-line text input
	 * - select: Dropdown selection field
	 * - media_image: WordPress media uploader field
	 *
	 * @param string $section_key The section identifier
	 * @param string $field_key The field identifier
	 * @param array $field Field configuration array
	 * @return string HTML output of the rendered field
	 */
	private function renderField( $section_key, $field_key, $field ) {
		if (!isset($field['type'])) {
			return '';
		}

		$html = '';
		switch ($field['type']) {
			case 'checkbox':
				// $html .= '<input type="checkbox" 
				//     id="' . esc_attr($section_key . '_' . $field_key) . '"
				//     name="' . esc_attr($section_key . '[' . $field_key . ']') . '"
				//     ' . checked(isset($field['value']) ? $field['value'] : 'off', 'on', false) . '>';
				$html .= '<input type="checkbox" 
								id="' . esc_attr($section_key . '_' . $field_key) . '"
								name="' . esc_attr($section_key . '[' . $field_key . ']') . '"
								' . checked($this->normalizeBoolean(isset($field['value']) ? $field['value'] : false), true, false) . '
								' . ( isset($field['classes']) ? 'class="' . esc_attr($field['classes']) . '"' : '' ) . '>';
							$html .= '<input type="hidden" 
								id="' . esc_attr($section_key . '_' . $field_key) . '_hidden" 
								name="' . esc_attr($section_key . '[' . $field_key . ']') . '" 
								value="' . ( $this->normalizeBoolean(isset($field['value']) ? $field['value'] : false) ? '1' : '0' ) . '">';
							
							$html .= '<script>
								jQuery(document).ready(function($) {
									$("#' . esc_attr($section_key . '_' . $field_key) . '").on("change", function() {
										var hiddenField = $("#' . esc_attr($section_key . '_' . $field_key) . '_hidden");
										if($(this).is(":checked")) {
											hiddenField.val("on");
										} else {
											hiddenField.val("off");
										}
									});
								});
							</script>';
				break;              
			case 'text':
				$html .= '<input type="text" 
                    id="' . esc_attr($section_key . '_' . $field_key) . '"
                    name="' . esc_attr($section_key . '[' . $field_key . ']') . '"
                    value="' . esc_attr(isset($field['value']) ? $field['value'] : '') . '"
                    class="regular-text">';
				break;
				
			case 'color':
				$html .= '<input type="color" 
                    id="' . esc_attr($section_key . '_' . $field_key) . '"
                    name="' . esc_attr($section_key . '[' . $field_key . ']') . '"
                    value="' . esc_attr(isset($field['value']) ? $field['value'] : '') . '">';
				break;

			case 'textarea':
				$html .= '<textarea 
                    id="' . esc_attr($section_key . '_' . $field_key) . '"
                    name="' . esc_attr($section_key . '[' . $field_key . ']') . '"
                    class="large-text">' . esc_textarea(isset($field['value']) ? $field['value'] : '') . '</textarea>';
				break;

			case 'select':
				$html .= '<select 
                    id="' . esc_attr($section_key . '_' . $field_key) . '"
                    name="' . esc_attr($section_key . '[' . $field_key . ']') . '">';
				if (isset($field['options'])) {
					foreach ($field['options'] as $option) {
						$html .= '<option value="' . esc_attr($option) . '" ' . 
							selected($field['value'], $option, false) . '>' . 
							esc_html($option) . '</option>';
					}
				}
				$html .= '</select>';
				break;
			case 'media_image':
				$image_url = isset($field['value']) ? $field['value'] : '';
				$html .= '<div class="media-field">';
				$html .= '<input type="hidden" 
                    id="' . esc_attr($section_key . '_' . $field_key) . '"
                    name="' . esc_attr($section_key . '[' . $field_key . ']') . '"
                    value="' . esc_attr($image_url) . '">';
				$html .= '<div class="image-upload-container" style="border: 2px dashed #ccc; padding: 10px; text-align: center; cursor: pointer;">';
				$html .= '<img src="' . esc_url($image_url) . '" class="preview-image" style="' . ( empty($image_url) ? 'display:none;' : '' ) . '">';//phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
				$html .= '<div class="upload-icon" style="' . ( !empty($image_url) ? 'display:none;' : '' ) . '"><svg width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></div>';
				$html .= '</div>';
				$html .= '<button type="button" class="button remove-media" ' . ( empty($image_url) ? 'style="display:none;"' : '' ) . '><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>';
				$html .= '</div>';
				$html .= '<script>
                    jQuery(document).ready(function($) {
                        var frames = {};
                        
                        function initMediaSelector(container) {
                            var parent = container.closest(".media-field");
                            var fieldId = parent.find("input[type=hidden]").attr("id");
                            
                            if (frames[fieldId]) {
                                frames[fieldId].open();
                                return;
                            }
                            
                            frames[fieldId] = wp.media({
                                title: "Select or Upload Media",
                                button: {
                                    text: "Use this media"
                                },
                                multiple: false
                            });
                            
                            frames[fieldId].on("select", function() {
                                var attachment = frames[fieldId].state().get("selection").first().toJSON();
                                parent.find("input[type=hidden]").val(attachment.url);
                                parent.find(".preview-image").attr("src", attachment.url).show();
                                parent.find(".upload-icon").hide();
                                parent.find(".remove-media").show();
                            });
                            
                            frames[fieldId].open();
                        }
                        
                        $(".image-upload-container").off("click").on("click", function(e) {
                            e.preventDefault();
                            initMediaSelector($(this));
                        });
                        
                        $(".remove-media").off("click").on("click", function(e) {
                            e.preventDefault();
                            var parent = $(this).closest(".media-field");
                            parent.find("input[type=hidden]").val("");
                            parent.find(".preview-image").attr("src", "").hide();
                            parent.find(".upload-icon").show();
                            $(this).hide();
                        });
                    });
                </script>';
				break;
		}
		return $html;
	}
}
