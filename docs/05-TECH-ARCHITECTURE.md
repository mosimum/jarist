# Jarist — Technical Architecture

**نسخه:** 2.0  
**مخاطب:** مهندس ارشد، بک‌اند، فرانت‌اند، DevOps، تیم AI  
**پیش‌نیاز:** `02-PRODUCT-PRD.md`، `29-AGENT-WORKSPACES.md`، `31-MODEL-GATEWAY.md`، `04-DESIGN-SYSTEM.md`

---

## ۱. اصول معماری

1. **Modular Monolith اول، میکروسرویس بعد.** تیم کوچک است؛ پیچیدگی توزیع‌شده را زود نخر.
2. **یک هستهٔ مشترک، چند ماژول محصول.** مرزها واضح، اما deploy واحد.
3. **API-first.** فرانت‌اند و ایجنت از یک API مشخص تغذیه می‌شوند.
4. **Tenant isolation از روز اول.** `organization_id` در همه‌جا.
5. **Idempotent jobs.** هر step قابل تکرار بدون اثر جانبی.
6. **Audit by default.** اقدام حساس بدون لاگ ممنوع.
7. **Human-in-the-loop.** اقدام پرریسک بدون approval ممنوع.
8. **Observability.** هر Run قابل trace، هر هزینه قابل نسبت‌دادن.
9. **Platform by extraction.** هسته را از نیاز دو ورک‌اسپیس اول بیرون بکش، نه از پیش.
10. **SEO-first public site.** لندینگ SSR/SSG، اپ SPA/PWA.
11. **Model opacity.** provider/model فقط داخلی است؛ کاربر «ایجنت جاریست» را می‌بیند.
12. **Server-side routing.** انتخاب مدل/fallback/کیفیت در سرور، نه فرانت.

---

## ۲. نمای کلان

```text
                         ┌─────────────────────────────┐
                         │  Public site (Astro/Next)   │
                         │  jarist.ir + /seo + /care   │
                         └──────────────┬──────────────┘
                                        │ CTA / free tools
                         ┌──────────────▼──────────────┐
                         │  App (React + Vite PWA)     │
                         │  app.jarist.ir              │
                         └──────────────┬──────────────┘
                                        │ HTTPS / JSON / SSE
                         ┌──────────────▼──────────────┐
                         │  Laravel API (control plane)│
                         │  auth, org, billing, sites  │
                         │  connectors, artifacts      │
                         └───────┬──────────────┬──────┘
                                 │              │
                    ┌────────────▼───┐   ┌──────▼──────────┐
                    │ Redis queues    │   │ Postgres +      │
                    │ Horizon         │   │ pgvector        │
                    └────────┬───────┘   └──────┬──────────┘
                             │                  │
                    ┌────────▼──────────────────▼──────┐
                    │  Agent service (Python/FastAPI)   │
                    │  planner, tools, memory, evals    │
                    └────────┬──────────────────────────┘
                             │
              ┌──────────────┼───────────────┐
              │              │               │
      ┌───────▼─────┐ ┌──────▼──────┐ ┌─────▼────────┐
      │ WordPress   │ │ GSC / AI    │ │ Payments /   │
      │ connector   │ │ providers   │ │ SMS/Telegram │
      └─────────────┘ └─────────────┘ └──────────────┘
```

---

## ۳. استک پیشنهادی

| لایه | انتخاب | دلیل |
|---|---|---|
| Public site | Astro (یا Next.js) | SEO، سرعت، محتوای فارسی |
| App | React 19 + Vite + TypeScript | PWA، سرعت توسعه، اکوسیستم |
| UI | Tailwind CSS 4 + shadcn/Radix | RTL، accessibility، سرعت |
| State/Data | TanStack Query + React Router | cache، routing |
| Charts | Recharts/Chart.js | ساده و سبک |
| Backend | Laravel 12/13 (پایدار فعلی) | تیم فعلی، Filament، اکوسیستم |
| Admin | Filament | پنل داخلی سریع |
| DB | PostgreSQL 16 + pgvector | JSON، vector، ثبات |
| Cache/Queue | Redis + Horizon | صف، rate limit، cache |
| Realtime | SSE (Laravel) | ساده‌تر از WebSocket |
| Storage | S3-compatible (Arvan/LiOe) | فایل/گزارش/تصویر/ویدیو |
| CDN | ArvanCloud/Cloudflare | تحویل رسانه |
| Media render | FFmpeg + Remotion + GPU worker (اختیاری) | ویدیو/صدا |
| Agent | Python 3.12 + FastAPI + LangGraph/PydanticAI | ابزارهای AI، graph، evals |
| AI Gateway | abstraction داخلی | fallback، cost، rate limit |
| Payments | Zarinpal/Zibal + manual | بازار ایران |
| SMS | Faraz SMS | OTP/هشدار |
| Telegram | Bot API | اعلان/گزارش |
| Observability | Sentry + OpenTelemetry + structured logs | trace |
| CI/CD | GitHub Actions یا GitLab CI | خودکارسازی |
| Infra | Docker Compose روی VPS | کنترل هزینه |

> اگر تیم Python ندارد، فاز اول را با Laravel queues + PrismPHP شروع کن و agent service را در فاز ۲ جدا کن. اما API و مدل داده را طوری طراحی کن که مهاجرت ممکن باشد.

---

## ۴. ساختار ماژولار بک‌اند

```text
backend/
├── app/
│   ├── Core/
│   │   ├── Auth/
│   │   ├── Organizations/
│   │   ├── Projects/
│   │   ├── Sites/
│   │   ├── Billing/
│   │   ├── Credits/
│   │   ├── Plans/            # ۳ پلن + سازندهٔ سفارشی
│   │   ├── Agents/
│   │   ├── Threads/          # گفتگوها و پیام‌ها
│   │   ├── Brand/            # Brand Brain
│   │   ├── Media/            # کتابخانه و jobها
│   │   ├── ModelGateway/     # routing/fallback/opacity
│   │   ├── Approvals/
│   │   ├── Artifacts/
│   │   ├── Notifications/
│   │   ├── Audit/
│   │   └── Support/
│   ├── Modules/
│   │   ├── Branding/
│   │   ├── WebDesign/
│   │   ├── Care/
│   │   ├── Seo/
│   │   ├── Content/
│   │   ├── Marketing/
│   │   └── Workflow/
│   ├── Integrations/
│   │   ├── WordPress/
│   │   ├── GoogleSearchConsole/
│   │   ├── WooCommerce/
│   │   ├── AiProviders/
│   │   ├── MediaProviders/   # image/video/tts/music
│   │   ├── Telegram/
│   │   ├── Sms/
│   │   └── Payments/
│   └── Filament/
├── database/
├── routes/
│   ├── api.php
│   └── webhooks.php
└── tests/
```

**قواعد:**
- ماژول محصول به `Core` وابسته است، نه برعکس.
- `Core` نباید منطق SEO/Care داشته باشد.
- ارتباط بین ماژول‌ها با interface/event، نه فراخوانی مستقیم مدل.
- هر ماژول policy، request، resource و test خودش را دارد.

---

## ۵. فرانت‌اند

```text
frontend/
├── src/
│   ├── app/
│   │   ├── router.tsx
│   │   ├── providers.tsx
│   │   └── shell/
│   ├── features/
│   │   ├── auth/
│   │   ├── onboarding/
│   │   ├── seo/
│   │   ├── care/
│   │   ├── billing/
│   │   ├── agent/
│   │   └── settings/
│   ├── components/ui/
│   ├── lib/
│   │   ├── api/
│   │   ├── sse/
│   │   ├── auth/
│   │   └── format/
│   ├── styles/
│   └── types/
```

**قواعد:**
- هر feature: صفحه، hook، api، types، components.
- Shell مشترک: header، workspace switcher، agent dock، notifications.
- داده با TanStack Query؛ کلیدهای query ثابت.
- SSE برای Run timeline.
- PWA: vite-plugin-pwa.
- Error boundary در سطح feature.
- بدون fetch مستقیم در component.

---

## ۶. Agent Runtime

### ۶.۱ مسئولیت‌ها
- دریافت هدف از API.
- ساخت پلن.
- انتخاب ابزار و بررسی مجوز.
- برآورد هزینه و رزرو اعتبار.
- اجرای stepها با retry/idempotency.
- بررسی نتیجه.
- تولید artifact.
- ثبت trace و هزینه.
- درخواست approval یا handoff.

### ۶.۲ ارتباط با Laravel
- Laravel مالک permission، billing، tenant و audit است.
- Agent service از طریق internal API با service token یا mTLS صحبت می‌کند.
- Agent service مستقیم به DB اصلی write نمی‌کند؛ از API کنترل‌شده.
- Run state در Laravel یا DB مشترک با schema مشخص.

### ۶.۳ حالت ساده‌تر فاز ۱
اگر agent service جدا نبود:
- Laravel Job برای هر step.
- `AgentRunner` سرویس در Laravel.
- ابزارها به‌صورت کلاس‌های PHP با interface.
- LLM call از طریق provider gateway.
- همین مدل داده و manifest را نگه دار تا مهاجرت آسان شود.

### ۶.۴ Threads، Brand و Media
- **Threads:** سرویس مکالمه در Laravel؛ پیام‌ها ذخیره، خلاصه و به Run گره می‌خورند.
- **Brand:** Brand Kit نسخه‌دار؛ هر Run نسخه را در context ثبت می‌کند.
- **Media:** jobهای تولید/ادیت در صف `media`/`render`؛ خروجی در S3 + CDN.
- **Agent service** فقط context و ابزار می‌گیرد؛ مالکیت tenant/billing در Laravel می‌ماند.

### ۶.۵ حالت Ask / Draft / Do / Auto
- Ask: فقط LLM + context؛ بدون ابزار write.
- Draft: ابزار تولید artifact؛ بدون انتشار.
- Do: پلن + approval + ابزار write.
- Auto: job زمان‌بندی‌شده کم‌ریسک + گزارش.

---

## ۷. صف و زمان‌بندی

| Job | صف | زمان |
|---|---|---|
| seo.crawl | heavy | on demand |
| seo.audit | heavy | on demand |
| seo.content.generate | ai | on demand |
| content.image.generate | media | on demand |
| content.video.generate | render | on demand |
| media.render.final | render | on demand |
| media.tts | media | on demand |
| care.heartbeat.process | default | هر ۵ دقیقه |
| care.uptime.check | default | هر ۱ دقیقه |
| care.incident.diagnose | ai | on event |
| billing.usage.settle | default | هر ۵ دقیقه |
| report.generate | heavy | ماهانه/هفتگی |
| notification.send | default | فوری |
| cleanup | low | روزانه |

**قواعد:**
- هر job: `idempotency_key`.
- retry با backoff نمایی، حداکثر ۳.
- dead-letter queue.
- timeout مشخص.
- lease برای جلوگیری از اجرای هم‌زمان.
- rate limit per provider.

---

## ۸. Realtime

- **SSE** برای:
  - Run timeline
  - Incident status
  - Notification badge
- endpoint: `GET /api/v1/runs/{id}/stream`
- heartbeat هر 15s.
- reconnect با `Last-Event-ID`.
- fallback به polling هر ۵ ثانیه.

---

## ۹. چندمستأجری

- `organization_id` در همه جدول‌های tenant-scoped.
- Global scope در Eloquent + policy.
- Object storage prefix: `org/{org_id}/...`.
- صف: job payload شامل `organization_id`.
- Audit: tenant-scoped.
- Admin داخلی: دسترسی cross-tenant با لاگ.
- تست isolation در CI.

**قاعده:** هیچ query بدون scope سازمان در کد محصول نباشد.

---

## ۱۰. احراز هویت

- کاربر: OTP + Sanctum token (PWA).
- ادمین: email/password + 2FA (فاز ۲).
- Internal service: token/mTLS.
- WordPress connector: application password یا HMAC secret.
- Session: 30 روز، revoke در logout.
- Rate limit OTP و login.

---

## ۱۱. API

- Base: `/api/v1`
- JSON envelope:
```json
{ "success": true, "data": {}, "meta": { "request_id": "..." } }
```
- خطا:
```json
{ "success": false, "message": "...", "code": "SEO_AUDIT_FAILED", "errors": {}, "meta": { "request_id": "..." } }
```
- Pagination: cursor برای لیست‌های بزرگ، page برای ساده.
- Idempotency-Key برای POSTهای حساس.
- Rate limit: 60/min user، 10/min OTP.
- Versioning: `/v1`.

جزئیات در `08-INTEGRATIONS-API.md`.

---

## ۱۲. Observability

| مورد | ابزار |
|---|---|
| Error | Sentry |
| Trace | OpenTelemetry |
| Log | structured JSON + correlation_id |
| Metrics | Prometheus/Grafana یا سرویس میزبانی |
| Product analytics | PostHog self-hosted یا معادل |
| Cost | جدول usage_events + داشبورد |
| Uptime | خارجی + داخلی |

**هر Run:** `run_id`, `organization_id`, `workspace`, `thread_id`, `steps`, `tokens`, `cost`, `latency`, `errors`, `approvals`.

**هر Media Job:** `media_job_id`, `type`, `provider`, `queue_wait`, `render_time`, `cost`, `status`, `error`.

**هر Thread:** `thread_id`, `workspace`, `messages`, `tokens`, `cost`, `last_message_at`.

---

## ۱۳. استقرار

### محیط‌ها
- local
- staging
- production

### Docker Compose (نمونه)
```yaml
services:
  app:        # Laravel php-fpm
  web:        # nginx/caddy
  worker:     # horizon
  scheduler:  # schedule:work
  agent:      # FastAPI
  db:         # postgres
  redis:      # redis
  minio:      # S3 (یا سرویس خارجی)
```

### CI/CD
1. lint + static analysis
2. unit/integration tests
3. build frontend
4. build image
5. migrate staging
6. smoke test
7. deploy production (manual approval)
8. migrate + cache clear
9. health check
10. rollback در صورت خطا

### دامنه‌ها
- `jarist.ir` — سایت عمومی
- `app.jarist.ir` — اپ
- `api.jarist.ir` — API
- `admin.jarist.ir` — ادمین
- `cdn.jarist.ir` — asset

---

## ۱۴. مقیاس

### فاز ۱
- یک VPS ۴–۸ vCPU، ۱۶–۳۲GB RAM.
- Postgres مدیریت‌شده یا کانتینر با بکاپ.
- Redis.
- worker جدا.
- CDN برای asset.
- **render worker اختیاری** برای ویدیو (CPU/GPU) یا provider ابری.

### فاز ۲
- جداکردن DB.
- چند worker.
- صف اولویت‌دار.
- read replica در صورت نیاز.
- object storage خارجی.
- **GPU worker / سرویس رندر** برای ویدیو.

### فاز ۳
- agent service autoscale.
- queue partitioning.
- caching layer.
- rate limit توزیع‌شده.
- **autoscale render farm**.

**مهم:** قبل از مقیاس، bottleneck را اندازه بگیر؛ حدس نزن.

---

## ۱۵. بکاپ و بازیابی

- DB: بکاپ روزانه + WAL archiving (در صورت امکان).
- Object storage: versioning.
- Retention: ۳۰ روز روزانه، ۱۲ ماه ماهانه.
- تست restore ماهانه.
- RPO < 24h، RTO < 4h (فاز ۱).

---

## ۱۶. تست

- Unit: سرویس‌ها، policy، ledger.
- Feature: API endpoints.
- Integration: WordPress connector با wp-env.
- E2E: Playwright برای فلوهای اصلی.
- Contract: connector API.
- Security: OWASP، SSRF، authz.
- Performance: k6 برای audit/queue.
- AI evals: golden set برای SEO/Care.

جزئیات در `15-QA-OPERATIONS.md`.

---

## ۱۷. ADRهای اولیه

| ID | تصمیم | دلیل |
|---|---|---|
| ADR-01 | Modular monolith | تیم کوچک، سرعت، مرز واضح |
| ADR-02 | Postgres + pgvector | یک DB برای relational + vector |
| ADR-03 | Laravel control plane | تیم فعلی، Filament، سرعت |
| ADR-04 | Python agent service | اکوسیستم AI، graph، evals |
| ADR-05 | SSE به‌جای WebSocket | سادگی، کافی برای Run timeline |
| ADR-06 | Astro/Next برای public | SEO |
| ADR-07 | S3-compatible storage | مقیاس، جدا از سرور |
| ADR-08 | Product manifest | افزودن محصول بدون بازنویسی |
| ADR-09 | Prepaid credits | کنترل هزینه AI |
| ADR-10 | Staging-first برای تغییرات سایت | ایمنی |

---

## ۱۸. ریسک‌های فنی

| ریسک | کاهش |
|---|---|
| پیچیدگی دو زبان (PHP/Python) | مرز API واضح، Docker، تست contract |
| هزینهٔ AI | credits، سقف، fallback ارزان |
| صف سنگین crawl | محدودیت صفحات، صف جدا، timeout |
| تنوع هاست وردپرس | پلاگین سبک، سازگاری تدریجی |
| realtime قطع | polling fallback |
| چندمستأجری نشت داده | global scope، تست isolation، audit |
| vendor lock-in | provider abstraction |
