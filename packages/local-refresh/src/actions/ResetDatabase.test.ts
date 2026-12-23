import { afterEach, beforeEach, describe, mock, test } from "node:test";
import assert from "node:assert/strict";
import fs from "node:fs";
import os from "node:os";
import path from "node:path";
import cliProgress from "cli-progress";
import ResetDatabase, { DatabaseRefreshEnum } from "./ResetDatabase";

describe("full database reset", () => {
  let directory: string;
  let originalPath: string | undefined;
  let originalLog: string | undefined;
  let originalError: string | undefined;
  let originalFailWhen: string | undefined;

  beforeEach(() => {
    directory = fs.mkdtempSync(path.join(os.tmpdir(), "reset-database-test-"));
    originalPath = process.env.PATH;
    originalLog = process.env.RESET_TEST_LOG;
    originalError = process.env.RESET_TEST_ERROR;
    originalFailWhen = process.env.RESET_TEST_FAIL_WHEN;
    process.env.PATH = `${directory}${path.delimiter}${originalPath ?? ""}`;
    process.env.RESET_TEST_LOG = path.join(directory, "commands");
    process.env.RESET_TEST_FAIL_WHEN = "compose";
    fs.writeFileSync(
      path.join(directory, "docker"),
      '#!/bin/sh\nprintf "%s\\n" "$*" >> "$RESET_TEST_LOG"\n' +
        'if [ "$1" = "$RESET_TEST_FAIL_WHEN" ]; then\n  printf "%s\\n" "$RESET_TEST_ERROR" >&2\n  exit 1\nfi\n',
      { mode: 0o755 },
    );
  });

  afterEach(() => {
    for (const [name, value] of [
      ["PATH", originalPath],
      ["RESET_TEST_LOG", originalLog],
      ["RESET_TEST_ERROR", originalError],
      ["RESET_TEST_FAIL_WHEN", originalFailWhen],
    ] as const) {
      if (value === undefined) {
        delete process.env[name];
      } else {
        process.env[name] = value;
      }
    }
    fs.rmSync(directory, { recursive: true, force: true });
    mock.restoreAll();
  });

  function progressBar() {
    const progress = new cliProgress.Bar({});
    mock.method(progress, "start", () => {});
    mock.method(progress, "increment", () => {});
    const stop = mock.method(progress, "stop", () => {});
    return { progress, stop };
  }

  test("stops and explains a metadata lock timeout without running migrations", async () => {
    process.env.RESET_TEST_ERROR =
      "ERROR 1205 (HY000) at line 1: Lock wait timeout exceeded; try restarting transaction";
    const reset = new ResetDatabase();
    reset.refreshType = DatabaseRefreshEnum.FULL;
    const { progress, stop } = progressBar();

    await assert.rejects(reset.execute(progress), /metadata lock[\s\S]*60 seconds[\s\S]*partially/i);
    const commands = fs.readFileSync(path.join(directory, "commands"), "utf8");
    assert.match(commands, /\[mysql\][\s\S]*init-command=["']?SET SESSION lock_wait_timeout=60/);
    assert.match(commands, /bash -e \.\/create-base\.sh olcs_be/);
    assert.doesNotMatch(commands, /liquibase\/liquibase/);
    assert.equal(stop.mock.callCount(), 1);
  });

  test("preserves other failures and stops the progress bar", async () => {
    process.env.RESET_TEST_ERROR = "Access denied for user";
    const reset = new ResetDatabase();
    reset.refreshType = DatabaseRefreshEnum.FULL;
    const { progress, stop } = progressBar();

    await assert.rejects(reset.execute(progress), /Access denied for user/);
    assert.equal(stop.mock.callCount(), 1);
  });

  test("continues to migrations after the base reset succeeds", async () => {
    process.env.RESET_TEST_FAIL_WHEN = "run";
    process.env.RESET_TEST_ERROR = "Liquibase failed";
    const reset = new ResetDatabase();
    reset.refreshType = DatabaseRefreshEnum.FULL;
    const { progress, stop } = progressBar();

    await assert.rejects(reset.execute(progress), /Liquibase failed/);
    const commands = fs.readFileSync(path.join(directory, "commands"), "utf8");
    assert.match(commands, /create-base\.sh olcs_be[\s\S]*liquibase\/liquibase/);
    assert.equal(stop.mock.callCount(), 1);
  });
});
