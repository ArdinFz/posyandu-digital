const { resetDatabase } = require('./db.cjs');

resetDatabase().catch((error) => {
  console.error('Unable to prepare the isolated Playwright test database:', error.message);
  process.exitCode = 1;
});
