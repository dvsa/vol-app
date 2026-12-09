// @ts-check
const { test, expect } = require("@playwright/test");
const path = require("node:path");
const sass = require("sass");

for (const app of ["internal", "selfserve"]) {
  for (const width of [320, 768]) {
    test(`${app} keeps table controls compact and usable at ${width}px`, async ({ page }) => {
      await page.setViewportSize({ width, height: 800 });
      const css = sass.compile(path.join(__dirname, `../assets/_styles/themes/${app}.scss`), {
        logger: sass.Logger.silent,
      }).css;
      const control = (type, id, small = true, label = "Select row") => {
        const component = type === "checkbox" ? "checkboxes" : "radios";
        return `<div class="govuk-${component}${small ? ` govuk-${component}--small` : ""}">
          <div class="govuk-${component}__item">
            <input class="govuk-${component}__input" type="${type}" id="${id}">
            <label class="govuk-label govuk-${component}__label" for="${id}">${label}</label>
          </div>
        </div>`;
      };
      await page.setContent(`
        <table class="govuk-table">
          <thead><tr class="govuk-table__row">
            <th class="govuk-table__header">${control("checkbox", "all", true, '<span class="govuk-visually-hidden">Select all</span>')}</th>
            <th class="govuk-table__header">Name</th>
          </tr></thead>
          <tbody>
            <tr id="plain" class="govuk-table__row"><td class="govuk-table__cell">Text</td><td class="govuk-table__cell">Name</td></tr>
            ${["checkbox", "radio"]
              .map(
                (type) => `
              <tr id="${type}-row" class="govuk-table__row">
                <td class="govuk-table__cell">${control(type, type, true, '<span class="govuk-visually-hidden">Select row</span>')}</td>
                <td class="govuk-table__cell">Name</td>
              </tr>
            `,
              )
              .join("")}
            <tr id="standard-row" class="govuk-table__row">
              <td class="govuk-table__cell">${control("checkbox", "standard", false, "A longer label that can wrap onto more than one line")}</td>
              <td class="govuk-table__cell">Name</td>
            </tr>
          </tbody>
        </table>
        <table class="govuk-table" style="table-layout: fixed; width: 100%">
          <colgroup><col style="width: 30px"><col></colgroup>
          <tbody>
            ${["checkbox", "radio"]
              .map(
                (type) => `
              <tr class="govuk-table__row">
                <td class="govuk-table__cell">${control(type, `narrow-${type}`, true, '<span class="govuk-visually-hidden">Select narrow row</span>')}</td>
                <td class="govuk-table__cell">Name</td>
              </tr>
            `,
              )
              .join("")}
          </tbody>
        </table>
        ${control("checkbox", "outside")}
      `);
      await page.addStyleTag({ content: css });

      const plain = await page.locator("#plain").boundingBox();
      expect(plain).not.toBeNull();
      for (const id of ["all", "checkbox", "radio", "standard"]) {
        const input = page.locator(`#${id}`);
        const cell = input.locator("xpath=ancestor::td|ancestor::th");
        await expect(cell).toHaveCSS("padding-top", "0px");
        await expect(cell).toHaveCSS("padding-bottom", "0px");
        await expect(cell).toHaveCSS("vertical-align", "middle");
        await expect(input).toHaveCSS("width", "44px");
        await expect(input).toHaveCSS("height", "44px");
        await input.check();
        await expect(input).toBeChecked();
        const label = page.locator(`label[for="${id}"]`);
        expect(await label.evaluate((element) => getComputedStyle(element, "::after").opacity)).toBe("1");
        await input.focus();
        await expect(input).toBeFocused();
      }
      for (const type of ["checkbox", "radio"]) {
        const row = await page.locator(`#${type}-row`).boundingBox();
        expect(row).not.toBeNull();
        expect(row.height).toBeLessThanOrEqual(plain.height + 8);

        const narrow = page.getByRole(type, { name: "Select narrow row" });
        const item = narrow.locator("..");
        const itemBox = await item.boundingBox();
        const inputBox = await narrow.boundingBox();
        expect(itemBox).not.toBeNull();
        expect(inputBox).not.toBeNull();
        expect(itemBox.height).toBe(44);
        expect(inputBox.width).toBe(44);
        await narrow.check();
        await expect(narrow).toBeChecked();
        const label = page.locator(`label[for="narrow-${type}"]`);
        await expect(label).toHaveCSS("position", "absolute");
        expect(await label.evaluate((element) => getComputedStyle(element, "::before").top)).toBe("10px");
        expect(await label.evaluate((element) => getComputedStyle(element, "::after").opacity)).toBe("1");
        await narrow.focus();
        await expect(narrow).toBeFocused();
      }
      const outside = page.locator("#outside");
      await expect(outside).toHaveCSS("height", "44px");
      const standardRow = await page.locator("#standard-row").boundingBox();
      const standardLabel = await page.locator('label[for="standard"]').boundingBox();
      expect(standardRow).not.toBeNull();
      expect(standardLabel).not.toBeNull();
      expect(standardLabel.y + standardLabel.height).toBeLessThanOrEqual(standardRow.y + standardRow.height);
      await expect(page.locator('label[for="standard"]')).toHaveCSS("position", "static");
      await expect(page.locator("#plain td").first()).not.toHaveCSS("padding-top", "0px");
    });
  }
}
