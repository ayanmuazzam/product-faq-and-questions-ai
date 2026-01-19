jQuery(document).ready(function ($) {
  /* Handle changes to the product/category scope dropdown */
  $(document).on(
    "change",
    "#auto_generate_faqs_product_categories_scope",
    function () {
      const value = $(this).val();
      console.log("Selected value:", value);
      const showIncludeExclude = value !== "all_products";
      const showSelectProductsField = value === "specific_products";
      const showSelectCategoriesField = value === "specific_categories";

      $("#auto_generate_faqs_include_exclude_products_row").toggle(
        showIncludeExclude
      );
      $("#auto_generate_faqs_product_restriction_row").toggle(
        showSelectProductsField
      );
      $("#auto_generate_faqs_category_restriction_row").toggle(
        showSelectCategoriesField
      );
    }
  );
  // Trigger change on page load to set initial visibility
  const productScodeValue = $(
    "#auto_generate_faqs_product_categories_scope"
  ).val();
  const showIncludeExclude = productScodeValue !== "all_products";
  const showSelectProductsField = productScodeValue === "specific_products";
  const showSelectCategoriesField = productScodeValue === "specific_categories";

  $("#auto_generate_faqs_include_exclude_products_row").toggle(
    showIncludeExclude
  );
  $("#auto_generate_faqs_product_restriction_row").toggle(
    showSelectProductsField
  );
  $("#auto_generate_faqs_category_restriction_row").toggle(
    showSelectCategoriesField
  );
  /* End handle changes to the product/category scope dropdown */

  // Initialize Select2 for AJAX-based product selection
  jQuery(".ext-pfaq-select-products").select2({
    ajax: {
      url: localizedData.ajaxUrl,
      dataType: "json",
      delay: 250, // Slight delay to prevent too many requests
      data: function (params) {
        return {
          action: "ext_pfaq_ajax_based_products",
          term: params.term,
          page: params.page || 1,
        };
      },
      processResults: function (response) {
        if (response.success) {
          return {
            results: response.data.results || response.data,
            pagination: response.data.pagination || false,
          };
        } else {
          return { results: [] };
        }
      },
      cache: true,
    },
    minimumInputLength: 3,
    placeholder: "Leave empty to select all products",
    allowClear: true,
  });

  // Handle Validate Connection button click
  $(document).on("click", ".ext-pfaq-validate-connection-button", function (e) {
    e.preventDefault();

    var $button = $(this);
    var originalText = $button.text();

    // Update button state
    $button.text("Validating...").prop("disabled", true);

    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_validate_openai_connection",
      },
      success: function (response) {
        if (response.success) {
          alert("Connection validated successfully: " + response.data.message);

          // Refresh available models after successful validation
          refreshAvailableModels();
        } else {
          alert(
            "Connection validation failed: " +
              (response.data.message || "Unknown error")
          );
        }
      },
      error: function (xhr, status, error) {
        alert("Connection validation failed: " + error);
      },
      complete: function () {
        // Reset button state
        $button.text(originalText).prop("disabled", false);
      },
    });
  });

  // Handle Generate FAQs button click
  $(document).on("click", ".ext-pfaq-generate-faqs-button", function (e) {
    e.preventDefault();

    var $button = $(this);
    var originalText = $button.text();

    // Confirm before starting generation
    if (
      !confirm(
        "This will generate FAQs for your products. This may take several minutes. Continue?"
      )
    ) {
      return;
    }

    // Update button state
    $button.text("Generating FAQs...").prop("disabled", true);

    // Show progress message
    var $statusDiv = getStatusDiv();
    $statusDiv.html(
      "<strong>Generating FAQs...</strong> This may take a few minutes. Please do not close this page."
    );

    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_generate_faqs",
      },
      timeout: 300000, // 5 minute timeout
      success: function (response) {
        if (response.success) {
          var message = response.data.message;
          if (response.data.details) {
            message += "<br><br><strong>Details:</strong><br>";
            message +=
              "Products processed: " + response.data.details.processed + "<br>";
            message +=
              "FAQs generated: " +
              response.data.details.generated_faqs +
              "<br>";
            if (
              response.data.details.errors &&
              response.data.details.errors.length > 0
            ) {
              message +=
                "<br><strong>Errors:</strong><br>" +
                response.data.details.errors.join("<br>");
            }
          }
          $statusDiv.html(
            '<div style="color: #46b450;"><strong>Success!</strong> ' +
              message +
              "</div>"
          );
        } else {
          var errorMsg = response.data.message || "Unknown error occurred";
          $statusDiv.html(
            '<div style="color: #dc3232;"><strong>Error!</strong> ' +
              errorMsg +
              "</div>"
          );
        }
      },
      error: function (xhr, status, error) {
        var errorMsg = "Generation failed: " + error;
        if (status === "timeout") {
          errorMsg =
            "Generation timed out. This may be due to processing many products. Check if some FAQs were created.";
        }
        $statusDiv.html(
          '<div style="color: #dc3232;"><strong>Error!</strong> ' +
            errorMsg +
            "</div>"
        );
      },
      complete: function () {
        // Reset button state
        $button.text(originalText).prop("disabled", false);
      },
    });
  });

  // Cancel FAQ Generation button handler
  $(document).on("click", ".ext-pfaq-cancel-generation-button", function (e) {
    e.preventDefault();

    if (
      !confirm(
        "Are you sure you want to cancel the ongoing FAQ generation process?"
      )
    ) {
      return;
    }

    var statusDiv = getStatusDiv();
    statusDiv.html(
      "<strong>Cancelling FAQ generation...</strong> Please wait."
    );

    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_cancel_generation_job",
      },
      success: function (response) {
        if (response.success) {
          statusDiv.html(
            '<div style="color: #46b450;"><strong>Success!</strong> ' +
              response.data.message +
              "</div>"
          );
        } else {
          statusDiv.html(
            '<div style="color: #dc3232;"><strong>Error!</strong> ' +
              (response.data.message || "Unknown error") +
              "</div>"
          );
        }
      },
      error: function (xhr, status, error) {
        alert("Error cancelling FAQ generation: " + error);
      },
    });
  });

  // Helper function to get or create status div
  function getStatusDiv() {
    var $statusDiv = $("#ext-pfaq-generation-status");
    if ($statusDiv.length === 0) {
      $statusDiv = $(
        '<div id="ext-pfaq-generation-status" style="margin-top: 10px; padding: 10px; background: #f0f0f1; border-left: 4px solid #0073aa;"></div>'
      );
      $(".button-group-wrapper").after($statusDiv);
    }
    return $statusDiv;
  }

  // Function to refresh available models
  function refreshAvailableModels() {
    var $modelSelect = $("#auto_generate_faqs_generation_models");

    if ($modelSelect.length === 0) {
      return; // Model select not found on this page
    }

    // Show loading state
    var currentValue = $modelSelect.val();
    var $loadingOption = $('<option value="">Loading models...</option>');
    $modelSelect.html($loadingOption).prop("disabled", true);

    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_get_available_models",
      },
      success: function (response) {
        if (response.success && response.data.models) {
          var models = response.data.models;
          $modelSelect.empty();

          // Add models to select
          $.each(models, function (index, model) {
            var $option = $("<option></option>")
              .attr("value", model.id)
              .text(model.name);
            $modelSelect.append($option);
          });

          // Try to restore previous selection or set to first available
          if (
            currentValue &&
            $modelSelect.find('option[value="' + currentValue + '"]').length > 0
          ) {
            $modelSelect.val(currentValue);
          } else if (models.length > 0) {
            $modelSelect.val(models[0].id);
          }

          $modelSelect.prop("disabled", false);

          // Show success message
          var $statusMsg = $(
            '<div class="model-refresh-status" style="color: #46b450; font-size: 12px; margin-top: 5px;">✓ Updated with ' +
              models.length +
              " available models</div>"
          );
          $modelSelect.parent().find(".model-refresh-status").remove();
          $modelSelect.after($statusMsg);

          // Remove status message after 3 seconds
          setTimeout(function () {
            $statusMsg.fadeOut();
          }, 3000);
        } else {
          // Restore default options on error
          $modelSelect
            .html(
              '<option value="gpt-3.5-turbo">GPT-3.5 Turbo</option>' +
                '<option value="gpt-4">GPT-4</option>' +
                '<option value="gpt-4-turbo">GPT-4 Turbo</option>' +
                '<option value="gpt-4o-mini">GPT-4o Mini</option>' +
                '<option value="gpt-4o">GPT-4o (Latest)</option>'
            )
            .val(currentValue)
            .prop("disabled", false);

          console.warn(
            "Failed to fetch models:",
            response.data ? response.data.message : "Unknown error"
          );
        }
      },
      error: function (xhr, status, error) {
        // Restore default options on error
        $modelSelect
          .html(
            '<option value="gpt-3.5-turbo">GPT-3.5 Turbo</option>' +
              '<option value="gpt-4">GPT-4</option>' +
              '<option value="gpt-4-turbo">GPT-4 Turbo</option>' +
              '<option value="gpt-4o-mini">GPT-4o Mini</option>' +
              '<option value="gpt-4o">GPT-4o (Latest)</option>'
          )
          .val(currentValue)
          .prop("disabled", false);

        console.error("Error fetching models:", error);
      },
    });
  }
});
