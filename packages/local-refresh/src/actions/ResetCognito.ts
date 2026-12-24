import prompts from "prompts";
import ActionInterface from "./ActionInterface";
import exec from "../exec";
import createDebug from "debug";
import { GenericBar } from "cli-progress";

const debug = createDebug("refresh:actions:ResetCognito");

export default class ResetCognito implements ActionInterface {
  private shouldUpdateEmulator = false;

  async prompt(): Promise<boolean> {
    const { shouldReset, shouldUpdateEmulator } = await prompts([
      {
        type: "confirm",
        name: "shouldReset",
        message: "Reset the local Cognito users to match the database?",
      },
      {
        type: (prev) => (prev === true ? "confirm" : null),
        name: "shouldUpdateEmulator",
        message: "Update AWS Emulator, which runs the local Cognito, to its latest release?",
        initial: true,
      },
    ]);

    this.shouldUpdateEmulator = shouldUpdateEmulator === true;

    return shouldReset === true;
  }

  async execute(progress: GenericBar): Promise<void> {
    progress.start(this.shouldUpdateEmulator ? 2 : 1, 0);

    if (this.shouldUpdateEmulator) {
      exec("docker compose build --pull --no-cache aws-emulator", debug);
      exec("docker compose up -d --wait aws-emulator", debug);
      progress.increment();
    }

    exec("docker compose run --rm -T cognito-setup --reset", debug);
    progress.increment();

    progress.stop();
  }
}
