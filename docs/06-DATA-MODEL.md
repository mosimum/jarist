# Jarist — Data Model

**نسخه:** 1.0  
**مخاطب:** بک‌اند، DBA، PM  
**پیش‌نیاز:** `05-TECH-ARCHITECTURE.md`

---

## ۱. قواعد

- همه جدول‌ها `id` (UUID یا BIGINT) و `created_at/updated_at` دارند.
- همه جدول‌های tenant-scoped `organization_id` دارند.
- حذف نرم برای موجودیت‌های اصلی: `deleted_at`.
- JSON فقط برای داده‌های ساختاریافتهٔ غیرقابل‌جست‌وجو؛ کلیدهای پرکاربرد ستون جدا دارند.
- تاریخ‌ها UTC؛ نمایش شمسی در UI.
- پول: `BIGINT` به تومان یا `DECIMAL(18,0)`؛ اعتبار: `BIGINT`.
- نام‌گذاری: snake_case، جمع.
- FKها با `ON DELETE RESTRICT` مگر خلافش مشخص شود.

---

## ۲. نمودار روابط (خلاصه)

```text
users ──< memberships >── organizations
organizations ──< projects ──< sites
projects ──< connections
organizations ──< product_subscriptions >── products
organizations ──< credit_ledger
organizations ──< invoices ──< payments
projects ──< agent_runs ──< run_steps ──< tool_calls
agent_runs ──< approvals
agent_runs ──< artifacts
sites ──< seo_audits ──< seo_findings
sites ──< keywords
sites ──< content_items
sites ──< rank_snapshots
sites ──< care_checks
sites ──< care_incidents ──< care_actions
sites ──< service_logs
sites ──< tickets ──< ticket_messages
users ──< notifications
organizations ──< audit_logs
```

---

## ۳. جدول‌های هستهٔ مشترک

### ۳.۱ `users`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| name | varchar(120) | |
| phone | varchar(20) unique | |
| email | varchar(190) nullable | |
| password | varchar(255) nullable | فقط ادمین داخلی |
| locale | varchar(8) default 'fa' | |
| timezone | varchar(64) default 'Asia/Tehran' | |
| last_login_at | timestamp nullable | |
| created_at / updated_at | timestamp | |
| deleted_at | timestamp nullable | |

Index: `phone`, `email`.

### ۳.۲ `organizations`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| name | varchar(160) | |
| slug | varchar(80) unique | |
| owner_id | uuid FK users | |
| plan | varchar(40) nullable | denormalized |
| billing_email | varchar(190) nullable | |
| settings | jsonb | |
| created_at / updated_at | timestamp | |

### ۳.۳ `memberships`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| user_id | uuid FK | |
| role | enum(owner,admin,editor,viewer) | |
| invited_by | uuid FK nullable | |
| accepted_at | timestamp nullable | |
| created_at / updated_at | timestamp | |

Unique: `(organization_id, user_id)`.

### ۳.۴ `invitations`
`id`, `organization_id`, `email_or_phone`, `role`, `token_hash`, `expires_at`, `accepted_at`, `created_by`, timestamps.

### ۳.۵ `projects`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| name | varchar(160) | |
| industry | varchar(80) nullable | |
| website | varchar(255) nullable | |
| audience | text nullable | |
| goals | jsonb | |
| brand_voice | jsonb | |
| competitors | jsonb | |
| settings | jsonb | |
| created_at / updated_at | timestamp | |

### ۳.۶ `sites`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| project_id | uuid FK | |
| name | varchar(160) | |
| url | varchar(255) | |
| platform | enum(wordpress, woocommerce, other) | |
| status | enum(pending,connected,limited,error,disconnected) | |
| health_status | enum(healthy,warning,critical,unknown) | |
| last_sync_at | timestamp nullable | |
| meta | jsonb | |
| created_at / updated_at | timestamp | |

Index: `(organization_id, project_id)`, `status`.

### ۳.۷ `connections`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| site_id | uuid FK nullable | |
| provider | enum(wordpress,gsc,woocommerce,telegram) | |
| status | enum(connected,expired,error,disconnected) | |
| credentials_encrypted | text | |
| scopes | text nullable | |
| expires_at | timestamp nullable | |
| last_checked_at | timestamp nullable | |
| meta | jsonb | |
| created_at / updated_at | timestamp | |

Unique: `(site_id, provider)`.

---

## ۴. محصول، اشتراک، کیف پول

### ۴.۱ `products`
| ستون | نوع | توضیح |
|---|---|---|
| id | varchar(40) PK | `seo`, `care`, `market`, `store`, `studio` |
| name | varchar(80) | |
| status | enum(active,coming_soon,retired) | |
| manifest | jsonb | nav, features, permissions |
| created_at / updated_at | timestamp | |

### ۴.۲ `plans`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| code | varchar(40) | launch/grow/agency/custom |
| name | varchar(80) | |
| price_toman | bigint | |
| interval | enum(monthly,quarterly,yearly) | |
| included_credits | bigint | |
| limits | jsonb | projects, sites, seats |
| entitlements | jsonb | workspaces/capabilities |
| features | jsonb | |
| active | boolean | |
| created_at / updated_at | timestamp | |

Unique: `(code, interval)`.

> پلن سفارشی در `custom_plan_quotes` نگه داشته می‌شود و در صورت پذیرش به subscription تبدیل می‌شود.

### ۴.۳ `subscriptions`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| plan_id | uuid FK | |
| status | enum(trialing,active,past_due,canceled,expired) | |
| current_period_start | date | |
| current_period_end | date | |
| cancel_at_period_end | boolean | |
| created_at / updated_at | timestamp | |

Unique: `(organization_id)` برای اشتراک فعال.

### ۴.۴ `entitlements`
`id`, `organization_id`, `workspace` (nullable = platform-wide), `key`, `value`, `source` (plan/addon/manual), `expires_at`, timestamps.

### ۴.۵ `credit_ledger`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| workspace | varchar(40) nullable | |
| type | enum(grant,reserve,settle,refund,expire,adjustment) | |
| amount | bigint | مثبت/منفی |
| balance_after | bigint | |
| reference_type | varchar(60) | run/invoice/admin |
| reference_id | uuid nullable | |
| idempotency_key | varchar(120) unique | |
| description | varchar(255) | |
| created_by | uuid nullable | |
| created_at | timestamp | |

Index: `(organization_id, created_at)`, `reference`.

### ۴.۶ `credit_reservations`
`id`, `organization_id`, `run_id`, `amount`, `status` (held, captured, released), `expires_at`, timestamps.

### ۴.۷ `usage_events`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| workspace | varchar(40) | |
| run_id | uuid nullable | |
| provider | varchar(40) nullable | |
| metric | varchar(40) | tokens, images, video_seconds, audio_seconds, render_minutes, pages, serp, storage |
| quantity | numeric(18,4) | |
| unit_cost | numeric(18,6) | |
| credits | numeric(18,4) | |
| meta | jsonb | |
| created_at | timestamp | |

Index: `(organization_id, created_at)`, `(run_id)`.

### ۴.۸ `invoices`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| number | varchar(40) unique | |
| status | enum(draft,open,paid,void,overdue) | |
| subtotal_toman | bigint | |
| tax_toman | bigint | |
| total_toman | bigint | |
| due_at | date | |
| paid_at | timestamp nullable | |
| pdf_path | varchar(255) nullable | |
| meta | jsonb | |
| created_at / updated_at | timestamp | |

### ۴.۹ `payments`
`id`, `organization_id`, `invoice_id`, `provider` (zarinpal,zibal,manual), `amount_toman`, `status` (pending,paid,failed,refunded), `reference`, `paid_at`, `meta`, timestamps.

---

## ۵. ایجنت و اجرا

### ۵.۱ `agent_runs`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| project_id | uuid FK | |
| site_id | uuid FK nullable | |
| workspace | varchar(40) | branding/web/care/seo/content/marketing/workflow/global |
| thread_id | uuid nullable | گفتگوی مبدأ |
| agent | varchar(60) | branding/web/care/seo/content/marketing/workflow/global |
| goal | text | |
| status | enum(draft,planning,awaiting_approval,queued,running,verifying,completed,failed,canceled,needs_human) | |
| plan | jsonb | |
| estimate_credits | numeric(18,4) | |
| actual_credits | numeric(18,4) | |
| started_at | timestamp nullable | |
| finished_at | timestamp nullable | |
| error_code | varchar(60) nullable | |
| created_by | uuid FK | |
| created_at / updated_at | timestamp | |

Index: `(organization_id, created_at)`, `(status)`.

### ۵.۲ `run_steps`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| run_id | uuid FK | |
| sequence | smallint | |
| key | varchar(60) | crawl/analyze/draft/verify |
| status | enum(pending,running,done,failed,skipped) | |
| input | jsonb | |
| output | jsonb | |
| tokens_in / tokens_out | int | |
| cost_credits | numeric(18,4) | |
| latency_ms | int | |
| error | text nullable | |
| attempts | smallint | |
| started_at / finished_at | timestamp nullable | |

Unique: `(run_id, key)`.

### ۵.۳ `tool_calls`
`id`, `run_id`, `step_id`, `tool_key`, `permission`, `risk`, `arguments`, `result`, `status`, `error`, `created_at`.

### ۵.۴ `approvals`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| run_id | uuid FK | |
| step_id | uuid nullable | |
| type | enum(action,publish,billing,credential) | |
| risk | enum(low,medium,high,critical) | |
| summary | text | |
| payload | jsonb | |
| status | enum(pending,approved,rejected,expired) | |
| decided_by | uuid nullable | |
| decided_at | timestamp nullable | |
| expires_at | timestamp nullable | |
| created_at | timestamp | |

### ۵.۵ `artifacts`
`id`, `organization_id`, `run_id`, `thread_id` nullable, `workspace` (branding,web,care,seo,content,marketing,workflow), `type` (report,draft,image,video,audio,audit,pdf,site,brand_kit,workflow,quote), `name`, `path`, `mime`, `size`, `meta`, timestamps.

### ۵.۶ `agent_memories`
`id`, `organization_id`, `project_id`, `key`, `value`, `source` (user,agent,system), `confidence`, `updated_at`.

### ۵.۷ `agent_threads`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| project_id | uuid FK | |
| workspace | varchar(40) | branding/web/care/seo/content/marketing/workflow/global |
| title | varchar(200) | عنوان خودکار/کاربر |
| context | jsonb | site، brand_kit_version، mode، page |
| created_by | uuid FK | |
| pinned | boolean | |
| archived | boolean | |
| last_message_at | timestamp | |
| summary | text nullable | |
| created_at / updated_at | timestamp | |

Index: `(organization_id, workspace, last_message_at)`, full-text on title/summary.

### ۵.۸ `agent_messages`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| thread_id | uuid FK | |
| role | enum(user,assistant,tool,system) | |
| parts | jsonb | text, attachment, plan, run, approval, artifact, citation |
| tokens_in / tokens_out | int | |
| model | varchar(120) nullable | |
| cost_credits | numeric(18,4) | |
| run_id | uuid nullable | |
| created_at | timestamp | |

Index: `(thread_id, created_at)`.

### ۵.۹ `brand_kits`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| project_id | uuid FK | |
| version | int | |
| positioning | text | |
| audience | text | |
| tone | text | |
| palette | jsonb | |
| fonts | jsonb | |
| logos | jsonb | |
| imagery | text | |
| banned_words | jsonb | |
| guidelines | jsonb | |
| approved_at | timestamp nullable | |
| created_by | uuid FK | |
| created_at | timestamp | |

Unique: `(project_id, version)`.

### ۵.۱۰ `media_assets`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| project_id | uuid FK | |
| type | enum(image,video,audio,logo,template) | |
| source | enum(generated,uploaded,stock) | |
| prompt | text nullable | |
| negative_prompt | text nullable | |
| model | varchar(120) nullable | |
| seed | bigint nullable | |
| params | jsonb | |
| width / height | int | |
| duration | numeric(10,2) nullable | |
| mime | varchar(80) | |
| path | varchar(500) | |
| thumbnail | varchar(500) nullable | |
| license | varchar(120) nullable | |
| consent | jsonb nullable | |
| status | enum(draft,approved,published,archived) | |
| version_of | uuid nullable | |
| created_by | uuid FK | |
| created_at | timestamp | |

Index: `(organization_id, project_id, type, created_at)`.

### ۵.۱۱ `media_jobs`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| run_id | uuid nullable | |
| type | enum(image_generate,image_edit,video_generate,video_edit,tts,render) | |
| provider | varchar(60) | |
| status | enum(queued,running,done,failed,canceled) | |
| progress | smallint | |
| cost_credits | numeric(18,4) | |
| error | text nullable | |
| output_asset_id | uuid nullable | |
| created_at / finished_at | timestamp | |

Index: `(organization_id, status)`, `(run_id)`.

---

## ۶. SEO

### ۶.۱ `seo_audits`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| site_id | uuid FK | |
| run_id | uuid nullable | |
| status | enum(queued,running,done,failed) | |
| score | smallint | 0–100 |
| pages_crawled | int | |
| summary | jsonb | |
| started_at / finished_at | timestamp nullable | |
| created_at | timestamp | |

### ۶.۲ `seo_findings`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| audit_id | uuid FK | |
| site_id | uuid FK | |
| code | varchar(60) | title_missing |
| category | enum(technical,content,performance,indexing) | |
| severity | enum(info,low,medium,high,critical) | |
| impact | smallint | 1–5 |
| effort | smallint | 1–5 |
| title | varchar(200) | |
| description | text | |
| evidence | jsonb | url, selector, before |
| recommendation | text | |
| status | enum(open,in_progress,fixed,ignored) | |
| created_at / updated_at | timestamp | |

Index: `(audit_id, severity)`, `(site_id, status)`.

### ۶.۳ `keywords`
`id`, `organization_id`, `site_id`, `keyword`, `normalized`, `intent`, `volume`, `volume_source`, `competition`, `opportunity`, `cluster`, `source`, `confidence`, `last_checked_at`, timestamps.
Unique: `(site_id, normalized)`.

### ۶.۴ `content_items`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| site_id | uuid FK | |
| keyword_id | uuid nullable | |
| title | varchar(255) | |
| slug | varchar(255) | |
| status | enum(proposed,approved,brief_ready,drafting,review,published,rejected) | |
| brief | jsonb | |
| body | longtext nullable | |
| human_score | smallint nullable | |
| seo_score | smallint nullable | |
| qa | jsonb | |
| wp_post_id | bigint nullable | |
| wp_url | varchar(255) nullable | |
| published_at | timestamp nullable | |
| created_at / updated_at | timestamp | |

### ۶.۵ `rank_snapshots`
`id`, `site_id`, `keyword_id`, `position`, `url`, `device`, `source` (gsc,serp), `checked_at`.
Index: `(keyword_id, checked_at)`.

### ۶.۶ `gsc_metrics`
`id`, `site_id`, `page`, `query`, `date`, `clicks`, `impressions`, `ctr`, `position`.
Index: `(site_id, date)`.

---

## ۷. Care

### ۷.۱ `care_checks`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| site_id | uuid FK | |
| type | enum(heartbeat,uptime,ssl,backup,security,performance) | |
| status | enum(ok,warning,critical,unknown) | |
| value | jsonb | |
| checked_at | timestamp | |

Index: `(site_id, type, checked_at)`.

### ۷.۲ `care_incidents`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| site_id | uuid FK | |
| type | enum(down,ssl,error,backup,security,performance) | |
| severity | enum(low,medium,high,critical) | |
| status | enum(open,diagnosing,awaiting_approval,fixing,resolved,ignored) | |
| title | varchar(200) | |
| description | text | |
| detected_at | timestamp | |
| resolved_at | timestamp nullable | |
| diagnosis | jsonb | |
| created_at / updated_at | timestamp | |

### ۷.۳ `care_actions`
`id`, `incident_id`, `run_id`, `action_key`, `risk`, `status`, `before`, `after`, `verification`, `error`, `executed_by`, timestamps.

### ۷.۴ `service_logs`
`id`, `site_id`, `run_id nullable`, `title`, `category`, `description`, `performed_at`, `performed_by`, timestamps.

### ۷.۵ `tickets`
`id`, `organization_id`, `site_id nullable`, `user_id`, `subject`, `priority`, `status`, `assigned_to nullable`, `run_id nullable`, `closed_at`, timestamps.

### ۷.۶ `ticket_messages`
`id`, `ticket_id`, `user_id nullable`, `body`, `is_internal`, `attachments`, `created_at`.

---

## ۸. اعلان و حسابرسی

### ۸.۱ `notifications`
`id`, `organization_id`, `user_id`, `type`, `title`, `body`, `data`, `read_at`, `created_at`.

### ۸.۲ `audit_logs`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK nullable | |
| actor_id | uuid nullable | |
| action | varchar(80) | |
| object_type | varchar(80) | |
| object_id | uuid nullable | |
| before | jsonb nullable | |
| after | jsonb nullable | |
| ip_hash | varchar(64) nullable | |
| request_id | varchar(64) | |
| created_at | timestamp | |

Index: `(organization_id, created_at)`, `(object_type, object_id)`.

### ۸.۳ `webhooks`
`id`, `organization_id`, `url`, `events`, `secret_encrypted`, `status`, `last_delivery_at`, timestamps.

### ۸.۴ `feature_flags`
`id`, `key`, `enabled`, `rules`, `updated_at`.

---

## ۹. مارکتینگ و ورک‌فلو

### ۹.۱ `campaigns`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| project_id | uuid FK | |
| name | varchar(200) | |
| goal | text | |
| status | enum(draft,planned,active,paused,completed,archived) | |
| budget_toman | numeric(18,2) | |
| start_at / end_at | timestamp nullable | |
| channels | jsonb | |
| kpis | jsonb | |
| brief | jsonb | |
| created_by | uuid FK | |
| created_at / updated_at | timestamp | |

### ۹.۲ `campaign_assets`
`id`, `campaign_id`, `media_asset_id nullable`, `content_item_id nullable`, `type` (image,video,copy,landing), `status`, `meta`, timestamps.

### ۹.۳ `workflows`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| organization_id | uuid FK | |
| project_id | uuid FK | |
| name | varchar(200) | |
| description | text | |
| status | enum(draft,active,paused,error) | |
| graph | jsonb | nodes + edges |
| triggers | jsonb | |
| permissions | jsonb | |
| created_by | uuid FK | |
| created_at / updated_at | timestamp | |

### ۹.۴ `workflow_runs`
| ستون | نوع | توضیح |
|---|---|---|
| id | uuid PK | |
| workflow_id | uuid FK | |
| organization_id | uuid FK | |
| status | enum(queued,running,done,failed,canceled) | |
| trigger | jsonb | |
| input | jsonb | |
| output | jsonb | |
| error | text nullable | |
| cost_credits | numeric(18,4) | |
| started_at / finished_at | timestamp | |

Index: `(workflow_id, created_at)`, `(organization_id, status)`.

### ۹.۵ `custom_plan_quotes`
`id`, `organization_id nullable`, `email`, `config` (jsonb), `estimated_credits`, `monthly_toman`, `annual_toman`, `status` (draft,sent,accepted,expired), `created_at`, `expires_at`.

---

## ۱۰. Enums مهم

- `role`: owner, admin, editor, viewer
- `workspace`: branding, web, care, seo, content, marketing, workflow, global
- `thread.role`: user, assistant, tool, system
- `site.status`: pending, connected, limited, error, disconnected
- `run.status`: draft, planning, awaiting_approval, queued, running, verifying, completed, failed, canceled, needs_human
- `approval.risk`: low, medium, high, critical
- `finding.severity`: info, low, medium, high, critical
- `subscription.status`: trialing, active, past_due, canceled, expired
- `subscription.plan`: launch, grow, agency, custom
- `invoice.status`: draft, open, paid, void, overdue
- `payment.status`: pending, paid, failed, refunded
- `incident.severity`: low, medium, high, critical
- `media.type`: image, video, audio, logo, template
- `media.status`: draft, approved, published, archived
- `media_job.status`: queued, running, done, failed, canceled
- `campaign.status`: draft, planned, active, paused, completed, archived
- `workflow.status`: draft, active, paused, error
- `workflow_run.status`: queued, running, done, failed, canceled

---

## ۱۱. ایندکس و کارایی

- همه FKها index.
- `organization_id + created_at` برای لیست‌ها.
- `status` برای صف/فیلتر.
- `site_id + checked_at` برای سری زمانی.
- `run_id + sequence` یکتا.
- JSONB GIN فقط برای فیلدهای پرجست‌وجو.
- Partitioning برای `usage_events` و `audit_logs` در مقیاس (فاز ۳).

---

## ۱۲. نگهداری داده

| داده | نگهداری |
|---|---|
| audit_logs | ۳۶۵ روز |
| usage_events | ۲۴ ماه |
| run_steps | ۹۰ روز (خلاصه بماند) |
| artifacts | ۱۲ ماه یا تا حذف مشتری |
| gsc_metrics | ۱۶ ماه |
| rank_snapshots | ۲۴ ماه |
| care_checks | ۹۰ روز (aggregate بماند) |
| notifications | ۹۰ روز |
| soft-deleted | ۳۰ روز سپس پاک |

---

## ۱۳. مهاجرت

- Laravel migrations، هر تغییر idempotent.
- `schema_versions` برای ماژول‌ها.
- قبل از migration: backup.
- rollback فقط برای تغییرات غیرمخرب.
- seeders: demo org، demo site، products، plans.

---

## ۱۴. Seed دادهٔ دمو

- سازمان «فروشگاه نمونه»
- پروژه «فروشگاه لوازم خانگی»
- سایت `demo.jarist.test`
- ۱۰ keyword
- ۱ audit با ۱۲ finding
- ۱ content item
- ۲ incident
- ۱ قبض/فاکتور
- ۳ approval
- ۲ run
