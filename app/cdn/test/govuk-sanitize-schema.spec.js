// @ts-check
const { test, expect } = require("@playwright/test");
const fs = require("node:fs");
const path = require("node:path");

/**
 * The API purifies Long Text HTML against the list of tags, attributes and classes the GOV.UK
 * editor library publishes, and tests itself against the library's sample of everything it
 * renders. Both are copied into the API. A library upgrade here that changes either must
 * refresh the copies, or the API would strip markup the new version emits.
 */

const LIBRARY = path.join(__dirname, "..", "node_modules", "@vitriltd", "editor-js-govuk-frontend", "dist");
const API = path.join(__dirname, "..", "..", "api");

const read = (...parts) => fs.readFileSync(path.join(...parts), "utf8");

test("the API's copy of the sanitise schema matches the installed library", () => {
  expect(JSON.parse(read(API, "module", "Api", "config", "editorjs", "govuk-sanitize-schema.json"))).toEqual(
    JSON.parse(read(LIBRARY, "sanitize-schema.json")),
  );
});

test("the API's copy of the rendered sample matches the installed library", () => {
  expect(
    read(API, "test", "module", "Api", "src", "Service", "EditorJs", "fixtures", "govuk-sanitize-fixture.html"),
  ).toBe(read(LIBRARY, "sanitize-fixture.html"));
});
