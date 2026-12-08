# Operations & Handover Runbook

This runbook documents everything an operations engineer or commercial buyer needs to deploy, configure, administer, back up, and troubleshoot **SubShield** in production.

---

## 1. Infrastructure & Runtime Requirements
- **PHP:** `8.3+` with extensions: `mbstring`, `xml`, `ctype`, `iconv`, `intl`, `pdo_mysql`, `bcmath`, `curl`, `gd` (required for receipt image pixel sanitization).
- **Database:** MySQL `8.0+` (InnoDB, `utf8mb4`).
- **Web Server / Edge:** Nginx + PHP-FPM behind Cloudflare Proxy (trusted edge CIDRs loaded from `config/cloudflare-proxies.json` via `App\Support\CloudflareProxies`, overridable via `TRUSTED_PROXIES`).
- **Node.js (build-time only):** `20+` for `npm ci --ignore-scripts && npm run build`.

---

## 2. Environment Configuration & White-Labeling
Copy `.env.example` to `.env`, generate `APP_KEY` (`php artisan key:generate`), and set production values:

| Group | Key Variables | Notes |
| :--- | :--- | :--- |
| **Core** | `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://yourdomain.com` | Never enable `APP_DEBUG=true` in production. |
| **White-Label** | `BRAND_NAME`, `BRAND_DOMAIN`, `BRAND_SUPPORT_EMAIL` | Loaded by `config/branding.php`. |
| **Database** | `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Use a dedicated least-privilege MySQL user. |
| **Sessions** | `SESSION_DRIVER=database`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true` | 12-hour absolute lifetime enforced by `EnforceSessionSecurity`. |
| **Mail (Resend)** | `MAIL_MAILER=resend`, `RESEND_API_KEY`, `MAIL_FROM_ADDRESS` | Sends OTP verification, welcome, and 7-day/3-day renewal emails. |
| **AI (Groq)** | `GROQ_API_KEY`, `GROQ_CHAT_MODEL`, `GROQ_VISION_MODEL` | Vision receipt scanner uses `qwen/qwen3.8-27b`. |
| **Bot Defense** | `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, `TURNSTILE_HOSTNAMES` | Enforced automatically when both site & secret keys are set. |
| **Sandbox** | `DEMO_SANDBOX_TTL_MINUTES=10`, `DEMO_ALLOW_PASSWORD_LOGIN=false` | Keeps demo ephemeral and blocks password brute-forcing. |

---

## 3. Initial Deployment & CI/CD Pipeline
Automated CI/CD lives in `.github/workflows/deploy.yml`:
1. Runs `composer audit --locked`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --memory-limit=512M`, `php artisan test --compact`, and Playwright Chromium E2E against MySQL 8.
2. Compiles Vite assets (`public/build/`) and uploads the archive to the VM.
3. Wraps deployment in `trap 'php artisan up || true' EXIT`:
   - `php artisan down --refresh=5`
   - `git reset --hard origin/main` + unpack Vite build
   - `composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev`
   - `php artisan migrate --force`
   - `php artisan fx:refresh --force`
   - `php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache`
   - `php artisan queue:restart || true`
   - `php artisan up`

### Required System Cron Entry
```cron
* * * * * cd /var/www/subscription-tracker && php artisan schedule:run >> /dev/null 2>&1
```
Scheduled tasks defined in `routes/console.php`:
- `fx:refresh` — every 6 hours
- `subscriptions:remind --days=7` — daily `08:00`
- `subscriptions:remind --days=3` — daily `08:05`
- `RunEncryptedBackupJob` (`app:backup --encrypt`) — daily `02:00` (retains latest 14 snapshots)
- `model:prune` — daily `03:00` (prunes 90-day read insights/audits & 30-day expired temporary bans; keeps permanent bans)
- `queue:work --stop-when-empty --tries=3 --max-time=50` — every minute (`withoutOverlapping`)

---

## 4. Admin Operations & Security Ban Management

### Granting / Revoking Owner Admin Access (CLI Only)
Admin privileges cannot be set via HTTP forms (`is_admin` is excluded from model `$fillable`). Promote or revoke an existing verified user via SSH/CLI:
```bash
php artisan security:admin owner@yourdomain.com
php artisan security:admin owner@yourdomain.com --revoke
```
Once promoted, sign in and navigate to **`/admin`** to view live platform telemetry, ban/unban IPs, devices, or users, refresh FX rates, or trigger encrypted backups.

### CLI Security Ban Management
```bash
php artisan security:bans list
php artisan security:bans ban --type=ip --value=203.0.113.55 --reason="Abusive bot"
php artisan security:bans ban --type=user --value=attacker@example.com --reason="Exploitation attempt"
php artisan security:bans unban --type=ip --value=203.0.113.55
php artisan security:bans unban --id=1
```

---

## 5. Encrypted Backups & Restore Procedure
- Snapshots are written with `0600` permissions to `storage/app/backups/subshield-backup-YYYY-MM-DD_HH-ii-ss.json.enc` encrypted with `APP_KEY` (`Crypt::encryptString`).
- **CRITICAL:** Store a secure offline copy of `APP_KEY` — encrypted snapshots cannot be decrypted without the matching `APP_KEY`.
- To inspect/decrypt a snapshot on the server during recovery:
  ```bash
  php artisan tinker --execute="file_put_contents('/tmp/restore.json', Crypt::decryptString(file_get_contents('storage/app/backups/subshield-backup-FILE.json.enc')));"
  ```
  Delete `/tmp/restore.json` immediately after recovery.

---

## 6. Health Verification & Troubleshooting
- **Health endpoint:** `GET /up` returns `200 OK` (exempt from session middleware and `EnforceRequestLimits`).
- **Clear stale caches after `.env` changes:**
  ```bash
  php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
  ```
- **Scaling to Multi-Node Elasticity:** Provision managed Redis + Managed MySQL + Azure Blob/S3 backup storage, switch `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, run Supervisor queue workers, and add `->onOneServer()` to scheduled tasks in `routes/console.php`.
