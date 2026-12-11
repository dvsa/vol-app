// @ts-check
const { test, expect } = require("@playwright/test");
const path = require("node:path");
const sass = require("sass");

for (const app of ["internal", "selfserve"]) {
  for (const width of [320, 768]) {
    test(`${app} uses small checkboxes only in filters at ${width}px`, async ({ page }) => {
      await page.setViewportSize({ width, height: 800 });
      const css = sass.compile(path.join(__dirname, `../assets/_styles/themes/${app}.scss`), {
        logger: sass.Logger.silent,
      }).css;
      await page.setContent(`
        ${["filters", "form__filter", "search-filter", "ordinary-form"]
          .map(
            (context) => `
          <div class="${context}">
            <div class="govuk-checkboxes">
              <div class="govuk-checkboxes__item">
                <input class="govuk-checkboxes__input" type="checkbox" id="${context}">
                <label class="govuk-label govuk-checkboxes__label" for="${context}">A long filter label that should remain alongside its checkbox even when it wraps onto another line.</label>
              </div>
              <div class="govuk-checkboxes__item">
                <input class="govuk-checkboxes__input" type="checkbox" id="${context}-second">
                <label class="govuk-label govuk-checkboxes__label" for="${context}-second">Another option</label>
              </div>
            </div>
          </div>
        `,
          )
          .join("")}
      `);
      await page.addStyleTag({ content: css });

      for (const context of ["filters", "form__filter", "search-filter", "ordinary-form"]) {
        const checkbox = page.locator(`input#${context}`);
        const label = page.locator(`label[for="${context}"]`);
        const small = context !== "ordinary-form";
        expect(await label.evaluate((element) => getComputedStyle(element, "::before").width)).toBe(
          small ? "24px" : "40px",
        );
        expect(
          await page
            .locator(`label[for="${context}-second"]`)
            .evaluate((element) => getComputedStyle(element, "::before").width),
        ).toBe(small ? "24px" : "40px");
        await expect(checkbox).toHaveCSS("width", "44px");
        await expect(checkbox).toHaveCSS("height", "44px");
        if (small) {
          const inputBox = await checkbox.boundingBox();
          const labelBox = await label.boundingBox();
          expect(inputBox).not.toBeNull();
          expect(labelBox).not.toBeNull();
          expect(labelBox.y).toBeLessThan(inputBox.y + inputBox.height);
          expect(labelBox.x + labelBox.width).toBeLessThanOrEqual(width);
          await label.click();
          await expect(checkbox).toBeChecked();
          expect(await label.evaluate((element) => getComputedStyle(element, "::after").opacity)).toBe("1");
          await checkbox.focus();
          await expect(checkbox).toBeFocused();
        }
      }
    });
  }

  test(`${app} keeps adjacent single checkbox filters together`, async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 800 });
    const css = sass.compile(path.join(__dirname, `../assets/_styles/themes/${app}.scss`), {
      logger: sass.Logger.silent,
    }).css;
    await page.setContent(`
      ${["filters form__filter", "form__filter", "search-filter", "ordinary-form"]
        .map(
          (context, index) => `
        <form class="${context}" id="form-${index}">
          <div class="field"><label for="select-${index}">Status</label><select id="select-${index}"><option>All</option></select></div>
          ${["messages", "urgent"]
            .map(
              (name) => `
            <div class="field">
              <div class="govuk-form-group">
                <div class="govuk-checkboxes app-checkboxes--single">
                  <div class="govuk-checkboxes__item">
                    <input class="govuk-checkboxes__input" type="checkbox" id="${name}-${index}">
                    <label class="govuk-label govuk-checkboxes__label" for="${name}-${index}">${name}</label>
                  </div>
                </div>
              </div>
            </div>
          `,
            )
            .join("")}
          <div class="field"><button type="submit">Filter</button></div>
        </form>
      `,
        )
        .join("")}
    `);
    await page.addStyleTag({ content: css });

    for (const index of [0, 1, 2, 3]) {
      const form = page.locator(`#form-${index}`);
      const firstField = form.locator(".field").nth(1);
      const secondField = form.locator(".field").nth(2);
      const firstGroup = firstField.locator(".govuk-form-group");
      const firstBox = await firstField.boundingBox();
      const secondBox = await secondField.boundingBox();
      expect(firstBox).not.toBeNull();
      expect(secondBox).not.toBeNull();
      if (index !== 3) {
        await expect(firstGroup).toHaveCSS("margin-bottom", "0px");
        await expect(firstField).toHaveCSS("margin-bottom", "0px");
        expect(secondBox.y).toBe(firstBox.y + firstBox.height);
        expect(
          parseFloat(await secondField.evaluate((element) => getComputedStyle(element).marginBottom)),
        ).toBeGreaterThan(0);
        expect(
          parseFloat(
            await form
              .locator(".field")
              .first()
              .evaluate((element) => getComputedStyle(element).marginBottom),
          ),
        ).toBeGreaterThan(0);
      } else {
        expect(
          parseFloat(await firstGroup.evaluate((element) => getComputedStyle(element).marginBottom)),
        ).toBeGreaterThan(0);
      }
    }
  });
}
