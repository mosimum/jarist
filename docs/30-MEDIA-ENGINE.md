# Jarist — Media Engine (Image / Video / Voice)

**نسخه:** 1.0  
**تاریخ:** 2026-12-03  
**مخاطب:** محصول، AI، بک‌اند، فرانت‌اند، طراحی، حقوقی، QA  
**پیش‌نیاز:** `07-AGENT-SYSTEM.md`، `20-PROVIDERS-MODELS.md`، `29-AGENT-WORKSPACES.md`

---

## ۱. هدف

موتور رسانهٔ جاریست باید به کاربر اجازه بدهد:

- با پرامپت عکس بسازد.
- عکس را ادیت کند.
- با پرامپت ویدیو بسازد.
- ویدیو را ادیت کند.
- صدا، موسیقی و زیرنویس اضافه کند.
- خروجی برندشده و قابل انتشار بگیرد.
- تاریخچه، نسخه و مجوز داشته باشد.

**اصل:** تولید رسانه یک «ابزار جدا» نیست؛ بخشی از ورک‌اسپیس **تولید محتوا** است و از Brand Brain تغذیه می‌شود.

**اصل opacity:** کاربر نام provider/model (Runway، Kling، Flux، …) را نمی‌بیند؛ فقط «استودیوی جاریست» و هزینهٔ اعتبار. مدل/هزینهٔ خام فقط در admin/observability است.

---

## ۲. انواع رسانه

| نوع | قابلیت | خروجی |
|---|---|---|
| تصویر | تولید، ادیت، واریاسیون، upscale | PNG/JPG/WebP |
| ویدیو | تولید صحنه، مونتاژ، ادیت | MP4/WebM |
| صدا | TTS، دوبله، موسیقی | MP3/WAV |
| زیرنویس | تولید، ترجمه، sync | SRT/VTT |
| لوگو/وکتور | تولید، وکتورسازی | SVG/PDF |
| قالب | سوشال، بنر، کارت | PNG/PDF |

---

## ۳. جریان تصویر

```text
1. ورودی
   - پرامپت متنی
   - یا رفرنس (محصول، لوگو، مودبورد)
2. غنی‌سازی
   - Brand Brain: پالت، سبک، لحن تصویری
   - Aspect ratio، تعداد، کیفیت
3. برآورد
   - هزینه، زمان، تعداد
4. تولید
   - ۴ گزینه (draft)
5. انتخاب
6. ادیت
   - حذف/جایگزینی شیء
   - تغییر پس‌زمینه
   - Inpaint / Outpaint
   - بزرگ‌نمایی
   - اصلاح رنگ/نور
   - افزودن متن/لوگو
   - واریاسیون
7. Brand QA
8. خروجی سایزها
9. ذخیره در کتابخانه
```

### ۳.۱ عملیات ادیت تصویر

| عملیات | توضیح | ریسک |
|---|---|---|
| Inpaint | بازسازی بخش انتخاب‌شده | کم |
| Outpaint | گسترش کادر | کم |
| Remove | حذف شیء | کم |
| Replace | جایگزینی شیء | کم |
| Background | تغییر/حذف پس‌زمینه | کم |
| Relight | اصلاح نور | کم |
| Upscale | بزرگ‌نمایی | کم |
| Color grade | اصلاح رنگ | کم |
| Text/Logo | افزودن متن/لوگو | متوسط (تایپوگرافی فارسی) |
| Vectorize | تبدیل به وکتور | متوسط |

---

## ۴. جریان ویدیو

```text
1. بریف
   - هدف، پلتفرم، مدت، نسبت تصویر، لحن، CTA
2. اسکریپت
   - هوک، بدنه، CTA
   - زبان فارسی طبیعی
3. استوری‌بورد
   - ۶–۱۲ فریم
   - پرامپت، دوربین، مدت، ترنزیشن
4. برنامهٔ دارایی
   - صحنهٔ تولیدی / استاک / فیلم محصول
   - صدا / موسیقی / زیرنویس
5. تولید صحنه‌ها
   - text-to-video یا image-to-video
   - draft → final
6. صدا
   - TTS فارسی
   - موسیقی و افکت
7. مونتاژ
   - تریم، ترتیب، ترنزیشن
8. ادیت با پرامپت
9. Brand QA + Fact Check
10. پیش‌نمایش نسخه‌ها
11. تأیید → خروجی/انتشار
```

### ۴.۱ عملیات ادیت ویدیو

| عملیات | توضیح |
|---|---|
| Trim / Split | برش |
| Reorder | جابه‌جایی صحنه |
| Regenerate shot | بازسازی یک صحنه |
| Extend | ادامهٔ صحنه |
| Voice change | تغییر صدا |
| Music change | تغییر موسیقی |
| Captions | افزودن/ویرایش زیرنویس |
| Aspect ratio | 9:16 / 1:1 / 16:9 |
| Speed | تند/کند |
| Transition | ترنزیشن |
| B-roll | افزودن تصویر مکمل |
| Color grade | اصلاح رنگ |

---

## ۵. ساختار پرامپت

```text
[SUBJECT] + [ACTION] + [SETTING] + [COMPOSITION]
+ [LIGHTING] + [CAMERA/LENS] + [STYLE]
+ [BRAND: palette, mood, references]
+ [ASPECT RATIO] + [NEGATIVE]
```

برای ویدیو:

```text
[MOTION] + [DURATION] + [PACING] + [TRANSITION]
```

### ۵.۱ نمونه

```text
یک فنجان قهوه روی میز چوبی، بخار ملایم،
نمای close-up از بالا، نور طبیعی صبح،
لنز 50mm، سبک مینیمال و گرم،
پالت برند: کرم، قهوه‌ای، سبز زیتونی،
9:16، بدون متن، بدون چهره، بدون لوگوی اضافه
```

---

## ۶. ثبات برند

| تکنیک | کاربرد |
|---|---|
| Reference image | محصول/لوگو/مودبورد |
| Seed lock | تکرارپذیری |
| Style preset | پرامپت آمادهٔ برند |
| Brand palette | رنگ‌های مجاز |
| Character/product reference | ثبات چهره/محصول |
| Storyboard-first | ثبات صحنه‌ها |
| Shot-level regeneration | اصلاح بدون بازسازی کل |
| Brand QA | امتیاز هم‌خوانی |

---

## ۷. Providerها

### ۷.۱ تصویر

| Provider | مزیت | ملاحظه |
|---|---|---|
| Gemini Image | multimodal، کیفیت | quota |
| OpenAI Image | کیفیت، ویرایش | هزینه/دسترسی |
| Flux | کیفیت/کنترل | نیاز به GPU/سرویس |
| Ideogram | متن در تصویر | فارسی محدود |
| Recraft | برند/وکتور | هزینه |
| SDXL / Flux local | حریم خصوصی/هزینه | GPU |
| Pollinations | ارزان/سریع | کیفیت |

### ۷.۲ ویدیو

| Provider | مزیت | ملاحظه |
|---|---|---|
| Runway | کیفیت، ابزار | هزینه/دسترسی |
| Kling | کیفیت | دسترسی |
| Luma | سینمایی | هزینه |
| Pika | سریع | مدت محدود |
| Veo | کیفیت | دسترسی/هزینه |
| Wan / Hunyuan / LTX | open-source | GPU/کیفیت |
| Mock | دمو/تست | بدون هزینه |

### ۷.۳ صدا

| Provider | کاربرد |
|---|---|
| ElevenLabs | TTS چندزبانه |
| Azure Speech | TTS فارسی |
| Local TTS (Piper/Coqui) | حریم خصوصی/هزینه |
| واسطه‌های داخلی | دسترسی پایدار |

### ۷.۴ موسیقی

- کتابخانهٔ لایسنس‌دار (اولویت).
- Suno/Udio با بررسی حقوق (احتیاط).
- تولید موسیقی ساده با مدل open.

**قاعده:** هیچ providerی بدون تست، fallback و ثبت هزینه فعال نمی‌شود.

---

## ۸. هزینه و اعتبار

| کار | اعتبار (نمونه) |
|---|---|
| تصویر draft | ۳ |
| تصویر final | ۵ |
| ادیت تصویر | ۲ |
| Upscale | ۳ |
| ویدیوی ۵ ثانیه | ۴۰ |
| ویدیوی ۱۰ ثانیه | ۸۰ |
| ویدیوی ۱۵ ثانیه | ۱۲۰ |
| TTS ۳۰ ثانیه | ۵ |
| زیرنویس | ۳ |
| موسیقی | ۵ |
| رندر نهایی | ۱۰ |

**قواعد:**
- برآورد قبل از تولید.
- Draft ارزان → Final.
- حداکثر تلاش مجدد.
- سقف per job.
- توقف در ۱۲۰٪ برآورد.
- بازگشت اعتبار در صورت شکست.

---

## ۹. صف و رندر

| Job | صف | ویژگی |
|---|---|---|
| media.image.generate | media | timeout 60s |
| media.image.edit | media | timeout 60s |
| media.video.generate | render | timeout 10–20m |
| media.video.edit | render | timeout 10m |
| media.tts | media | timeout 60s |
| media.render.final | render | timeout 30m |
| media.thumbnail | media | timeout 30s |

**قواعد:**
- صف `render` جدا از `ai`.
- lease + idempotency.
- retry با backoff.
- dead-letter.
- پیشرفت زنده (SSE/polling).
- سقف هم‌زمانی per tenant.

---

## ۱۰. ذخیره‌سازی

- S3-compatible: `org/{org_id}/media/{type}/{asset_id}/`.
- نسخه‌ها و thumbnail.
- CDN برای تحویل.
- encryption at rest.
- retention policy.
- export/delete توسط کاربر.
- نسخهٔ اصلی + نسخه‌های ادیت‌شده.

---

## ۱۱. حقوق، ایمنی و اخلاق

### ۱۱.۱ الزامات
- رضایت برای چهره/صدا.
- ممنوعیت چهرهٔ عمومی/سلبریتی.
- بررسی علامت تجاری/لوگو.
- مجوز موسیقی.
- افشای «تولیدشده با AI».
- Watermark تا تأیید.
- Moderation قبل از انتشار.
- Audit پرامپت/مدل/seed.

### ۱۱.۲ محتوای ممنوع
- خشونت گرافیکی
- محتوای جنسی
- نفرت‌پراکنی
- جعل هویت
- گمراه‌سازی
- نقض کپی‌رایت

### ۱۱.۳ فرایند
```text
1. بررسی پرامپت
2. moderation provider
3. moderation داخلی
4. watermark
5. تأیید انسانی
6. انتشار
```

---

## ۱۲. مدل داده

### `media_assets`
`id`, `organization_id`, `project_id`, `type` (image/video/audio/logo), `source` (generated/uploaded/stock), `prompt`, `negative_prompt`, `model`, `seed`, `params`, `width`, `height`, `duration`, `mime`, `path`, `thumbnail`, `license`, `consent`, `status` (draft/approved/published), `version_of`, `created_by`, timestamps.

### `media_jobs`
`id`, `organization_id`, `run_id`, `type`, `provider`, `status`, `progress`, `cost_credits`, `error`, `output_asset_id`, timestamps.

### `brand_kits`
`id`, `organization_id`, `project_id`, `version`, `tokens` (json), `logos` (json), `fonts` (json), `voice` (json), `guidelines`, `approved_at`, timestamps.

---

## ۱۳. API

| Method | Path | کار |
|---|---|---|
| POST | `/media/images` | تولید تصویر |
| POST | `/media/images/{id}/edit` | ادیت |
| POST | `/media/videos` | تولید ویدیو |
| POST | `/media/videos/{id}/edit` | ادیت |
| POST | `/media/tts` | صدا |
| GET | `/media/jobs/{id}` | وضعیت |
| GET | `/media/assets` | کتابخانه |
| GET/DELETE | `/media/assets/{id}` | جزئیات/حذف |
| POST | `/media/assets/{id}/approve` | تأیید |
| GET/POST | `/brand-kits` | Brand Kit |

---

## ۱۴. UI استودیو

- چت/پرامپت
- بوم عکس یا تایم‌لاین ویدیو
- کتابخانه
- کارت صحنه
- تاریخچهٔ نسخه
- هزینه
- قفل برند
- دکمهٔ «تولید نهایی»
- پیش‌نمایش موبایل/دسکتاپ

---

## ۱۵. KPI

- تعداد دارایی در هفته
- نرخ تأیید
- نرخ بازکاری
- هزینهٔ هر دارایی
- زمان تا انتشار
- تعامل
- نرخ شکست job
- زمان صف

---

## ۱۶. Failure Modes

| خطا | رفتار |
|---|---|
| provider timeout | retry + fallback |
| moderation reject | پیام + پیشنهاد اصلاح |
| هزینهٔ بیش از سقف | توقف + تأیید |
| رندر نیمه‌کاره | resume یا بازگشت اعتبار |
| فایل خراب | بازتولید |
| حق نسخه | بلاک + راهنما |
| صف شلوغ | اولویت + اطلاع |

---

## ۱۷. فازبندی

| فاز | قابلیت |
|---|---|
| ۱ | تصویر: تولید + ادیت پایه + کتابخانه |
| ۲ | ویدیوی کوتاه: استوری‌بورد + تولید صحنه + مونتاژ |
| ۳ | TTS + زیرنویس + موسیقی |
| ۴ | ویدیوی بلندتر + ادیت پیشرفته |

**قاعده:** ابتدا short-form (۵–۱۵ ثانیه)؛ ویدیوی بلند فقط با بازبینی انسانی و قیمت پروژه‌ای.
