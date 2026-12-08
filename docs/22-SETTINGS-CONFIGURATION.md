# Jarist — Settings & Configuration

**نسخه:** 1.0  
**مخاطب:** بک‌اند، ادمین، محصول، امنیت، DevOps  
**پیش‌نیاز:** `19-ADMIN-PANEL.md`، `20-PROVIDERS-MODELS.md`

---

## ۱. لایه‌های تنظیمات

```text
1. Environment (.env)        → زیرساخت، secret، دامنه
2. Config files              → پیش‌فرض‌های کد
3. Database (global)         → تنظیمات ادمین
4. Database (per organization)→ override مشتری
5. Database (per product)    → override محصول
6. Feature flags             → فعال/غیرفعالی
7. User preferences          → اعلان/زبان
```

**قاعده:** هر تنظیم باید مشخص کند در کدام لایه است، چه کسی می‌تواند تغییر دهد، و audit دارد.

---

## ۲. دسته‌بندی تنظیمات

| دسته | نمونه | سطح |
|---|---|---|
| General | نام برند، دامنه، لوگو، ایمیل | Global |
| Auth | OTP، session، 2FA، rate limit | Global |
| AI | provider، model، role، budget | Global + Org |
| Billing | درگاه، مالیات، trial، dunning | Global |
| Notifications | ایمیل/SMS/Telegram/Push | Global + User |
| Connectors | WP/GSC/Woo | Global + Site |
| Agent | autonomy، risk، approval | Global + Org + Product |
| SEO | max pages، rules، tone | Global + Org |
| Care | thresholds، SLA | Global + Org |
| Storage | S3، retention | Global |
| Legal | terms، privacy | Global |
| Feature Flags | rollout | Global + Org |
| Maintenance | mode، kill switch | Global |

---

## ۳. General

| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `brand.name` | Jarist | نام نمایش |
| `brand.domain` | jarist.ir | دامنه |
| `brand.support_email` | support@jarist.ir | |
| `brand.logo` | — | |
| `brand.locale` | fa | |
| `brand.timezone` | Asia/Tehran | |
| `brand.currency` | IRR | |
| `brand.vat_rate` | — | نرخ جاری |

---

## ۴. Auth & Security

| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `auth.otp.length` | 5 | |
| `auth.otp.ttl` | 120s | |
| `auth.otp.max_attempts` | 5 | |
| `auth.otp.rate_limit` | 3/10min | |
| `auth.session.ttl` | 30d | |
| `auth.2fa.admin` | true | |
| `auth.password.min` | 12 | |
| `security.ip_allowlist` | [] | ادمین |
| `security.rate_limit.api` | 60/min | |
| `security.force_https` | true | |
| `security.hsts` | true | |

---

## ۵. AI

| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `ai.default_provider` | openrouter | |
| `ai.fallback_enabled` | true | |
| `ai.max_fallbacks` | 5 | |
| `ai.timeout` | 90s | |
| `ai.max_tokens` | 4096 | |
| `ai.temperature.default` | 0.4 | |
| `ai.budget.global_monthly` | — | تومان/اعتبار |
| `ai.budget.tenant_default` | — | |
| `ai.budget.alert_threshold` | 80% | |
| `ai.cost.currency` | IRR | |
| `ai.cost.markup` | 1.3 | |
| `ai.log_prompts` | false | فقط hash/خلاصه |
| `ai.redact` | true | |

جزئیات provider/model در `20-PROVIDERS-MODELS.md`.

> **دسترسی:** این تنظیمات فقط ادمین/AI Ops است. کاربر نهایی هیچ selector مدل/provider ندارد. UI کاربر فقط «حالت سریع/استاندارد/دقیق» را می‌بیند.

### ۵.۱ Media
| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `media.image.provider` | gemini | |
| `media.image.fallback` | openai,flux | |
| `media.video.provider` | mock | تا فعال‌سازی |
| `media.video.max_seconds` | 15 | |
| `media.render.queue` | render | |
| `media.render.max_concurrent` | 2/tenant | |
| `media.cost.alert_threshold` | 80% | |
| `media.watermark_until_approved` | true | |
| `media.moderation` | true | |
| `media.store_prompt` | true | audit |
| `media.retention_months` | 24 | |

---

## ۶. Billing

| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `billing.gateway` | zarinpal | |
| `billing.sandbox` | true | |
| `billing.trial_credits` | 100 | |
| `billing.trial_days` | 14 | |
| `billing.grace_days` | 3 | |
| `billing.vat_enabled` | true | |
| `billing.invoice_prefix` | JR | |
| `billing.credit_expiry_months` | 12 | |
| `billing.min_topup` | 100,000 | |
| `billing.dunning_days` | [-7,-1,0,3,7,30] | |
| `billing.plans` | launch,grow,agency | |
| `billing.custom_min_monthly` | 2,900,000 | |
| `billing.topup_rate` | 4,500 | |
| `billing.rollover_cap` | 50% | |
| `billing.auto_topup_threshold` | 100 | |
| `billing.auto_topup_max_monthly` | 2 | |
| `billing.custom_flex_fee` | 8% | |

---

## ۷. Notifications

| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `notify.email.enabled` | true | |
| `notify.sms.enabled` | true | OTP/هشدار |
| `notify.telegram.enabled` | true | |
| `notify.push.enabled` | true | |
| `notify.approval` | true | |
| `notify.incident` | true | |
| `notify.report` | true | |
| `notify.billing` | true | |
| `notify.quiet_hours` | 22–8 | |

---

## ۸. Connectors

### WordPress
| کلید | پیش‌فرض |
|---|---|
| `wp.min_version` | 6.4 |
| `wp.php_min` | 8.1 |
| `wp.heartbeat_interval` | 5min |
| `wp.rate_limit` | 60/min |
| `wp.backup_before_update` | true |

### GSC
| کلید | پیش‌فرض |
|---|---|
| `gsc.sync_interval` | daily |
| `gsc.retention_months` | 16 |
| `gsc.quota_alert` | 80% |

### WooCommerce
| کلید | پیش‌فرض |
|---|---|
| `woo.read_only` | true |
| `woo.sync_interval` | 15min |
| `woo.webhook_secret` | — |

---

## ۹. Agent

| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `agent.default_autonomy` | L3 | |
| `agent.require_approval` | medium+ | |
| `agent.max_steps` | 20 | |
| `agent.max_duration` | 30min | |
| `agent.max_cost_per_run` | — | |
| `agent.retry_max` | 3 | |
| `agent.backoff` | exponential | |
| `agent.handoff_after_failures` | 2 | |
| `agent.memory_enabled` | true | |
| `agent.eval_required` | true | |
| `agent.threads_enabled` | true | |
| `agent.thread_retention_months` | 24 | |
| `agent.thread_summary_after` | 20 messages | |
| `brand.require_kit` | true | هر تولید |
| `brand.qa_enforced` | true | |
| `brand.version_on_change` | true | |

---

## ۱۰. SEO

| کلید | پیش‌فرض |
|---|---|
| `seo.max_pages` | 500 |
| `seo.crawl_delay` | 500ms |
| `seo.respect_robots` | true |
| `seo.audit_rules` | 50+ |
| `seo.content_min_words` | 700 |
| `seo.content_max_words` | 1500 |
| `seo.human_score_min` | 80 |
| `seo.auto_publish` | false |
| `seo.report_day` | 1 |

---

## ۱۱. Care

| کلید | پیش‌فرض |
|---|---|
| `care.uptime_interval` | 1min |
| `care.heartbeat_interval` | 5min |
| `care.ssl_warning_days` | 14 |
| `care.backup_max_age_days` | 7 |
| `care.incident_auto_diagnose` | true |
| `care.auto_action_low_risk` | false |
| `care.sla.emergency` | 2h |
| `care.sla.high` | 24h |
| `care.sla.normal` | 72h |

---

## ۱۲. Storage & Retention

| کلید | پیش‌فرض |
|---|---|
| `storage.driver` | s3 |
| `storage.max_upload_mb` | 25 |
| `storage.retention.artifacts_months` | 12 |
| `storage.retention.logs_days` | 30 |
| `storage.retention.audit_days` | 365 |
| `storage.retention.runs_days` | 90 |

---

## ۱۳. Legal

| کلید | توضیح |
|---|---|
| `legal.terms_url` | |
| `legal.privacy_url` | |
| `legal.ai_disclosure` | متن |
| `legal.refund_policy` | متن |
| `legal.sla_url` | |
| `legal.acceptable_use` | متن |

---

## ۱۴. Feature Flags

| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `seo.enabled` | true | |
| `care.enabled` | true | |
| `video.enabled` | false | |
| `agent.autonomy_l4` | false | |
| `wp.write_actions` | false | |
| `pwa.push` | true | |
| `white_label` | false | |
| `workspace.branding` | true | |
| `workspace.web_design` | true | |
| `workspace.content` | true | |
| `workspace.marketing` | true | |
| `workspace.workflow` | true | |
| `media.image` | true | |
| `media.video` | false | فاز ۲ |
| `media.tts` | false | فاز ۲ |
| `plans.custom_builder` | true | |
| `plans.annual` | true | |

**قواعد:**
- per env.
- per tenant.
- percentage rollout.
- audit.
- kill switch.

---

## ۱۵. Maintenance

| کلید | پیش‌فرض |
|---|---|
| `maintenance.enabled` | false |
| `maintenance.message` | — |
| `maintenance.allow_admin` | true |
| `maintenance.kill_agent` | false |
| `maintenance.kill_billing` | false |
| `maintenance.read_only` | false |

---

## ۱۶. Environment Variables

```env
APP_ENV=production
APP_URL=https://app.jarist.ir
APP_KEY=
DB_CONNECTION=pgsql
DB_HOST=
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
REDIS_HOST=
S3_ENDPOINT=
S3_BUCKET=
S3_KEY=
S3_SECRET=
AI_DEFAULT_PROVIDER=openrouter
AI_OPENROUTER_KEY=
AI_OPENAI_KEY=
AI_ANTHROPIC_KEY=
AI_GEMINI_KEY=
AI_DEEPSEEK_KEY=
AI_NVIDIA_KEY=
PAYMENT_ZARINPAL_MERCHANT=
SMS_FARAZ_KEY=
TELEGRAM_BOT_TOKEN=
SENTRY_DSN=
```

**قاعده:** secretها فقط env/secret manager؛ در DB فقط reference.

---

## ۱۷. Settings UI

- گروه‌بندی.
- جست‌وجو.
- توضیح هر کلید.
- default.
- validation.
- preview تغییر.
- reason field.
- audit.
- rollback.
- permission.

---

## ۱۸. تغییرات

- هر تغییر: before/after.
- reason.
- actor.
- زمان.
- rollback.
- اطلاع‌رسانی برای تغییرات حساس.

---

## ۱۹. Phase 1 Settings

- General.
- Auth.
- AI (providers/models/roles).
- Billing (trial/gateway).
- Notifications (Telegram/Email).
- Connectors (WP/GSC).
- Agent (L3, budgets).
- SEO/Care defaults.
- Feature flags.
- Maintenance.

---

## ۲۰. معیار پذیرش

- [ ] هر تنظیم در UI قابل تغییر است.
- [ ] validation دارد.
- [ ] audit دارد.
- [ ] default مشخص.
- [ ] per-tenant override.
- [ ] feature flag.
- [ ] secret امن.
- [ ] rollback.
