import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const rootDir = process.cwd();
const port = Number(process.env.E2E_PORT || 8011);
const baseUrl = `http://127.0.0.1:${port}`;
const extraArgs = process.argv.slice(2);

function runCommand(command, args, options = {}) {
  return new Promise((resolve, reject) => {
    const child = spawn(command, args, {
      stdio: 'inherit',
      shell: process.platform === 'win32',
      ...options,
    });
    child.on('error', reject);
    child.on('exit', (code) => resolve(code ?? 1));
  });
}

async function waitForHealth(url, timeoutMs = 30_000) {
  const deadline = Date.now() + timeoutMs;
  while (Date.now() < deadline) {
    try {
      const res = await fetch(`${url}/up`);
      if (res.ok) return true;
    } catch {
      // Server not ready yet
    }
    await new Promise((r) => setTimeout(r, 400));
  }
  return false;
}

const serverEnv = {
  ...process.env,
  APP_ENV: 'local',
  APP_URL: baseUrl,
  // Use single whitespace so Windows CreateProcess preserves the override over .env and config/services.php trims it to ''
  TURNSTILE_SITE_KEY: ' ',
  TURNSTILE_SECRET_KEY: ' ',
  BOT_DEFENSE_MIN_DWELL_MS: '0',
};

// Clear any stale cached config so process env overrides take effect cleanly
await runCommand('php', ['artisan', 'config:clear'], { cwd: rootDir, env: serverEnv });

// Ensure compiled Vite assets exist before booting Playwright
const manifestPath = path.join(rootDir, 'public', 'build', 'manifest.json');
if (!fs.existsSync(manifestPath)) {
  const buildCode = await runCommand('npm', ['run', 'build'], { cwd: rootDir });
  if (buildCode !== 0) {
    process.exit(buildCode);
  }
}

console.log(`[SubShield UI/UX E2E] Starting local test server on ${baseUrl}...`);
const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`], {
  cwd: rootDir,
  env: serverEnv,
  stdio: 'ignore',
});

let exitCode = 1;
try {
  const ready = await waitForHealth(baseUrl);
  if (!ready) {
    console.error(`[SubShield UI/UX E2E] Local server failed to start on ${baseUrl}/up within 30s.`);
    process.exit(1);
  }

  const pwBin = process.platform === 'win32'
    ? path.join(rootDir, 'e2e', 'node_modules', '.bin', 'playwright.cmd')
    : path.join(rootDir, 'e2e', 'node_modules', '.bin', 'playwright');

  console.log(`[SubShield UI/UX E2E] Running Playwright suite against ${baseUrl}...`);
  exitCode = await runCommand(pwBin, ['test', ...extraArgs], {
    cwd: path.join(rootDir, 'e2e'),
    env: { ...process.env, E2E_BASE_URL: baseUrl },
  });
} finally {
  if (server.pid) {
    if (process.platform === 'win32') {
      await runCommand('taskkill', ['/PID', String(server.pid), '/T', '/F'], { stdio: 'ignore' });
    } else {
      server.kill('SIGTERM');
    }
  }
}

process.exit(exitCode);
