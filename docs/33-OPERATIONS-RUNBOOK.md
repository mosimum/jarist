# Jarist — Operations Runbook

**Scope:** local development now; Hetzner + Cloudflare production when the domain/VPS are ready.

---

## 1. Local setup

Requirements: PHP 8.3+ (8.4/8.5 supported), Composer 2, Node 20+, SQLite (default) or PostgreSQL 16+.

```bash
cd backend
cp .env.example .env        # already configured for SQLite
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000   # API
```

```bash
cd phase1-demo
npm install
npm run dev                # http://127.0.0.1:5173
```

Local services:

- API: `http://127.0.0.1:8000/api/v1`
- Admin: `http://127.0.0.1:8000/admin`
- PWA: `http://127.0.0.1:5173`

Local defaults:

- `SMS_DRIVER=log` — OTP is printed in the UI as «کد محیط توسعه» and written to `storage/logs/laravel.log` (masked code in logs; the code is returned only in local API responses).
- `QUEUE_CONNECTION=sync` — agent runs execute inline so results are immediate.
- `ZARINPAL_MERCHANT_ID` empty — the wallet offers card-to-card only until configured.
- Admin login: `admin@jarist.ir` with the password from `ADMIN_PASSWORD` (or the generated value used by the seeder). Store it in the team password manager; never commit it.

Seed data contains only plans, roles, workflow templates, tool registry, feature flags, and the admin account. No demo customers.

---

## 2. Production deploy

1. Provision Hetzner `app-1` (CPX41) and `db-1` (CPX31) on a private network.
2. Point `jarist.ir` through Cloudflare (proxy + WAF), TLS Full (strict).
3. Copy `.env.production.example` → `backend/.env.production` and fill secrets.
4. Build and start:

```bash
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force   # roles/plans/admin only
```

5. Build the PWA and serve `phase1-demo/dist` at `/app` (nginx or same Caddy host):

```bash
cd phase1-demo
VITE_API_URL=https://jarist.ir/api/v1 npm run build
```

6. Verify `https://jarist.ir/api/v1/ping`, `/admin/login`, and one OTP login with Faraz enabled.

### Required secrets

- `APP_KEY`, `DB_PASSWORD`
- `ZARINPAL_MERCHANT_ID` (production), `ZARINPAL_SANDBOX=false`
- `FARAZ_SMS_API_KEY`, `FARAZ_SMS_LINE_NUMBER`, approved OTP pattern
- `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` for Search Console

Secrets entered in **Admin → تنظیمات اتصال‌ها** are encrypted in the `settings` table and override env values.

---

## 3. Cron / queues

If not using the bundled supervisord image:

```cron
* * * * * cd /var/www/jarist && php artisan schedule:run >> /dev/null 2>&1
```

Workers: `php artisan queue:work --sleep=1 --tries=3 --timeout=300`.

Scheduled jobs:

- `payments:reconcile` hourly — verifies pending Zarinpal transactions.
- `care:monitor` hourly — probes connected sites and records health checks.
- `gsc:sync` daily 04:00 — pulls Search Console data.

---

## 4. Payments

**Zarinpal**

1. Invoice amount comes from DB (`total_toman`), converted to Rial server-side.
2. `authority` stored on `payment_transactions` (unique).
3. Callback only settles after `verify` returns 100/101.
4. Duplicate callbacks are idempotent (`lockForUpdate` + status check).
5. New attempt = new authority.

**Card-to-card**

1. Admin creates active card(s) in **Admin → کارت‌های کارت‌به‌کارت** (enable exactly one default).
2. Customer uploads receipt (JPG/PNG/WebP/PDF, ≤8 MB) on the invoice.
3. Duplicate file hashes for the same invoice are rejected.
4. **Admin → بررسی رسیدها** → preview → approve/reject with note.
5. Approve settles the invoice and grants overpayment credits; reject notifies the customer.
6. Every action is written to `audit_logs`.

---

## 5. SMS / OTP

- Set `SMS_DRIVER=faraz`, API key, line number, and OTP pattern in admin.
- OTP: Argon2id hash, 2-minute TTL, 5 attempts, 3 sends per 10 minutes per phone and IP.
- OTP codes are never logged in production and never returned by the API outside `local`.
- Templates must be approved by the provider before launch.

---

## 6. Backups & restore

- PostgreSQL: daily `pg_dump` + WAL archiving to object storage, 30-day retention.
- Object storage: versioning enabled for receipts/media.
- Monthly restore drill into a staging database; record the result.
- Never store backups on the app server only.

---

## 7. Monitoring

- Sentry for exceptions (set `SENTRY_LARAVEL_DSN`).
- Laravel Pulse for requests/queues (optional install).
- `failed_jobs`, `sms_logs.status=failed`, `payment_transactions.status=pending` older than 1 hour, and `care_incidents.status!=resolved` are the first alerts.
- Uptime checks for `/api/v1/ping` and `/admin/login`.

---

## 8. Admin checklist (daily)

1. Receipts pending review → approve/reject.
2. Payments pending > 1 hour → reconcile.
3. Failed agent runs (24h) → inspect `runs/{id}` steps/error.
4. Care incidents open → resolve with approval.
5. SMS failures → check provider balance/credentials.
6. Audit log anomalies (impersonation, refunds, manual credit).

---

## 9. WordPress connector

1. Install `integrations/wordpress-plugin/jarist-connector.php` on the customer site and activate it.
2. In Jarist: **تنظیمات → اتصال وردپرس → ساخت/چرخش کلید**.
3. Copy the one-time **Secret** into **WordPress → Settings → Jarist Connector**.
4. Verify `https://site.com/wp-json/jarist/v1/ping`, then approve a fix and check the change.
5. Rotating the key invalidates the old secret immediately.

## 10. Known limits (documented, not hidden)

- Search Console sync requires Google OAuth credentials; until then the UI shows «متصل نیست». When configured, use the «اتصال Search Console» button on the SEO overview.
- WooCommerce product scan requires the WordPress connector (above); until then the products page explains the missing connection.
- Applying SEO/meta fixes and publishing content require the connector; without it the approval explains that publishing is blocked and nothing changes.
- `agent_memories.embedding` stores JSON; add pgvector + an index when vector search is enabled.
- Rank snapshots are populated by GSC sync; the empty state is explicit.
- Media generation (image/video) requires provider keys; uploads and the library work today.
- The PWA stores the API token in localStorage. Before public launch, move to HttpOnly Sanctum cookies + CSRF (the API already issues tokens; this is a client-storage change) and add a strict CSP.

---

## 11. Local WordPress test site (Docker)

Location: `integrations/wp-test`.

```bash
cd integrations/wp-test
docker compose up -d
docker compose run --rm wpcli core install --url="http://127.0.0.1:9400" --title="Jarist Test" --admin_user=admin --admin_password="JaristTest123!" --admin_email=admin@example.com --skip-email
docker compose run --rm wpcli plugin activate jarist-connector
docker compose run --rm wpcli rewrite structure '/%postname%/' --hard
docker compose run --rm wpcli rewrite flush --hard
`

- Site: `http://127.0.0.1:9400`
- Admin: `admin / JaristTest123!`
- Connector secret: `docker compose run --rm wpcli option get jarist_connector_secret`
- Seed issues: `docker compose run --rm -v "C:\Users\mostafa\Desktop\Jarist:/seed" wpcli eval-file /seed/seed.php`
- WooCommerce + 3 products are installed for product SEO tests.
- Local crawler needs `CRAWLER_ALLOW_PRIVATE=true` (already set locally; keep false in production).

Verified E2E:
- Crawl found 13 pages / 79 findings on the seeded site.
- Approving a title fix changed the WordPress title and rollback restored it.
- Product scan returned real WooCommerce products and product fix improved the score.
- Database backup returned a gzip SQL file (37 KB) and was stored locally.

## 12. AI routing (admin-controlled)

Admin navigation → **هوش مصنوعی**:
- **Providerها**: base URL, encrypted key, test connection, ordering.
- **مدل‌ها**: capabilities (text/image/video/embedding/moderation), free/paid flag, prices, context, test model, bulk activate/deactivate/free/paid.
- **مسیریابی مدل‌ها**: purpose → primary model + ordered fallbacks, free-only, per-request cost cap, reorder, test chain.

Routing is server-side only; provider/model names never reach the end-user UI. The gateway tries the primary, then fallbacks, records every attempt in `model_usage`, and enforces the monthly cost cap.

Current verified providers:
- DeepSeek text: OK (chat + content draft)
- NVIDIA embeddings: OK (4096 dimensions)
- OpenRouter text: key valid; **image/video blocked until balance ≥ ** per OpenRouter.

## 13. Payment test evidence (2026-12-05)

- Zarinpal sandbox request returned authority `S000...` with code 100.
- Sandbox payment was completed; callback verified; invoice marked paid; 100 credits granted.
- Card-to-card: payment instructions returned the full Blou card; receipt upload succeeded; admin approval settled the invoice and granted credits.

Remaining inputs:
- Google API key with PageSpeed Insights enabled.
- Google OAuth Client ID/Secret for Search Console.
- OpenRouter balance ≥  for image/video generation.
---

## 14. Milestone 1–5 additions (2026-12-05)

### Core Web Vitals
- PageSpeed API key is optional; if absent or failing, a local Lighthouse run is used (`tools/lighthouse`, Chrome installed).
- Verified on the local WordPress: performance 98, LCP 1.95s, CLS 0, SEO 91, accessibility 100.

### AI media
- Image: OpenRouter `google/gemini-3.1-flash-image` verified.
- Video: OpenRouter async `/api/v1/videos` with `google/gemini-omni-1.2-flash` verified (4s, 360p).
- TTS: OpenRouter `/api/v1/audio/speech` with `google/gemini-2.5-flash-tts` verified (WAV audio).
- Gemini native provider (`gemini-flash-latest`) is in the admin catalog as text fallback.

### Branding
- Logo generation via image gateway, stored in the brand kit.
- Brand kit PDF export via headless Chrome verified (92 KB PDF).

### Web design
- Publish approval creates real WordPress pages through the connector; verified 3 draft pages.

### Workflow engine
- Cron scheduler (`workflows:dispatch` every minute) and event dispatch (`ticket.created`, `payment.paid`) verified.
- New actions: email, SMS, HTTP GET, image generation, content publish, ticket creation, condition; per-step retry.
- Activation requires approval and sets the next run time.

### Admin
- AI cost widget; impersonation action (30-minute token, audited); backups, media jobs, workflow runs resources.
- Model routing still fully admin-controlled (sort, free/paid, fallback, test chain).

### Still external
- Search Console OAuth client (GSC sync). The AI Studio Gemini key cannot authorize Search Console.
- Faraz SMS credentials for real OTP.
- Ad platform accounts for real campaign execution.
---

## 15. Docker full-stack (verified 2026-12-05)

```bash
docker compose up -d --build
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --force
```

- Frontend + reverse proxy: `http://127.0.0.1:8081`
- API through same origin: `http://127.0.0.1:8081/api/v1`
- Admin: `http://127.0.0.1:8081/admin`
- App container (PHP-FPM + Nginx + worker + scheduler): `http://127.0.0.1:8080`
- Postgres 18 and Redis 8 are private containers.

Local Docker env: `backend/.env.docker` (APP_ENV=local so OTP debug code is visible).
Production env: `backend/.env.production` (APP_ENV=production; use real secrets).

Docker fixes applied:
- Postgres 18 volume mount is `/var/lib/postgresql`.
- Runtime config cache moved to entrypoint (build-time cache ignored env).
- ULID morph columns fixed for Sanctum and Spatie permissions (Postgres bigint issue).
- Encrypted card number column changed to text.
- BOM removed from supervisor/nginx configs.
- Frontend container added with Nginx proxy for `/api` and `/admin`.

---

## 16. Admin panel + proxy hardening (verified 2026-12-05)

### Admin control center

The default Filament dashboard was replaced with `ControlCenter` (`/admin/control-center`):

- Brand hero with the Jarist lime/ink palette and a one-click action row.
- KPI row: monthly revenue, users/accounts, active projects, credits sold.
- Alert center: pending receipts, agent approvals, failed runs (24h), open incidents, open invoices, failed jobs.
- Quick links and recent runs/projects tables.
- AI spend for the current month.
- Brand stylesheet (`resources/views/filament/brand-css.blade.php`) forces dark mode, uses Kalameh/Vazirmatn, and styles sidebar, tables, inputs, badges and modals.
- Panel favicon uses `public/logo/jarist-symbol-64.png`.

### Reverse-proxy rules (important)

Filament serves assets outside `/admin`; if they are not proxied the panel renders unstyled and its JS never boots. `phase1-demo/docker/nginx.conf` proxies:

```text
/api/  /admin  /livewire/  /livewire-<hash>  /filament/  /css/  /js/
/fonts/filament/  /storage/  /vendor/
```

Two rules that must not be reverted:

1. Use `proxy_set_header Host $http_host;` so redirects keep the public port (`:8081`).
2. Do **not** send `X-Forwarded-Port` from the edge proxy. Laravel trusts proxies (`bootstrap/app.php`), so an `X-Forwarded-Port: 80` makes Filament redirect to `http://127.0.0.1/admin/...` and loops.

`^~` prefix locations are required so the static-asset regex location does not swallow `/css/filament/...` and `/js/filament/...`.

### Verification

- Admin desktop (1440px) and mobile (390px): no console errors, no horizontal overflow.
- Favicon, sidebar icons and active states render with brand colors.
- Landing (1440px and 390px): no overflow, hub nodes and icons render.
- `docker compose exec -T app php artisan config:clear && docker compose exec -T app php artisan test` → 24 passed / 79 assertions (including the branding suite).

> Important: the app entrypoint caches config at container start. Running tests while config is cached makes PHPUnit use the PostgreSQL connection and `RefreshDatabase` wipes development data. Always run `php artisan config:clear` before tests in Docker (the `DatabaseGuardTest` catches this).

---

## 17. Branding tool (implemented 2026-12-06)

The Brand Studio replaces the one-click mock with a guided advisor.

### Run / verify

```bash
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan config:clear
docker compose exec -T app php artisan test --compact
```

UI: `/app/branding` (select a project first). First run shows the welcome screen; the discovery is autosaved and resumable.

### Key implementation

- Question bank: `backend/config/brand_questions.php` (8 chapters, 57 questions, conditional rules, typed answers).
- Services: `backend/app/Modules/Branding/Services/` — question engine, discovery, advisor, proposals, knowledge profile, book, kit/versioning, logo, import.
- Tables: `brand_discoveries`, `brand_answers`, `brand_proposals`, `brand_kit_versions`, `brand_assets`, `brand_audits`; `brand_kits` extended with `version`, `profile`, `completeness`, `sources`, `approved_by/at`.
- API: `/api/v1/projects/{project}/branding/...` (see `docs/35-BRANDING-TOOL.md`).
- Frontend: `phase1-demo/src/pages/branding/` (welcome, wizard, review, proposals, Brand Room, logo, applications, import).
- Credits: hint 1, analyze 3, proposals 12, finalize 8, logos 20, import URL 3, file 1. Failed actions release the reservation.

### Outputs

- **Brand Book**: 35 sections, HTML + PDF (Chrome); ZIP package includes profile, palette, typography, voice guide, book and logo files.
- **Brand Knowledge Profile**: `GET /branding/{kit}/knowledge-profile`, with provenance per field; synced to `project.brand` for other tools.
- **Versioning**: finalize creates a draft snapshot, approve increments the version and snapshots it; restore creates a new draft from a previous version.
- **Brand QA**: completeness + required-field audit, exposed in the Brand Room.

### Media/logo

- `logo-concepts` generates four stylized concepts through the media gateway and stores variants.
- Images are served through a signed inline route `/api/v1/media/asset/{asset}/inline` (name `media.asset.inline`); do not expose the private storage path.
- Trademark/similarity review remains a human step; the UI shows the warning.

### Known environment limit

PDF export needs Chrome. Native Windows uses `CHROME_PATH`; the minimal Docker image does not include Chrome, so PDF returns `pdf_unavailable` there while HTML/ZIP work.
