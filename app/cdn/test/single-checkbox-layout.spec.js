// @ts-check
const { test, expect } = require("@playwright/test");
const path = require("node:path");
const sass = require("sass");

for (const app of ["internal", "selfserve"]) {
  for (const width of [320, 768]) {
    test(`${app} keeps a long single-checkbox label beside its checkbox at ${width}px`, async ({ page }) => {
      await page.setViewportSize({ width, height: 800 });
      const css = sass.compile(path.join(__dirname, `../assets/_styles/themes/${app}.scss`), {
        logger: sass.Logger.silent,
      }).css;
      await page.setContent(`
        <div class="govuk-form-group">
          <div class="govuk-checkboxes app-checkboxes--single govuk-checkboxes--small" data-module="govuk-checkboxes">
            <div class="govuk-checkboxes__item">
              <input type="hidden" name="permission" value="N">
              <input class="govuk-checkboxes__input" type="checkbox" id="permission" name="permission" value="Y">
              <label class="govuk-label govuk-checkboxes__label" for="permission">I confirm that I have permission and acknowledge the conditions that apply to this application.</label>
            </div>
            <div class="govuk-checkboxes__conditional" id="permission-hidden">Further details</div>
          </div>
        </div>
        <div class="govuk-checkboxes">
          <div class="govuk-checkboxes__item">
            <input class="govuk-checkboxes__input" type="checkbox" id="other">
            <label class="govuk-label govuk-checkboxes__label" for="other">Other option</label>
          </div>
        </div>
        <div class="govuk-checkboxes app-checkboxes--single govuk-checkboxes--small">
          <div class="govuk-checkboxes__item">
            <input class="govuk-checkboxes__input" type="checkbox" id="short">
            <label class="govuk-label govuk-checkboxes__label" for="short">Yes</label>
          </div>
        </div>
      `);
      await page.addStyleTag({ content: css });

      const checkbox = page.locator("#permission");
      const label = page.locator('label[for="permission"]');
      await expect(label).toHaveCSS("box-sizing", "border-box");
      await expect(label).toHaveCSS("margin-top", "0px");
      await expect(label).toHaveCSS("margin-left", "0px");
      await expect(label).toHaveCSS("padding-top", "0px");
      await expect(label).toHaveCSS("padding-left", "0px");
      expect(await label.evaluate((element) => getComputedStyle(element, "::before").width)).toBe("24px");
      await expect(page.locator('label[for="other"]')).toHaveCSS("box-sizing", "content-box");
      const inputBox = await checkbox.boundingBox();
      const labelBox = await label.boundingBox();
      expect(inputBox).not.toBeNull();
      expect(labelBox).not.toBeNull();
      expect(labelBox.x).toBeGreaterThanOrEqual(inputBox.x + inputBox.width);
      expect(labelBox.y).toBeLessThan(inputBox.y + inputBox.height);
      expect(labelBox.x + labelBox.width).toBeLessThanOrEqual(width);
      const shortLabelBox = await page.locator('label[for="short"]').boundingBox();
      expect(shortLabelBox).not.toBeNull();
      expect(shortLabelBox.width).toBeLessThan(100);
      await label.click();
      await expect(checkbox).toBeChecked();
      await checkbox.focus();
      await expect(checkbox).toBeFocused();
    });
  }
}
