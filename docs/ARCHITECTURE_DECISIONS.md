# Architecture Decision Records (ADRs)

This document records the key architectural, security, and maintainability decisions in **SubShield** so incoming engineers, examiners, or commercial licensees can understand *why* the system is built the way it is.

---

## ADR-001: Zero-Bank-Login Privacy Architecture
- **Context:** Competing subscription trackers rely on open-banking aggregators (Plaid/Yodlee) that require banking credentials and expose full transaction histories.
- **Decision:** Never collect or store banking/card credentials. Combine fast manual entry (fuzzy brand matching + 1-click renewal rollover) with ephemeral AI receipt image scanning.
- **Consequences:** Eliminates financial-credential breach liability, removes aggregator per-user fees, and simplifies GDPR compliance (self-serve Article 17 deletion).

## ADR-002: Image-Only, GD-Sanitized, In-RAM Receipt Scanning with HITL
- **Context:** Uploaded receipts can contain PII, disguised executables, polyglot metadata payloads, or visual prompt-injection instructions.
- **Decision:**
  - Accept only `JPG`, `PNG`, and `WebP` images (`<= 4 MB`, `<= 12 MP`), verified by server-side `finfo` magic bytes.
  - Sanitize every image via `App\Support\ReceiptImageSanitizer` (block embedded script/override markers in raw bytes, then re-encode pixels through PHP GD onto a fresh opaque canvas to strip EXIF/XMP/IPTC/PNG chunks and trailing bytes).
  - Unlink PHP's temporary upload file immediately inside a `finally` block and wipe in-memory base64 buffers; never write uploaded files to `storage/`, `public/`, or MySQL.
  - Enforce Human-in-the-Loop (HITL): AI pre-fills the form only; nothing persists until the user clicks **Accept & Save**.
- **Consequences:** Prevents stored PII/malware, neutralizes visual/metadata prompt injection, and avoids AI hallucination corrupting financial records.

## ADR-003: Provider-Agnostic AI Abstraction & 3-Layer Prompt Guardrails
- **Context:** LLM providers evolve quickly and public/authenticated AI chat endpoints are frequent targets for prompt injection and quota abuse.
- **Decision:**
  - Bind `App\Contracts\AiProviderInterface` in `AppServiceProvider` (currently `GroqProvider` with automatic primary/fallback model failover).
  - Enforce 3 layers: (1) deterministic pre-LLM de-obfuscation + guardrail regex matching (`PromptGuardrailEvaluator`), (2) strict `system`/`user` separation with XML data fencing (`<user_query>`, `<user_portfolio>`), and (3) post-LLM leak/code inspection before returning output.
- **Consequences:** Swapping AI vendors requires implementing a single interface with zero controller changes, and blocked attacks consume zero LLM tokens.

## ADR-004: Persistent IP, Signed-Device & Verified-User Ban Escalation
- **Context:** Cache-only IP jails reset on cache flush or reboot and can be bypassed via mobile/VPN IP rotation or compromised verified accounts.
- **Decision:** Persist permanent/temporary bans in MySQL (`security_bans` table, HMAC-hashed identifiers) backed by short-TTL read-through caching (`SecurityBanService`), an HMAC-signed `HttpOnly` device cookie (`SignedDeviceCookie`), and rolling offense/flood attribution (`SecurityOffenseTracker`). Automatically cross-ban rotated IPs linked to banned devices and revoke all sessions for banned verified accounts (while never locking out the shared sandbox account).
- **Consequences:** Survives restarts and deploys, stops persistent bots/flooders/exploiting users automatically, and is manageable via both `/admin` UI and `php artisan security:bans`.

## ADR-005: Ephemeral 10-Minute Session-Only Demo Sandbox
- **Context:** Evaluators and prospective users want to explore real features without registering, while anonymous traffic must not pollute MySQL or burn paid API/email quotas.
- **Decision:** Run the demo sandbox (`SandboxService`) strictly in encrypted HTTP session memory with a 10-minute TTL (`config/demo.php`), live client countdown (`#sandboxCountdown`), strict item caps (`25` subs, `15` categories, `50` history entries), and zero database writes or outbound emails.
- **Consequences:** Safe public evaluation at zero DB/SMTP cost while converting interested visitors to registered accounts.

## ADR-006: Tailwind CSS v4 + Alpine CSP + Self-Hosted PWA Assets
- **Context:** Third-party CDNs add latency, availability risk, and widen Content-Security-Policy attack surfaces; standard Alpine.js requires `'unsafe-eval'`.
- **Decision:** Migrate 100% off Bootstrap CSS/JS to Tailwind CSS v4 + `@alpinejs/csp` (zero `'unsafe-eval'`, strict per-request CSP nonces), self-host `bootstrap-icons` and `chart.js` in `public/vendor/`, and serve an offline-capable PWA Service Worker (`subshield-shell-v5`) with cache-first immutable assets and network-only authenticated HTML (`Cache-Control: no-store`).
- **Consequences:** Sub-second route transitions (`< 0.8s` cached), strict CSP compliance (`object-src 'none'`, `CORP: same-origin`), and reliable mobile PWA UX.

## ADR-007: Stateless App Design for Vertical-First, Horizontal-Ready Scaling
- **Context:** Single-VM deployment is simplest and most cost-effective initially, while commercial growth requires horizontal elasticity.
- **Decision:** Keep the Laravel application stateless (DB-backed encrypted sessions, in-RAM receipt processing, trusted Cloudflare proxy CIDRs, bounded per-user limits).
- **Consequences:** Scales vertically immediately on a single VM and transitions to horizontal auto-scaling by swapping infrastructure drivers (Redis for `SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION`, managed MySQL, object storage for backups, and `->onOneServer()` scheduler locks) without rewriting application code.
