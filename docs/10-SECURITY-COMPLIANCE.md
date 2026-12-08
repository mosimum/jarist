# Jarist — Security & Compliance

**نسخه:** 1.0  
**مخاطب:** امنیت، بک‌اند، DevOps، حقوقی، محصول  
**پیش‌نیاز:** `05-TECH-ARCHITECTURE.md`، `07-AGENT-SYSTEM.md`

---

## ۱. مدل تهدید

### دارایی‌ها
- دادهٔ مشتری (سایت، کلمات، محتوا، تیکت)
- credentialهای اتصال (WP، GSC، درگاه)
- کیف پول و تراکنش‌ها
- هویت کاربران
- گزارش‌ها و فایل‌ها
- دسترسی به سایت مشتری

### مهاجم‌ها
- کاربر عادی با دسترسی محدود
- کاربر بدخواه با حساب trial
- مهاجم خارجی (credential stuffing)
- محتوای مخرب در سایت مشتری (prompt injection)
- افزونه/قالب آسیب‌پذیر
- کارمند داخلی با دسترسی بیش از حد

### سناریوهای کلیدی
1. نشت دادهٔ یک tenant به tenant دیگر
2. سرقت token وردپرس/درگاه
3. SSRF به شبکهٔ داخلی
4. اجرای دستور مخرب از طریق محتوای سایت
5. تغییر مخرب سایت مشتری
6. سوءاستفاده از اعتبار/تخفیف
7. باج‌گیری با حذف داده

---

## ۲. احراز هویت

- OTP ۵ رقمی، هش‌شده، ۲ دقیقه، ۵ تلاش.
- Rate limit 3/10min per phone + IP.
- Session 30 روز، revocable.
- Admin: password + 2FA (فاز ۲).
- Internal service: token کوتاه‌عمر + mTLS (در صورت امکان).
- WordPress: application password یا HMAC.
- هیچ رمز خامی در log/فرانت.

---

## ۳. مجوزدهی

- RBAC: owner/admin/editor/viewer.
- Policy per model + per action.
- Scope ایجنت جدا از نقش.
- بررسی مجوز در سرور، نه فرانت.
- `organization_id` در همه queryها.
- Admin داخلی: cross-tenant با audit.
- تست authz در CI برای هر endpoint.

---

## ۴. جداسازی مستأجر

- `organization_id` در همه جدول‌های tenant-scoped.
- Global scope در Eloquent + policy.
- Object storage prefix: `org/{org_id}/`.
- صف: payload شامل org_id؛ worker بررسی کند.
- Cache key شامل org_id.
- Search/vector: filter org_id.
- Backups: per-tenant export 가능.
- تست نشت داده در CI.

**قاعده:** هیچ endpoint بدون تست isolation مرج نمی‌شود.

---

## ۵. Secrets

### انواع
- کلید AI provider
- token وردپرس
- GSC service account
- درگاه پرداخت
- Telegram bot
- SMS API
- کلید HMAC

### مدیریت
- رمزنگاری at rest (AES-256-GCM یا Sodium).
- KMS/کلید محیطی، rotation.
- دسترسی فقط سرویس موردنیاز.
- بدون نمایش در UI (write-only).
- revoke/rotate.
- audit هر استفاده.
- redaction در log/error/handoff.

---

## ۶. رمزنگاری

- TLS 1.2+ برای همه.
- HSTS.
- DB encryption at rest (در صورت امکان).
- Object storage encryption.
- Backup encryption.
- Password hash: Argon2id/bcrypt.
- OTP hash.
- HMAC برای webhook.

---

## ۷. SSRF و Fetch

- allowlist دامنه‌های مجاز برای crawl.
- بلاک IP private/link-local/metadata.
- بلاک redirect به شبکهٔ داخلی.
- timeout 10s، max size 5MB.
- user-agent مشخص.
- respect robots.
- rate limit per domain.
- log URL (بدون query حساس).

---

## ۸. Prompt Injection

- محتوای سایت/فایل = داده، نه دستور.
- system prompt از content جدا.
- tool allowlist.
- خروجی ساختاریافته.
- تأیید برای write.
- تشخیص الگوهای مشکوک.
- عدم اجرای دستور از محتوای crawl.
- red team تست.

---

## ۹. فایل و آپلود

- MIME allowlist.
- max size.
- scan malware (در صورت امکان).
- storage خارج webroot.
- نام UUID.
- دسترسی با policy.
- image resize.
- PDF بدون اجرای JS.
- حذف پس از retention.

---

## ۱۰. WordPress Connector

- حداقل دسترسی (Application Password با نقش ویرایشگر).
- HMAC + timestamp + nonce.
- rate limit.
- IP allowlist (اختیاری).
- بدون ذخیرهٔ رمز ادمین.
- غیرفعال‌کردن endpointهای غیرضروری.
- log بدون secret.
- تست سازگاری نسخه‌ها.
- rollback با revision/backup.
- disconnect پاک‌سازی token.

---

## ۱۱. Audit

- هر اقدام حساس: actor, action, object, before/after, IP hash, request_id, timestamp.
- غیرقابل ویرایش.
- retention ۳۶۵ روز.
- دسترسی owner + admin داخلی.
- export برای مشتری.
- alert برای اقدام مشکوک.

---

## ۱۲. حریم خصوصی

- سیاست حریم خصوصی شفاف.
- دادهٔ مشتری مالکیت مشتری.
- export (JSON/CSV) و delete.
- retention مشخص.
- عدم فروش داده.
- sub-processorها (AI/هاست/پیامک) اعلام شوند.
- رضایت برای اتصال سایت.
- دادهٔ حساس در پرامپت حداقل شود.
- redaction در handoff.

---

## ۱۳. AI Disclosure

- کاربر بداند خروجی AI است.
- محتوای تولیدشده قابل ویرایش.
- ادعای «تضمین رتبه» ممنوع.
- مسئولیت انتشار با کاربر.
- سیاست محتوای ممنوع.
- گزارش هزینه/اعتبار به کاربر؛ نام مدل/provider فقط داخلی.
- عدم افشای مدل در UI/API/فاکتور.

---

## ۱۴. رسانه، حقوق و ایمنی

### ۱۴.۱ دارایی‌های رسانه
- عکس/ویدیو/صدا دارایی حساس هستند.
- ذخیره با encryption، دسترسی policy، signed URL.
- metadata: prompt، model، seed، license، consent.
- retention و حذف.

### ۱۴.۲ رضایت و چهره
- رضایت کتبی برای چهره/صدا.
- ممنوعیت چهرهٔ عمومی/سلبریتی.
- تشخیص deepfake.
- watermark تا تأیید.

### ۱۴.۳ حقوق
- بررسی علامت تجاری/لوگو.
- مجوز موسیقی.
- مجوز استاک.
- مالکیت خروجی: طبق ToS.
- فرایند takedown.

### ۱۴.۴ Moderation
- بررسی پرامپت.
- moderation provider.
- moderation داخلی.
- محتوای ممنوع: خشونت، جنسی، نفرت، جعل هویت.
- تعلیق در تکرار.

### ۱۴.۵ افشا
- برچسب «تولیدشده با AI».
- امکان حذف برچسب فقط با تأیید.
- گزارش مدل/هزینه.

---

## ۱۵. شرایط و SLA

- Terms of Service.
- Acceptable Use.
- SLA per plan.
- محدودیت مسئولیت.
- سیاست بازپرداخت.
- مالکیت IP خروجی.
- تعلیق حساب.
- حل اختلاف.
- برای پروژه‌های اختصاصی/سازمانی: قرارداد جدا.

---

## ۱۶. Incident Response

### مراحل
1. Detect (alert/Sentry/گزارش)
2. Triage (severity)
3. Contain (kill switch/revoke token)
4. Eradicate
5. Recover
6. Postmortem
7. اطلاع‌رسانی

### Severity
| سطح | مثال | پاسخ |
|---|---|---|
| SEV-1 | نشت داده/دسترسی گسترده | فوری، تیم کامل |
| SEV-2 | قطع سرویس/نشت محدود | < ۱ ساعت |
| SEV-3 | اختلال جزئی | < ۴ ساعت |
| SEV-4 | باگ | روز کاری |

### اطلاع‌رسانی
- مشتری متأثر < ۷۲ ساعت.
- گزارش شفاف.
- جبران در صورت نیاز.

---

## ۱۷. بکاپ و بازیابی

- DB روزانه + WAL.
- Object storage versioning.
- encryption.
- تست restore ماهانه.
- RPO < 24h، RTO < 4h.
- backup جدا از production.
- دسترسی محدود.

---

## ۱۸. تست امنیت

- SAST/DAST.
- dependency scan.
- secret scan.
- authz tests.
- tenant isolation tests.
- SSRF tests.
- prompt injection tests.
- penetration test قبل از GA.
- bug bounty (فاز ۳).

---

## ۱۹. چک‌لیست قبل از انتشار

- [ ] همه endpointها authz دارند.
- [ ] tenant isolation تست شده.
- [ ] secrets رمزنگاری و redacted.
- [ ] rate limit فعال.
- [ ] SSRF allowlist.
- [ ] prompt injection تست شده.
- [ ] audit log.
- [ ] backup/restore تست شده.
- [ ] privacy/terms آماده.
- [ ] incident runbook.
- [ ] kill switch.
- [ ] penetration test پایه.
- [ ] media consent/license/moderation.
- [ ] thread isolation تست شده.
- [ ] credit/plan abuse تست شده.
