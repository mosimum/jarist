# Jarist

پلتفرم ایجنتیک برای ادارهٔ آنلاین کسب‌وکار: برندینگ، طراحی وب، پشتیبانی، سئو، تولید محتوا (متن/عکس/ویدیو)، مارکتینگ و ورکفلو — با یک حساب، یک کیف پول اعتبار، یک مغز برند و یک ایجنت.

> **وضعیت:** مستندات ۲.۱ کامل شده است. مرحلهٔ بعد: ساخت UI هستهٔ مشترک (Agent OS + Threads + Brand Brain) و سپس ورک‌اسپیس‌ها.

---

## دموی فاز ۱

```bash
cd phase1-demo
npm install
npm run dev
```

آدرس: `http://127.0.0.1:5173`

مسیرهای کلیدی: `/`، `/branding`، `/web-design`، `/care`، `/seo`، `/content`، `/marketing`، `/workflow`، `/pricing`، `/signup`، `/onboarding`، `/app`، `/app/seo/audit`، `/app/care`، `/app/approvals`، `/app/wallet`.

OTP دمو: `12345`

لندینگ: Dark پیش‌فرض، پالت فلونو، فونت Kalameh FaNum، بدون اسکرول، هدر شفاف، ویدیو واقعی ۱۶:۹ (700px)، ۷ کارت خدماتی Iconsax Broken با لندینگ اختصاصی، دو شاخهٔ تمام‌عرض تا لبه مرورگر، ریشه تا کارت‌ها، GSAP و لوگوی جدید.

ایجنت سراسری: کاراکتر جاریست با چشم‌های سبز سازمانی، ردیابی موس با مردمک، پلک طبیعی، پنل چت کامل با ارسال پیام و جایگاه پایین-راست در خانه و صفحات دیگر.

داشبورد ۲.۱: ریل ۷ ورک‌اسپیس، تاریخچهٔ گفتگو، مغز برند، کتابخانه، پنل ایجنت inline و بوم SEO؛ با نسخهٔ موبایل (drawer + bottom nav).

SEO عمیق: نمای کلی، audit، کلمات کلیدی، کانبان محتوا، رتبه و گزارش‌ها — همه با داده mock و طراحی ماژولار.

Pricing جدید: ۳ پلن استاندارد + سازندهٔ پلن سفارشی با اعتبار، ظرفیت، پشتیبانی و مقایسهٔ زنده.

استودیوی محتوا: تقویم، ادیتور متن با QA، استودیوی عکس با ۴ پیشنهاد و ادیت، و استودیوی ویدیو با استوری‌بورد و تایم‌لاین.

مارکتینگ، طراحی وب و ورک‌فلو: پژوهش/کمپین/تقویم/عملکرد، سایت‌مپ/صفحه‌ها/QA/انتشار، و قالب‌ها/سازندهٔ نود/اجراها.

برندینگ و پشتیبانی: Discovery/جهت‌ها/لوگو/Brand Kit/کاربردها، و سلامت/رخدادها/تیکت/گزارش.

ایجنت در اپ: Composer بزرگ و همیشه حاضر + Chat View Split در دسکتاپ و Full-screen در موبایل؛ Command Palette با Ctrl+K؛ بدون آیکون شناور.

قالب تک‌ابزار: هدر عمودی راست، انکرهای ویدیو/پلن/دستیار/نمونه کار، گروه پایین‌چسبیدهٔ جاریست/درباره/تماس/دستیارهای دیگر، زیرمجموعهٔ بازشونده زیر همان آیتم، پروفایل، محتوای اسکرول مستقل، فوتر مینیمال و Drawer موبایل.

## مستندات

منبع حقیقت پروژه در پوشهٔ [`docs/`](./docs) قرار دارد.

**نقطهٔ شروع:**

- [`docs/00-INDEX.md`](./docs/00-INDEX.md) — نقشهٔ کل، تصمیم‌ها، واژه‌نامه
- [`docs/29-AGENT-WORKSPACES.md`](./docs/29-AGENT-WORKSPACES.md) — مدل ۷ ورک‌اسپیس + Agent OS
- [`docs/09-BILLING-PRICING.md`](./docs/09-BILLING-PRICING.md) — ۳ پلن + پلن سفارشی + اعتبار
- [`docs/30-MEDIA-ENGINE.md`](./docs/30-MEDIA-ENGINE.md) — موتور عکس/ویدیو/صدا
- [`docs/31-MODEL-GATEWAY.md`](./docs/31-MODEL-GATEWAY.md) — Gateway مدل‌ها و Model Opacity
- [`docs/12-ROADMAP-PHASES.md`](./docs/12-ROADMAP-PHASES.md) — فازبندی کامل
- [`docs/13-PHASE-1-MVP-SPEC.md`](./docs/13-PHASE-1-MVP-SPEC.md) — دامنهٔ دقیق فاز ۱
- [`docs/14-PHASE-1-DESIGN-BRIEF.md`](./docs/14-PHASE-1-DESIGN-BRIEF.md) — بریف طراحی دمو
- [`docs/18-TOOL-AGENT-STRUCTURES.md`](./docs/18-TOOL-AGENT-STRUCTURES.md) — ساختار تک‌تک ابزار-ایجنت‌ها
- [`docs/19-ADMIN-PANEL.md`](./docs/19-ADMIN-PANEL.md) — پنل مدیریت جامع
- [`docs/20-PROVIDERS-MODELS.md`](./docs/20-PROVIDERS-MODELS.md) — Providerها و مدل‌ها
- [`docs/21-MONITORING-OBSERVABILITY.md`](./docs/21-MONITORING-OBSERVABILITY.md) — مانیتورینگ
- [`docs/23-IMPLEMENTATION-STRUCTURE.md`](./docs/23-IMPLEMENTATION-STRUCTURE.md) — ساختار پیاده‌سازی
- [`docs/25-PHASE-1-BACKLOG.md`](./docs/25-PHASE-1-BACKLOG.md) — Backlog اجرایی
- [`docs/26-VPS-SPEC.md`](./docs/26-VPS-SPEC.md) — مشخصات و ثبت اطلاعات VPS
- [`docs/27-OPENCODE-WORKFLOW.md`](./docs/27-OPENCODE-WORKFLOW.md) — Workflow مهارت‌ها و MCP
- [`docs/28-DEMO-STATUS.md`](./docs/28-DEMO-STATUS.md) — وضعیت و شواهد دمو
- [`AGENTS.md`](./AGENTS.md) — دستورالعمل Agentها

---

## ساختار پیش‌روی پروژه

```text
Jarist/
├── docs/          # مستندات (منبع حقیقت)
├── website/       # سایت عمومی SEO-first
├── app/           # React PWA
├── backend/       # Laravel API + Filament Admin
├── packages/      # design tokens / UI مشترک
├── infra/         # Docker / deploy
├── scripts/       # dev / setup / deploy
└── tests/         # E2E / fixtures
```

---

## فاز ۱

- **Agent OS:** حساب، سازمان، پروژه، سایت، کیف پول اعتبار، Threads، Brand Brain، Library، ایجنت، تأیید، اعلان
- **بهینه سازی وب سایت:** اتصال وردپرس و GSC، audit، یافته‌ها، محتوا، گزارش
- **پشتیبانی وب سایت:** پلاگین سلامت، پایش، incident، تشخیص، اقدام امن، تیکت
- **تولید محتوا:** متن، عکس، ویدیوی کوتاه (فاز ۲)
- **برندینگ/طراحی وب/مارکتینگ/ورکفلو:** UI-first + فازهای بعد
- **پلن‌ها:** راه‌اندازی، رشد، آژانس + سازندهٔ سفارشی
- **Admin:** مدیریت tenant، پرداخت، Run، Provider، Media، Monitoring
- **PWA:** نصب‌پذیر، اعلان، موبایل‌فرست

---

## قواعد پروژه

1. `docs/` منبع حقیقت است؛ تغییر رفتار بدون به‌روزرسانی مستندات ممنوع.
2. هر اقدام پرریسک ایجنت نیاز به Approval دارد.
3. هر تغییر حساس Audit می‌شود.
4. هر هزینهٔ AI باید Usage Event داشته باشد.
5. Tenant Isolation در همهٔ لایه‌ها اجباری است.
6. تغییرات با Feature Flag و Rollback همراه باشند.
7. کاربر نهایی provider/model را نمی‌بیند؛ فقط «ایجنت جاریست» و اعتبار.
