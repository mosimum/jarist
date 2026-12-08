# Jarist — Phase 1 MVP Specification

**نسخه:** 2.0  
**دامنه:** Agent OS + ۸ ورک‌اسپیس (تمرکز درآمدی فاز ۱: SEO + Care)  
**مخاطب:** تیم اجرا، QA، طراحی، محصول  
**پیش‌نیاز:** `12-ROADMAP-PHASES.md`، `02-PRODUCT-PRD.md`، `29-AGENT-WORKSPACES.md`

---

## ۱. هدف فاز ۱

یک کاربر جدید بتواند در کمتر از ۱۰ دقیقه سایتش را وصل کند، اولین بررسی را ببیند، یک کار کوچک را با تأیید اجرا کند و برای ادامه، پلن/اعتبار بخرد.

### معیارهای موفقیت
- ۱۰ design partner فعال.
- ۳ مشتری پولی.
- ۵۰ سایت متصل.
- ۲۰ audit موفق.
- ۱۰ مقالهٔ پیش‌نویس.
- ۱۰ incident تشخیص/رفع.
- agent success > 80%.
- handoff < 20%.
- activation > 40%.

---

## ۲. دامنه

### P0 — بدون این‌ها انتشار نمی‌کنیم
- ثبت‌نام/OTP
- سازمان/پروژه/سایت
- Onboarding
- Workspace switcher
- Agent OS: Threads، Brand Brain، Library، Approvals
- Model Gateway: routing/fallback/budget/opacity
- SEO: اتصال WP/GSC، audit، findings، overview
- Care: اتصال پلاگین، health، incident، diagnosis، یک اقدام امن
- Agent dock + approval + run timeline
- کیف پول + اعتبار + یک درگاه + پلن سفارشی (mock/real)
- Model opacity: عدم نمایش provider/model/token به کاربر
- اعلان درون‌اپ
- گزارش PDF پایه
- PWA
- پنل ادمین
- handoff

### P1 — بعد از P0
- keywords
- content plan + brief + draft
- rank
- tickets/chat
- reports کامل
- Telegram
- SMS هشدار
- template گزارش
- Content/Media UI (mock)
- Branding UI (mock)
- Marketing/Web/Workflow UI (mock)

### P2 — در صورت وقت
- مقایسهٔ audit
- bulk approval
- command palette
- dark mode کامل
- export CSV
- real image generation
- real video short-form

### خارج از دامنه
- white-label کامل
- API عمومی
- اپ native
- autonomy کامل
- ویدیوی بلند

---

## ۳. صفحات P0 و P1

| صفحه | اولویت | نقش |
|---|---|---|
| `/` | P0 | لندینگ + ویدیو |
| `/seo` | P0 | صفحهٔ فروش SEO |
| `/care` | P0 | صفحهٔ فروش Care |
| `/signup` | P0 | OTP |
| `/onboarding/*` | P0 | ۴ گام |
| `/app/home` | P0 | صندوق کار |
| `/app/threads` | P0 | تاریخچهٔ گفتگو |
| `/app/brand` | P0 | مغز برند |
| `/app/library` | P1 | کتابخانهٔ خروجی/رسانه |
| `/app/plans/custom` | P0 | سازندهٔ پلن |
| `/app/seo/overview` | P0 | KPI |
| `/app/seo/audit` | P0 | لیست/شروع |
| `/app/seo/audit/:id` | P0 | یافته‌ها |
| `/app/care/overview` | P0 | سلامت |
| `/app/care/health` | P0 | چک‌ها |
| `/app/care/incidents/:id` | P0 | تشخیص/اقدام |
| `/app/approvals` | P0 | تأییدها |
| `/app/runs/:id` | P0 | timeline |
| `/app/wallet` | P0 | اعتبار |
| `/app/invoices` | P1 | فاکتور |
| `/app/settings/*` | P0 | اتصالات/پروفایل |
| `/app/help` | P0 | handoff |
| `/admin/*` | P0 | داخلی |
| `/app/seo/keywords` | P1 | کلمات |
| `/app/seo/content` | P1 | محتوا |
| `/app/care/tickets` | P1 | تیکت |
| `/app/branding/*` | P1 | برندینگ |
| `/app/web-design/*` | P1 | طراحی وب |
| `/app/content/plan` | P1 | تقویم محتوا |
| `/app/content/write` | P1 | ادیتور متن |
| `/app/content/studio/image` | P1 | استودیوی عکس |
| `/app/content/studio/video` | P1 | استودیوی ویدیو |
| `/app/marketing/*` | P1 | مارکتینگ |
| `/app/workflows/*` | P1 | ورک‌فلو |

---

## ۴. User Stories و Acceptance

### US-01 ثبت‌نام
**به عنوان** کاربر جدید  
**می‌خواهم** با شماره موبایل ثبت‌نام کنم  
**تا** وارد شوم.

**Acceptance:**
- OTP ارسال شود.
- کد ۵ رقمی، ۲ دقیقه.
- ۵ تلاش.
- خطای واضح.
- پذیرش قوانین.
- ساخت سازمان.

### US-02 Onboarding
**می‌خواهم** هدفم را انتخاب کنم و سایت را وصل کنم.

**Acceptance:**
- ۴ گام.
- skip.
- اتصال URL یا پلاگین.
- اولین audit/health خودکار.
- رسیدن به اولین یافته < ۳ دقیقه.

### US-03 SEO Audit
**می‌خواهم** سایت را بررسی کنم و بفهمم چه مشکلی دارد.

**Acceptance:**
- شروع با برآورد اعتبار.
- پیشرفت زنده.
- حداقل ۱۰ یافته.
- severity/impact/effort.
- شواهد.
- پیشنهاد اقدام.
- گزارش.

### US-04 Fix Meta
**می‌خواهم** چند عنوان/متا را اصلاح کنم.

**Acceptance:**
- پلن + هزینه.
- approval.
- diff قبل/بعد.
- اجرا در WP.
- verify.
- rollback.

### US-05 Content Brief
**می‌خواهم** برای یک کلمه کلیدی brief بگیرم.

**Acceptance:**
- ساختار.
- کلمات.
- منابع.
- قابل ویرایش.
- تأیید.

### US-06 Draft
**می‌خواهم** پیش‌نویس مقاله بسازم.

**Acceptance:**
- ۸۰۰–۱۲۰۰ کلمه.
- QA score.
- human score.
- ساخت پیش‌نویس WP.
- لینک.

### US-07 Care Health
**می‌خواهم** وضعیت سلامت سایت را ببینم.

**Acceptance:**
- health score.
- WP/PHP/SSL/uptime/backup.
- آخرین sync.
- راهنمای رفع.

### US-08 Incident
**می‌خواهم** علت قطعی را بفهمم و رفع کنم.

**Acceptance:**
- تشخیص با شواهد.
- اقدام پیشنهادی + ریسک.
- approval.
- اجرا.
- verify.
- گزارش.

### US-09 Wallet
**می‌خواهم** اعتبار بخرم.

**Acceptance:**
- مشاهدهٔ موجودی/مصرف.
- بستهٔ اعتبار.
- پرداخت.
- فعال‌سازی.
- فاکتور.

### US-10 Handoff
**می‌خواهم** وقتی گیر کردم کمک انسانی بگیرم.

**Acceptance:**
- دکمه در همه‌جا.
- ticket با context.
- SLA.
- اعلان.

### US-11 Workspace switcher
**می‌خواهم** بین ۸ ورک‌اسپیس جابه‌جا شوم.

**Acceptance:**
- همهٔ ورک‌اسپیس‌ها قابل مشاهده.
- context پروژه/سایت/Brand Kit حفظ شود.
- badge تأیید.
- ورک‌اسپیس قفل‌شده => CTA ارتقا/اعتبار.

### US-12 PWA
**می‌خواهم** اپ را نصب کنم.

**Acceptance:**
- manifest.
- install prompt بعد از ارزش.
- offline shell.
- push.

### US-13 تاریخچهٔ گفتگو
**می‌خواهم** گفتگوهایم را ببینم و ادامه بدهم.

**Acceptance:**
- لیست/جست‌وجو/پین.
- context هر گفتگو.
- Fork/خلاصه.
- export/delete.

### US-14 استودیوی رسانه
**می‌خواهم** با پرامپت عکس/ویدیو بسازم و ادیت کنم.

**Acceptance:**
- پرامپت + هزینه.
- ۴ گزینه.
- ادیت.
- Brand QA.
- کتابخانه/نسخه.

### US-15 پلن سفارشی
**می‌خواهم** مصرفم را تنظیم کنم و قیمت را ببینم.

**Acceptance:**
- ۳ مرحله.
- اعتبار + ظرفیت + پشتیبانی.
- مقایسه با پلن استاندارد.
- ذخیره/پرداخت.

---

## ۵. APIهای لازم

### Core
- `POST /auth/otp/send`
- `POST /auth/otp/verify`
- `GET /me`
- `GET/POST /organizations`
- `GET/POST /projects`
- `GET/POST /sites`
- `POST /sites/{id}/connect`
- `POST /sites/{id}/test`
- `GET /connections`
- `POST /connections/{id}/disconnect`
- `GET /wallet`
- `GET /wallet/ledger`
- `GET /invoices`
- `POST /invoices/{id}/pay`
- `GET /notifications`
- `POST /notifications/{id}/read`
- `GET /approvals`
- `POST /approvals/{id}/approve`
- `POST /approvals/{id}/reject`
- `GET /runs`
- `GET /runs/{id}`
- `GET /runs/{id}/stream`
- `POST /runs/{id}/cancel`
- `POST /help/handoff`

### SEO
- `GET /seo/overview`
- `POST /seo/audits`
- `GET /seo/audits`
- `GET /seo/audits/{id}`
- `GET /seo/findings`
- `POST /seo/findings/{id}/fix`
- `GET/POST /seo/keywords`
- `POST /seo/keywords/research`
- `GET/POST /seo/content`
- `POST /seo/content/{id}/brief`
- `POST /seo/content/{id}/draft`
- `POST /seo/content/{id}/publish-draft`
- `GET /seo/rank`
- `GET /seo/reports`

### Care
- `GET /care/overview`
- `GET /care/health`
- `GET /care/incidents`
- `GET /care/incidents/{id}`
- `POST /care/incidents/{id}/diagnose`
- `POST /care/incidents/{id}/action`
- `GET/POST /care/tickets`
- `POST /care/tickets/{id}/messages`
- `GET /care/reports`
- `POST /care/emergency`

---

## ۶. موجودیت‌های دادهٔ لازم

- users, organizations, memberships
- projects, sites, connections
- products, plans, subscriptions
- credit_ledger, credit_reservations, usage_events
- invoices, payments
- agent_runs, run_steps, tool_calls, approvals, artifacts
- seo_audits, seo_findings, keywords, content_items, rank_snapshots, gsc_metrics
- care_checks, care_incidents, care_actions, service_logs
- tickets, ticket_messages
- notifications, audit_logs

---

## ۷. Agent Tools فاز ۱

| Tool | محصول | Risk | Approval |
|---|---|---|---|
| `site.inspect` | core | low | no |
| `wp.get_pages` | seo | low | no |
| `wp.update_meta` | seo | medium | yes |
| `crawl.site` | seo | low | no |
| `seo.analyze` | seo | low | no |
| `gsc.fetch` | seo | low | no |
| `keyword.research` | seo | low | no |
| `content.brief` | seo | low | no |
| `content.draft` | seo | low | no |
| `wp.create_draft` | seo | medium | yes |
| `care.health_check` | care | low | no |
| `care.diagnose` | care | low | no |
| `wp.clear_cache` | care | low | optional |
| `wp.backup` | care | medium | yes |
| `wp.update_plugin` | care | high | yes |
| `care.verify` | care | low | no |
| `report.generate` | core | low | no |
| `handoff.create` | core | low | no |
| `thread.create` | core | low | no |
| `brand.get` | core | low | no |
| `brand.update` | core | medium | yes |
| `media.image.generate` | content | low | no |
| `media.image.edit` | content | low | no |
| `media.video.generate` | content | medium | yes |
| `media.video.edit` | content | medium | yes |
| `media.tts` | content | low | no |
| `plan.quote` | core | low | no |

---

## ۸. Integrations فاز ۱

- WordPress plugin (health + SEO + draft + safe actions)
- GSC
- AI provider + fallback
- Media provider (image; video later) + Mock
- Zarinpal/Zibal
- Faraz SMS (OTP)
- Telegram (اعلان)
- S3 + CDN
- Sentry

---

## ۹. دادهٔ دمو

- سازمان: «فروشگاه نمونه»
- پروژه: «لوازم خانگی»
- سایت: `demo.jarist.test`
- ۱۲ finding
- ۱۰ keyword
- ۲ content item
- ۲ incident
- ۳ approval
- ۲ run
- ۱ فاکتور
- ۲ ticket
- ۱ Brand Kit
- ۱ thread با ۶ پیام
- ۱۲ media asset (عکس)
- ۱ ویدیوی کوتاه (mock)
- ۱ پلن سفارشی

---

## ۱۰. Non-Functional

| مورد | هدف |
|---|---|
| LCP لندینگ | < 2.5s |
| API p95 | < 500ms |
| Audit 100 صفحه | < 5 min |
| Uptime | 99.5% |
| Backup | روزانه |
| RPO/RTO | 24h / 4h |
| Accessibility | WCAG AA |
| RTL | کامل |
| PWA | نصب‌پذیر |

---

## ۱۱. Test Plan

- Unit: ledger، policy، audit rules.
- Feature: همه endpointها.
- Integration: WP plugin با wp-env.
- E2E: signup → connect → audit → fix → report.
- Care E2E: connect → incident → action → verify.
- Media E2E: prompt → generate → edit → library.
- Plan E2E: custom builder → compare → checkout.
- Threads E2E: create → message → run → fork.
- Security: authz، isolation، SSRF.
- Performance: audit/queue/render.
- AI eval: ۱۰ تسک SEO + ۱۰ Care + ۱۰ Content/Media.

---

## ۱۲. Demo Script (برای نمایش)

1. لندینگ: ویدیو + CTA.
2. ثبت‌نام با شماره دمو.
3. Onboarding: انتخاب «هر دو» + اتصال سایت دمو.
4. Home: «۳ کار مهم».
5. SEO: audit در حال اجرا → ۱۲ یافته.
6. انتخاب ۵ عنوان → approval → اجرا → diff → verify.
7. Agent dock: «چرا رتبه افت کرده؟» → پاسخ با داده.
8. Care: هشدار downtime → diagnosis → clear cache → verify.
9. Wallet: مصرف و اعتبار.
10. Report: PDF.
11. Content: یک عکس + یک ویدیوی کوتاه (mock).
12. Branding: Brand Kit + لوگو.
13. Plan Builder: انتخاب اعتبار + مقایسه.
14. Cross-sell: پیشنهاد پلن.
15. Handoff: دکمه کمک.

---

## ۱۳. Milestones

| هفته | تحویل |
|---|---|
| ۰–۲ | Agent OS UI: shell، threads، brand، library |
| ۳–۴ | SEO UI + Pricing/Plan Builder |
| ۵–۶ | Content/Media UI (mock) + Branding UI |
| ۷ | auth/org/project/site |
| ۸ | onboarding + connector skeleton |
| ۹ | SEO crawl/audit |
| ۱۰ | findings + UI |
| ۱۱ | content brief/draft |
| ۱۲ | WP draft + meta |
| ۱۳ | Care plugin + health |
| ۱۴ | incident + diagnosis |
| ۱۵ | safe action + approval |
| ۱۶ | wallet + payment |
| ۱۷ | reports + PWA |
| ۱۸ | beta + QA |

---

## ۱۴. Definition of Done

- [ ] همه P0ها کار می‌کنند.
- [ ] E2E پاس.
- [ ] امنیت پایه.
- [ ] RTL/موبایل.
- [ ] PWA.
- [ ] گزارش.
- [ ] ۱۰ design partner تأیید.
- [ ] مستندات API.
- [ ] runbook.
- [ ] آموزش تیم پشتیبانی.
