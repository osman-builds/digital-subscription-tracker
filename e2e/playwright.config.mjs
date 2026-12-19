import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.E2E_BASE_URL || 'http://127.0.0.1:8011';

export default defineConfig({
  testDir: '.',
  testMatch: '*.spec.mjs',
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 1 : 0,
  workers: process.env.CI ? 2 : 1,
  timeout: 45_000,
  expect: {
    timeout: 12_000,
  },
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: {
    baseURL,
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
  },
  projects: [
    // ── Desktop Cross-Browser Matrix (Blink, Gecko, WebKit) ──────────────────
    {
      name: 'chromium',
      use: {
        ...devices['Desktop Chrome'],
        viewport: { width: 1366, height: 900 },
        extraHTTPHeaders: { 'X-Forwarded-For': '198.51.100.101' },
      },
    },
    {
      name: 'firefox',
      use: {
        ...devices['Desktop Firefox'],
        // Keep Firefox's native OS User-Agent so page navigations and Service Worker
        // fetch() calls send identical UA headers on Linux CI (avoids Playwright
        // Gecko quirk where SW threads ignore context.userAgent overrides).
        userAgent: undefined,
        viewport: { width: 1366, height: 900 },
        extraHTTPHeaders: { 'X-Forwarded-For': '198.51.100.102' },
      },
    },
    {
      name: 'webkit',
      use: {
        ...devices['Desktop Safari'],
        viewport: { width: 1366, height: 900 },
        extraHTTPHeaders: { 'X-Forwarded-For': '198.51.100.103' },
      },
    },

    // ── Mobile Phone PWA Matrix (Android Chrome & iOS Safari) ────────────────
    {
      name: 'mobile-android',
      use: {
        ...devices['Pixel 7'],
        extraHTTPHeaders: { 'X-Forwarded-For': '198.51.100.104' },
      },
    },
    {
      name: 'mobile-ios',
      use: {
        ...devices['iPhone 14'],
        extraHTTPHeaders: { 'X-Forwarded-For': '198.51.100.105' },
      },
    },
  ],
});
