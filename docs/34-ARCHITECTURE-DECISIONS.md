# 34 — Architecture Decisions (as built)

**Version:** 1.0  
**Date:** 2026-12-05  
**Status:** Accepted for Phase 1; module extraction scheduled for Phase 6.

This document resolves the conflict between `docs/23-IMPLEMENTATION-STRUCTURE.md` (target modular monolith) and the code that actually shipped. It records what is true today, why, and the exact migration path so no one has to guess.

---

## 1. Current backend structure

The backend is a **layered monolith with extracted tool modules**:

```text
backend/app/
├── Http/Controllers/Api/V1/   # one controller per tool/domain
├── Http/Requests/             # validation
├── Http/Middleware/            # tenant scope, request id, feature flags
├── Models/                     # ULID Eloquent models
├── Modules/
│   ├── Seo/Services/
│   ├── Optimize/Services/
│   ├── Care/Services/
│   ├── Billing/Services/
│   ├── Content/Services/
│   ├── Branding/Services/
│   ├── WebDesign/Services/
│   ├── Marketing/Services/
│   └── Workflow/Services/
├── Services/                   # shared platform: AI, SMS, media, settings, crawler, WP connector, credits, audit, OTP, agent orchestration
├── Jobs/
├── Enums/
├── Support/
└── Filament/                   # admin panel (resources, pages, widgets)
```

**Decision:** keep this structure for Phase 1. All behaviour is covered by feature tests and the API contract in `docs/32-API-CONTRACT.md`; a big-bang move would add risk without changing user-visible value.

**Consequences:**

- Fast delivery and simple debugging; one `Services` namespace.
- Module boundaries are enforced by naming and code review, not the filesystem.
- Long-term maintenance cost grows as the number of tools grows.

## 2. Target structure (Phase 6)

```text
backend/app/
├── Core/                       # tenancy, users, projects, credits, audit
├── Billing/                    # invoices, payments, gateways
├── Agent/                      # runs, approvals, threads, tools
├── Modules/
│   ├── Seo/
│   ├── Optimize/
│   ├── Care/
│   ├── Content/
│   ├── Branding/
│   ├── WebDesign/
│   ├── Marketing/
│   └── Workflow/
```

Each module owns its controllers, requests, services, jobs, policies and tests. `Core` is the only shared dependency; modules talk to each other through events or explicit contracts, never by reaching into another module's internals.

### Migration rules (no behaviour change)

1. Create the module folder and move files with `git mv` (one module per commit).
2. Update namespaces and imports; keep class names unchanged.
3. Run the full test suite plus the module's E2E smoke after each move.
4. Register module service providers in `bootstrap/providers.php`.
5. Delete the old `app/Services/<Module>*` files only after the suite is green.
6. Never mix a move commit with a behaviour change.

Order: **SEO → Optimize → Care → Billing/Core → Agent → remaining tools**. SEO/Optimize/Care first because they are the Phase 1 revenue path.

### Progress

- **SEO (done, 2026-12-05):** `SeoAuditService`, `GscService`, `KeywordService` and `IndexNowService` moved to `app/Modules/Seo/Services`.
- **Optimize (done):** `OptimizeService`, `PageSpeedService` moved to `app/Modules/Optimize/Services`.
- **Care (done):** `CareService`, `SiteHealthService` moved to `app/Modules/Care/Services`.
- **Billing (done):** `InvoiceService`, `PaymentService`, `ReceiptService`, `ZarinpalService` moved to `app/Modules/Billing/Services`.
- **Tool studios (done):** `ContentService`, `BrandingService`, `WebDesignService`, `MarketingService`, `WorkflowService` moved to their modules.
- **Shared platform (intentional):** `CrawlerService`, `HtmlAnalyzer`, `SettingsService`, `NotificationService`, `SmsService`, `MediaGenerationService`, `ModelGatewayService`, `WordPressConnectorService`, `CreditService`, `AuditLogService`, `OtpService`, `AccountProvisioningService`, `AgentRunService`, `ApprovalService`, `KnowledgeService`, `CompetitorService` stay in `app/Services` because every module depends on them. They can move to `Core`/`Agent` in a later pass.
- **Next:** extract `Core` and `Agent`, then the frontend feature folders + TanStack Query.

All moves were verified with `composer dump-autoload`, PHP lint, the full test suite (17 passed / 44 assertions), and container resolution of every affected controller.

## 3. Frontend structure

Today:

```text
phase1-demo/
├── src/pages/        # route-level screens
├── src/components/   # shell, cards, agent, public site
├── src/context/      # auth, project, demo, agent
├── src/hooks/        # useApi and feature hooks
└── src/lib/          # api client, formatters
```

**Decision:** keep `phase1-demo/` for now; it is the runnable Phase 1 demo and is wired to the real API. Route-level code splitting and lazy loading are in place, so the bundle no longer ships every page at once.

Phase 6 work:

1. Rename `phase1-demo/` → `app/` and update Docker, scripts and docs.
2. Reorganize `src/pages` into `src/features/<tool>/` (page + hooks + components + tests).
3. Replace ad-hoc `useApi` calls with TanStack Query for caching, retries and invalidation.
4. Generate a typed client from the OpenAPI description and keep it in sync in CI.
5. Keep the design-token CSS file as the single styling source.

## 4. Auth transport

The SPA currently sends `Authorization: Bearer <token>` (Sanctum personal access token) and stores it in `localStorage`. This is acceptable for the Phase 1 same-origin deployment, but it is not the long-term choice.

Phase 6: switch to Sanctum SPA cookies (`HttpOnly`, `SameSite=Lax`, CSRF cookie) so tokens are not readable by JavaScript, and keep Bearer tokens only for the WordPress connector and server-to-server calls.

## 5. Runtime topology

```text
browser
  └─ web (Nginx, :8081)  → SPA + reverse proxy (/api, /admin, /livewire, /filament, /css, /js, /fonts/filament, /storage, /vendor)
       └─ app (PHP-FPM + Nginx :8080, queue worker, scheduler)
            ├─ db (PostgreSQL 18)
            └─ redis (Redis 8: cache, session, queue)
```

- Build-time `config:cache` is banned; caching happens in `docker/entrypoint.sh` at runtime.
- `X-Forwarded-Port` must **not** be set by the edge proxy: the request `Host` already carries the public port, and forcing the container port breaks Filament redirects.
- Filament assets live outside `/admin`; every asset prefix must be proxied or the admin renders unstyled.

## 6. What is intentionally not done yet

- Horizon / Octane / FrankenPHP: optional performance work, not required for Phase 1 traffic.
- Extracting the AI media worker into Python: only if media volume justifies it; Laravel queues are sufficient now.
- Multi-region deployment, blue/green: Phase 7.

---

## Decision log entry

| ID | Decision | Date | Status |
|---|---|---|---|
| D-60 | Phase 1 keeps the layered monolith; module extraction happens per-module in Phase 6 with tests after each move. | 2026-12-05 | Accepted (SEO module migrated) |
| D-61 | `phase1-demo` stays until the rename step in Phase 6; the runnable demo is the source of truth for UI. | 2026-12-05 | Accepted |
| D-62 | Bearer tokens in `localStorage` are temporary; Sanctum HttpOnly cookies are the Phase 6 target. | 2026-12-05 | Accepted |
