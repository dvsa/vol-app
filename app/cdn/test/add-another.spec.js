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
