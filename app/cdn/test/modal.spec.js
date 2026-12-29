// @ts-check
const { test, expect } = require("@playwright/test");
const path = require("node:path");
const url = require("node:url");

const FIXTURE = url.pathToFileURL(path.join(__dirname, "fixtures", "letter-create-harness.html")).href;

test.beforeEach(async ({ page }) => {
  await page.goto(FIXTURE);
  await expect(page.locator(".modal")).toBeVisible();
  await page.evaluate(() => {
    document
      .querySelector(".modal__content")
      .insertAdjacentHTML(
        "beforeend",
        '<div class="editorjs-container"><div id="in-editor" contenteditable="true">Wording</div></div>' +
          '<input id="outside-editor" type="text" />',
      );
  });
});

test("Escape inside an editor leaves the modal open", async ({ page }) => {
  await page.locator("#in-editor").click();
  await page.keyboard.press("Escape");

  await expect(page.locator(".modal")).toBeVisible();
});

test("Escape elsewhere in the modal still closes it", async ({ page }) => {
  await page.locator("#outside-editor").click();
  await page.keyboard.press("Escape");

  await expect(page.locator(".modal")).toBeHidden();
});
