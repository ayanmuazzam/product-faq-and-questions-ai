jQuery(document).ready(function ($) {
  // Load CSS from localized data
  $("body .ext-pfaq-buttons-style").css({
    "background-color": localizedData.buttons_color,
    color: localizedData.buttons_text_color,
    border: "1px solid " + localizedData.buttons_color,
    important: true,
  });
  $(".pagination .current").css({
    "background-color": localizedData.buttons_color,
    color: localizedData.buttons_text_color,
    border: "1px solid " + localizedData.buttons_color,
    important: true,
  });
  $(".pagination a").css({
    color: localizedData.buttons_color,
    important: true,
  });
  $(document).on("focus", ".ext-pfaq-comment", function () {
    $(this).css("border", "1px solid #ccc");
  });
  // End of CSS

  // Form validation
  function validateForm() {
    let isValid = true; // Assume form is valid
    let errorMessage =
      "<span class='error-message' style='color: red; display: block; margin-top: 10px;'>Please fill out all required fields.</span>";

    // Remove existing error messages
    $(".error-message").remove();

    $(".question-form")
      .find(".form-validation")
      .each(function () {
        if ($(this).val().trim() === "") {
          $(this).css("border", "1px solid red"); // Highlight empty fields in red
          isValid = false; // Mark form as invalid
        } else {
          $(this).css("border", "1px solid green"); // Highlight valid fields in green
        }
      });

    if (!isValid) {
      // Append error message at the end of the form
      $(".question-form").append(errorMessage);
    }
    return isValid;
  }
  // End of form validation

  //Toogle the question div
  $(document).on("click", ".ext-pfaq-question", function () {
    // Close any open question divs except the one that was clicked
    $(".ext-pfaq-question").not(this).next("div").slideUp("fast");

    // Slide toggle the clicked question
    $(this).next("div").slideToggle("fast");

    // Remove classes from all other questions
    $(".ext-pfaq-question")
      .not(this)
      .removeClass("ext-pfaq-question-minus-symbol")
      .addClass("ext-pfaq-question-plus-symbol");

    // Toggle classes on the clicked question
    if ($(this).hasClass("ext-pfaq-question-plus-symbol")) {
      $(this)
        .removeClass("ext-pfaq-question-plus-symbol")
        .addClass("ext-pfaq-question-minus-symbol");
    } else {
      $(this)
        .removeClass("ext-pfaq-question-minus-symbol")
        .addClass("ext-pfaq-question-plus-symbol");
    }
  });

  // Close the modal when the close button is clicked
  $(document).on("click", "#close-comment-modal", function (event) {
    $("#ext-pfaq-myModal").hide();
  });

  // have a question button
  $(document).on("click", "#faq-button", function () {
    $("#tab-title-faq a").click();
    $("#add-question").click();
    jQuery("html,body").animate({ scrollTop: 700 }, "slow");
  });

  // Show the question form when the "Add Question" button is clicked
  $(document).on("click", "#add-question", function () {
    $(".question-form-container").slideToggle("slow");
  });

  // User questions table
  $("#user-questions-table").DataTable({
    ordering: false,
    searching: true,
    pageLength:
      parseInt(localizedData.account_question_section_setting, 10) || 10, // Fallback to 10 if undefined
  });

  // User answers table
  $("#user-answers-table").DataTable({
    ordering: false,
    searching: true,
    pageLength:
      parseInt(localizedData.account_answer_section_setting, 10) || 10, // Fallback to 10 if undefined
  });

  // When the user clicks the "Submit Question" button
  $(document).on("click", "#ext-submit-question", function (e) {
    let productID = $("#ext-pfaq-product-id").val();
    let customerUsername = $("#ext-pfaq-username").val();
    let customerEmail = $("#ext-pfaq-useremail").val();
    let question = $("#ext-pfaq-yourquestion").val();
    let googleRecaptcha = $("#g-recaptcha-response").val();
    let googleCaptchaEnabled = localizedData.google_captcha;
    let questionType = $("#private-question").is(":checked")
      ? "private"
      : "public";
    if (!googleRecaptcha && ["on", "true", 1].includes(googleCaptchaEnabled)) {
      jQuery("#ext-pfaq-captcha-error").show().delay(2000).fadeOut();
      return false;
    }
    if (!validateForm()) {
      return false;
    }
    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_save_question",
        customerUsername: customerUsername,
        customerEmail: customerEmail,
        question: question,
        questionType: questionType,
        productID: productID,
        googleRecaptcha: googleRecaptcha,
        nonce: localizedData.nonce,
      },
      success: function (response) {
        if (response.success) {
          $(".message-container").show().delay(3000).fadeOut();
          // Reload page after 3 seconds
          setTimeout(function () {
            location.reload();
          }, 2000);
        }
      },
    });
  });

  // When the user clicks the "Submit Answer" button
  $(document).on("click", ".ext-pfaq-comment-submit", function (event) {
    var parentLi = $(this).closest("li");
    var faqID = parentLi.data("id");
    let comment = $(this).closest("li").find(".ext-pfaq-comment").val();
    let commentField = $(this).closest("li").find(".ext-pfaq-comment");
    let commenter = $("#ext-pfaq-username").val();
    let commenterEmail = $("#ext-pfaq-useremail").val();
    let productID = $("#ext-pfaq-product-id_comment").val();

    if (comment.trim() === "") {
      commentField.css("border", "1px solid red");
      return;
    }

    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_insert_comment",
        faqID: faqID,
        commenter: commenter,
        commenterEmail: commenterEmail,
        comment: comment,
        productID: productID,
        nonce: localizedData.nonce,
      },
      success: function (response) {
        if (response.success) {
          let comment = response.data;
          var commentThread = `
                <div class="comments-threads">
                    <p>${comment.answer}</p>
                    <div class="ext-pfaq-answers-by">
                        Comment by: ${comment.author_name} on ${comment.publishDate}
                    </div>
                </div>
            `;
          $(".public-comments").append(commentThread);
          parentLi.find(".ext-pfaq-comment").val("");
        }
      },
    });
  });

  // When the user clicks the pagination links
  $(document).on("click", ".pagination a", function (event) {
    event.preventDefault(); // Prevent the default link behavior
    let sortBy = $("#sort-by").val();
    let limit = localizedData.total_question_per_page;
    let currentPage = $(".ext-pfaq-faq-questions .current").text();
    let productID = $("#ext-pfaq-product-id").val();
    let paged = $(this).text();

    if ($(this).hasClass("next")) {
      paged = parseInt(currentPage) + 1;
    } else if ($(this).hasClass("prev")) {
      paged = parseInt(currentPage) - 1;
    }
    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_get_faqs",
        paged: paged,
        limit: limit,
        productID: productID,
        sortBy: sortBy,
        nonce: localizedData.nonce,
      },
      success: function (response) {
        if (response.success) {
          // Create a temporary div to hold the response
          const tempDiv = $("<div>").html(response.data);
          // Extract the element with the class "ext-pfaq-faq-questions"
          const extractedContent = tempDiv.find(".ext-pfaq-faq-questions");
          // Insert it into your page or log it to the console
          $(".ext-pfaq-faq-questions").html(extractedContent.html()); // Replace the content

          // Highlight the current page
          $(".pagination .current").css({
            "background-color": localizedData.buttons_color,
            color: localizedData.buttons_text_color,
            border: "1px solid " + localizedData.buttons_color,
            important: true,
          });
          $(".pagination a").css({
            color: localizedData.buttons_color,
            important: true,
          });
          $(".ext-pfaq-buttons-style").css({
            background: localizedData.buttons_color,
            color: localizedData.buttons_text_color,
            important: true,
          });
        }
      },
      error: function (response) {
        console.log(response);
      },
    });
  });

  // When the user changes the sorting option
  $(document).on("change", "#sort-by", function (event) {
    let sortBy = $(this).val();
    let paged = 1; // Reset to page 1 for fresh results
    let productID = $("#ext-pfaq-product-id").val();
    let limit = localizedData.total_question_per_page; // or whatever the limit should be

    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_get_faqs",
        paged: paged,
        limit: limit,
        productID: productID,
        sortBy: sortBy, // Send the selected sort option
        nonce: localizedData.nonce,
      },
      success: function (response) {
        if (response.success) {
          // Create a temporary div to hold the response
          const tempDiv = $("<div>").html(response.data);
          // Extract the element with the class "ext-pfaq-faq-questions"
          const extractedContent = tempDiv.find(".ext-pfaq-faq-questions");
          // Insert it into your page or log it to the console
          $(".ext-pfaq-faq-questions").html(extractedContent.html()); // Replace the content

          // Highlight the current page
          $(".pagination .current").css({
            "background-color": localizedData.buttons_color,
            color: localizedData.buttons_text_color,
            border: "1px solid " + localizedData.buttons_color,
            important: true,
          });
          $(".pagination a").css({
            color: localizedData.buttons_color,
            important: true,
          });
          $(".ext-pfaq-buttons-style").css({
            background: localizedData.buttons_color,
            color: localizedData.buttons_text_color,
            important: true,
          });
        }
      },
      error: function (response) {
        console.log(response);
      },
    });
  });

  // When the user clicks the "View Comments" button
  $(document).on("click", ".user-comments-view", function (event) {
    let faqID = $(this).data("id");
    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_current_user_comments",
        faqID: faqID,
        nonce: localizedData.nonce,
      },
      success: function (response) {
        if (response.success) {
          // Create a temporary div to hold the response
          const tempDiv = $("<div>").html(response.data);
          // Extract the element with the class "custom-modal-inner"
          const extractedContent = tempDiv.find(".custom-modal-inner");
          // Insert it into your page or log it to the console
          $(".custom-modal-inner").html(extractedContent.html());
          // Show the modal
          $("#ext-pfaq-myModal").show();
        }
      },
      error: function (response) {
        console.log(response);
      },
    });
  });

  // Like button
  $(document).on("click", ".ext-pfaq-like-button", function (event) {
    let faqID = $(this).data("id");
    let likeCountSpan = $(this).find(".ext-pfaq-likes-count-span");
    let dislikeCountSpan = $(this)
      .closest(".ext-pfaq-likes-dislikes-buttons")
      .find(".ext-pfaq-dislikes-count-span");
    let triggerLike = "ext_like_faq";
    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_like_dislike_faq",
        faqID: faqID,
        action_type: triggerLike,
        nonce: localizedData.nonce,
      },
      success: function (response) {
        if (response.success) {
          console.log(response.data);
          likeCount = response.data["like_count"];
          likeCountSpan.html("(" + likeCount + ")");
          dislikeCount = response.data["dislike_count"];
          dislikeCountSpan.html("(" + dislikeCount + ")");
        }
      },
    });
  });

  // Dislike button
  $(document).on("click", ".ext-pfaq-dislike-button", function (event) {
    let faqID = $(this).data("id");
    let dislikeCountSpan = $(this).find(".ext-pfaq-dislikes-count-span");
    let likeCountSpan = $(this)
      .closest(".ext-pfaq-likes-dislikes-buttons")
      .find(".ext-pfaq-likes-count-span");
    let triggerDislike = "ext_dislike_faq";
    $.ajax({
      url: localizedData.ajaxUrl,
      type: "POST",
      data: {
        action: "ext_like_dislike_faq",
        faqID: faqID,
        action_type: triggerDislike,
        nonce: localizedData.nonce,
      },
      success: function (response) {
        if (response.success) {
          console.log(response.data);
          dislikeCount = response.data["dislike_count"];
          dislikeCountSpan.html("(" + dislikeCount + ")");
          likeCount = response.data["like_count"];
          likeCountSpan.html("(" + likeCount + ")");
        }
      },
    });
  });
});
