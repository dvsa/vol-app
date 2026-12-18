// @ts-check
const { test, expect } = require("@playwright/test");
const path = require("node:path");
const sass = require("sass");

const assets = path.join(__dirname, "../assets");

for (const app of ["internal", "selfserve"]) {
  test(`${app} places trading-name labels above inputs with a gap between fields`, async ({ page }) => {
    const css = sass.compile(path.join(assets, `_styles/themes/${app}.scss`), {
      logger: sass.Logger.silent,
    }).css;
    await page.setContent(`
      <div class="trading-name-field">
        <label><span>Trading name</span><input type="text"></label>
      </div>
      <div class="trading-name-field">
        <label><span>Trading name</span><input type="text"></label>
      </div>
    `);
    await page.addStyleTag({ content: css });

    await expect(page.locator(".trading-name-field input").first()).toHaveCSS("display", "block");
    await expect(page.locator(".trading-name-field + .trading-name-field")).toHaveCSS("margin-top", "10px");
    const labelText = await page.locator(".trading-name-field span").first().boundingBox();
    const input = await page.locator(".trading-name-field input").first().boundingBox();
    expect(labelText).not.toBeNull();
    expect(input).not.toBeNull();
    expect(input.y).toBeGreaterThanOrEqual(labelText.y + labelText.height);
  });
}

test("add another clones labeled trading-name divs without fieldsets", async ({ page }) => {
  await page.setContent(`
    <div class="add-another">
      <h2>Trading names (optional)</h2>
      <div class="trading-name-field" data-group="tradingNames[0]">
        <label>Trading name
          <input type="text" name="data[tradingNames][0][name]" id="data[tradingNames][0][name]">
        </label>
      </div>
      <span data-template="tradingNames" hidden>
        <div class="trading-name-field" data-group="tradingNames[__index__]">
          <label>Trading name
            <input type="text" name="data[tradingNames][__index__][name]" id="data[tradingNames][__index__][name]">
          </label>
        </div>
      </span>
      <p class="hint">
        <input type="submit" value="Add another trading name">
      </p>
    </div>
  `);
  await page.addScriptTag({ path: path.join(__dirname, "../node_modules/jquery/dist/jquery.js") });
  await page.addScriptTag({ path: path.join(assets, "_js/components/eventEmitter.js") });
  await page.addScriptTag({ path: path.join(assets, "_js/components/addAnother.js") });
  await page.evaluate(() => {
    window.OLCS.logger = { debug() {}, verbose() {} };
    window.OLCS.addAnother();
    window.OLCS.eventEmitter.emit("render");
  });

  await page.getByRole("link", { name: "Add another trading name" }).click();

  await expect(page.locator(".add-another > .trading-name-field")).toHaveCount(2);
  await expect(page.locator(".add-another > .trading-name-field input")).toHaveCount(2);
  await expect(page.locator(".add-another > .trading-name-field").nth(1).locator("input")).toHaveAttribute(
    "name",
    "data[tradingNames][1][name]",
  );
  await expect(page.locator(".add-another > .trading-name-field").nth(1).locator("input")).toHaveAttribute(
    "id",
    "data[tradingNames][1][name]",
  );
  await expect(page.locator(".add-another > .trading-name-field").nth(1).locator("input")).toBeFocused();
  await expect(page.locator("fieldset, legend")).toHaveCount(0);
});

for (const multipleErrors of [false, true]) {
  test(`add another clears ${multipleErrors ? "multiple" : "single"} validation errors on the clone`, async ({
    page,
  }) => {
    const errorId = "data[tradingNames][0][name]-error";
    const errorMessage =
      '<p class="govuk-error-message"><span class="govuk-visually-hidden">Error:</span>Invalid name</p>';
    const errors = multipleErrors
      ? `<div id="${errorId}">${errorMessage}${errorMessage}</div>`
      : errorMessage.replace('<p class="govuk-error-message"', `<p class="govuk-error-message" id="${errorId}"`);

    await page.setContent(`
      <div id="shared-hint">Enter a trading name</div>
      <div class="add-another">
        <div class="trading-name-field govuk-form-group govuk-form-group--error" data-group="tradingNames[0]"
             aria-describedby="${errorId}" aria-invalid="true">
          <div class="validation-wrapper">
            <div class="field">
              <label>Trading name
                ${errors}
                <input type="text" name="data[tradingNames][0][name]" id="data[tradingNames][0][name]"
                       class="long input-error error__input" value="Invalid"
                       aria-describedby="shared-hint ${errorId}" aria-invalid="true" aria-errormessage="${errorId}">
              </label>
            </div>
          </div>
        </div>
        <p class="hint"><input type="submit" value="Add another trading name"></p>
      </div>
    `);
    await page.addStyleTag({
      content: sass.compile(path.join(assets, "_styles/themes/selfserve.scss"), { logger: sass.Logger.silent }).css,
    });
    await page.addScriptTag({ path: path.join(__dirname, "../node_modules/jquery/dist/jquery.js") });
    await page.addScriptTag({ path: path.join(assets, "_js/components/eventEmitter.js") });
    await page.addScriptTag({ path: path.join(assets, "_js/components/addAnother.js") });
    await page.evaluate(() => {
      window.OLCS.logger = { debug() {}, verbose() {} };
      window.OLCS.addAnother();
      window.OLCS.eventEmitter.emit("render");
    });

    await page.getByRole("link", { name: "Add another trading name" }).click();

    const fields = page.locator(".add-another > .trading-name-field");
    const original = fields.nth(0);
    const clone = fields.nth(1);
    const input = clone.locator("input");
    await expect(fields).toHaveCount(2);
    await expect(original.locator(".govuk-error-message")).toHaveCount(multipleErrors ? 2 : 1);
    await expect(original.locator(".validation-wrapper")).toHaveCount(1);
    await expect(original).toHaveClass(/govuk-form-group--error/);
    await expect(original.locator("input")).toHaveCSS("border-top-width", "4px");
    await expect(original.locator(".validation-wrapper")).toHaveCSS("border-left-width", "5px");
    await expect(original.locator("input")).toHaveAttribute("aria-describedby", `shared-hint ${errorId}`);
    expect(
      await page
        .locator("[id]")
        .evaluateAll((elements, id) => elements.filter((element) => element.id === id).length, errorId),
    ).toBe(1);
    await expect(clone.locator(".govuk-error-message, div[id], .validation-wrapper")).toHaveCount(0);
    await expect(clone).not.toHaveClass(/govuk-form-group--error/);
    await expect(clone).not.toHaveAttribute("aria-describedby");
    await expect(clone).not.toHaveAttribute("aria-invalid");
    await expect(input).toHaveClass("long");
    await expect(input).toHaveValue("");
    await expect(input).toHaveAttribute("aria-describedby", "shared-hint");
    await expect(input).not.toHaveAttribute("aria-invalid");
    await expect(input).not.toHaveAttribute("aria-errormessage");
    await expect(input).toBeFocused();
    await expect(input).not.toHaveCSS("border-top-width", "4px");

    await page.getByRole("link", { name: "Add another trading name" }).click();
    await expect(fields).toHaveCount(3);
    await expect(fields.nth(2).locator("input")).toHaveAttribute("name", "data[tradingNames][2][name]");
    await expect(fields.nth(2).locator(".govuk-error-message")).toHaveCount(0);
  });
}
