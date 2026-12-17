// @ts-check
const { test, expect } = require("@playwright/test");
const path = require("node:path");
const url = require("node:url");

const FIXTURE = url.pathToFileURL(path.join(__dirname, "fixtures", "translation-key-modal-harness.html")).href;

const open = async (page, scenario) => {
  await page.goto(FIXTURE + "?scenario=" + scenario);
  await expect(page.locator("#mainForm")).toBeVisible();
};

const save = async (page) => {
  await page.locator("#save").click();
  return page.evaluate(() => window.posted);
};

const editorReady = (page, language) =>
  expect(page.locator("#editor-" + language + " [contenteditable=true]").first()).toBeVisible();

test("a Long Text key opens in the editor and saves the wording with its HTML", async ({ page }) => {
  await open(page, "rich");
  await editorReady(page, "en_GB");

  await expect(page.locator("#convertTranslation")).toBeHidden();
  await expect(page.locator("#description")).toHaveValue("Application declaration");
  await page.locator("#editor-en_GB .govuk-body").click();
  await page.keyboard.press("End");
  await page.keyboard.type(" Always.");

  const posted = await save(page);
  const english = JSON.parse(posted["fields[translationsArray][en_GB]"]);

  expect(posted["fields[format]"]).toBe("editorjs");
  expect(english.blocks[0].data.text).toBe("I declare that the statements are true. Always.");
  expect(english.renderedHtml).toBe('<p class="govuk-body">I declare that the statements are true. Always.</p>');
  expect(english.pluginVersion).toBe(await page.evaluate(() => window.EditorJsGovukFrontend.PLUGIN_VERSION));
});

test("a Long Text language stored without its editor source is rebuilt from its HTML", async ({ page }) => {
  await open(page, "rich");
  await page.locator(".transKeyTab[data-lang=cy_GB]").click();
  await editorReady(page, "cy_GB");

  await expect(page.locator("#editor-cy_GB .govuk-body")).toHaveText("Rwy'n datgan bod y datganiadau yn wir.");
  await expect(page.locator("#language-en_GB")).toBeHidden();

  const posted = await save(page);

  expect(JSON.parse(posted["fields[translationsArray][cy_GB]"]).renderedHtml).toBe(
    '<p class="govuk-body">Rwy\'n datgan bod y datganiadau yn wir.</p>',
  );
});

test("existing HTML is converted in the editor and nothing changes until it is saved", async ({ page }) => {
  await open(page, "convert");

  await expect(page.locator("#input-en_GB")).toHaveValue(/<h2>Your data<\/h2>/);
  await page.locator("#convertTranslation").click();
  await editorReady(page, "en_GB");

  await expect(page.locator("#convertTranslation")).toBeHidden();
  await expect(page.locator("#editor-en_GB h2.govuk-heading-l")).toHaveText("Your data");
  await expect(page.locator("#editor-en_GB ul.govuk-list--bullet > li")).toHaveCount(2);
  await expect(page.locator("#translationNotes li").first()).toHaveText(
    "Check the converted wording before you save it.",
  );
  await expect(page.locator("#translationNotes")).toContainText("en_GB: ");
  expect(await page.evaluate(() => window.posted)).toBeNull();

  const posted = await save(page);
  const english = JSON.parse(posted["fields[translationsArray][en_GB]"]);

  expect(posted["fields[format]"]).toBe("editorjs");
  expect(english.blocks.map((block) => block.type)).toEqual(["heading", "paragraph", "list"]);
  expect(english.renderedHtml).toContain('<h2 class="govuk-heading-l">Your data</h2>');
  expect(english.renderedHtml).toContain('<ul class="govuk-list govuk-list--bullet">');
});

test("converting uses what is in the boxes, not what was last saved", async ({ page }) => {
  await open(page, "convert");

  await page.locator("#input-en_GB").fill("<p>Edited before converting</p>");
  await page.locator(".transKeyTab[data-lang=cy_GB] a").click();
  await page.locator("#input-cy_GB").fill("<p>Welsh typed before converting</p>");
  await page.locator("#convertTranslation").click();
  await editorReady(page, "cy_GB");

  const posted = await save(page);

  expect(JSON.parse(posted["fields[translationsArray][en_GB]"]).renderedHtml).toBe(
    '<p class="govuk-body">Edited before converting</p>',
  );
  expect(JSON.parse(posted["fields[translationsArray][cy_GB]"]).renderedHtml).toBe(
    '<p class="govuk-body">Welsh typed before converting</p>',
  );
});

test("a rejected save keeps what was typed", async ({ page }) => {
  await open(page, "rich");
  await editorReady(page, "en_GB");

  await page.locator("#description").fill("A new description");
  await page.locator("#editor-en_GB .govuk-body").click();
  await page.keyboard.press("End");
  await page.keyboard.type(" Always.");
  await save(page);

  await page.evaluate(() => window.redraw());
  await editorReady(page, "en_GB");

  await expect(page.locator("#description")).toHaveValue("A new description");
  await expect(page.locator("#editor-en_GB .govuk-body")).toHaveText("I declare that the statements are true. Always.");
  expect(await page.evaluate(() => window.requests.filter((request) => /gettext/.test(request.url)).length)).toBe(1);

  const posted = await save(page);

  expect(JSON.parse(posted["fields[translationsArray][en_GB]"]).renderedHtml).toBe(
    '<p class="govuk-body">I declare that the statements are true. Always.</p>',
  );
  expect(JSON.parse(posted["fields[translationsArray][cy_GB]"]).renderedHtml).toContain("Rwy'n datgan");
});

test("a rejected conversion comes back converted", async ({ page }) => {
  await open(page, "convert");
  await page.locator("#convertTranslation").click();
  await editorReady(page, "en_GB");
  await save(page);

  await page.evaluate(() => window.redraw());
  await editorReady(page, "en_GB");

  await expect(page.locator("#convertTranslation")).toBeHidden();
  await expect(page.locator("#editor-en_GB h2.govuk-heading-l")).toHaveText("Your data");
  expect((await save(page))["fields[format]"]).toBe("editorjs");
});

test("what was typed is forgotten once the modal closes", async ({ page }) => {
  await open(page, "rich");
  await editorReady(page, "en_GB");

  await page.locator("#editor-en_GB .govuk-body").click();
  await page.keyboard.press("End");
  await page.keyboard.type(" Always.");
  await save(page);

  await page.evaluate(() => {
    window.OLCS.eventEmitter.emit("hide:modal");
    return window.redraw();
  });
  await editorReady(page, "en_GB");

  await expect(page.locator("#editor-en_GB .govuk-body")).toHaveText("I declare that the statements are true.");
});

test("a new Long Text key starts in the editor and can find an existing markup key instead", async ({ page }) => {
  await open(page, "add");
  await editorReady(page, "en_GB");

  await expect(page.locator("#translationKey")).toBeVisible();
  await page.locator("#existingMarkupSearch").fill("privacy");
  await expect(page.locator("#existingMarkupResults a")).toHaveText("markup-privacy-notice: Privacy notice");
  await expect(page.locator("#existingMarkupResults a")).toHaveAttribute("href", "/admin/long-text/details/40");
  expect(await page.evaluate(() => window.requests.at(-1))).toEqual({
    url: "/admin/long-text/xhrsearch",
    data: { translationSearch: "privacy", includeText: 1 },
  });

  await page.locator("#editor-en_GB [contenteditable=true]").first().click();
  await page.keyboard.type("New wording");
  const posted = await save(page);

  expect(posted["fields[format]"]).toBe("editorjs");
  expect(JSON.parse(posted["fields[translationsArray][en_GB]"]).renderedHtml).toBe(
    '<p class="govuk-body">New wording</p>',
  );
  expect(JSON.parse(posted["fields[translationsArray][cy_GB]"]).renderedHtml).toBe("");
});

test("an Editable Translations key keeps its plain text box", async ({ page }) => {
  await open(page, "plain");

  await expect(page.locator("textarea#input-en_GB")).toHaveValue("Save and continue");
  await expect(page.locator("#convertTranslation")).toBeHidden();
  await expect(page.locator("#existingMarkupPicker")).toBeHidden();
  await expect(page.locator(".editorjs-container")).toHaveCount(0);

  await page.locator("textarea#input-en_GB").fill("Save");
  const posted = await save(page);

  expect(posted["fields[format]"]).toBe("text");
  expect(posted["fields[translationsArray][en_GB]"]).toBe("Save");
});
