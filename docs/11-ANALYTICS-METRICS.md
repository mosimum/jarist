# Jarist — Analytics & Metrics

**نسخه:** 1.0  
**مخاطب:** PM، رشد، داده، مدیریت  
**پیش‌نیاز:** `01-BUSINESS-STRATEGY.md`، `02-PRODUCT-PRD.md`

---

## ۱. North Star

> **تعداد پروژه‌های فعال هفتگی که حداقل یک کار موفق ایجنتی در هفته انجام می‌دهند.**

تعریف «کار موفق»: Run با وضعیت completed، artifact قابل استفاده، و تأیید/استفاده توسط کاربر.

چرا این؟ چون هم ارزش واقعی را می‌سنجد، هم چسبندگی، هم کیفیت ایجنت.

---

## ۲. درخت متریک

```text
North Star: Active Projects with Successful Work / Week
├── Acquisition
│   ├── visits
│   ├── signup rate
│   ├── trial starts
│   └── CAC
├── Activation
│   ├── site connected
│   ├── first audit/health
│   ├── first successful task
│   └── time-to-first-value
├── Engagement
│   ├── WAU / MAU
│   ├── runs per project
│   ├── approval rate
│   ├── agent success rate
│   └── handoff rate
├── Retention
│   ├── M1/M3 retention
│   ├── churn
│   ├── NRR
│   └── credit burn
├── Monetization
│   ├── MRR
│   ├── ARPU
│   ├── conversion
│   ├── gross margin
│   ├── custom plan mix
│   ├── top-up revenue
│   └── LTV
├── Workspaces
│   ├── active workspaces per project
│   ├── threads per workspace
│   ├── artifacts per workspace
│   ├── media assets
│   └── cross-workspace usage
└── Quality
    ├── verification pass
    ├── rollback rate
    ├── incident rate
    ├── media job success
    └── CSAT/NPS
```

---

## ۳. متریک‌های محصول

### Activation
| متریک | هدف |
|---|---|
| signup → site connected | > 60% |
| site connected → first value | > 70% |
| signup → first successful task (24h) | > 40% |
| time-to-first-value | < 10 min |

### Engagement
| متریک | هدف |
|---|---|
| WAU/MAU | > 40% |
| runs per active project/week | > 2 |
| approval rate | > 60% |
| agent success rate | > 85% |
| handoff rate | < 15% |
| report open rate | > 50% |

### Retention
| متریک | هدف |
|---|---|
| M1 retention | > 70% |
| M3 retention | > 60% |
| monthly churn | < 5% |
| NRR | > 100% |
| credit burn per month | 60–80% included |

### Quality
| متریک | هدف |
|---|---|
| verification pass | > 90% |
| rollback rate | < 5% |
| incident rate | < 1/100 runs |
| media job success | > 95% |
| CSAT | > 4.5/5 |
| NPS | > 40 |

### Workspaces
| متریک | هدف |
|---|---|
| active workspaces per project | > 2 |
| threads per active workspace/week | > 3 |
| artifacts per workspace/week | > 1 |
| media assets per content project/week | > 10 |
| cross-workspace brand usage | > 3 workspaces |

### Pricing
| متریک | هدف |
|---|---|
| trial → paid | > 15% |
| upgrade rate (M1) | > 10% |
| top-up rate | 20–35% of paid |
| credit utilization | 60–80% |
| custom plan share | 10–20% |
| custom vs standard conversion | > 30% choose standard |
| failed payment rate | < 5% |

---

## ۴. متریک‌های کسب‌وکار

| متریک | فرمول | هدف |
|---|---|---|
| MRR | sum monthly recurring | رشد ۱۵٪ ماهانه |
| ARPU | MRR / customers | > ۴ م |
| CAC | marketing+sales / new customers | payback < ۶ ماه |
| LTV | ARPU × margin / churn | > 3× CAC |
| gross margin | (rev - AI - infra - support) / rev | > 60% |
| credit liability | credits sold - consumed | کنترل |
| expansion revenue | upsell/cross-sell + top-up | > 20% MRR |
| top-up revenue | credit packs | > 15% MRR |
| custom plan revenue | builder | > 10% MRR |
| failed payment rate | failed / total | < 5% |

---

## ۵. Event Taxonomy

### قواعد نام‌گذاری
`object_action` با snake_case:
- `user_signed_up`
- `site_connected`
- `audit_started`
- `audit_completed`
- `finding_fixed`
- `approval_requested`
- `approval_approved`
- `run_completed`
- `run_failed`
- `report_viewed`
- `wallet_topped_up`
- `plan_upgraded`
- `handoff_created`
- `thread_created`
- `message_sent`
- `brand_kit_updated`
- `media_image_generated`
- `media_video_generated`
- `media_job_failed`
- `custom_plan_started`
- `custom_plan_completed`
- `workflow_run_completed`

### Properties مشترک
- `organization_id` (hashed در analytics)
- `project_id`
- `workspace`
- `thread_id`
- `plan`
- `platform` (web/pwa)
- `locale`
- `timestamp`
- `request_id`

### PII
- phone/email هش شوند.
- محتوای آزاد لاگ نشود.
- IP فقط hash.

---

## ۶. قیف‌های کلیدی

### ۶.۱ Acquisition → Activation
```text
visit → signup → otp_verified → org_created → site_connected
→ first_audit_completed → first_task_completed → plan_viewed
```

### ۶.۲ SEO
```text
seo_page_view → signup → gsc_connected → audit → finding_fix
→ content_brief → draft → wp_draft
```

### ۶.۳ Care
```text
care_page_view → signup → plugin_connected → first_health
→ incident → diagnosis → action → resolved
```

### ۶.۴ Upgrade
```text
limit_hit / low_balance → paywall_view → plan_select → payment → active
```

### ۶.۵ Cross-sell
```text
seo_active → care_recommendation → care_trial → care_paid
```

### ۶.۶ Content/Media
```text
content_page_view → signup → image_generate → image_edit → video_generate
→ brand_qa → publish
```

### ۶.۷ Custom Plan
```text
pricing_view → custom_started → usage_estimate → compare → checkout
```

### ۶.۸ Threads
```text
workspace_open → thread_created → message_sent → run_created → artifact
```

---

## ۷. داشبوردها

### ۷.۱ Product
- Activation funnel
- Time-to-value
- Weekly active projects
- Runs by product/status
- Approval/handoff
- Errors

### ۷.۲ Growth
- Traffic by page
- Signup conversion
- CAC by channel
- Trial → paid
- Cohort retention

### ۷.۳ Business
- MRR/ARR
- ARPU
- Churn
- Gross margin
- Credit liability
- Failed payments

### ۷.۴ Ops
- Provider health
- Queue depth
- Run latency
- Cost per run
- Incident count

---

## ۸. آزمایش

- هر آزمایش: فرضیه، متریک، نمونه، مدت.
- حداقل ۲ هفته.
- عدم توقف زودهنگام.
- ثبت در experiment log.
- اولویت: activation، pricing، onboarding، agent approval.

### نمونه‌ها
- trial ۵۰ vs ۱۰۰ credits
- CTA «شروع رایگان» vs «بررسی رایگان سایت»
- onboarding ۳ vs ۴ step
- default approval L2 vs L3
- pricing display تومان vs اعتبار

---

## ۹. Data Stack

| لایه | ابزار |
|---|---|
| Event collection | PostHog self-hosted یا معادل |
| Product DB | Postgres |
| BI | Metabase/Grafana |
| Error | Sentry |
| Logs | structured JSON |
| Cost | usage_events |

**قواعد:**
- یک منبع حقیقت برای هر متریک.
- تعریف متریک مکتوب.
- دادهٔ PII حداقل.
- retention مشخص.

---

## ۱۰. Reporting Cadence

| گزارش | مخاطب | زمان |
|---|---|---|
| Daily ops | تیم فنی | روزانه |
| Weekly product | تیم محصول | دوشنبه |
| Monthly business | مدیریت | اول ماه |
| Quarterly review | همه | فصل |

---

## ۱۱. هشدارها

- افت activation > 20%
- افزایش error rate > 5%
- صف > ۱۰۰ job
- هزینهٔ AI > ۸۰٪ بودجه
- failed payment > 5%
- incident SEV-1/2
- churn ماه > 7%

---

## ۱۲. معیار تصمیم

| سؤال | متریک |
|---|---|
| محصول آمادهٔ رشد است؟ | retention + activation |
| پلتفرم کار می‌کند؟ | cross-sell + shared wallet usage |
| ایجنت قابل اعتماد است؟ | success + rollback + handoff |
| قیمت درست است؟ | conversion + margin + churn |
| تیم درست پیش می‌رود؟ | velocity + quality |
