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

		$html  = '<tr valign="top" id="' . esc_attr($section_key . '_' . $field_key . '_row') . '">';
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
					foreach ($field['options'] as $optKey => $option) {
						$html .= '<option value="' . esc_attr($optKey) . '" ' . 
							selected($field['value'], $optKey, false) . '>' . 
							esc_html($option) . '</option>';
					}
				}
				$html .= '</select>';
				break;
			case 'button':
				$button_classes = 'button';
				if ( isset( $field['classes'] ) && ! empty( $field['classes'] ) ) {
					$button_classes .= ' ' . esc_attr( $field['classes'] );
				}
				$html .= '<button type="button" 
					id="' . esc_attr( $section_key . '_' . $field_key ) . '"
					name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"
					class="' . $button_classes . '">' . esc_html( isset( $field['label'] ) ? $field['label'] : 'Button' ) . '</button>';
				break;
			case 'button_group':
				if ( isset( $field['buttons'] ) && is_array( $field['buttons'] ) ) {
					$html .= '<div class="button-group-wrapper">';
					foreach ( $field['buttons'] as $index => $button ) {
						$button_classes = isset( $button['classes'] ) ? $button['classes'] : 'button';
						$button_disabled = isset( $button['disabled'] ) && $button['disabled'] ? ' disabled' : '';
						$button_id = esc_attr( $section_key . '_' . $field_key . '_' . $index );
						
						$html .= '<button type="button" 
							id="' . $button_id . '"
							class="' . esc_attr( $button_classes ) . '"' . $button_disabled . '>' . 
							esc_html( isset( $button['label'] ) ? $button['label'] : 'Button' ) . 
							'</button> ';
					}
					$html .= '</div>';
				}
				break;
			case 'radio':
				if (isset($field['options'])) {
					foreach ($field['options'] as $optKey => $option) {
						$html .= '<label>';
						$html .= '<input type="radio" 
							name="' . esc_attr($section_key . '[' . $field_key . ']') . '"
							value="' . esc_attr($optKey) . '" ' . 
							checked($field['value'], $optKey, false) . '>';
						$html .= esc_html($option);
						$html .= '</label>&nbsp; ';
					}
				}
				break;
			case 'multiselect':
			case 'multi-select':
				$html .= $this->renderMultiSelectField($section_key, $field_key, $field);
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

	/**
	 * Renders multiselect field (both static and AJAX-based)
	 *
	 * @param string $section_key The section identifier
	 * @param string $field_key The field identifier
	 * @param array $field Field configuration array
	 * @return string HTML output of the rendered multiselect field
	 */
	private function renderMultiSelectField( $section_key, $field_key, $field ) {
		$field_id = esc_attr($section_key . '_' . $field_key);
		$field_name = esc_attr($section_key . '[' . $field_key . '][]');
		
		// Check if this is an AJAX-based field
		if (isset($field['ajaxbased']) && $field['ajaxbased']) {
			return $this->renderAjaxBasedMultiSelect($field_id, $field_name, $field);
		} else {
			return $this->renderStaticMultiSelect($field_id, $field_name, $field);
		}
	}

	/**
	 * Render static multi-select field (original functionality)
	 *
	 * @param string $field_id The field HTML ID
	 * @param string $field_name The field name attribute
	 * @param array $field Field configuration array
	 * @return string HTML output of the static multiselect
	 */
	private function renderStaticMultiSelect( $field_id, $field_name, $field ) {
		$html = '<select id="' . $field_id . '" name="' . $field_name . '" multiple>';
		
		if (isset($field['options'])) {
			foreach ($field['options'] as $optionID => $optionName) {
				$selected = '';
				if (isset($field['value']) && is_array($field['value'])) {
					// Handle both simple arrays and arrays of objects
					$values = array_column($field['value'], 'value');
					if (empty($values)) {
						$values = $field['value']; // Fallback to simple array
					}
					if (in_array($optionID, $values)) {
						$selected = 'selected';
					}
				}
				$html .= '<option value="' . esc_attr($optionID) . '" ' . $selected . '>' . esc_html($optionName) . '</option>';
			}
		}
		
		$html .= '</select>';
		return $html;
	}

	/**
	 * Render AJAX-based multi-select field with Select2
	 *
	 * @param string $field_id The field HTML ID
	 * @param string $field_name The field name attribute
	 * @param array $field Field configuration array
	 * @return string HTML output of the AJAX multiselect
	 */
	private function renderAjaxBasedMultiSelect( $field_id, $field_name, $field ) {
		$html = '<select id="' . $field_id . '" name="' . $field_name . '" class="ajax-select2" multiple>';
		
		// Pre-populate selected options
		if (isset($field['value']) && !empty($field['value'])) {
			foreach ($field['value'] as $item) {
				if (isset($item['value'])) {
					$option_id = $item['value'];
					$option_label = $this->getOptionLabel($option_id, $field);
					if ($option_label) {
						$html .= '<option value="' . esc_attr($option_id) . '" selected="selected">' . esc_html($option_label) . '</option>';
					}
				}
			}
		}
		
		$html .= '</select>';
		
		// Add the JavaScript for Select2 initialization
		$html .= $this->generateSelect2Script($field_id, $field);
		
		return $html;
	}

	/**
	 * Get option label based on data type
	 *
	 * @param mixed $option_id The option ID to get label for
	 * @param array $field Field configuration array
	 * @return string|false The option label or false if not found
	 */
	private function getOptionLabel( $option_id, $field ) {
		$data_type = isset($field['data_type']) ? $field['data_type'] : 'products';
		
		switch ($data_type) {
			case 'products':
				if (function_exists('wc_get_product')) {
					$product = wc_get_product($option_id);
					if ($product) {
						return sprintf('#%d - %s', $option_id, $product->get_name());
					}
				}
				break;
				
			case 'orders':
				if (function_exists('wc_get_order')) {
					$order = wc_get_order($option_id);
					if ($order) {
						return sprintf(
							__('Order #%d – %s', 'product-faqs-and-questions'),
							$order->get_order_number(),
							$order->get_formatted_billing_full_name()
						);
					}
				}
				break;
				
			case 'categories':
				$term = get_term($option_id, 'product_cat');
				if ($term && !is_wp_error($term)) {
					return $term->name;
				}
				break;
				
			case 'posts':
				$post = get_post($option_id);
				if ($post) {
					return sprintf('#%d - %s', $option_id, $post->post_title);
				}
				break;
				
			case 'users':
				$user = get_user_by('id', $option_id);
				if ($user) {
					return sprintf('#%d - %s (%s)', $option_id, $user->display_name, $user->user_email);
				}
				break;
				
			// Add more data types as needed
			default:
				// Generic fallback
				return $option_id;
		}
		
		return false;
	}

	/**
	 * Generate Select2 initialization script
	 *
	 * @param string $field_id The field HTML ID
	 * @param array $field Field configuration array
	 * @return string JavaScript code for Select2 initialization
	 */
	private function generateSelect2Script( $field_id, $field ) {
		$action = isset($field['action']) ? $field['action'] : 'pfaq_get_data';
		$data_type = isset($field['data_type']) ? $field['data_type'] : 'products';
		$placeholder = isset($field['placeholder']) ? $field['placeholder'] : 'Type to search...';
		
		$script = '
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			// Check if Select2 is loaded, if not, load it
			if (typeof $.fn.select2 === "undefined") {
				// Load Select2 CSS and JS
				$("head").append("<link rel=\"stylesheet\" href=\"https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css\" />");
				$.getScript("https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js", function() {
					initSelect2();
				});
			} else {
				initSelect2();
			}
			
			function initSelect2() {
				$("#' . $field_id . '").select2({
					ajax: {
						url: ajaxurl || (typeof window.ajaxurl !== "undefined" ? window.ajaxurl : "/wp-admin/admin-ajax.php"),
						dataType: "json",
						delay: 500,
						data: function (params) {
							return {
								action: "' . esc_js($action) . '",
								term: params.term,
								page: params.page || 1,
								data_type: "' . esc_js($data_type) . '",
								nonce: "' . wp_create_nonce('pfaq_ajax_nonce') . '"
							};
						},
						processResults: function (response) {
							if (response.success) {
								return { 
									results: response.data.results || response.data,
									pagination: response.data.pagination || false
								};
							} else {
								return { results: [] };
							}
						},
						cache: true
					},
					minimumInputLength: 2,
					placeholder: "' . esc_js($placeholder) . '",
					allowClear: true,
					width: "auto"
				});
			}
		});
		</script>';
		
		return $script;
	}
}
