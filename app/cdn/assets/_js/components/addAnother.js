var OLCS = OLCS || {};

/**
 * Add another
 *
 * Duplicates the last field in a fieldset, increments
 * the name and ID if needed and appends it to the end
 * of the fieldset.
 */
OLCS.addAnother = (function (document, $, undefined) {
  "use strict";

  return function init(custom) {
    var defaults = {
      container: ".add-another",
      triggerSelector: ".hint input[type=submit]",
      targetSelector: "fieldset",
    };
    var options = $.extend(defaults, custom);

    OLCS.eventEmitter.on("render", function () {
      // Run the plugin on each container
      $(options.container).each(function () {
        var container = $(this);
        var triggerSelector = container.find(options.triggerSelector);

        function incrementString(string) {
          string = string || "";
          var newString = string.replace(/\[(\d+)\]/, function (match, number) {
            return "[" + (parseInt(number, 10) + 1) + "]";
          });
          return newString;
        }

        function updateValues(element) {
          var field = $(element);
          var input = field.find("input");

          field.attr({
            "data-group": incrementString(field.data("group")),
          });

          for (var i = 0; i < input.length; i++) {
            var name = incrementString(input[i].getAttribute("name"));
            var id = incrementString(input[i].id);
            input[i].setAttribute("name", name);
            input[i].id = id;
            input[i].value = "";
          }

          return field;
        }

        // Replace the trigger element to prevent it from submitting the form
        if (triggerSelector.is("input[type=submit]")) {
          var value = triggerSelector.val();
          var link = $("<a href='#' class='add-another-trigger govuk-link'></a>").text(value);
          triggerSelector.parent().empty().append(link);
          triggerSelector = container.find(".add-another-trigger");
        }

        triggerSelector.on("click", function (e) {
          e.preventDefault();

          var targetFields = container.children(".trading-name-field");
          if (!targetFields.length) {
            targetFields = container.find(options.targetSelector);
          }
          var lastField = targetFields.last().clone();
          var newField = updateValues(lastField);

          var errors = newField.find("p.govuk-error-message");
          var errorIds = errors
            .map(function () {
              return this.id || $(this).parent("div[id]").attr("id");
            })
            .get();
          errors
            .parent("div[id]")
            .not(newField)
            .filter(function () {
              return $(this).children().length === $(this).children("p.govuk-error-message").length;
            })
            .remove();
          errors.remove();
          newField.find("ul").remove();
          newField
            .find("*")
            .addBack()
            .removeClass(
              "validation-wrapper error__wrapper error__input input-error govuk-input--error govuk-form-group--error",
            )
            .removeAttr("aria-invalid aria-errormessage")
            .filter("[aria-describedby]")
            .each(function () {
              var element = $(this);
              var descriptions = (element.attr("aria-describedby").match(/\S+/g) || []).filter(function (id) {
                return errorIds.indexOf(id) === -1;
              });
              if (descriptions.length) {
                element.attr("aria-describedby", descriptions.join(" "));
              } else {
                element.removeAttr("aria-describedby");
              }
            });

          $(newField).insertBefore(container.find(".hint"));

          // Move focus to the new input so keyboard and screen reader users know it has appeared.
          // Without JS the trigger is a submit button and the server adds the input instead.
          $(newField).find("input").first().focus();
        });
      });
    });
  };
})(document, window.jQuery);
