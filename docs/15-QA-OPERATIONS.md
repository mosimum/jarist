# Jarist — QA & Operations

**نسخه:** 1.0  
**مخاطب:** QA، DevOps، پشتیبانی، تیم فنی  
**پیش‌نیاز:** `05-TECH-ARCHITECTURE.md`، `13-PHASE-1-MVP-SPEC.md`

---

## ۱. استراتژی تست

| لایه | چه چیزی | ابزار | گیت |
|---|---|---|---|
| Unit | سرویس‌ها، ledger، policy، audit rules | Pest/PHPUnit | هر PR |
| Feature | API endpoints، authz، validation | Pest/PHPUnit | هر PR |
| Integration | WordPress connector، GSC mock، payment | wp-env + mock | هر PR connector |
| E2E | فلوهای اصلی | Playwright | هر release |
| Contract | connector API | schema test | هر تغییر |
| Security | authz، isolation، SSRF، injection | تست + ابزار | قبل از release |
| Performance | audit/queue/API | k6 | ماهانه |
| Accessibility | WCAG AA | axe + دستی | هر صفحه P0 |
| AI eval | کیفیت/ایمنی | golden set | هر تغییر prompt/model |
| Smoke | production | اسکریپت | هر deploy |

---

## ۲. محیط‌ها

| محیط | کاربرد | داده |
|---|---|---|
| local | توسعه | seed |
| staging | تست/دمو | demo |
| production | مشتری | واقعی |

**قواعد:**
- staging شبیه production.
- دسترسی production محدود.
- migration قبل از deploy تست شود.
- feature flag برای قابلیت‌های پرریسک.

---

## ۳. CI/CD

```text
PR:
  lint → static → unit → feature → build → preview

main:
  integration → e2e → security → build image
  → deploy staging → smoke → manual approve
  → deploy production → migrate → smoke → notify
```

**قواعد:**
- هیچ deploy بدون تست.
- migration با backup.
- rollback plan.
- changelog.
- feature flag.

---

## ۴. Release Gate

- [ ] همه P0 تست شده.
- [ ] E2E پاس.
- [ ] security check.
- [ ] accessibility.
- [ ] performance.
- [ ] migration تست.
- [ ] backup.
- [ ] runbook.
- [ ] support brief.
- [ ] rollback plan.

---

## ۵. SLO

| سرویس | SLO |
|---|---|
| API availability | 99.5% |
| API p95 | < 500ms |
| Audit 100 pages | < 5 min |
| Run queue wait | < 2 min |
| Notification delivery | < 1 min |
| Payment success | > 95% |
| WP heartbeat processing | < 5 min |

---

## ۶. Monitoring

| مورد | ابزار | هشدار |
|---|---|---|
| Error | Sentry | > 1% |
| Latency | metrics | p95 > 1s |
| Queue | Horizon | > 100 |
| Failed jobs | Horizon | > 5 |
| AI cost | usage_events | > 80% budget |
| Provider | health check | 2 failures |
| DB | metrics | connections/disk |
| Uptime | external | 2 regions |
| Payment | logs | failure > 5% |

---

## ۷. Runbookها

### ۷.۱ Provider AI قطع شد
1. fallback فعال شود.
2. صف pause برای مدل.
3. اطلاع به کاربر با پیام واضح.
4. بررسی هزینه/کیفیت.
5. بازگشت تدریجی.

### ۷.۲ صف عقب افتاد
1. بررسی depth و failed.
2. افزایش worker.
3. اولویت‌بندی.
4. pause jobهای سنگین.
5. اطلاع.

### ۷.۳ پرداخت ناموفق
1. بررسی callback.
2. verify دستی.
3. فعال‌سازی/بازگشت.
4. اطلاع.
5. audit.

### ۷.۴ WP connector خطا
1. تست ping.
2. بررسی نسخه/کلید.
3. راهنمای مشتری.
4. disconnect/reconnect.
5. ticket.

### ۷.۵ نشت داده مشکوک
1. kill switch.
2. revoke token.
3. بررسی log.
4. اطلاع حقوقی/مدیریت.
5. postmortem.

### ۷.۶ هزینهٔ AI جهش کرد
1. سقف per org.
2. pause runهای غیرضروری.
3. بررسی مدل/prompt.
4. اطلاع.

### ۷.۷ Provider رسانه قطع شد
1. fallback به provider دوم.
2. صف render pause موقت.
3. اطلاع به کاربر.
4. retry/refund.
5. بررسی سهمیه/کلید.

### ۷.۸ صف render عقب افتاد
1. بررسی depth و failed.
2. افزایش worker/کاهش concurrency.
3. اولویت‌بندی tenantهای پولی.
4. pause jobهای draft.
5. اطلاع.

---

## ۸. Incident Severity

| سطح | مثال | پاسخ |
|---|---|---|
| SEV-1 | نشت داده، قطع کامل | فوری |
| SEV-2 | قطع بخشی، پرداخت | < 1h |
| SEV-3 | اختلال محدود | < 4h |
| SEV-4 | باگ | روز کاری |

---

## ۹. Backup & Restore

- DB روزانه.
- Object storage versioning.
- encryption.
- تست restore ماهانه.
- RPO < 24h.
- RTO < 4h.
- backup جدا.
- دسترسی محدود.

---

## ۱۰. Support Escalation

| سطح | مسئول | SLA |
|---|---|---|
| L1 | پاسخ‌دهنده اول | ۲ ساعت |
| L2 | تیم فنی | ۸ ساعت |
| L3 | مهندس ارشد | ۲۴ ساعت |
| Emergency | on-call | ۱ ساعت |

**قواعد:**
- ticket با context run.
- redaction.
- اولویت بر اساس پلن.
- بازخورد بعد از حل.

---

## ۱۱. Documentation

- API docs.
- connector guide.
- runbook.
- support FAQ.
- changelog.
- architecture decision records.
- on-call guide.

---

## ۱۲. On-call

- rotation هفتگی.
- phone/telegram.
- runbook.
- escalation.
- postmortem بدون سرزنش.
- جبران استراحت.

---

## ۱۳. QA رسانه، Agent OS و پلن

- [ ] Threads: create/list/search/fork/delete.
- [ ] Brand Kit: version/edit/forget.
- [ ] Media: generate/edit/upscale/export.
- [ ] Video: storyboard/shot/timeline/captions.
- [ ] Moderation/consent/license.
- [ ] Media job retry/refund.
- [ ] Plan builder: total/comparison/minimum.
- [ ] Credits: estimate/reserve/settle/refund.
- [ ] Auto-top-up/threshold.
- [ ] Custom quote → subscription.
- [ ] Cross-workspace handoff.
- [ ] Mobile/RTL for canvas/timeline.

---

## ۱۴. QA Checklist فاز ۱

- [ ] ثبت‌نام/OTP.
- [ ] onboarding.
- [ ] اتصال WP/GSC.
- [ ] audit.
- [ ] findings/fix/approval.
- [ ] content brief/draft.
- [ ] Care heartbeat/incident/action.
- [ ] wallet/payment.
- [ ] report.
- [ ] PWA.
- [ ] RTL/موبایل.
- [ ] authz/isolation.
- [ ] error states.
- [ ] handoff.
- [ ] rollback.
- [ ] threads/history.
- [ ] brand kit.
- [ ] image/video mock.
- [ ] plan builder.
- [ ] custom quote.

---

## ۱۵. Postmortem Template

```text
Incident:
Date:
Severity:
Impact:
Timeline:
Root cause:
Detection:
Response:
What worked:
What failed:
Action items:
Owner:
Due date:
```
