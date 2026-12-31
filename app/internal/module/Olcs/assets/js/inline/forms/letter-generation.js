OLCS.ready(function () {
  "use strict";

  // Open or close one group of issues
  function setSectionOpen($section, open) {
    $section.find(".letter-section__content").toggle(open);
    // Only the words change: writing to the whole toggle would replace the arrow
    // beside them, which never came back.
    $section.find(".letter-section__show-hide").text(open ? "Hide" : "Show");
    $section.toggleClass("letter-section--expanded", open);
  }

  // The link above the groups opens them all, or closes them all once every one is open. Its
  // words follow what is open, however the groups got that way.
  function updateToggleAllLabel() {
    var $allContent = $(".letter-section__content");
    var allOpen =
      $allContent.length > 0 &&
      $allContent.filter(":visible").length === $allContent.length;

    $("#toggle-all-sections").text(
      allOpen ? "Hide All Sections" : "Show All Sections",
    );
  }

  // Handle individual section toggles
  $("body").on("click", ".letter-section__header", function (e) {
    e.preventDefault();
    var $section = $(this).closest(".letter-section");

    setSectionOpen(
      $section,
      !$section.find(".letter-section__content").is(":visible"),
    );
    updateToggleAllLabel();
  });

  // The issues ticked in the form, as one string to compare
  function tickedIssues($form) {
    return $form
      .find('input[name="letterIssues[]"]:checked')
      .map(function () {
        return this.value;
      })
      .get()
      .join(",");
  }

  // Start from a letter already sent: tick the issues it covered, in place of whatever is
  // ticked now, and open the groups they are in so the caseworker can see what was picked.
  // Going back to no letter leaves the ticks as they are. The letter picked is posted with
  // the form, and the wording changed on it is brought over when the new letter is created.
  $("body").on("change", "#previous-letter", function () {
    var $picker = $(this);
    var $letter = $picker.find("option:selected");
    var $note = $("#previous-letter-note");
    var $form = $("#letter-create-form");

    if (!$letter.val()) {
      $picker.data("picked", "");
      $note.hide();
      return;
    }

    // Ticks made by hand would be lost, so ask first. The picker's own ticks from an earlier
    // pick are just replaced. Both are kept on the picker, so a form shown afresh starts clean.
    var ticked = tickedIssues($form);
    if (
      ticked !== "" &&
      ticked !== $picker.data("ticked") &&
      !window.confirm(
        "This replaces the issues you have ticked with the ones on that letter. Continue?",
      )
    ) {
      $picker.val($picker.data("picked") || "");
      return;
    }
    $note.hide();

    // attr, not data: jQuery would turn a lone id into a number
    var issueIds = String($letter.attr("data-issue-ids") || "")
      .split(",")
      .filter(Boolean);
    var $issues = $form.find('input[name="letterIssues[]"]');

    $issues.each(function () {
      this.checked = issueIds.indexOf(this.value) !== -1;
    });
    $form.find(".letter-section").each(function () {
      var $section = $(this);
      setSectionOpen(
        $section,
        $section.find('input[name="letterIssues[]"]:checked').length > 0,
      );
    });
    updateToggleAllLabel();

    // An issue switched off since that letter was sent isn't in the form to tick. Say so,
    // or the new letter would quietly cover less than the one it started from.
    var missing = issueIds.length - $issues.filter(":checked").length;
    if (missing > 0) {
      $note
        .text(
          missing === 1
            ? "1 issue on that letter is no longer offered, so it is not ticked."
            : missing +
                " issues on that letter are no longer offered, so they are not ticked.",
        )
        .show();
    }

    $picker.data("ticked", tickedIssues($form)).data("picked", $letter.val());

    // the ticks changed without a click, so do what a click on one would have done
    $issues.first().trigger("change");
  });

  // Handle "Show All Sections" / "Hide All Sections" toggle
  $("body").on("click", "#toggle-all-sections", function (e) {
    e.preventDefault();
    var $allSections = $(".letter-section");
    var $allContent = $(".letter-section__content");
    var allVisible =
      $allContent.filter(":visible").length === $allContent.length;

    if (allVisible) {
      $allContent.hide();
      $(".letter-section__show-hide").text("Show");
      $allSections.removeClass("letter-section--expanded");
      $(this).text("Show All Sections");
    } else {
      $allContent.show();
      $(".letter-section__show-hide").text("Hide");
      $allSections.addClass("letter-section--expanded");
      $(this).text("Hide All Sections");
    }
  });

  // Function to update button state based on checkbox selection
  function updateCreateButtonState() {
    var $issueCheckboxes = $('input[name="letterIssues[]"]:checked');
    var $appendixCheckboxes = $('input[name="letterAppendices[]"]:checked');
    var $createBtn = $("#create-letter-btn");

    if ($issueCheckboxes.length > 0 || $appendixCheckboxes.length > 0) {
      $createBtn.prop("disabled", false).removeClass("govuk-button--disabled");
    } else {
      $createBtn.prop("disabled", true).addClass("govuk-button--disabled");
    }
  }

  // Show a message above the create form. Only the words change: the "Error:" before them is
  // read out by screen readers and stays as it is.
  function showCreateError(message) {
    var $error = $("#validation-error");
    if (!$error.length) {
      return;
    }

    $("#validation-error-text").text(message);
    $error.show();
    $error[0].scrollIntoView({ behavior: "smooth", block: "nearest" });
  }

  // Clear a radio group's error once the caseworker picks an option
  $("body").on(
    "change",
    '[data-required-radio-group] input[type="radio"]',
    function () {
      $(this)
        .closest("[data-required-radio-group]")
        .find(".letter-choice-group-error")
        .hide();
    },
  );

  // Create letter button click - submit form via AJAX
  $("body").on("click", "#create-letter-btn", function (e) {
    e.preventDefault();

    var $form = $("#letter-create-form");
    var $allCheckboxes = $('input[name="letterIssues[]"]');
    var $issueCheckboxes = $('input[name="letterIssues[]"]:checked');
    var $appendixCheckboxes = $('input[name="letterAppendices[]"]:checked');
    var $errorDiv = $("#validation-error");
    var $button = $(this);

    // Validate at least one issue or appendix is selected
    if ($issueCheckboxes.length === 0 && $appendixCheckboxes.length === 0) {
      showCreateError("Please choose at least one issue or appendix");
      return false;
    }

    // Hide error
    $errorDiv.hide();

    // Validate every radio "pick one" group has exactly one selection (no default, must pick one)
    var radioGroupsValid = true;
    $("[data-required-radio-group]").each(function () {
      var $group = $(this);
      var $groupError = $group.find(".letter-choice-group-error");
      if ($group.find('input[type="radio"]:checked').length === 0) {
        $groupError.show();
        if (radioGroupsValid) {
          this.scrollIntoView({ behavior: "smooth", block: "nearest" });
        }
        radioGroupsValid = false;
      } else {
        $groupError.hide();
      }
    });
    if (!radioGroupsValid) {
      return false;
    }

    // Disable button and show loading state
    $button.prop("disabled", true).text("Creating letter...");

    // Get the generate URL from the form's data attribute
    var generateUrl = $form.data("generate-url");

    // Submit form data
    $.ajax({
      url: generateUrl,
      type: "POST",
      data: OLCS.formHelper.serialize($form),
      dataType: "json",
      success: function (response) {
        if (response.success) {
          // Update preview link with letterInstanceId
          var previewUrl = "/letter/preview?id=" + response.letterInstanceId;
          $("#preview-link").attr("href", previewUrl);

          // Update category/subcategory/template labels from letterInstance data
          var letterInstance = response.letterInstance || {};
          var letterType = letterInstance.letterType || {};
          var category = letterType.category || {};
          var subCategory = letterType.subCategory || {};

          $("#preview-category").text(category.description || "Letter");
          $("#preview-subcategory").text(subCategory.subCategoryName || "-");
          $("#preview-template").text(letterType.name || "Letter Template");

          // Wording copied from the letter this one was started from comes over as it was
          // sent, with that letter's dates and details in it. Name the issues it reached, so
          // the caseworker checks them. (Added before the warnings, which go above it.)
          if (response.wordingCopiedTo && response.wordingCopiedTo.length > 0) {
            var copiedHtml =
              '<div class="govuk-inset-text letter-wording-copied">' +
              "Wording from the letter you picked was copied to these issues or their to-dos:" +
              '<ul class="govuk-list govuk-list--bullet" style="margin-top: 0.5rem;">';
            response.wordingCopiedTo.forEach(function (name) {
              copiedHtml += "<li>" + $("<span>").text(name).html() + "</li>";
            });
            copiedHtml +=
              "</ul>It is copied as it was sent. Check it is still right for this letter, " +
              "including any dates.</div>";
            $("#letter-preview-modal").prepend(copiedHtml);
          }

          // Show warnings for missing required sections
          if (response.warnings && response.warnings.length > 0) {
            var warningHtml =
              '<div class="govuk-warning-text" style="margin-bottom: 1rem;">' +
              '<span class="govuk-warning-text__icon" aria-hidden="true">!</span>' +
              '<strong class="govuk-warning-text__text">' +
              '<span class="govuk-visually-hidden">Warning</span>' +
              "Required sections could not be included:" +
              '<ul class="govuk-list govuk-list--bullet" style="margin-top: 0.5rem;">';
            response.warnings.forEach(function (w) {
              warningHtml += "<li>" + $("<span>").text(w).html() + "</li>";
            });
            warningHtml +=
              "</ul>This may indicate the wrong licence or application was selected." +
              "</strong></div>";
            $("#letter-preview-modal").prepend(warningHtml);
          }

          // Get the preview modal content and use OLCS.modal.updateBody()
          var $previewModal = $("#letter-preview-modal");
          var newContent = $previewModal.html();

          if (
            typeof OLCS !== "undefined" &&
            OLCS.modal &&
            OLCS.modal.updateBody
          ) {
            OLCS.modal.updateBody(newContent);

            // This is a new step, so show it from its top. updateBody keeps the dialog scrolled
            // to where Create letter was, at the foot of the form, which can leave a warning
            // or the note about copied wording off the top of the screen.
            $(".modal__wrapper").scrollTop(0);

            // Update modal title
            $(".modal__title").text("Preview or edit letter");

            // Re-initialize GOV.UK Frontend components after modal update
            setTimeout(function () {
              if (window.GOVUKFrontend) {
                var modalContent = document.querySelector(".modal__content");
                if (modalContent) {
                  window.GOVUKFrontend.initAll({ scope: modalContent });
                }
              }
            }, 100);
          } else {
            // Fallback if modal not available - show preview div directly
            $form.hide();
            $("#toggle-all-sections").hide();
            $previewModal.show();
          }
        } else {
          showCreateError(response.message || "Failed to create letter");
          $button.prop("disabled", false).text("Create letter");
        }
      },
      error: function (xhr, status, error) {
        var errorMessage = "An error occurred while creating the letter";

        try {
          var response = JSON.parse(xhr.responseText);
          if (response.message) {
            errorMessage = response.message;
          }
        } catch (e) {
          // Use default error message
        }

        showCreateError(errorMessage);
        $button.prop("disabled", false).text("Create letter");
      },
    });
  });

  // Update button state and hide messages when checkbox changes
  $("body").on(
    "change",
    'input[name="letterIssues[]"], input[name="letterAppendices[]"]',
    function () {
      updateCreateButtonState();
      var $issueCheckboxes = $('input[name="letterIssues[]"]:checked');
      var $appendixCheckboxes = $('input[name="letterAppendices[]"]:checked');
      if ($issueCheckboxes.length > 0 || $appendixCheckboxes.length > 0) {
        $("#validation-error").hide();
      }
      $("#placeholder-message").hide();
    },
  );

  // Cancel button - close modal (on create form)
  $("body").on("click", "#cancel-letter-btn", function (e) {
    e.preventDefault();
    if (typeof OLCS !== "undefined" && OLCS.modal && OLCS.modal.hide) {
      OLCS.modal.hide();
    }
  });

  // Cancel button - close modal (on preview modal)
  $("body").on("click", "#cancel-preview-btn", function (e) {
    e.preventDefault();
    if (typeof OLCS !== "undefined" && OLCS.modal && OLCS.modal.hide) {
      OLCS.modal.hide();
    }
  });

  // Back button - reload the page to go back to issue selection
  // Note: In a future enhancement, this could preserve state and go back without reload
  $("body").on("click", "#back-to-issues-btn", function (e) {
    e.preventDefault();
    window.location.reload();
  });

  /**
   * "Prepare to send" is only on this step, and the send form replaces it in the modal. If the
   * letter is changed after that, it has to be prepared again before it can be sent (VOL-7735).
   * So we keep a copy of this step and add a link back to it on the send form.
   */
  var prepareStep = null;

  // the letter being prepared, and then its send form on the way into the modal
  var pendingSend = null;

  /**
   * Whether the modal a step was copied from is still the one on the page. Closing a modal takes
   * it off the page, and the next one opened is a new element.
   *
   * This is checked instead of listening for "hide:modal", because that listener can be skipped:
   * the event emitter loses its place when an earlier listener removes itself as it runs, and
   * modalForm's does.
   */
  function modalIsStillOpen(step) {
    return !step || step.modal.isConnected;
  }

  // Whether an answer should still be acted on: it's for the send in hand, and the modal that
  // send was started in hasn't been closed since. A late answer is dropped, instead of landing
  // in whatever is open by then.
  function isStillWanted(send) {
    return pendingSend === send && modalIsStillOpen(send.step);
  }

  function offerPrepareAgain() {
    if (!prepareStep) {
      return;
    }
    if (!modalIsStillOpen(prepareStep)) {
      prepareStep = null;
      return;
    }

    var printUrl = prepareStep.printUrl;
    var $content = $(".modal__content");
    var $sendForm = $content.find("form").filter(function () {
      return ($(this).attr("action") || "").indexOf(printUrl) !== -1;
    });
    if (!$sendForm.length || $content.find("#prepare-again").length) {
      return;
    }

    $content.append(
      '<p class="govuk-body">If you change the letter after this, ' +
        '<a href="#" id="prepare-again" class="govuk-link">prepare it again</a> ' +
        "before you send it.</p>",
    );
  }

  // the send form is redrawn each time it's submitted, so add the link again on every render
  if (typeof OLCS !== "undefined" && OLCS.eventEmitter) {
    OLCS.eventEmitter.on("render", offerPrepareAgain);
  }

  $("body").on("click", "#prepare-again", function (e) {
    e.preventDefault();
    if (!prepareStep) {
      return;
    }

    var step = prepareStep;
    prepareStep = null;
    OLCS.modal.updateBody(step.body);
    $(".modal__title").text(step.title);
  });

  /**
   * Once the letter is prepared the send form goes in the modal. If it doesn't load, the modal
   * says so and offers to try again, instead of staying on "Loading..." with nothing to press.
   * Only the load is tried again: the PDF is already made, and preparing the letter again would
   * leave a second one on the record.
   */
  function loadSendForm() {
    var loading = pendingSend;
    if (!loading || !loading.printUrl) {
      return;
    }

    OLCS.modal.updateBody("<p>Loading...</p>");

    $.get(loading.printUrl)
      .done(function (html) {
        if (!isStillWanted(loading)) {
          return;
        }
        pendingSend = null;

        if (loading.step) {
          loading.step.printUrl = loading.printUrl;
          prepareStep = loading.step;
        }
        OLCS.modal.updateBody(html);
        $(".modal__title").text("Send letter");
      })
      .fail(function () {
        if (!isStillWanted(loading)) {
          return;
        }

        OLCS.modal.updateBody(
          '<p class="govuk-error-message" role="alert">The letter was prepared, but the send options didn\'t load.</p>' +
            '<p class="govuk-body"><a href="#" id="load-send-form-again" class="govuk-link">Try again</a></p>',
        );
        // the button that was pressed has gone, so put the keyboard on the way forward
        $("#load-send-form-again").trigger("focus");
      });
  }

  $("body").on("click", "#load-send-form-again", function (e) {
    e.preventDefault();
    loadSendForm();
  });

  // Prepare to send button - converts letter to PDF and loads send modal
  $("body").on("click", "#prepare-to-send-btn", function (e) {
    e.preventDefault();
    var $btn = $(this);
    $("#prepare-to-send-error").hide().text("");

    // copy this step before the button changes, so we can come back to it
    var $step = $btn.closest(".modal__content");
    var step = $step.length
      ? {
          body: $step.html(),
          title: $(".modal__title").text(),
          modal: $step[0],
        }
      : null;

    $btn.prop("disabled", true).text("Preparing...");

    // Get letterInstanceId from the preview link (set during generateAction success)
    var previewHref = $("#preview-link").attr("href") || "";
    var match = previewHref.match(/[?&]id=(\d+)/);
    var letterInstanceId = match ? match[1] : null;

    // Get docTemplate ID from the hidden input
    var docTemplateId = $('input[name="letterType"]').val();

    if (!letterInstanceId || !docTemplateId) {
      $btn.prop("disabled", false).text("Prepare to send");
      return;
    }

    var preparing = { step: step };
    pendingSend = preparing;

    $.ajax({
      url: "/letter/prepare-to-send",
      type: "POST",
      contentType: "application/json",
      data: JSON.stringify({
        letterInstanceId: letterInstanceId,
        docTemplate: docTemplateId,
      }),
      success: function (response) {
        if (!isStillWanted(preparing)) {
          return;
        }

        if (response.success && response.printUrl) {
          preparing.printUrl = response.printUrl;
          loadSendForm();
        } else {
          pendingSend = null;
          $btn.prop("disabled", false).text("Prepare to send");
        }
      },
      error: function (xhr) {
        if (!isStillWanted(preparing)) {
          return;
        }
        pendingSend = null;

        // Surface the server's reason (e.g. VOL-7402 "requires input" block)
        // instead of silently resetting the button.
        var message = "Something went wrong preparing the letter. Try again.";
        if (xhr.responseJSON && xhr.responseJSON.message) {
          message = xhr.responseJSON.message;
        }
        $("#prepare-to-send-error").text(message).show();
        $btn.prop("disabled", false).text("Prepare to send");
      },
    });
  });

  // Set initial button state on page load
  updateCreateButtonState();
});
