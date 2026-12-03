import { fileURLToPath } from "node:url";
import { buildNavigation } from "./navigation.mjs";

const docsDir = fileURLToPath(new URL("../docs/", import.meta.url));

// Footer build stamp, to show whether a deploy has landed. GITHUB_SHA is only set in Actions.
const builtAt = new Date().toLocaleString("en-GB", {
  dateStyle: "long",
  timeStyle: "short",
  timeZone: "Europe/London",
});
const commit = process.env.GITHUB_SHA;
const builtFrom = commit
  ? ` from <a href="https://github.com/dvsa/vol-app/commit/${commit}">${commit.slice(0, 7)}</a>`
  : "";

export default {
  title: "VOL Application",
  url: "https://dvsa.github.io/vol-app",
  base: "/vol-app/",
  src: "../docs",
  out: "build",

  // logo.svg's wordmark is currentColor, which is black in an <img>.
  logo: {
    light: "img/logo.svg",
    dark: "img/logo-dark.svg",
    alt: "Driver and Vehicle Standards Agency logo",
  },
  favicon: "img/favicon.svg",

  navigation: buildNavigation(docsDir),

  markdown: {
    // docmd's default turns every newline into a <br>, breaking hard-wrapped paragraphs.
    breaks: false,
    typographer: false,
    // So #anchors match GitHub's, which the docs are also read on.
    headingIds: "github",
  },

  theme: {
    appearance: "system",
    customCss: ["css/vol.css"],
  },

  layout: {
    // The "copy page" buttons are for pasting into AI chats; off, like the AI widget below.
    copyWidgets: { enabled: false },
    footer: {
      branding: false,
      copyright: "",
      content:
        "All content is available under the Open Government Licence v3.0, except where otherwise stated." +
        `<br>Built ${builtAt} (UK time)${builtFrom}.`,
    },
  },

  plugins: {
    // commitHistory would load committers' Gravatar images. "Last updated" needs the deploy's
    // full-history checkout (fetch-depth: 0), or every page gets the latest commit's date.
    git: {
      repo: "https://github.com/dvsa/vol-app",
      branch: "main",
      commitHistory: false,
    },
    "./plugins/docusaurus-callouts.mjs": {},
    // The AI chat widget calls api.docmd.io from readers' browsers, which DVSA RFC-005 leaves
    // open. llms.txt and the OKF bundle, static files, stay on as RFC-005 proposes.
    ai: false,
    analytics: false,
    openapi: false,
    playground: false,
    mdx: false,
  },
};
