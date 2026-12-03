// Builds docmd's sidebar with the Docusaurus conventions described in README.md. docmd's own
// sidebar only sorts alphabetically.

import fs from "node:fs";
import path from "node:path";
import { codeLines, lines } from "./markdown-code.mjs";

const INDEX_FILES = ["index.md", "readme.md"];

// Only flat `key: value` front matter, which is all the docs use.
function readFrontMatter(source) {
  const block = source.match(/^---\r?\n([\s\S]*?)\r?\n---/);
  const data = {};
  for (const line of block ? block[1].split(/\r?\n/) : []) {
    const pair = line.match(/^([A-Za-z_][\w-]*):\s*(.*?)\s*$/);
    if (pair) {
      data[pair[1]] = pair[2].replace(/^(["'])(.*)\1$/, "$2");
    }
  }
  return data;
}

// Drops images, link targets and code ticks from a heading, as Docusaurus did. Emphasis stays, as
// underscores appear in names.
function plainText(markdown) {
  return markdown
    .replace(/!\[[^\]]*\]\([^)]*\)/g, "")
    .replace(/\[([^\]]*)\]\([^)]*\)/g, "$1")
    .replace(/`+([^`]+?)`+/g, "$1")
    .trim();
}

function firstHeading(source) {
  const body = source.replace(/^---\r?\n[\s\S]*?\r?\n---/, "");
  const code = codeLines(body);
  for (const [number, line] of lines(body).entries()) {
    const heading = !code.has(number) && line.match(/^#\s+(.+?)(?:\s+#+)?\s*$/);
    if (heading) {
      return plainText(heading[1]);
    }
  }
  return null;
}

function readPage(file, url) {
  const source = fs.readFileSync(file, "utf8");
  const frontMatter = readFrontMatter(source);
  const position = Number.parseFloat(frontMatter.sidebar_position);
  return {
    title: frontMatter.sidebar_label || frontMatter.title || firstHeading(source) || path.basename(file, ".md"),
    position: Number.isNaN(position) ? undefined : position,
    path: url,
  };
}

function readCategory(dir) {
  const file = path.join(dir, "_category_.json");
  return fs.existsSync(file) ? JSON.parse(fs.readFileSync(file, "utf8")) : {};
}

function byPosition(a, b) {
  return (a.position ?? Infinity) - (b.position ?? Infinity);
}

function readFolder(dir, url) {
  const entries = fs
    .readdirSync(dir, { withFileTypes: true })
    .filter((entry) => !entry.name.startsWith("_") && !entry.name.startsWith("."))
    .sort((a, b) => (a.name < b.name ? -1 : a.name > b.name ? 1 : 0));

  let indexPage = null;
  const items = [];

  for (const entry of entries) {
    const full = path.join(dir, entry.name);

    if (entry.isFile() && entry.name.endsWith(".md")) {
      if (INDEX_FILES.includes(entry.name.toLowerCase())) {
        // index.md wins, as it does in docmd's routing.
        if (indexPage === null || entry.name.toLowerCase() === "index.md") {
          indexPage = readPage(full, url);
        }
        continue;
      }
      items.push(readPage(full, `${url}${entry.name.slice(0, -3)}/`));
      continue;
    }

    if (entry.isDirectory()) {
      const folder = readFolder(full, `${url}${entry.name}/`);
      if (folder.indexPage === null && folder.items.length === 0) {
        continue;
      }
      const category = readCategory(full);
      const group = {
        title: category.label ?? folder.indexPage?.title ?? entry.name,
        position: category.position ?? folder.indexPage?.position,
        path: folder.indexPage?.path,
      };
      if (folder.items.length > 0) {
        group.children = folder.items;
        // docmd only expands a collapsible group around the current page, so collapsed: false
        // has to mean not collapsible.
        group.collapsible = category.collapsed !== false;
      }
      items.push(group);
    }
  }

  items.sort(byPosition);
  return { indexPage, items };
}

function stripPositions(items) {
  return items.map(({ position, children, ...item }) =>
    children ? { ...item, children: stripPositions(children) } : item,
  );
}

export function buildNavigation(docsDir) {
  const { indexPage, items } = readFolder(docsDir, "/");
  if (indexPage !== null) {
    items.push(indexPage);
    items.sort(byPosition);
  }
  return stripPositions(items);
}
