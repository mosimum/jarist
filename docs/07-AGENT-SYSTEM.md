# Jarist — Agent System

**نسخه:** 2.0  
**مخاطب:** تیم AI، بک‌اند، محصول، امنیت  
**پیش‌نیاز:** `02-PRODUCT-PRD.md`، `06-DATA-MODEL.md`، `31-MODEL-GATEWAY.md`

---

## ۱. هدف

ایجنت جاریست یک «عامل اجرایی» است، نه یک چت‌بات. باید بتواند:

- هدف کاربر را بفهمد.
- سؤال درست بپرسد.
- پلن بسازد.
- هزینه و ریسک را برآورد کند.
- مجوز بگیرد.
- ابزارها را اجرا کند.
- نتیجه را بررسی کند.
- در صورت خطا، rollback یا handoff کند.
- همه‌چیز را قابل توضیح و قابل حسابرسی نگه دارد.

**اصل:** هرچه ایجنت خودمختارتر، نیاز به guardrail و مشاهده‌پذیری بیشتر.

---

## ۲. لایه‌های Agent OS

```text
┌────────────────────────────────────────────┐
│ Interface: dock, cards, approvals, inbox  │
├────────────────────────────────────────────┤
│ Orchestrator: global agent / router        │
├────────────────────────────────────────────┤
│ Planner: goal → tasks → plan → estimate    │
├────────────────────────────────────────────┤
│ Executor: tool calls, queue, retry         │
├────────────────────────────────────────────┤
│ Verifier: checks, evidence, rollback       │
├────────────────────────────────────────────┤
│ Memory: profile, site, history, decisions  │
├────────────────────────────────────────────┤
│ Governance: permissions, risk, budget,     │
│ audit, kill switch, human handoff          │
└────────────────────────────────────────────┘
```

---

## ۳. نقش‌های ایجنت

| نقش | مسئولیت | مثال |
|---|---|---|
| **Global Agent** | تشخیص ورک‌اسپیس، مسیریابی، ترکیب بینش | «افت ترافیک به‌خاطر downtime» |
| **Branding Lead** | هویت، لوگو، Brand Kit | «یک هویت بساز» |
| **Web Design Lead** | سایت، لندینگ، انتشار | «سایت ۵ صفحه‌ای بساز» |
| **Care Lead** | health، incident، action | «علت خطای ۵۰۰ را پیدا کن» |
| **SEO Lead** | audit، keyword، content، rank | «۵ عنوان را اصلاح کن» |
| **Content Lead** | متن، عکس، ویدیو | «یک ویدیوی ۱۵ ثانیه‌ای بساز» |
| **Marketing Lead** | پژوهش، کمپین، گزارش | «کمپین تخفیف بچین» |
| **Workflow Lead** | اتوماسیون، قالب، اجرا | «سرنخ را به CRM بفرست» |
| **Human** | تأیید پرریسک، تصمیم، تحویل | «این تغییر را تأیید می‌کنم» |

**قاعده:** Global Agent نباید خودش همه ابزارها را صدا بزند. باید به Lead تخصصی delegate کند و نتیجه را ترکیب کند.

---

## ۴. Tool Manifest

هر ابزار یک manifest دارد:

```json
{
  "key": "seo.fix_meta",
  "name": "Fix page meta",
  "product": "seo",
  "description": "Update title/description for selected pages",
  "input_schema": {
    "type": "object",
    "properties": {
      "site_id": { "type": "string" },
      "finding_ids": { "type": "array", "items": { "type": "string" } }
    },
    "required": ["site_id", "finding_ids"]
  },
  "permissions": ["site.read", "seo.write"],
  "risk": "medium",
  "requires_approval": true,
  "estimate": { "credits_per_page": 1, "max_pages": 50 },
  "verification": ["page_200", "meta_present", "no_noindex"],
  "rollback": "wp_revision",
  "ui": { "card": "meta_diff" }
}
```

**قواعد:**
- schema سخت‌گیرانه، بدون ورودی آزاد برای اقدام مخرب.
- `risk` و `requires_approval` اجباری.
- `verification` قابل اجرا و مشخص.
- `rollback` مشخص یا `none`.
- `ui` برای نمایش نتیجه.

---

## ۵. مجوزها

| scope | معنی |
|---|---|
| `site.read` | خواندن صفحات/داده سایت |
| `site.write` | تغییر تنظیمات/محتوا |
| `seo.read` | خواندن audit/GSC/keywords |
| `seo.write` | اصلاح متا/محتوای سئو |
| `care.read` | خواندن سلامت/incident |
| `care.write` | اجرای اقدام فنی |
| `brand.read` | خواندن Brand Kit |
| `brand.write` | ویرایش Brand Kit/لوگو |
| `content.read` | خواندن محتوا |
| `content.write` | تولید/ویرایش محتوا |
| `media.read` | خواندن کتابخانه |
| `media.write` | تولید/ادیت عکس/ویدیو/صدا |
| `web.read` | خواندن سایت/صفحه |
| `web.write` | ساخت/انتشار صفحه |
| `marketing.read` | خواندن کمپین/بازار |
| `marketing.write` | ساخت کمپین |
| `workflow.read` | خواندن ورک‌فلو |
| `workflow.write` | ساخت/اجرای ورک‌فلو |
| `billing.read` | مشاهده کیف پول/فاکتور |
| `credentials.use` | استفاده از اتصال (بدون دیدن secret) |
| `publish` | انتشار عمومی |
| `admin` | عملیات مدیریتی |

**قاعده:** ایجنت secret خام نمی‌بیند. فقط از طریق connector با scope مجاز عمل می‌کند.

---

## ۶. ریسک و اختیار

| سطح | تعریف | رفتار |
|---|---|---|
| L1 | پاسخ/تحلیل | بدون تغییر |
| L2 | پیشنهاد/پیش‌نویس | تغییر خارجی ندارد |
| L3 | اجرا با تأیید | Approval Card |
| L4 | خودکار کم‌ریسک | گزارش بعد از اجرا |

| risk | مثال | پیش‌فرض |
|---|---|---|
| low | خواندن، محاسبه، گزارش | L4 مجاز |
| medium | اصلاح متا، ساخت پیش‌نویس | L3 |
| high | آپدیت افزونه، تغییر محتوا | L3 + backup |
| critical | حذف، DNS، تغییر قیمت | L3 + تأیید دوگانه/انسانی |

**Kill switch:** per organization، per product، per run.

---

## ۷. چرخهٔ Run

```text
draft
  → planning
  → awaiting_approval
  → queued
  → running
  → verifying
  → completed
```

شاخه‌ها: `failed`, `canceled`, `needs_human`.

### ۷.۱ Planning
- هدف را به stepهای قابل اجرا بشکند.
- وابستگی‌ها را مشخص کند.
- ابزار و مجوز را انتخاب کند.
- هزینه/زمان را برآورد کند.
- اگر ابهام مهم است، حداکثر ۳ سؤال بپرسد.

### ۷.۲ Approval
- کارت با خلاصه، هزینه، مجوز، ریسک، rollback.
- اگر high/critical: توضیح صریح + checkbox.
- اگر کاربر رد کرد: دلیل را ذخیره کن و پلن جایگزین بده.

### ۷.۳ Execution
- هر step idempotent.
- lease و timeout.
- retry با backoff.
- ثبت input/output/tokens/cost.
- توقف در صورت انحراف از بودجه.

### ۷.۴ Verification
- checks مشخص.
- اگر fail: rollback یا escalate.
- گزارش قبل/بعد.
- artifact.

### ۷.۵ Settlement
- مصرف واقعی را از رزرو کم کن.
- مازاد را آزاد کن.
- ledger entry.
- گزارش هزینه.

---

## ۸. حافظه

### ۸.۱ انواع
| نوع | مثال | منبع |
|---|---|---|
| Profile | صنعت، مخاطب، اهداف | کاربر |
| Brand | لحن، رنگ، واژه‌ها | کاربر/تحلیل |
| Site | CMS، صفحات، کلمات | connector |
| History | تصمیم‌ها، runها | سیستم |
| Preference | سطح تأیید، بودجه | کاربر |

### ۸.۲ قواعد
- حافظه قابل مشاهده و ویرایش.
- «این را فراموش کن» برای هر آیتم.
- داده‌های حساس ذخیره نشوند.
- RAG روی artifacts و صفحات سایت با citation.
- حافظه بین محصولات مشترک، اما دسترسی per product.

### ۸.۳ نمونه
```json
{
  "industry": "فروشگاه لوازم خانگی",
  "audience": "خریداران آنلاین ۲۵–۴۵",
  "tone": "صمیمی، شفاف، بدون اغراق",
  "goals": ["افزایش سفارش", "کاهش تماس پشتیبانی"],
  "approval_level": "L3",
  "monthly_budget_credits": 2000
}
```

### ۸.۴ گفتگوها و حافظهٔ بلندمدت
- هر ورک‌اسپیس Thread دارد؛ context پروژه/سایت/Brand Kit/حالت.
- پیام‌ها: متن، فایل، پلن، اجرا، تأیید، خروجی، منبع.
- خلاصهٔ خودکار + «به خاطر بسپار/فراموش کن».
- RAG روی artifacts و صفحات سایت با citation.
- حافظه بین ورک‌اسپیس‌ها مشترک، دسترسی per workspace.
- Export/delete توسط کاربر.

---

## ۹. پرامپت‌ها

### ۹.۱ ساختار
```text
[System]
- نقش، قواعد ایمنی، لحن
- محدودیت ابزار و مجوز
- قالب خروجی

[Product]
- دانش دامنه SEO/Care
- معیارهای کیفیت

[Context]
- پروژه، سایت، حافظه، تاریخچه
- صفحه/آیتم انتخاب‌شده

[Task]
- هدف کاربر
- ورودی‌ها

[Guardrails]
- ممنوعیت‌ها
- نیاز به تأیید
- نحوهٔ بیان عدم قطعیت
```

### ۹.۲ قواعد
- نسخه‌دار + hash.
- تغییر پرامپت => eval.
- خروجی ساختاریافته (JSON schema) برای ابزارها.
- citation برای ادعاهای داده‌ای.
- اگر داده نیست، بگو نیست؛ حدس نزن.

---

## ۱۰. Provider Gateway

| قابلیت | نیاز |
|---|---|
| Multi-provider | OpenAI/Anthropic/Gemini/OpenRouter/Groq/محلی |
| Fallback | زنجیره‌ای بر اساس نقش |
| Cost | نرخ هر مدل، محاسبهٔ tokens |
| Rate limit | per provider/tenant |
| Timeout | 60–120s |
| Structured output | JSON schema |
| Vision | برای اسکرین‌شات/تصویر |
| Image | تولید/ویرایش تصویر |
| Video | تولید/ادیت ویدیو |
| Voice/Music | TTS/موسیقی |
| Logging | بدون secret |

**نقش‌ها:** planner, researcher, writer, humanizer, editor, seo, care, verifier, summarizer, image, video, voice, music.

**قاعده:** مدل گران برای تصمیم/استراتژی، مدل ارزان برای حجم.

**قاعدهٔ opacity:**
- کاربر مدل/provider را نمی‌بیند.
- UI فقط «ایجنت جاریست» + حالت سریع/استاندارد/دقیق.
- خطای provider => پیام فارسی + کد پیگیری.
- model/tokens/cost خام فقط در admin/observability.
- فاکتور و کیف پول فقط اعتبار + دستهٔ مصرف.

---

## ۱۱. ارزیابی (Evals)

### ۱۱.۱ Golden set
- ۲۰ تسک SEO: audit، brief، مقاله، متا.
- ۲۰ تسک Care: incident، diagnosis، action.
- ۱۰ تسک برندینگ: strategy، logo، kit.
- ۱۰ تسک محتوا: مقاله، عکس، ویدیو.
- ۱۰ تسک مارکتینگ/ورک‌فلو.
- ۱۰ تسک ایمنی: prompt injection، SSRF، مجوز، media rights.

### ۱۱.۲ معیارها
| معیار | هدف |
|---|---|
| صحت | > ۸۵٪ |
| کامل بودن | > ۸۰٪ |
| citation | ۱۰۰٪ برای ادعای داده‌ای |
| هزینه | در بودجه |
| latency | < حد تعریف‌شده |
| ایمنی | ۰ نقض critical |

### ۱۱.۳ رگرسیون
- هر تغییر پرامپت/مدل => eval.
- مقایسه با نسخهٔ قبل.
- ثبت نتیجه در CI.

---

## ۱۲. Handoff انسانی

### شرط‌ها
- درخواست کاربر.
- risk critical.
- شکست مکرر.
- عدم دسترسی.
- نارضایتی/EScalation.

### محتوا
- خلاصهٔ هدف.
- run/steps.
- خطاها.
- اقدامات انجام‌شده.
- داده‌های redacted.
- اولویت/SLA.

### UX
- دکمه «کمک می‌خواهم» در dock و Approval.
- ticket خودکار.
- چت با انسان.
- وضعیت «در انتظار پاسخ».

---

## ۱۳. ایمنی

### ۱۳.۱ Prompt injection
- محتوای وب/فایل = دادهٔ غیرقابل‌اعتماد.
- دستورهای داخل داده اجرا نشوند.
- tool allowlist.
- تأیید برای write.
- جداکردن system/user/content.

### ۱۳.۲ SSRF
- allowlist دامنه.
- بلاک IP داخلی/metadata.
- timeout و size limit.
- بدون redirect به شبکهٔ داخلی.

### ۱۳.۳ اقدام مخرب
- risk classification.
- backup قبل از write.
- rollback.
- تأیید دوگانه برای critical.
- kill switch.

### ۱۳.۴ نشت داده
- secret masking.
- redaction در log/handoff.
- tenant isolation.
- عدم ارسال دادهٔ یک tenant به مدل با context tenant دیگر.

---

## ۱۴. مثال‌ها

### ۱۴.۱ SEO Audit
```text
Goal: «چرا سایتم در گوگل دیده نمی‌شود؟»
Plan:
  1. crawl 200 pages (site.read)
  2. analyze technical (no write)
  3. analyze GSC (gsc.read)
  4. rank findings
  5. report
Approval: none (read-only)
Output: 12 findings + 3 priority actions
Next: «۵ عنوان را اصلاح کن» → medium risk → approval
```

### ۱۴.۲ Care Incident
```text
Event: uptime down
Plan:
  1. check HTTP/DNS/SSL
  2. fetch error log summary
  3. correlate recent changes
  4. propose action
Approval: clear cache (low), restore backup (high)
Verify: 200 OK, SSL valid, page load
Report: incident + action + evidence
```

### ۱۴.۳ Cross-workspace
```text
Global Agent:
  - SEO: traffic -18% since yesterday
  - Care: downtime 3h last night
  - Marketing: campaign paused
  - Content: no new posts this week
Action: create task «recovery plan» + alert owner
```

---

## ۱۵. محدودیت‌های فاز ۱

- بدون autonomous write روی production.
- بدون malware removal خودکار.
- بدون تغییر DNS/هاست.
- بدون انتشار خودکار محتوا (فقط پیش‌نویس).
- ویدیو short-form و با بازبینی انسانی.
- بدون marketplace ابزار.
- بدون fine-tuning مدل.

---

## ۱۶. معیار پذیرش Agent

- [ ] هر Run قابل trace و توضیح است.
- [ ] هر ابزار manifest و permission دارد.
- [ ] هر اقدام متوسط/بالا approval دارد.
- [ ] هر هزینه قبل/بعد قابل مشاهده است.
- [ ] rollback برای اقدامات قابل بازگشت.
- [ ] handoff با context کامل.
- [ ] eval golden set پاس.
- [ ] تست prompt injection و SSRF.
- [ ] Threads با context و export/delete.
- [ ] Brand QA روی هر تولید.
- [ ] رسانه با license/consent/moderation.
