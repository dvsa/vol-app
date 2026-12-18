/* global EditorJsGovukFrontend */
$(function () {
  "use strict";

  var fieldset = $('*[data-group="fields"]');
  var addedit = $("#addedit").val();
  var jsonBaseUrl = $("#jsonUrl").val();
  var resultsKey = $("#resultsKey").val();
  var translationVar = $("#translationVar").val();
  var longTextMode = $("#longTextMode").val() === "1";

  // A rejected save redraws the modal from the server, which would bring back the stored wording
  var draft = OLCS.translationKeyDraft;
  delete OLCS.translationKeyDraft;
  if (draft && (draft.addedit !== addedit || draft.id !== $("#id").val())) {
    draft = null;
  }

  function showNotes(notes) {
    var list = $("#translationNotes")
      .empty()
      .toggleClass("js-hidden", notes.length === 0);
    notes.forEach(function (note) {
      list.append($("<li>").text(note));
    });
  }

  function inputName(language) {
    return "fields[translationsArray][" + language + "]";
  }

  function textArea(language, text) {
    return $("<textarea>", {
      id: "input-" + language,
      name: inputName(language),
      class: "extra-long",
    }).val(text || "");
  }

  function editor(language, source) {
    return $("<div>", {
      class: "editorjs-container",
      "data-element-name": inputName(language),
      "data-tools": "govuk",
      "data-placeholder": "Enter the wording for this page...",
    }).append(
      $("<div>", { id: "editor-" + language, class: "editorjs-editor" }),
      $("<input>", {
        type: "hidden",
        id: "input-" + language,
        name: inputName(language),
      }).val(source ? JSON.stringify(source) : ""),
    );
  }

  function showLanguages(format, contents) {
    $("#format").val(format);
    $(".langFields").each(function () {
      var language = $(this).data("language");
      var content = contents[language];
      $(this)
        .empty()
        .append(
          format === "editorjs"
            ? editor(language, content)
            : textArea(language, content),
        );
    });
    if (format === "editorjs") {
      OLCS.eventEmitter.emit("render");
    }
  }

  function fromHtml(language, html, notes) {
    var imported = EditorJsGovukFrontend.fromHtml(html || "");
    imported.warnings.forEach(function (warning) {
      notes.push(language + ": " + warning);
    });
    return { blocks: imported.blocks };
  }

  function showForm() {
    $("#mainForm").removeClass("js-hidden");
    $("#loading").addClass("js-hidden");
    $(".translationDescriptionContainer").removeClass("js-hidden");
    if (addedit === "add") {
      $(".newTranslationKeyContainer").removeClass("js-hidden");
    }
  }

  function getTranslatedText() {
    $.get(jsonBaseUrl + "gettext/" + $("#id").val(), function (response) {
      var format = response.format || "text";
      var contents = {};
      var notes = [];
      (response[resultsKey] || []).forEach(function (row) {
        var language = row.language.isoCode;
        contents[language] =
          format === "editorjs"
            ? row.contentJson || fromHtml(language, row[translationVar], notes)
            : row[translationVar];
      });
      $("#description").val(response.description || "");
      showLanguages(format, contents);
      showNotes(notes);
      $("#convertTranslation").toggleClass(
        "js-hidden",
        !longTextMode || format !== "text",
      );
      showForm();
    }).fail(function () {
      showNotes(["The translation could not be loaded."]);
    });
  }

  function showDraft() {
    var contents = {};
    $.each(draft.contents, function (language, content) {
      contents[language] =
        draft.format === "editorjs" && content ? JSON.parse(content) : content;
    });
    $("#translationKey").val(draft.translationKey);
    $("#description").val(draft.description);
    showLanguages(draft.format, contents);
    $("#convertTranslation").toggleClass(
      "js-hidden",
      !longTextMode || addedit !== "edit" || draft.format !== "text",
    );
    showForm();
  }

  $("#convertTranslation").on("click", function () {
    var contents = {};
    var notes = [];
    $(".langFields").each(function () {
      var language = $(this).data("language");
      var html = $("#input-" + language).val();
      if (html && html.trim() !== "") {
        contents[language] = fromHtml(language, html, notes);
      }
    });
    showLanguages("editorjs", contents);
    showNotes(
      notes.length
        ? ["Check the converted wording before you save it."].concat(notes)
        : [],
    );
    $(this).addClass("js-hidden");
  });

  function setupExistingKeyPicker() {
    $("#existingMarkupPicker").removeClass("js-hidden");
    $("#existingMarkupSearch").on("input", function () {
      var term = $(this).val();
      if (term.length < 3) {
        $("#existingMarkupResults").empty();
        return;
      }
      $.get(
        jsonBaseUrl + "xhrsearch",
        { translationSearch: term, includeText: 1 },
        function (response) {
          var results = $("#existingMarkupResults").empty();
          (response.results || []).forEach(function (result) {
            results.append(
              $("<li>").append(
                $("<a>", { class: "govuk-link", href: result.detailsUrl }).text(
                  result.translationKey +
                    (result.description ? ": " + result.description : ""),
                ),
              ),
            );
          });
        },
      );
    });
  }

  $(".modal__wrapper")
    .off("click.translationKeyModal")
    .on("click.translationKeyModal", ".transKeyTab", function (event) {
      event.preventDefault();
      $(".transKeyTab").removeClass("current");
      $(this).addClass("current");
      $(".langFields").addClass("js-hidden");
      $("#language-" + $(this).data("lang")).removeClass("js-hidden");
    })
    .off("submit.translationKeyModal")
    .on("submit.translationKeyModal", "form", function () {
      var contents = {};
      $(".langFields").each(function () {
        var language = $(this).data("language");
        contents[language] = $("#input-" + language).val();
      });
      OLCS.translationKeyDraft = {
        addedit: addedit,
        id: $("#id").val(),
        translationKey: $("#translationKey").val(),
        description: $("#description").val(),
        format: $("#format").val(),
        contents: contents,
      };
      OLCS.eventEmitter.once("hide:modal", function () {
        delete OLCS.translationKeyDraft;
      });
    });

  $.get(jsonBaseUrl + "languages", function (result) {
    $.each(result.languages, function (language, details) {
      var first = $("#languageTabs").children().length === 0;
      $("#languageTabs").append(
        $("<li>", { class: "horizontal-navigation__item transKeyTab" })
          .toggleClass("current", first)
          .attr("data-lang", language)
          .append(
            $("<a>", { class: "govuk-link", href: "#" }).text(details.label),
          ),
      );
      fieldset.prepend(
        $("<div>", { id: "language-" + language, class: "langFields field" })
          .toggleClass("js-hidden", !first)
          .attr("data-language", language),
      );
    });
    fieldset.removeClass("hidden");
    if (addedit !== "edit" && longTextMode) {
      setupExistingKeyPicker();
    }
    if (draft) {
      showDraft();
    } else if (addedit === "edit") {
      getTranslatedText();
    } else {
      showLanguages($("#format").val(), {});
      showForm();
    }
  }).fail(function () {
    showNotes(["Languages could not be loaded."]);
  });
});
