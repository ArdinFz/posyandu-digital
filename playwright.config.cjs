const { defineConfig } = require('@playwright/test');

const testDbName = process.env.TEST_DB_NAME || 'posyandu_digital_test';

module.exports = defineConfig({
  testDir: './tests',
  testMatch: '**/*.spec.cjs',
  fullyParallel: false,
  workers: 1,
  reporter: [
    ['list'],
    ['html', { outputFolder: 'playwright-report', open: 'never' }],
  ],
  use: {
    baseURL: 'http://127.0.0.1:4173/',
    browserName: 'chromium',
    headless: true,
    launchOptions: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE
      ? { executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE }
      : {},
  },
  webServer: {
    command: process.platform === 'win32'
      ? 'node_modules\\.bin\\node.cmd tests\\prepare-db.cjs && php -S 127.0.0.1:4173 -t .'
      : 'node tests/prepare-db.cjs && php -S 127.0.0.1:4173 -t .',
    url: 'http://127.0.0.1:4173/login.php',
    reuseExistingServer: false,
    timeout: 60000,
    env: {
      ...process.env,
      POSYANDU_DB_HOST: process.env.POSYANDU_DB_HOST || '127.0.0.1',
      POSYANDU_DB_NAME: testDbName,
      POSYANDU_DB_USER: process.env.POSYANDU_DB_USER || 'root',
      POSYANDU_DB_PASS: process.env.POSYANDU_DB_PASS || '',
    },
  },
});
