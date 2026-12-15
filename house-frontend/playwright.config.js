import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.RENTNEST_E2E_BASE_URL;
if (!baseURL || new URL(baseURL).hostname !== '127.0.0.1') {
  throw new Error('Start the isolated browser tests with npm run test:e2e.');
}

export default defineConfig({
  testDir: './e2e',
  testMatch: '**/*.e2e.js',
  workers: 1,
  forbidOnly: Boolean(process.env.CI),
  reporter: [['./e2e/step-reporter.mjs']],
  outputDir: './test-results',
  use: {
    ...devices['Desktop Chrome'],
    baseURL,
    trace: 'off',
    screenshot: 'off',
    video: 'off',
  },
});
