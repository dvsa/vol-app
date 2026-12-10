// Rewrites Docusaurus callouts that docmd 0.10 gets wrong: `:::tip` is its tooltip syntax, and it
// keeps only the first word of an unquoted title. Delete this if docmd fixes both.

import { codeLines, lines } from "../markdown-code.mjs";

export const plugin = {
  name: "vol-docusaurus-callouts",
  version: "1.0.0",
  capabilities: ["build"],
};

const CALLOUT = /^(\s*):::[ \t]*(note|tip|info|warning|danger|caution)(?:[ \t]+(.*?))?[ \t]*$/;

// Only the `title:"..."` form keeps a title whole. docmd has no escapes, so pick quotes the title
// doesn't contain.
function titleArgument(title) {
  if (/^["'“«]/.test(title)) {
    return `title:${title}`;
  }
  const quotes = [
    ['"', '"'],
    ["'", "'"],
    ["“", "”"],
  ].find(([, close]) => !title.includes(close));
  return quotes ? `title:${quotes[0]}${title}${quotes[1]}` : title;
}

function rewrite(line) {
  const match = line.match(CALLOUT);
  if (!match) {
    return line;
  }
  const [, indent, type, title] = match;
  const opener = type === "tip" ? "::: callout tip" : `:::${type}`;
  return title ? `${indent}${opener} ${titleArgument(title)}` : `${indent}${opener}`;
}

export function onBeforeParse(source) {
  const code = codeLines(source);
  return lines(source)
    .map((line, number) => (code.has(number) ? line : rewrite(line)))
    .join("\n");
}
