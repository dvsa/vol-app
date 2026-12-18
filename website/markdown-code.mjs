// Finds code blocks with markdown-it, which docmd renders with, so list items, blockquotes and
// nested fences are read exactly as docmd reads them.

import MarkdownIt from "markdown-it";

const parser = new MarkdownIt();

/** Splits Markdown into lines, numbered as `codeLines` numbers them. */
export function lines(source) {
  return source.split(/\r\n?|\n/);
}

/** The zero-based numbers of the lines inside fenced or indented code. */
export function codeLines(source) {
  const code = new Set();
  for (const token of parser.parse(source, {})) {
    if ((token.type === "fence" || token.type === "code_block") && token.map) {
      for (let line = token.map[0]; line < token.map[1]; line++) {
        code.add(line);
      }
    }
  }
  return code;
}
