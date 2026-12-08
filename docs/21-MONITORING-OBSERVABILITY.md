# Jarist — Monitoring & Observability

**نسخه:** 1.0  
**مخاطب:** DevOps، بک‌اند، AI Ops، محصول، امنیت  
**پیش‌نیاز:** `05-TECH-ARCHITECTURE.md`، `19-ADMIN-PANEL.md`

---

## ۱. هدف

هر چیزی که در جاریست اتفاق می‌افتد باید قابل مشاهده، قابل ردیابی، قابل اندازه‌گیری و قابل هشدار باشد:

- درخواست‌های کاربر
- Runهای ایجنت
- Tool callها
- هزینهٔ AI
- صف و job
- اتصالات (WP/GSC/Woo)
- پرداخت‌ها
- خطاها
- امنیت
- تجربهٔ مشتری

**اصل:** بدون observability، ایجنت قابل اعتماد نیست.

---

## ۲. ستون‌ها

| ستون | چه چیزی | ابزار |
|---|---|---|
| Logs | رویدادها، خطاها، audit | structured JSON + Sentry |
| Metrics | نرخ/تعداد/زمان/هزینه | Prometheus/Grafana |
| Traces | مسیر یک Run/درخواست | OpenTelemetry |
| Events | رویداد محصول | PostHog/جدول events |
| Cost | مصرف AI/زیرساخت | usage_events |
| Health | availability/latency | health checks |
| Alerts | هشدار | Alertmanager/Telegram |

---

## ۳. Logging

### ۳.۱ استاندارد
```json
{
  "timestamp": "2026-12-02T10:00:00Z",
  "level": "info",
  "service": "api",
  "environment": "production",
  "request_id": "req_...",
  "organization_id": "org_...",
  "user_id": "usr_...",
  "workspace": "seo",
  "thread_id": "thr_...",
  "run_id": "run_...",
  "event": "run.step.completed",
  "message": "...",
  "context": {},
  "duration_ms": 1234
}
```

### ۳.۲ قواعد
- بدون secret/PII.
- redaction خودکار.
- correlation_id.
- سطح‌بندی.
- retention.
- جست‌وجوپذیر.

### ۳.۳ چه چیزی log شود
- شروع/پایان Run/step.
- tool call (بدون payload حساس).
- خطاها.
- approval.
- پرداخت.
- اتصال/قطع.
- تغییر تنظیمات.
- امنیت.

### ۳.۴ چه چیزی log نشود
- OTP خام.
- API key.
- رمز.
- محتوای کامل کاربر (مگر redacted).
- token.

---

## ۴. Tracing

### Spanها
```text
http.request
  └── agent.run
        ├── agent.plan
        ├── tool.call (crawl)
        ├── llm.request
        ├── tool.call (wp.update_meta)
        ├── agent.verify
        └── artifact.create
```

### فیلدها
- trace_id, span_id, parent.
- org/product/run/step.
- model/provider.
- tokens/cost.
- status/error.
- latency.

### نمونه‌ها
- ۱۰۰٪ خطاها.
- ۱۰٪ موفق (یا نمونه‌گیری قابل تنظیم).
- ۱۰۰٪ Runهای پولی.

---

## ۵. Metrics

### ۵.۱ API
- `http_requests_total{route,status,method}`
- `http_request_duration_seconds{route}`
- `http_errors_total{route,code}`
- `rate_limit_hits_total{scope}`

### ۵.۲ Agent
- `agent_runs_total{workspace,status}`
- `agent_run_duration_seconds{workspace}`
- `agent_steps_total{workspace,status}`
- `agent_tool_calls_total{tool,status}`
- `agent_approvals_total{status}`
- `agent_handoffs_total{reason}`

### ۵.۳ AI
- `ai_requests_total{provider,model,status}`
- `ai_tokens_total{provider,model,direction}`
- `ai_cost_toman_total{provider,model,tenant}`
- `ai_latency_seconds{provider,model}`
- `ai_fallback_total{role,from,to}`

### ۵.۴ Queue
- `queue_depth{queue}`
- `queue_wait_seconds{queue}`
- `queue_failed_total{queue}`
- `worker_active{queue}`

### ۵.۵ Connectors
- `connector_health{provider}`
- `connector_sync_duration_seconds{provider}`
- `connector_errors_total{provider,code}`
- `wp_heartbeat_age_seconds{site}`

### ۵.۶ Business
- `mrr_toman`
- `credits_consumed_total{workspace}`
- `invoices_paid_total`
- `payment_failures_total`
- `active_projects`
- `churn`
- `custom_plan_quotes_total{status}`
- `topup_revenue_toman`

### ۵.۷ Media
- `media_jobs_total{type,provider,status}`
- `media_job_duration_seconds{type}`
- `media_queue_wait_seconds{queue}`
- `media_render_cost_toman{type}`
- `media_moderation_reject_total`
- `media_assets_total{type,status}`

### ۵.۸ Threads
- `threads_total{workspace}`
- `messages_total{workspace,role}`
- `thread_tokens_total{workspace}`
- `thread_cost_toman{workspace}`

---

## ۶. Dashboards

### ۶.۱ Executive
- MRR/ARR
- Active orgs/projects
- Run success
- Gross margin
- Churn
- Incidents

### ۶.۲ Product
- Activation funnel
- TTFV
- WAU
- Runs by product
- Approval/handoff
- Errors

### ۶.۳ Ops
- API latency/error
- Queue depth/wait
- Worker health
- DB/Redis/storage
- Scheduler
- Deploy status

### ۶.۴ AI
- Provider health
- Model latency/cost
- Fallback rate
- Token usage
- Budget burn
- Eval score

### ۶.۵ Tenant
- Health score
- Usage
- Cost
- Errors
- Incidents
- Support

### ۶.۶ Security
- Failed logins
- OTP abuse
- Rate limit
- Suspicious actions
- Audit anomalies

---

## ۷. Run Inspector

### ۷.۱ Summary
- Run ID، org، product، agent، goal.
- status، duration، cost، credits.
- model/provider.
- approval.
- artifacts.

### ۷.۲ Timeline
- step list.
- status.
- input/output summary.
- tokens/cost/latency.
- error.
- retry.

### ۷.۳ Tool Calls
- tool key.
- arguments (redacted).
- result.
- risk/permission.
- error.
- duration.

### ۷.۴ LLM
- prompt version/hash.
- model.
- messages (redacted).
- tokens.
- cost.
- finish reason.
- JSON validity.

### ۷.۵ Approvals
- type/risk.
- requested/decided.
- user.
- reason.

### ۷.۶ Artifacts
- type/name/size.
- download.
- preview.

### ۷.۷ Media Jobs
- type/provider.
- queue wait/render time.
- progress.
- cost.
- moderation/consent.
- output asset.

### ۷.۸ Thread
- thread_id/workspace.
- messages count.
- context version.
- cost.

### ۷.۹ Errors
- code/message.
- stack.
- context.
- retry/cancel/handoff.

---

## ۸. Alerts

### ۸.۱ قواعد
| Alert | شرط | Severity | کانال |
|---|---|---|---|
| API down | ۲ fail / 1min | SEV-1 | Telegram/SMS |
| Error rate | > 5% / 5min | SEV-2 | Telegram |
| Queue backlog | > 100 / 5min | SEV-2 | Telegram |
| Worker down | 0 active / 5min | SEV-1 | Telegram/SMS |
| Provider down | 3 fail | SEV-2 | Telegram |
| AI cost | > 80% budget | SEV-2 | Telegram |
| Payment fail | > 5% / 10min | SEV-2 | Telegram |
| WP heartbeat | > 30min | SEV-3 | Telegram |
| Security | suspicious | SEV-1/2 | Telegram/SMS |
| Disk | > 85% | SEV-2 | Telegram |
| SSL expiry | < 14 days | SEV-3 | Telegram |
| Media queue | > 50 / 10min | SEV-2 | Telegram |
| Media fail | > 10% / 15min | SEV-2 | Telegram |
| Render cost | > 80% budget | SEV-2 | Telegram |
| Custom plan error | quote fail > 5% | SEV-3 | Telegram |

### ۸.۲ قواعد
- dedupe.
- grouping.
- silence.
- runbook link.
- owner.
- escalation.

---

## ۹. SLO/SLI

| SLI | SLO | Error budget |
|---|---|---|
| API availability | 99.5% | 0.5% |
| API p95 | < 500ms | 5% |
| Run success | > 95% | 5% |
| Queue wait | < 2min | 5% |
| Payment success | > 95% | 5% |
| Heartbeat processing | < 5min | 5% |
| Notification delivery | < 1min | 5% |

- burn rate alert.
- weekly review.
- postmortem اگر budget تمام شد.

---

## ۱۰. Cost Monitoring

- per tenant/product/run/provider/model.
- daily/monthly.
- budget vs actual.
- top spenders.
- anomaly detection.
- credit liability.
- gross margin.

**هشدارها:**
- tenant > 80% budget.
- run > 120% estimate.
- provider cost spike.
- model cost change.

---

## ۱۱. Connector Monitoring

### WordPress
- heartbeat age.
- last sync.
- error rate.
- plugin version.
- response time.

### GSC
- token expiry.
- quota.
- sync success.
- rows.

### WooCommerce
- webhook delivery.
- sync lag.
- error.

### Payments
- callback success.
- verify.
- mismatch.

---

## ۱۲. Incident Management

### چرخه
```text
detect → triage → contain → mitigate → resolve → postmortem
```

### Severity
| سطح | مثال | پاسخ |
|---|---|---|
| SEV-1 | قطع کامل/نشت داده | فوری |
| SEV-2 | قطع بخشی/پرداخت | < 1h |
| SEV-3 | اختلال محدود | < 4h |
| SEV-4 | باگ | روز کاری |

### Postmortem
- timeline.
- root cause.
- impact.
- what worked/failed.
- action items.
- owner/due.

---

## ۱۳. Status Page

- وضعیت API/App/Agent/Connectors.
- incident history.
- subscribe.
- فقط اطلاعات تأییدشده.

---

## ۱۴. Retention

| داده | نگهداری |
|---|---|
| logs | ۳۰ روز (خطا ۹۰) |
| metrics | ۱۳ ماه |
| traces | ۳۰ روز |
| audit | ۳۶۵ روز |
| runs | ۹۰ روز |
| usage | ۲۴ ماه |
| incidents | ۲۴ ماه |

---

## ۱۵. Tooling

| نیاز | ابزار |
|---|---|
| Error | Sentry |
| Metrics | Prometheus + Grafana |
| Trace | OpenTelemetry + Tempo/Jaeger |
| Logs | Loki/ELK |
| Product | PostHog |
| BI | Metabase |
| Uptime | external (دو منطقه) |
| Alerts | Alertmanager + Telegram |

---

## ۱۶. Phase 1 Minimum

- Sentry.
- structured logs.
- health endpoints.
- queue dashboard.
- run inspector.
- cost per run.
- provider health.
- ۵ alert اصلی.
- dashboard ops.
- audit.

---

## ۱۷. معیار پذیرش

- [ ] هر Run قابل trace است.
- [ ] هر هزینه قابل نسبت‌دادن است.
- [ ] هر خطا قابل مشاهده است.
- [ ] هر provider سلامت دارد.
- [ ] صف قابل پایش است.
- [ ] alertها کار می‌کنند.
- [ ] SLO تعریف شده.
- [ ] runbook وجود دارد.
- [ ] dashboard ادمین.
- [ ] retention مشخص.
