#!/usr/bin/env node
/**
 * SubShield Credential & Secret Leak Scanner
 *
 * Works identically on local dev (pre-commit, pre-push, composer preflight)
 * and remote CI (GitHub Actions) with zero external binaries required.
 *
 * Defense layers:
 *   1. Forbidden-file guard (stops .env*, private keys, SQLite/SQL dumps, auth dumps even after `git add -f`).
 *   2. High-signal secret pattern engine (private keys, Laravel APP_KEY, Resend, Groq, Cloudflare, GitHub, AWS, Google, OpenAI, Stripe, Slack, JWT, DB URIs, secret env assignments).
 *   3. Local live `.env` cross-check (detects accidental literal copy-paste of ANY local `.env` secret value without ever printing it).
 *
 * Usage:
 *   node scripts/scan-secrets.mjs --staged     # Pre-commit: scans staged paths & staged index blobs
 *   node scripts/scan-secrets.mjs --all        # Pre-push / CI: scans all git-tracked files
 *   node scripts/scan-secrets.mjs --self-test  # Runs in-memory detector verification
 */

import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const ALLOWED_ENV_FILES = new Set(['.env.example', '.env.testing']);

const FORBIDDEN_FILE_PATTERNS = [
    {
        id: 'forbidden-env-file',
        description: 'Environment file containing secrets must never be committed',
        test: (relPath) => {
            const base = path.posix.basename(relPath).toLowerCase();
            if (ALLOWED_ENV_FILES.has(base)) {
                return false;
            }
            return base === '.env' || base.startsWith('.env.') || base.endsWith('.env');
        },
    },
    {
        id: 'forbidden-private-key-file',
        description: 'Private key or certificate archive must never be committed',
        test: (relPath) => {
            const base = path.posix.basename(relPath).toLowerCase();
            return (
                /\.(pem|key|p12|pfx|jks|ppk|kdbx)$/.test(base)
                || /^(id_rsa|id_ed25519|id_ecdsa|id_dsa)(\.pub)?$/.test(base)
            );
        },
    },
    {
        id: 'forbidden-credential-file',
        description: 'Credential, cloud service-account, or package auth file must never be committed',
        test: (relPath) => {
            const base = path.posix.basename(relPath).toLowerCase();
            return (
                base === 'auth.json'
                || base === 'credentials.json'
                || base === 'secrets.json'
                || base === '.npmrc'
                || base === '.netrc'
                || base === '.pypirc'
                || base.includes('service-account')
                || base.includes('firebase-adminsdk')
                || base.endsWith('_credentials.txt')
            );
        },
    },
    {
        id: 'forbidden-database-dump',
        description: 'Database dump or SQLite database file must never be committed',
        test: (relPath) => {
            const base = path.posix.basename(relPath).toLowerCase();
            return /\.(sqlite|sqlite3|db|sql|dump)$/.test(base);
        },
    },
];

const BINARY_EXTENSIONS = new Set([
    '.png', '.jpg', '.jpeg', '.gif', '.webp', '.ico', '.avif',
    '.woff', '.woff2', '.ttf', '.eot', '.otf',
    '.pdf', '.zip', '.tar', '.gz', '.7z', '.rar',
    '.mp4', '.webm', '.mp3', '.wav', '.exe', '.dll', '.so',
]);

const SKIP_CONTENT_FILES = new Set([
    'composer.lock',
    'package-lock.json',
    'e2e/package-lock.json',
]);

const PLACEHOLDER_TOKENS = [
    'example',
    'placeholder',
    'changeme',
    'change-me',
    'change_me',
    'your-',
    'your_',
    'replace-me',
    'replace_me',
    'dummy',
    'fake',
    'test-',
    'test_',
    'sample',
    'redacted',
    'xxxx',
    '00000000',
    '1x0000000000000000000000000000000aa',
    '2x0000000000000000000000000000000aa',
    '3x0000000000000000000000000000000aa',
];

const SECRET_RULES = [
    {
        id: 'private-key-header',
        description: 'Private cryptographic key block',
        regex: /-----BEGIN (?:RSA |EC |DSA |OPENSSH |PGP |ENCRYPTED )?PRIVATE KEY-----/,
    },
    {
        id: 'laravel-app-key',
        description: 'Hardcoded Laravel APP_KEY base64 secret',
        regex: /\bAPP_KEY\s*[:=]\s*["']?base64:[a-z0-9+/=]{32,}["']?/i,
    },
    {
        id: 'resend-api-key',
        description: 'Resend API key',
        regex: /\bre_\w{20,}\b/,
    },
    {
        id: 'groq-api-key',
        description: 'Groq Cloud API key',
        regex: /\bgsk_[A-Za-z0-9]{20,}\b/,
    },
    {
        id: 'cloudflare-turnstile-secret',
        description: 'Cloudflare Turnstile live secret key',
        regex: /\b0x4[\w-]{24,}\b/,
    },
    {
        id: 'github-token',
        description: 'GitHub personal access or OAuth token',
        regex: /\b(?:ghp|gho|ghu|ghs|ghr)_[A-Za-z0-9]{36}\b|\bgithub_pat_\w{40,}\b/,
    },
    {
        id: 'aws-access-key',
        description: 'AWS access key ID',
        regex: /\b(?:AKIA|ASIA)[0-9A-Z]{16}\b/,
    },
    {
        id: 'google-api-key',
        description: 'Google / Gemini / Firebase API key',
        regex: /\bAIza[\w-]{35}\b/,
    },
    {
        id: 'openai-anthropic-key',
        description: 'OpenAI or Anthropic API key',
        regex: /\bsk-(?:proj-|live-|ant-api03-)[\w-]{20,}\b/,
    },
    {
        id: 'stripe-live-key',
        description: 'Stripe live secret or restricted key',
        regex: /\b(?:sk|rk)_live_[0-9A-Za-z]{24,}\b/,
    },
    {
        id: 'slack-credential',
        description: 'Slack API token or incoming webhook URL',
        regex: /\bxox[baprs]-[0-9A-Za-z-]{10,}\b|https:\/\/hooks\.slack\.com\/services\/T[A-Z0-9]+\/B[A-Z0-9]+\/[A-Za-z0-9]+/,
    },
    {
        id: 'sendgrid-api-key',
        description: 'SendGrid API key',
        regex: /\bSG\.[\w-]{22}\.[\w-]{43}\b/,
    },
    {
        id: 'signed-jwt',
        description: 'Hardcoded JSON Web Token (JWT)',
        regex: /\beyJ[\w-]{15,}\.eyJ[\w-]{15,}\.[\w-]{20,}\b/,
    },
    {
        id: 'uri-embedded-password',
        description: 'Database, Redis, or broker URI with embedded password',
        regex: /\b(?:mysql|postgres|postgresql|mongodb(?:\+srv)?|rediss?|amqps?):\/\/[^:\s/@"']+:[^@\s"']{6,}@/i,
    },
    {
        id: 'env-secret-assignment',
        description: 'Hardcoded secret value in environment variable assignment',
        regex: /\b(?:CLOUDFLARE_AI_API_TOKEN|CLOUDFLARE_API_TOKEN|CLOUDFLARE_ACCOUNT_ID|TURNSTILE_SECRET_KEY|EXCHANGERATE_API_KEY|RESEND_API_KEY|GROQ_API_KEY|MAIL_PASSWORD|DB_PASSWORD|AWS_SECRET_ACCESS_KEY|REDIS_PASSWORD|DEMO_PASSWORD|AZURE_SSH_KEY)\s*=\s*["']?([^"'\s#]{10,})["']?/i,
        validateMatch: (match) => {
            const val = (match[1] ?? '').trim();
            if (!val || val.startsWith('${') || val.startsWith('$') || val.toLowerCase() === 'null') {
                return false;
            }
            return !isPlaceholder(val);
        },
    },
];

// Public / non-secret .env keys that legitimately appear in repo files
const NON_SECRET_ENV_KEYS = new Set([
    'APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_URL', 'APP_LOCALE', 'APP_FALLBACK_LOCALE',
    'APP_FAKER_LOCALE', 'APP_MAINTENANCE_DRIVER', 'APP_MAINTENANCE_STORE',
    'BRAND_NAME', 'BRAND_DOMAIN', 'BRAND_SUPPORT_EMAIL',
    'BCRYPT_ROUNDS', 'PHP_CLI_SERVER_WORKERS',
    'LOG_CHANNEL', 'LOG_STACK', 'LOG_DEPRECATIONS_CHANNEL', 'LOG_LEVEL',
    'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME',
    'SESSION_DRIVER', 'SESSION_LIFETIME', 'SESSION_ABSOLUTE_LIFETIME_HOURS',
    'SESSION_ENCRYPT', 'SESSION_PATH', 'SESSION_DOMAIN',
    'BROADCAST_CONNECTION', 'FILESYSTEM_DISK', 'QUEUE_CONNECTION', 'CACHE_STORE', 'CACHE_PREFIX',
    'MEMCACHED_HOST', 'REDIS_CLIENT', 'REDIS_HOST', 'REDIS_PORT', 'REDIS_PASSWORD',
    'MAIL_MAILER', 'MAIL_SCHEME', 'MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME',
    'MAIL_ENCRYPTION', 'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME',
    'TURNSTILE_SITE_KEY', 'TURNSTILE_HOSTNAMES',
    'CLOUDFLARE_AI_CHAT_MODEL', 'CLOUDFLARE_AI_CHAT_FALLBACK_MODEL',
    'CLOUDFLARE_AI_VISION_MODEL', 'CLOUDFLARE_AI_VISION_FALLBACK_MODEL', 'CLOUDFLARE_AI_TIMEOUT',
    'GROQ_CHAT_MODEL', 'GROQ_CHAT_FALLBACK_MODEL', 'GROQ_VISION_MODEL', 'GROQ_BASE_URL', 'GROQ_TIMEOUT',
    'DEMO_EMAIL', 'DEMO_ALLOW_PASSWORD_LOGIN', 'DEMO_SANDBOX_TTL_MINUTES',
    'AWS_DEFAULT_REGION', 'AWS_BUCKET', 'AWS_USE_PATH_STYLE_ENDPOINT',
]);

function resolveGitBinary() {
    const fixedCandidates = process.platform === 'win32'
        ? [
            process.env.GIT_BINARY,
            'C:\\Program Files\\Git\\cmd\\git.exe',
            'C:\\Program Files\\Git\\bin\\git.exe',
            'C:\\laragon\\bin\\git\\cmd\\git.exe',
            'C:\\laragon\\bin\\git\\bin\\git.exe',
        ]
        : [
            process.env.GIT_BINARY,
            '/usr/bin/git',
            '/usr/local/bin/git',
            '/opt/homebrew/bin/git',
        ];

    for (const candidate of fixedCandidates) {
        if (candidate && path.isAbsolute(candidate) && fs.existsSync(candidate)) {
            return candidate;
        }
    }

    const exeName = process.platform === 'win32' ? 'git.exe' : 'git';
    for (const dir of (process.env.PATH || '').split(path.delimiter)) {
        if (!dir || !path.isAbsolute(dir)) {
            continue;
        }
        const fullPath = path.join(dir, exeName);
        if (fs.existsSync(fullPath)) {
            return fullPath;
        }
    }

    throw new Error('Unable to resolve absolute path for git executable.');
}

const GIT_BIN = resolveGitBinary();

function isPlaceholder(value) {
    const lower = value.toLowerCase();
    return PLACEHOLDER_TOKENS.some((token) => lower.includes(token));
}

function isAllowlistedLine(line) {
    return line.includes('secret-scan:allow') || line.includes('gitleaks:allow');
}

function gitCommand(args, encoding = 'utf8') {
    const options = {
        maxBuffer: 50 * 1024 * 1024,
        ...(encoding ? { encoding } : {}),
    };
    return execFileSync(GIT_BIN, args, options);
}

function listFiles(mode) {
    const args = mode === 'staged'
        ? ['diff', '--cached', '--name-only', '--diff-filter=ACMR', '-z']
        : ['ls-files', '-z'];
    return gitCommand(args, 'utf8').split('\0').filter(Boolean);
}

function readTargetBuffer(relPath, mode) {
    if (mode === 'staged') {
        return gitCommand(['show', `:${relPath}`], null);
    }

    if (!fs.existsSync(relPath)) {
        return null;
    }

    return fs.readFileSync(relPath);
}

function isBinaryBuffer(buf, relPath) {
    const ext = path.posix.extname(relPath).toLowerCase();
    if (BINARY_EXTENSIONS.has(ext)) {
        return true;
    }
    const sampleLen = Math.min(buf.length, 4096);
    for (let i = 0; i < sampleLen; i++) {
        if (buf[i] === 0) {
            return true;
        }
    }
    return false;
}

function parseEnvSecretLine(rawLine) {
    const line = rawLine.trim();
    if (!line || line.startsWith('#')) {
        return null;
    }
    const eqIdx = line.indexOf('=');
    if (eqIdx <= 0) {
        return null;
    }

    const key = line.slice(0, eqIdx).trim();
    if (NON_SECRET_ENV_KEYS.has(key)) {
        return null;
    }

    let value = line.slice(eqIdx + 1).trim();
    if (
        (value.startsWith('"') && value.endsWith('"'))
        || (value.startsWith("'") && value.endsWith("'"))
    ) {
        value = value.slice(1, -1).trim();
    }

    if (value.length < 12 || value.toLowerCase() === 'null' || isPlaceholder(value)) {
        return null;
    }

    return { key, value };
}

function loadLocalEnvSecrets() {
    if (!fs.existsSync('.env')) {
        return [];
    }

    const lines = fs.readFileSync('.env', 'utf8').split(/\r?\n/);
    return lines.map(parseEnvSecretLine).filter(Boolean);
}

function findRuleMatchesOnLine(relPath, lineNumber, line) {
    const hits = [];
    for (const rule of SECRET_RULES) {
        const match = rule.regex.exec(line);
        if (!match) {
            continue;
        }
        const isValid = !rule.validateMatch || rule.validateMatch(match);
        if (isValid && !isPlaceholder(match[0])) {
            hits.push({
                file: relPath,
                line: lineNumber,
                ruleId: rule.id,
                message: rule.description,
            });
        }
    }
    return hits;
}

function findLocalEnvLeaksOnLine(relPath, lineNumber, line, localEnvSecrets) {
    return localEnvSecrets
        .filter((entry) => line.includes(entry.value))
        .map((entry) => ({
            file: relPath,
            line: lineNumber,
            ruleId: 'local-env-value-leak',
            message: `Live local .env value for ${entry.key} detected in tracked/staged file`,
        }));
}

function scanText(relPath, text, localEnvSecrets) {
    const findings = [];
    const lines = text.split(/\r?\n/);

    for (let idx = 0; idx < lines.length; idx++) {
        const line = lines[idx];
        if (isAllowlistedLine(line)) {
            continue;
        }
        const lineNumber = idx + 1;
        findings.push(
            ...findRuleMatchesOnLine(relPath, lineNumber, line),
            ...findLocalEnvLeaksOnLine(relPath, lineNumber, line, localEnvSecrets),
        );
    }

    return findings;
}

function scanSingleFile(rawPath, mode, localEnvSecrets) {
    const relPath = rawPath.replaceAll('\\', '/');
    const findings = FORBIDDEN_FILE_PATTERNS
        .filter((pattern) => pattern.test(relPath))
        .map((pattern) => ({
            file: relPath,
            line: 0,
            ruleId: pattern.id,
            message: pattern.description,
        }));

    if (SKIP_CONTENT_FILES.has(relPath)) {
        return findings;
    }

    const buf = readTargetBuffer(relPath, mode);
    if (!buf || isBinaryBuffer(buf, relPath)) {
        return findings;
    }

    findings.push(...scanText(relPath, buf.toString('utf8'), localEnvSecrets));
    return findings;
}

function reportBlockedFindings(findings) {
    console.error(`\n[BLOCKED] Credential / secret leak check found ${findings.length} issue(s):\n`);
    for (const f of findings) {
        const loc = f.line > 0 ? `${f.file}:${f.line}` : f.file;
        console.error(`  - [${f.ruleId}] ${loc} — ${f.message}`);
    }
    console.error('\nRemove the secret/file (never commit real credentials). Secret values are intentionally omitted from output.');
}

function runSelfTest() {
    const fakeEnv = [{ key: 'CLOUDFLARE_AI_API_TOKEN', value: 'cf-live-super-secret-token-994411' }];
    const cases = [
        {
            name: 'forbidden .env file',
            hit: FORBIDDEN_FILE_PATTERNS.some((p) => p.test('.env.production')),
            expected: true,
        },
        {
            name: 'allowed .env.example file',
            hit: FORBIDDEN_FILE_PATTERNS.some((p) => p.test('.env.example')),
            expected: false,
        },
        {
            name: 'forbidden private key file',
            hit: FORBIDDEN_FILE_PATTERNS.some((p) => p.test('deploy/id_ed25519')),
            expected: true,
        },
        {
            name: 'Laravel APP_KEY detection',
            hit: scanText('config/leak.php', 'APP_KEY=base64:ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789abcdef==', []).length > 0, // secret-scan:allow
            expected: true,
        },
        {
            name: 'Resend API key detection',
            hit: scanText('app/Leak.php', `const k = '${'re'}_LiveAbCdEfGhIjKlMnOpQrStUvWx';`, []).length > 0,
            expected: true,
        },
        {
            name: 'Groq API key detection',
            hit: scanText('app/Leak.php', `const k = '${'gsk'}_AbCdEfGhIjKlMnOpQrStUvWx1234';`, []).length > 0,
            expected: true,
        },
        {
            name: 'Live local .env literal cross-check',
            hit: scanText('docs/notes.md', 'Token: cf-live-super-secret-token-994411', fakeEnv).length > 0, // secret-scan:allow
            expected: true,
        },
        {
            name: 'Safe placeholder in .env.example ignored',
            hit: scanText('.env.example', 'CLOUDFLARE_AI_API_TOKEN=\nTURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA', []).length > 0,
            expected: false,
        },
    ];

    const failed = cases.filter((tc) => tc.hit !== tc.expected);
    for (const tc of failed) {
        console.error(`  [FAIL] ${tc.name} (got ${tc.hit}, expected ${tc.expected})`);
    }
    if (failed.length > 0) {
        process.exit(1);
    }

    console.log(`[secret-scan] Self-test passed (${cases.length}/${cases.length} cases).`);
}

function main() {
    const args = new Set(process.argv.slice(2));
    if (args.has('--self-test')) {
        runSelfTest();
        return;
    }

    const mode = args.has('--staged') ? 'staged' : 'all';
    const files = listFiles(mode);
    const localEnvSecrets = args.has('--no-env-crosscheck') ? [] : loadLocalEnvSecrets();
    const findings = files.flatMap((rawPath) => scanSingleFile(rawPath, mode, localEnvSecrets));

    if (findings.length > 0) {
        reportBlockedFindings(findings);
        process.exit(1);
    }

    const envNote = localEnvSecrets.length > 0
        ? ` + ${localEnvSecrets.length} live .env secret(s) cross-checked`
        : '';
    console.log(`[secret-scan] Clean (${files.length} ${mode} file(s) scanned${envNote}).`);
}

main();
