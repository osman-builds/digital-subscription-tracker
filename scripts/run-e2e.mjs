import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const rootDir = process.cwd();
const port = Number(process.env.E2E_PORT || 8011);
const baseUrl = `http://127.0.0.1:${port}`;
const extraArgs = process.argv.slice(2);

/**
 * Resolve an executable to a fixed absolute path so child_process never relies on an untrusted PATH lookup.
 */
function resolveExecutable(name, candidates) {
  for (const candidate of candidates) {
    if (candidate && path.isAbsolute(candidate) && fs.existsSync(candidate)) {
      return candidate;
    }
  }

  const exeName = process.platform === 'win32' ? `${name}.exe` : name;
  const pathDirs = (process.env.PATH || '').split(path.delimiter).filter(Boolean);
  for (const dir of pathDirs) {
    if (!path.isAbsolute(dir)) continue;
    const fullPath = path.join(dir, exeName);
    if (fs.existsSync(fullPath)) {
      return fullPath;
    }
  }

  throw new Error(`Unable to resolve absolute executable path for "${name}".`);
}

function resolvePhpBinary() {
  const laragonPhpRoot = 'C:\\laragon\\bin\\php';
  const laragonCandidates = [];
  if (process.platform === 'win32' && fs.existsSync(laragonPhpRoot)) {
    for (const entry of fs.readdirSync(laragonPhpRoot)) {
      laragonCandidates.push(path.join(laragonPhpRoot, entry, 'php.exe'));
    }
  }

  return resolveExecutable('php', [
    process.env.PHP_BINARY,
    '/usr/bin/php',
    '/usr/local/bin/php',
    '/opt/homebrew/bin/php',
    ...laragonCandidates,
  ]);
}

function runCommand(command, args, options = {}) {
  return new Promise((resolve, reject) => {
    const child = spawn(command, args, {
      stdio: 'inherit',
      shell: false,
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

const phpBin = resolvePhpBinary();
const taskkillBin = process.platform === 'win32'
  ? path.join(process.env.SystemRoot || 'C:\\Windows', 'System32', 'taskkill.exe')
  : null;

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
await runCommand(phpBin, ['artisan', 'config:clear'], { cwd: rootDir, env: serverEnv });

// Ensure compiled Vite assets exist before booting Playwright
const manifestPath = path.join(rootDir, 'public', 'build', 'manifest.json');
if (!fs.existsSync(manifestPath)) {
  const viteCli = path.join(rootDir, 'node_modules', 'vite', 'bin', 'vite.js');
  const buildCode = await runCommand(process.execPath, [viteCli, 'build'], { cwd: rootDir });
  if (buildCode !== 0) {
    process.exit(buildCode);
  }
}

console.log(`[SubShield UI/UX E2E] Starting local test server on ${baseUrl}...`);
const server = spawn(phpBin, ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`], {
  cwd: rootDir,
  env: serverEnv,
  stdio: 'ignore',
  shell: false,
});

let exitCode = 1;
try {
  const ready = await waitForHealth(baseUrl);
  if (!ready) {
    console.error(`[SubShield UI/UX E2E] Local server failed to start on ${baseUrl}/up within 30s.`);
    process.exit(1);
  }

  const playwrightCli = path.join(rootDir, 'e2e', 'node_modules', '@playwright', 'test', 'cli.js');
  console.log(`[SubShield UI/UX E2E] Running Playwright suite against ${baseUrl}...`);
  exitCode = await runCommand(process.execPath, [playwrightCli, 'test', ...extraArgs], {
    cwd: path.join(rootDir, 'e2e'),
    env: { ...process.env, E2E_BASE_URL: baseUrl },
  });
} finally {
  if (server.pid) {
    if (taskkillBin && fs.existsSync(taskkillBin)) {
      await runCommand(taskkillBin, ['/PID', String(server.pid), '/T', '/F'], { stdio: 'ignore' });
    } else {
      server.kill('SIGTERM');
    }
  }
}

process.exit(exitCode);
