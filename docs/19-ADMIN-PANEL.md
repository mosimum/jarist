# Jarist — Admin Panel (Internal Console)

**نسخه:** 1.0  
**مخاطب:** تیم داخلی، محصول، بک‌اند، طراحی، پشتیبانی، مالی، امنیت  
**پیش‌نیاز:** `02-PRODUCT-PRD.md`، `07-AGENT-SYSTEM.md`، `09-BILLING-PRICING.md`

---

## ۱. هدف

پنل مدیریت جاریست یک «مرکز کنترل» کامل است برای:

- مدیریت مشتریان، سازمان‌ها، پروژه‌ها و سایت‌ها
- مدیریت محصولات، پلن‌ها، اعتبار و پرداخت‌ها
- مدیریت Providerها، مدل‌ها، نقش‌ها و fallback
- مشاهده و مداخله در Runها و ایجنت‌ها
- پایش سلامت سیستم، صف، هزینه، خطا
- پشتیبانی، تیکت و handoff
- امنیت، audit، feature flag، maintenance
- گزارش‌های کسب‌وکار و عملیات

**اصل:** هر چیزی که در محصول اتفاق می‌افتد باید در پنل ادمین قابل مشاهده، قابل ردیابی و قابل مداخله باشد.

---

## ۲. نقش‌های داخلی

| نقش | دسترسی |
|---|---|
| **Super Admin** | همه‌چیز، تنظیمات حساس، kill switch |
| **Ops Admin** | tenantها، سایت‌ها، Runها، صف، feature flag |
| **Support Agent** | تیکت‌ها، مشاهدهٔ محدود tenant، handoff، پاسخ |
| **Finance** | فاکتور، پرداخت، اعتبار، refund، گزارش مالی |
| **AI Ops** | providerها، مدل‌ها، نقش‌ها، تست، هزینه، eval |
| **Security** | audit، incidents، دسترسی، secrets rotation |
| **Content Moderator** | محتوای تولیدشده، گزارش‌ها، abuse |
| **Read-only** | مشاهده بدون تغییر |

**قواعد:**
- Least privilege.
- 2FA برای Super Admin/Finance/Security.
- Impersonation فقط با دلیل و audit.
- هیچ نقش داخلی بدون log عمل نمی‌کند.

---

## ۳. ناوبری پنل

```text
Dashboard
├── Organizations
│   ├── List
│   ├── Detail
│   ├── Members
│   ├── Projects
│   ├── Sites
│   ├── Subscriptions
│   ├── Credits
│   ├── Invoices
│   └── Audit
├── Users
├── Projects / Sites
├── Products & Plans
├── Billing
│   ├── Invoices
│   ├── Payments
│   ├── Credits
│   ├── Coupons
│   └── Reconciliation
├── Agents
│   ├── Runs
│   ├── Run Inspector
│   ├── Approvals
│   ├── Tools
│   ├── Evals
│   └── Kill Switches
├── AI Providers
│   ├── Providers
│   ├── Models
│   ├── Roles & Fallbacks
│   ├── Test Lab
│   ├── Budgets
│   └── Usage
├── Integrations
│   ├── WordPress
│   ├── GSC
│   ├── WooCommerce
│   ├── Telegram
│   ├── SMS
│   └── Payments
├── Monitoring
│   ├── System Health
│   ├── Queue
│   ├── API
│   ├── Errors
│   ├── SLO
│   └── Incidents
├── Support
│   ├── Tickets
│   ├── Handoffs
│   ├── Canned Responses
│   └── SLA
├── Content
│   ├── Generated
│   ├── Reports
│   ├── Abuse
│   └── Moderation
├── Feature Flags
├── Settings
│   ├── General
│   ├── Auth & Security
│   ├── AI
│   ├── Billing
│   ├── Notifications
│   ├── Connectors
│   ├── Agent Permissions
│   ├── SEO Defaults
│   ├── Care Thresholds
│   ├── Storage & Retention
│   ├── Legal
│   └── Maintenance
├── Audit Log
└── Reports
```

---

## ۴. Dashboard

### ۴.۱ ویجت‌ها
- MRR/ARR + رشد
- تعداد سازمان/کاربر/سایت فعال
- Runهای امروز: موفق/خطا/در انتظار
- صف: depth, wait time, failed
- Provider health
- Incidentهای باز
- هزینهٔ AI امروز/ماه
- اعتبار فروخته‌شده/مصرف‌شده
- تیکت‌های باز/SLA
- هشدارهای امنیتی

### ۴.۲ فیلترها
- بازهٔ زمانی
- محصول
- پلن
- provider
- severity

### ۴.۳ اقدامات سریع
- Kill switch
- Maintenance mode
- پاک‌سازی کش
- اجرای مجدد job
- اطلاع‌رسانی

---

## ۵. سازمان‌ها (Tenants)

### ۵.۱ لیست
- نام، owner، پلن، ورک‌اسپیس‌های فعال، تعداد سایت، اعتبار، MRR، وضعیت، آخرین فعالیت.
- جست‌وجو/فیلتر/export.
- نشان‌گر ریسک (پرداخت، abuse، خطا).

### ۵.۲ جزئیات
**Tabs:**
1. Overview: اطلاعات، پلن، مصرف، سلامت.
2. Members: نقش‌ها، دعوت، حذف.
3. Projects/Sites: اتصال، سلامت، آخرین sync.
4. Subscriptions: محصول، پلن، دوره، وضعیت.
5. Credits: موجودی، ledger، رزرو.
6. Invoices/Payments.
7. Runs: آخرین اجراها + خطا.
8. Tickets.
9. Audit.
10. Notes داخلی.

### ۵.۳ اقدامات
- تغییر پلن (با audit).
- افزودن اعتبار (دلیل).
- refund.
- reset OTP.
- suspend/reactivate.
- impersonate (با دلیل + مدت + audit).
- حذف داده (با تأیید دوگانه).

---

## ۶. کاربران

- لیست: نام، شماره، سازمان‌ها، نقش، آخرین ورود، وضعیت.
- جزئیات: sessions، memberships، activity، tickets.
- اقدامات: reset OTP، block، change role، delete.
- جست‌وجو با phone/email.
- PII masking برای نقش‌های غیرمجاز.

---

## ۷. پروژه‌ها و سایت‌ها

### ۷.۱ پروژه
- نام، صنعت، مخاطب، اهداف، برند.
- سایت‌ها.
- حافظهٔ ایجنت.
- Runs.

### ۷.۲ سایت
- URL، platform، status، health.
- Connections: WP/GSC/Woo.
- آخرین sync/heartbeat.
- Audit findings.
- Incidents.
- Actions: test connection، disconnect، force sync، reinstall plugin.

---

## ۸. ورک‌اسپیس‌ها و پلن‌ها

- CRUD ورک‌اسپیس (Branding/Web/Care/SEO/Content/Marketing/Workflow).
- Manifest: nav، features، permissions، status.
- Plans: ۳ پلن استاندارد + سازندهٔ سفارشی.
- Credits: بسته‌ها، نرخ، rollover.
- Entitlements.
- Grandfathering.
- Coupons.
- Feature flag per product.

**قاعده:** تغییر قیمت/پلن فقط با audit و اطلاع‌رسانی.

---

## ۹. Billing

### ۹.۱ فاکتورها
- لیست/فیلتر/export.
- جزئیات: اقلام، مالیات، وضعیت.
- PDF.
- Mark paid/void.
- ارسال مجدد.

### ۹.۲ پرداخت‌ها
- Provider، reference، status.
- Verify دستی.
- Refund.
- Reconciliation با درگاه.

### ۹.۳ اعتبار
- Ledger هر سازمان.
- Grant/Adjust با دلیل.
- Expire.
- Reserveهای باز.
- هشدار سوءاستفاده.

### ۹.۴ Coupon
- درصد/مبلغ.
- سقف.
- تاریخ.
- محدودیت محصول/پلن.
- استفاده.

### ۹.۵ Dunning
- لیست past_due.
- ارسال یادآوری.
- grace.
- suspend.

### ۹.۶ پلن‌ها و سازندهٔ سفارشی
- ۳ پلن استاندارد: قیمت، اعتبار، ظرفیت، وضعیت.
- پلن سفارشی: quoteها، config، وضعیت.
- مقایسهٔ quote با پلن استاندارد.
- تبدیل quote به subscription.
- Audit تغییر قیمت.

### ۹.۷ بسته‌های اعتبار
- بسته‌ها، نرخ، تخفیف حجمی.
- Auto-top-up per tenant.
- مصرف/بدهی.
- Expiry.
- هشدار نرخ غیرعادی.

---

## ۱۰. Agents / Runs

### ۱۰.۱ Run List
- ID، سازمان، محصول، agent، goal، status، cost، duration، created.
- فیلتر: status/product/agent/date/error.
- Bulk: cancel/retry.

### ۱۰.۲ Run Inspector
**Tabs:**
1. Summary: goal، plan، status، cost.
2. Timeline: stepها، latency، tokens، cost.
3. Tool Calls: arguments/result/error.
4. Approvals: تصمیم، کاربر، زمان.
5. Artifacts: فایل‌ها.
6. Logs: structured.
7. Prompt/Model: نسخه، مدل، tokens.
8. Errors: stack/context.
9. Audit: تغییرات.

**اقدامات:**
- Retry step.
- Cancel.
- Re-run.
- Force fail.
- Kill switch.
- Handoff.

### ۱۰.۳ Approvals
- لیست pending/expired.
- تصمیم داخلی (در صورت نیاز).
- Audit.

### ۱۰.۴ Tools
- Manifestها.
- فعال/غیرفعال per product/tenant.
- Risk level.
- Permission.

### ۱۰.۵ Evals
- Golden set.
- اجرا.
- نتیجه/رگرسیون.
- مقایسه مدل/پرامپت.

### ۱۰.۶ Kill Switch
- Global.
- Per product.
- Per provider.
- Per tenant.
- Per run.

### ۱۰.۷ Threads
- لیست گفتگوها: org/workspace/user/messages/last.
- جست‌وجو/فیلتر.
- مشاهدهٔ پیام‌ها/پلن/اجرا/تأیید.
- Export/Delete با audit.
- Retention.

### ۱۰.۸ Media Jobs
- لیست jobها: type/provider/status/cost/duration.
- Retry/Cancel/Refund.
- Moderation queue.
- خطاها.
- هزینه per provider.
- Storage usage.

### ۱۰.۹ Brand Kits
- لیست Brand Kitها.
- نسخه‌ها.
- دارایی‌های متأثر.
- Audit تغییر.
- Export.

---

## ۱۱. AI Providers

جزئیات کامل در `20-PROVIDERS-MODELS.md`.

> **این بخش فقط داخلی است.** کاربر نهایی نه provider را می‌بیند، نه model را. انتخاب/fallback/کیفیت در سرور انجام می‌شود و UI کاربر فقط «ایجنت جاریست» + حالت سریع/استاندارد/دقیق است.

### ۱۱.۱ لیست Provider
- نام، status، latency، error rate، quota، last test.
- Connect/disconnect.
- Key write-only.
- Test.

### ۱۱.۲ Models
- Provider/model، type، context، cost، capabilities، free، status.
- Refresh از provider.
- فعال/غیرفعال.
- Test.
- Score.

### ۱۱.۳ Roles & Fallbacks
- ۷ نقش: planner, researcher, writer, humanizer, editor, seo, care.
- ۵ fallback per role.
- Circuit breaker.
- Budget.

### ۱۱.۴ Test Lab
- Prompt دلخواه.
- انتخاب provider/model.
- اجرا.
- latency/tokens/cost/quality.
- تاریخچه.

### ۱۱.۵ Usage
- per provider/model/tenant/day.
- cost.
- error.
- rate limit.

---

## ۱۲. Integrations

### ۱۲.۱ WordPress
- نسخه‌ها، سازگاری، خطاها.
- سایت‌های متصل.
- endpoint health.
- نسخهٔ پلاگین.
- rollout.

### ۱۲.۲ GSC
- OAuth client.
- property.
- quota.
- errors.

### ۱۲.۳ WooCommerce
- اتصال.
- webhook.
- sync.

### ۱۲.۴ Telegram/SMS
- bot/line.
- test.
- delivery.
- cost.

### ۱۲.۵ Payments
- merchant.
- callback.
- sandbox/live.
- reconciliation.

---

## ۱۳. Monitoring

جزئیات کامل در `21-MONITORING-OBSERVABILITY.md`.

### ۱۳.۱ System Health
- API، DB، Redis، storage، queue، scheduler، agent service.
- uptime، latency، error.

### ۱۳.۲ Queue
- depth، wait، failed، retry.
- per queue.
- pause/resume.

### ۱۳.۳ API
- p50/p95/p99.
- error rate.
- top endpoints.
- rate limit.

### ۱۳.۴ Errors
- Sentry issues.
- گروه‌بندی.
- assign.
- resolve.

### ۱۳.۵ SLO
- availability.
- latency.
- error budget.
- burn rate.

### ۱۳.۶ Incidents
- ایجاد/به‌روزرسانی.
- severity.
- timeline.
- postmortem.
- اطلاع‌رسانی.

---

## ۱۴. Support

- Tickets: list/detail/assign/priority/status.
- Handoffs: context، SLA.
- Canned responses.
- Internal notes.
- Customer history.
- Escalation.
- CSAT.

---

## ۱۵. Content Moderation

- Generated content list.
- Reports.
- Abuse reports.
- Policy violations.
- Approve/reject.
- Ban tenant.
- Audit.

---

## ۱۶. Feature Flags

- Key، env، rules (tenant/plan/product/percentage).
- تاریخچه.
- Rollback.
- Audit.
- Kill switch.

---

## ۱۷. Settings

جزئیات کامل در `22-SETTINGS-CONFIGURATION.md`.

### ۱۷.۱ General
- نام برند، دامنه، لوگو، ایمیل، زمان‌ها.

### ۱۷.۲ Auth & Security
- OTP، session، 2FA، IP allowlist، rate limit.

### ۱۷.۳ AI
- providerها، نقش‌ها، بودجه، rate limit، fallback.

### ۱۷.۴ Billing
- درگاه، مالیات، ارز، trial، dunning.

### ۱۷.۵ Notifications
- ایمیل/SMS/Telegram/Push.

### ۱۷.۶ Connectors
- WP/GSC/Woo.

### ۱۷.۷ Agent Permissions
- default autonomy، risk، approval.

### ۱۷.۸ SEO Defaults
- max pages، rules، content tone.

### ۱۷.۹ Care Thresholds
- uptime، SSL، backup، SLA.

### ۱۷.۱۰ Storage & Retention
- S3، retention.

### ۱۷.۱۱ Legal
- terms، privacy، AI disclosure.

### ۱۷.۱۲ Maintenance
- mode، پیام، kill switch.

---

## ۱۸. Audit Log

- فیلتر: actor/action/object/date/tenant.
- جزئیات before/after.
- export.
- retention.
- alert.
- غیرقابل ویرایش.

---

## ۱۹. Reports

- Revenue.
- Usage/cost.
- Retention.
- Product.
- Provider.
- Incidents.
- Support.
- Security.
- Export CSV/PDF.

---

## ۲۰. UX پنل ادمین

### اصول
- Dense اما خوانا.
- جدول‌های حرفه‌ای با فیلتر/ sort/ saved view.
- Bulk actions.
- Keyboard shortcuts.
- Command palette.
- RTL.
- Dark mode.
- Responsive (tablet).
- Confirmation برای اقدام حساس.
- Reason field برای تغییرات.
- Audit در همه‌جا.

### کامپوننت‌ها
DataTable، FilterBar، Drawer، DetailTabs، StatCard، Timeline، JsonViewer، DiffViewer، ConfirmDialog، ReasonDialog، PermissionGuard، EmptyState.

---

## ۲۱. Permission Matrix (خلاصه)

| قابلیت | Super | Ops | Support | Finance | AI Ops | Security | Moderator | Read |
|---|---|---|---|---|---|---|---|---|
| Tenant list | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Impersonate | ✓ | ✓ | ✗ | ✗ | ✗ | ✗ | ✗ | ✗ |
| Change plan | ✓ | ✓ | ✗ | ✓ | ✗ | ✗ | ✗ | ✗ |
| Credits grant | ✓ | ✓ | ✗ | ✓ | ✗ | ✗ | ✗ | ✗ |
| Refund | ✓ | ✗ | ✗ | ✓ | ✗ | ✗ | ✗ | ✗ |
| Provider keys | ✓ | ✗ | ✗ | ✗ | ✓ | ✓ | ✗ | ✗ |
| Kill switch | ✓ | ✓ | ✗ | ✗ | ✓ | ✓ | ✗ | ✗ |
| Run inspector | ✓ | ✓ | ✓ | ✗ | ✓ | ✓ | ✗ | ✓ |
| Retry run | ✓ | ✓ | ✗ | ✗ | ✓ | ✗ | ✗ | ✗ |
| Threads view/delete | ✓ | ✓ | ✓ | ✗ | ✗ | ✓ | ✗ | ✓ |
| Media jobs retry/refund | ✓ | ✓ | ✗ | ✓ | ✓ | ✗ | ✗ | ✓ |
| Media moderation | ✓ | ✗ | ✗ | ✗ | ✗ | ✓ | ✓ | ✗ |
| Plans/custom quotes | ✓ | ✓ | ✗ | ✓ | ✗ | ✗ | ✗ | ✓ |
| Audit log | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Feature flag | ✓ | ✓ | ✗ | ✗ | ✗ | ✓ | ✗ | ✗ |
| Delete tenant | ✓ | ✗ | ✗ | ✗ | ✗ | ✗ | ✗ | ✗ |

---

## ۲۲. Admin API

| Method | Path | کار |
|---|---|---|
| GET | `/admin/metrics` | KPI |
| GET | `/admin/tenants` | لیست |
| GET | `/admin/tenants/{id}` | جزئیات |
| POST | `/admin/tenants/{id}/suspend` | تعلیق |
| POST | `/admin/tenants/{id}/credits` | اعتبار |
| POST | `/admin/tenants/{id}/impersonate` | ورود |
| GET | `/admin/runs` | لیست |
| GET | `/admin/runs/{id}` | inspector |
| POST | `/admin/runs/{id}/retry` | retry |
| POST | `/admin/runs/{id}/cancel` | cancel |
| GET | `/admin/providers` | providerها |
| POST | `/admin/providers/{id}/test` | تست |
| GET | `/admin/models` | مدل‌ها |
| POST | `/admin/models/refresh` | refresh |
| GET | `/admin/threads` | گفتگوها |
| GET | `/admin/threads/{id}` | جزئیات |
| DELETE | `/admin/threads/{id}` | حذف با audit |
| GET | `/admin/media/jobs` | jobها |
| POST | `/admin/media/jobs/{id}/retry` | retry |
| POST | `/admin/media/jobs/{id}/refund` | refund |
| GET | `/admin/media/assets` | دارایی‌ها |
| GET | `/admin/brand-kits` | Brand Kitها |
| GET | `/admin/plans` | پلن‌ها |
| GET | `/admin/plans/custom` | quoteها |
| POST | `/admin/plans/custom/{id}/convert` | تبدیل |
| GET | `/admin/gateway/requests` | trace درخواست‌ها |
| GET | `/admin/gateway/routes` | نقش/مدل |
| POST | `/admin/gateway/routes/{id}/test` | تست chain |
| GET | `/admin/queue` | صف |
| POST | `/admin/queue/pause` | pause |
| GET | `/admin/audit` | audit |
| POST | `/admin/flags` | flag |
| GET | `/admin/reports/*` | گزارش |

---

## ۲۳. فازبندی پنل

### فاز ۱ (P0)
- Dashboard
- Tenants list/detail
- Users
- Runs + inspector
- Approvals
- Providers/models (پایه)
- Billing (invoice/credits)
- Support tickets
- Feature flags
- Audit
- Settings (general/AI/connectors)
- Monitoring (پایه)

### فاز ۱.۵
- Test Lab
- Evals
- Content moderation
- Reports
- Bulk actions
- Saved views

### فاز ۲
- Advanced monitoring
- Multi-provider routing UI
- Cost forecasting
- White-label admin
- Compliance reports

---

## ۲۴. معیار پذیرش پنل

- [ ] تیم می‌تواند tenant را کامل مدیریت کند.
- [ ] هر Run قابل مشاهده/retry/cancel است.
- [ ] هر provider/model قابل تست و تنظیم است.
- [ ] هزینه/مصرف قابل مشاهده است.
- [ ] تیکت/handoff کار می‌کند.
- [ ] feature flag و kill switch.
- [ ] audit کامل.
- [ ] دسترسی نقش‌ها.
- [ ] RTL/دسکتاپ.
- [ ] بدون عملیات خطرناک بدون تأیید.
