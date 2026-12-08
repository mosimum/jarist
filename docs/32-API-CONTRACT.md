# Jarist API Contract (v1)

**Base:** `https://jarist.ir/api/v1` (local: `http://127.0.0.1:8000/api/v1`)

**Auth:** Bearer token from `POST /auth/otp/verify` (`data.token`). All protected routes require `Authorization: Bearer <token>`.

**Envelope**

```json
{ "data": {}, "meta": { "request_id": "uuid", "pagination": {} }, "errors": [] }
```

Errors: `{ field, code, message }` with Persian `message` and `meta.request_id` for support.

---

## Auth

| Method | Path | Body | Notes |
|---|---|---|---|
| POST | `/auth/otp/send` | `{phone}` | Rate limited 3/10min per phone and IP. `debug_code` only in local. |
| POST | `/auth/otp/verify` | `{phone, code}` | Returns `{user, token}`. Creates user + personal organization + 100 trial credits. |
| GET | `/auth/me` | — | Current user + organizations. |
| PATCH | `/auth/profile` | `{name?, email?, locale?}` | |
| POST | `/auth/onboarding` | `{project_name, organization_name?, project_type?, site_url?, ...}` | Creates first project (+ optional site). |
| POST | `/auth/logout` | — | Revokes current token. |
| POST | `/auth/logout-all` | — | Revokes all tokens. |

## Core

| Method | Path | Notes |
|---|---|---|
| GET | `/dashboard?project_id=` | Credits, usage, runs, approvals, activity. |
| GET/POST | `/projects` | List/create. |
| GET/PATCH/DELETE | `/projects/{project}` | Show/update/archive. |
| GET/POST | `/projects/{project}/sites` | List/create sites. |
| POST | `/projects/{project}/sites/{site}/verify` | Live HTTP probe (SSRF-protected). |
| GET | `/projects/{project}/sites/{site}/connector` | Rotate connector secret. |

## SEO (`/projects/{project}/seo`)

| Method | Path | Notes |
|---|---|---|
| GET | `/overview` | Score, findings, keywords, GSC status. |
| GET | `/audits`, `/audits/{audit}` | Audit history/detail. |
| POST | `/audits/run` | Real crawl (agent run, credits). |
| GET | `/findings?status=&severity=` | Findings with evidence. |
| POST | `/findings/{finding}/fix` | Creates approval with proposed change. |
| POST | `/findings/{finding}/ignore` | |
| GET | `/keywords`, POST `/keywords/discover` | Real discovery from crawl + GSC. |
| GET/POST | `/competitors`, POST `/competitors/{competitor}/analyze` | Real crawl of competitor. |
| GET | `/rank`, `/reports`, `/content` | |
| GET | `/gsc`; POST `/gsc/connect`, `/gsc/{property}/sync` | OAuth tokens required. |

## Optimize (`/projects/{project}/optimize`)

`GET /overview`, `POST /audits`, `GET /checks`, `GET /issues`, `GET /products`, `GET /monitor`.

## Care (`/projects/{project}/care`)

`GET /overview`, `POST /checks`, `GET /checks`, `GET /incidents`, `GET /incidents/{incident}`,
`POST /incidents/{incident}/resolve` (approval), tickets CRUD + reply.

## Content

`GET/POST /content/items`, `GET/PATCH /content/items/{item}`, `POST /content/items/{item}/publish` (approval),
`GET/POST /content/calendar`.

## Branding

`GET /projects/{project}/branding`, `POST /projects/{project}/branding/generate`, `PATCH /projects/{project}/branding/{kit}`.

## Web design

`GET/POST /projects/{project}/web-projects`, `GET /projects/{project}/web-projects/{webProject}`,
`PATCH /projects/{project}/web-projects/{webProject}/pages/{page}`.

## Marketing

`GET/POST /projects/{project}/campaigns`, `GET/PATCH /campaigns/{campaign}`,
`POST /campaigns/{campaign}/metrics`, `GET /campaigns/{campaign}/report`.

## Workflow

`GET /workflow/templates`, `GET/POST /workflows`, `GET/PATCH /workflows/{workflow}`,
`POST /workflows/{workflow}/activate` (approval), `POST /workflows/{workflow}/run` (`dry_run`), `GET /workflows/{workflow}/runs`.

## Agent

| Method | Path | Notes |
|---|---|---|
| GET/POST | `/threads` | Filter `project_id`, `workspace`, `archived`. |
| GET/PATCH/DELETE | `/threads/{thread}` | Messages + runs on show. |
| POST | `/threads/{thread}/messages` | Creates run; sync in local, queued in prod. |
| GET | `/runs`, `/runs/{run}` | Steps, artifacts, approvals. |
| POST | `/runs/{run}/cancel` | |
| GET | `/approvals?status=pending|all` | |
| POST | `/approvals/{approval}/approve|reject` | Executes WordPress fix/content publish when connected. |

## Wallet & payments

| Method | Path | Notes |
|---|---|---|
| GET | `/wallet` | Balance, plan, usage, cards, gateway availability. |
| GET | `/wallet/ledger`, `/wallet/receipts` | |
| POST | `/wallet/topup` | Creates invoice `{amount_toman, credits}`. |
| POST | `/wallet/subscribe` | `{plan_key}` → invoice. |
| GET | `/invoices`, `/invoices/{invoice}` | |
| POST | `/invoices/{invoice}/pay` | Zarinpal v4 request (Rial). |
| POST | `/invoices/{invoice}/receipt` | Multipart `file`, `claimed_amount_toman`, `reference`. |
| GET | `/payments/zarinpal/callback` | Public; verifies and redirects. |

## Media

`GET/POST /media`, `GET/DELETE /media/{asset}`, signed `GET /media/asset/{asset}/download`.

## Notifications

`GET /notifications`, `GET /notifications/unread-count`,
`POST /notifications/{notification}/read`, `POST /notifications/read-all`.

---

## Security notes

- Every project route is scoped to the authenticated organization; cross-tenant access returns 404.
- OTP is hashed (Argon2id), 2-minute TTL, 5 attempts, rate limited.
- Payment amounts come from the database; callbacks are verified and idempotent.
- Crawler blocks private/loopback/link-local IPs, pins DNS, limits redirect/size/time.
- Uploads: MIME allowlist, size cap, private storage, signed download URLs.
- Admin panel is separate at `/admin`, requires `is_admin` + active status, 2FA recommended.

---

## Addendum — SEO/Optimize/Care extras (2026-12-05)

- GET /projects/{p}/seo/changes — applied changes with before/after.
- POST /projects/{p}/seo/changes/{change}/rollback — restore previous value through the connector.
- POST /projects/{p}/seo/indexnow — submit sitemap/audit URLs to IndexNow.
- POST /projects/{p}/optimize/pagespeed — PageSpeed Insights + CrUX (requires Google API key in admin settings).
- GET /projects/{p}/optimize/products / POST /products/{product}/fix — real WooCommerce scan and product fix approval.
- GET/POST /projects/{p}/care/backups — create/download a real database backup through the connector.
- GET /invoices/{invoice}/payment-instructions — full card-to-card details for that invoice.
- POST /media/generate — image/video generation through the model gateway (provider balance required).

### AI gateway (admin only)
- Providers: encrypted key, base URL, test connection.
- Models: capabilities, free/paid, prices, context, activate/deactivate, test.
- Routing rules: purpose, primary + ordered fallbacks, sort, free-only, cost cap, test chain.