import { mkdirSync, writeFileSync } from 'node:fs';
import { basename } from 'node:path';

function authoredSteps(steps) {
  return steps.flatMap((step) =>
    step.category === 'test.step' ? [step] : authoredSteps(step.steps)
  );
}

export default class StepReporter {
  tests = [];

  printsToStdio() {
    return true;
  }

  onTestEnd(test, result) {
    // Capture authored step labels only. Playwright action details and error bodies can contain credentials.
    const steps = authoredSteps(result.steps).map((step) => {
      const failedAction = step.steps.find(
        ({ error, location }) => error && location?.file === test.location.file
      );
      return {
        title: step.title,
        failed: Boolean(step.error),
        line: (failedAction ?? step).location?.line,
      };
    });
    const { file, line } = test.location;
    const entry = {
      title: test.title,
      location: `${basename(file)}:${line}`,
      status: result.status,
      steps,
    };
    this.tests.push(entry);
    console.log(`${entry.status}: ${entry.title} (${entry.location})`);
    for (const step of steps)
      console.log(
        `  ${step.failed ? 'FAIL' : 'PASS'} ${step.title} (line ${step.line})`
      );
  }

  onError() {
    console.error('Playwright reported an error outside the test steps.');
  }

  onEnd({ status }) {
    try {
      mkdirSync('e2e-report', { recursive: true });
      writeFileSync(
        'e2e-report/steps.json',
        JSON.stringify({ status, tests: this.tests }, null, 2)
      );
    } catch {
      console.error('Could not write the browser step report.');
      return { status: 'failed' };
    }
    console.log(`Browser smoke: ${status}; report: e2e-report/steps.json`);
  }
}
