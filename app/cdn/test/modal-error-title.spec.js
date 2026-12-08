// @ts-check
const { test, expect } = require("@playwright/test");
const path = require("node:path");

const form =
  '<form action="/qualification" method="post"><button type="submit" name="save" value="save">Save</button></form>';
const pageForm =
  '<form class="table__empty" action="/add" method="post"><button type="submit" name="add" value="add">Add</button></form>';

async function setup(page, prefix, title = "Competences - VOL") {
  await page.setContent(`
    <head><title>${title}</title></head>
    <body><main class="page-wrapper"><div class="js-body">
      ${pageForm}
    </div></main></body>
  `);
  await page.addScriptTag({ path: path.join(__dirname, "../node_modules/jquery/dist/jquery.js") });
  await page.evaluate((errorPrefix) => {
    function response(body) {
      return `<div class="js-response" data-error-title-prefix="${errorPrefix}: "><div class="js-title">Add qualification</div><div class="js-body">${body}</div></div>`;
    }
    window.OLCS = {
      logger: { debug() {}, verbose() {} },
      generateCSSSelector: () => ".table__empty button",
      nextFocusableElements: () => [],
      transform() {},
      url: { isCurrentPage: () => true, load() {} },
      ajax(options) {
        if (options.url === "/add") {
          options.success(response(window.modalFormHtml));
        } else if (options.url === "/qualification") {
          options.success(response(window.modalResponseHtml));
        } else {
          options.success(response(window.pageReloadHtml || "Updated"));
        }
        if (options.complete) options.complete();
      },
    };
  }, prefix);
  for (const component of [
    "eventEmitter",
    "formHelper",
    "normaliseResponse",
    "responseFilter",
    "modal",
    "formHandler",
    "modalForm",
    "submitForm",
    "crudTableHandler",
  ]) {
    await page.addScriptTag({ path: path.join(__dirname, `../assets/_js/components/${component}.js`) });
  }
  await page.evaluate((html) => {
    window.modalFormHtml = html;
    OLCS.crudTableHandler();
  }, form);
}

for (const prefix of ["Error", "Gwall"]) {
  test(`CRUD page errors update and clear the ${prefix} title`, async ({ page }) => {
    await setup(page, prefix);
    await page.evaluate((html) => {
      window.modalFormHtml = '<div class="govuk-error-summary">Invalid interim dates</div>' + html;
    }, pageForm);

    await page.getByRole("button", { name: "Add" }).click();
    await expect(page.getByText("Invalid interim dates")).toBeVisible();
    await expect(page.locator(".modal")).toHaveCount(0);
    await expect(page).toHaveTitle(`${prefix}: Competences - VOL`);

    await page.getByRole("button", { name: "Add" }).click();
    await expect(page).toHaveTitle(`${prefix}: Competences - VOL`);

    await page.evaluate((html) => {
      window.modalFormHtml = html;
    }, form);
    await page.getByRole("button", { name: "Add" }).click();
    await expect(page).toHaveTitle("Competences - VOL");

    await page.evaluate((html) => {
      window.modalResponseHtml = '<div class="validation-summary">Invalid</div>' + html;
    }, form);
    await page.getByRole("button", { name: "Save" }).click();
    await expect(page).toHaveTitle(`${prefix}: Competences - VOL`);
    await page.getByRole("link", { name: "Close" }).click();
    await expect(page).toHaveTitle("Competences - VOL");
  });

  test(`CRUD modal updates and restores the ${prefix} title`, async ({ page }) => {
    await setup(page, prefix);
    await page.getByRole("button", { name: "Add" }).click();
    await expect(page).toHaveTitle("Competences - VOL");

    for (const error of [
      '<div class="govuk-error-summary">Invalid qualification</div>',
      '<div class="validation-wrapper">Invalid qualification</div>',
      '<div class="notice--danger">Could not save</div>',
    ]) {
      await page.evaluate((html) => {
        window.modalResponseHtml = html;
      }, error + form);
      await page.getByRole("button", { name: "Save" }).click();
      await expect(page).toHaveTitle(`${prefix}: Competences - VOL`);
    }

    await page.evaluate((html) => {
      window.modalResponseHtml = html;
    }, form);
    await page.getByRole("button", { name: "Save" }).click();
    await expect(page).toHaveTitle("Competences - VOL");

    await page.evaluate((html) => {
      window.modalResponseHtml = html;
    }, '<div class="validation-summary">Invalid</div>' + form);
    await page.getByRole("button", { name: "Save" }).click();
    await page.getByRole("link", { name: "Close" }).click();
    await expect(page).toHaveTitle("Competences - VOL");
  });
}

test("page warnings and clean refreshes clear only AJAX-owned prefixes", async ({ page }) => {
  await setup(page, "Error");
  await page.evaluate((html) => {
    window.modalFormHtml = '<div class="validation-wrapper">Invalid</div>' + html;
  }, pageForm);
  await page.getByRole("button", { name: "Add" }).click();
  await expect(page).toHaveTitle("Error: Competences - VOL");

  await page.evaluate((html) => {
    window.modalFormHtml = '<div class="notice--warning">Warning</div>' + html;
  }, pageForm);
  await page.getByRole("button", { name: "Add" }).click();
  await expect(page).toHaveTitle("Competences - VOL");

  await page.evaluate((html) => {
    OLCS.formHelper.renderPage(".js-body", {
      body: '<div class="validation-summary">Invalid</div>' + html,
      errorTitlePrefix: "Error: ",
    });
  }, pageForm);
  await expect(page).toHaveTitle("Error: Competences - VOL");
  await page.evaluate((html) => {
    OLCS.formHelper.renderPage(".js-body", { body: html, errorTitlePrefix: "Error: " });
  }, pageForm);
  await expect(page).toHaveTitle("Competences - VOL");
});

test("clearing AJAX page errors preserves a pre-existing title prefix", async ({ page }) => {
  await setup(page, "Error", "Error: Competences - VOL");
  await page.evaluate((html) => {
    window.modalFormHtml = '<div class="validation-summary">Invalid</div>' + html;
  }, pageForm);
  await page.getByRole("button", { name: "Add" }).click();
  await expect(page).toHaveTitle("Error: Competences - VOL");

  await page.evaluate((html) => {
    window.modalFormHtml = html;
  }, form);
  await page.getByRole("button", { name: "Add" }).click();
  await expect(page).toHaveTitle("Error: Competences - VOL");
  await page.getByRole("link", { name: "Close" }).click();
  await expect(page).toHaveTitle("Error: Competences - VOL");
});

test("clearing server-rendered page errors removes their title prefix", async ({ page }) => {
  await setup(page, "Error", "Error: Competences - VOL");
  await page.evaluate(() => {
    $(".js-body").prepend('<div class="validation-summary">Invalid</div>');
  });
  await page.getByRole("button", { name: "Add" }).click();
  await expect(page.locator(".validation-summary")).toHaveCount(0);
  await expect(page).toHaveTitle("Competences - VOL");
});

test("replacing server-rendered page errors removes their title prefix", async ({ page }) => {
  await setup(page, "Error", "Error: Competences - VOL");
  await page.evaluate((html) => {
    $(".js-body").prepend('<div class="validation-summary">Invalid</div>');
    OLCS.formHelper.renderPage(".js-body", { body: html, errorTitlePrefix: "Error: " });
  }, pageForm);
  await expect(page).toHaveTitle("Competences - VOL");
});

test("the interim Grant handler updates the title without opening a modal", async ({ page }) => {
  await setup(page, "Error");
  await page.evaluate(() => {
    const interimForm = '<form action="/add" method="post"><button id="grant" type="submit">Grant</button></form>';
    $(".js-body").html(interimForm);
    window.modalFormHtml = '<div class="validation-summary">Enter interim dates</div>' + interimForm;
    OLCS.crudTableHandler({ selector: "#grant,#refuse" });
  });
  await page.getByRole("button", { name: "Grant" }).click();
  await expect(page.getByText("Enter interim dates")).toBeVisible();
  await expect(page.locator(".modal")).toHaveCount(0);
  await expect(page).toHaveTitle("Error: Competences - VOL");
});

test("a parent page reload after closing a modal updates the page error title", async ({ page }) => {
  await setup(page, "Error");
  await page.getByRole("button", { name: "Add" }).click();
  await page.evaluate((html) => {
    window.pageReloadHtml = '<div class="validation-summary">Invalid page</div>' + html;
  }, pageForm);
  await page.getByRole("link", { name: "Close" }).click();
  await expect(page.getByText("Invalid page")).toBeVisible();
  await expect(page).toHaveTitle("Error: Competences - VOL");

  await page.getByRole("button", { name: "Add" }).click();
  await expect(page).toHaveTitle("Competences - VOL");
});

test("preserves an existing page error prefix when the modal is cleared or closed", async ({ page }) => {
  await setup(page, "Error", "Error: Competences - VOL");
  await page.getByRole("button", { name: "Add" }).click();
  await page.evaluate((html) => {
    window.modalResponseHtml = '<div class="validation-summary">Invalid</div>' + html;
  }, form);
  await page.getByRole("button", { name: "Save" }).click();
  await expect(page).toHaveTitle("Error: Competences - VOL");
  await page.evaluate((html) => {
    window.modalResponseHtml = html;
  }, form);
  await page.getByRole("button", { name: "Save" }).click();
  await expect(page).toHaveTitle("Error: Competences - VOL");
  await page.getByRole("link", { name: "Close" }).click();
  await expect(page).toHaveTitle("Error: Competences - VOL");
});

test("updates the title when a modal initially opens with errors", async ({ page }) => {
  await setup(page, "Error");
  await page.evaluate((html) => {
    const response = `<div class="js-response" data-error-title-prefix="Error: "><div class="js-title">Add qualification</div><div class="js-body"><div class="govuk-error-summary">Invalid</div>${html}</div></div>`;
    OLCS.normaliseResponse(OLCS.modalForm)(response);
  }, form);
  await expect(page).toHaveTitle("Error: Competences - VOL");
  await page.evaluate((html) => {
    window.modalResponseHtml = html;
  }, form);
  await page.getByRole("button", { name: "Save" }).click();
  await expect(page).toHaveTitle("Competences - VOL");
  await page.getByRole("link", { name: "Close" }).click();
  await expect(page).toHaveTitle("Competences - VOL");
});

test("decodes the response prefix without adding it to the response body", async ({ page }) => {
  await setup(page, "Error");
  const parsed = await page.evaluate(() => {
    let result;
    OLCS.normaliseResponse((response) => {
      result = response;
    })(
      '<div class="js-response" data-error-title-prefix="Gwall&#x20;&amp;&#x20;error&#x3A;&#x20;"><div class="js-body">Form</div></div>',
    );
    return result;
  });
  expect(parsed.errorTitlePrefix).toBe("Gwall & error: ");
  expect(parsed.body).toBe("Form");
  await expect(page).toHaveTitle("Competences - VOL");
});

test("replaces a modal error prefix when a different modal is shown", async ({ page }) => {
  await setup(page, "Error");
  await page.evaluate(() => {
    OLCS.modal.show('<div class="validation-summary">Invalid</div>', "First", "Error: ");
  });
  await expect(page).toHaveTitle("Error: Competences - VOL");
  await page.evaluate(() => {
    OLCS.modal.show('<div class="validation-summary">Invalid</div>', "Second", "Gwall: ");
  });
  await expect(page).toHaveTitle("Gwall: Competences - VOL");
  await page.getByRole("link", { name: "Close" }).click();
  await expect(page).toHaveTitle("Competences - VOL");
});
