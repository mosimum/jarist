# Jarist — Implementation Structure

**نسخه:** 1.0  
**مخاطب:** تیم اجرا، فرانت‌اند، بک‌اند، DevOps  
**پیش‌نیاز:** `05-TECH-ARCHITECTURE.md`، `13-PHASE-1-MVP-SPEC.md`

---

## ۱. هدف

تعریف ساختار پوشه‌ها، مرز ماژول‌ها، قراردادهای کد و مسیر انتقال مستندات به پروژهٔ اصلی:

`C:\Users\mostafa\Desktop\Jarist`

---

## ۲. ساختار پیشنهادی پروژه

```text
Jarist/
├── docs/                         # همهٔ مستندات این ست
│   ├── 00-INDEX.md
│   ├── 01-BUSINESS-STRATEGY.md
│   ├── ...
│   └── 23-IMPLEMENTATION-STRUCTURE.md
│
├── website/                      # سایت عمومی SEO-first
│   ├── src/
│   │   ├── pages/
│   │   ├── components/
│   │   ├── layouts/
│   │   ├── content/
│   │   └── styles/
│   ├── public/
│   ├── astro.config.mjs
│   └── package.json
│
├── app/                          # React PWA
│   ├── src/
│   │   ├── app/
│   │   ├── features/
│   │   ├── components/ui/
│   │   ├── lib/
│   │   ├── styles/
│   │   └── types/
│   ├── public/
│   ├── vite.config.ts
│   └── package.json
│
├── backend/                      # Laravel
│   ├── app/
│   │   ├── Core/
│   │   ├── Modules/
│   │   ├── Integrations/
│   │   ├── Filament/
│   │   └── Providers/
│   ├── database/
│   ├── routes/
│   ├── tests/
│   ├── config/
│   ├── composer.json
│   └── artisan
│
├── packages/                     # مشترک
│   ├── ui/                       # design system (اختیاری)
│   ├── tokens/                   # design tokens JSON/CSS
│   └── config/                   # eslint/tsconfig مشترک
│
├── infra/
│   ├── docker/
│   │   ├── app.Dockerfile
│   │   ├── web.Dockerfile
│   │   ├── worker.Dockerfile
│   │   └── agent.Dockerfile
│   ├── compose.yml
│   ├── compose.prod.yml
│   ├── caddy/
│   └── scripts/
│
├── scripts/
│   ├── dev.ps1
│   ├── setup.ps1
│   ├── deploy.ps1
│   └── backup.ps1
│
├── tests/
│   ├── e2e/
│   └── fixtures/
│
├── .github/workflows/            # یا GitLab CI
├── .editorconfig
├── .gitignore
├── README.md
└── .env.example
```

---

## ۳. مرز ماژول‌ها (بک‌اند)

```text
app/Core/
├── Auth/
├── Organizations/
├── Memberships/
├── Projects/
├── Sites/
├── Connections/
├── Billing/
├── Credits/
├── Plans/            # ۳ پلن + سازندهٔ سفارشی
├── Invoices/
├── Agents/
├── Threads/          # گفتگوها و پیام‌ها
├── Brand/            # Brand Brain
├── Media/            # کتابخانه و jobها
├── ModelGateway/     # routing/fallback/opacity
├── Approvals/
├── Artifacts/
├── Notifications/
├── Audit/
└── Support/

app/Modules/Branding/
app/Modules/WebDesign/
app/Modules/Care/
app/Modules/Seo/
app/Modules/Content/
app/Modules/Marketing/
app/Modules/Workflow/

# هر ماژول:
# Actions/ Jobs/ Models/ Services/ Http/ Policies/ Tests/

app/Integrations/
├── WordPress/
├── GoogleSearchConsole/
├── WooCommerce/
├── AiProviders/
├── MediaProviders/   # image/video/tts/music
├── Telegram/
├── Sms/
└── Payments/
```

**قواعد:**
- `Core` به `Modules` وابسته نیست.
- `Modules` به `Core` وابسته است.
- `Integrations` interface عمومی دارد.
- هر ماژول route/policy/test خودش.
- event/messaging برای ارتباط بین ماژول‌ها.

---

## ۴. فرانت‌اند

```text
app/src/
├── app/
│   ├── router.tsx
│   ├── providers.tsx
│   ├── shell/
│   │   ├── AppShell.tsx
│   │   ├── Header.tsx
│   │   ├── WorkspaceRail.tsx
│   │   ├── ThreadList.tsx
│   │   ├── AgentDock.tsx
│   │   └── Inspector.tsx
│   └── guards/
├── features/
│   ├── auth/
│   ├── onboarding/
│   ├── home/
│   ├── threads/
│   ├── brand/
│   ├── library/
│   ├── branding/
│   ├── web-design/
│   ├── care/
│   ├── seo/
│   ├── content/
│   ├── marketing/
│   ├── workflows/
│   ├── plans/
│   ├── approvals/
│   ├── runs/
│   ├── billing/
│   ├── settings/
│   └── support/
├── components/ui/
├── lib/
│   ├── api/
│   ├── sse/
│   ├── auth/
│   ├── format/
│   ├── media/
│   └── analytics/
├── styles/
└── types/
```

**قواعد:**
- هر feature: `pages`, `components`, `hooks`, `api`, `types`.
- fetch فقط در `api`.
- query key استاندارد.
- error boundary per feature.
- بدون منطق کسب‌وکار در component.

---

## ۵. سایت عمومی

```text
website/src/
├── pages/
│   ├── index.astro
│   ├── seo.astro
│   ├── care.astro
│   ├── pricing.astro
│   ├── blog/
│   └── tools/
├── components/
├── layouts/
├── content/
└── styles/
```

**قواعد:**
- SSR/SSG.
- schema.
- sitemap.
- OG image.
- بدون JS غیرضروری.

---

## ۶. قراردادهای کد

### PHP
- PSR-12 + Laravel Pint.
- `declare(strict_types=1)` در فایل‌های جدید (در صورت سازگاری).
- Service/Action/Policy.
- FormRequest.
- API Resource.
- Enum برای وضعیت‌ها.
- تست Pest/PHPUnit.

### TypeScript
- strict.
- no `any` بدون دلیل.
- Zod برای schema.
- TanStack Query.
- نام‌گذاری.
- تست Playwright.

### Git
- branch: `feat/...`, `fix/...`, `chore/...`.
- commit conventional.
- PR template.
- review حداقل ۱ نفر.
- CI اجباری.

---

## ۷. محیط‌ها

| محیط | دامنه | داده |
|---|---|---|
| local | localhost | seed |
| staging | stage.jarist.ir | demo |
| production | jarist.ir | واقعی |

---

## ۸. راه‌اندازی محلی

```bash
# backend
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

# app
cd app
npm install
npm run dev

# website
cd website
npm install
npm run dev

# infra
docker compose -f infra/compose.yml up -d
```

---

## ۹. Phase 1 File Map

### Backend
- `app/Core/Auth/*`
- `app/Core/Organizations/*`
- `app/Core/Projects/*`
- `app/Core/Sites/*`
- `app/Core/Billing/*`
- `app/Core/Credits/*`
- `app/Core/Plans/*`
- `app/Core/Agents/*`
- `app/Core/Threads/*`
- `app/Core/Brand/*`
- `app/Core/Media/*`
- `app/Core/ModelGateway/*`
- `app/Core/Approvals/*`
- `app/Modules/Seo/*`
- `app/Modules/Care/*`
- `app/Modules/Content/*`
- `app/Modules/Branding/*`
- `app/Integrations/WordPress/*`
- `app/Integrations/GoogleSearchConsole/*`
- `app/Integrations/AiProviders/*`
- `app/Integrations/MediaProviders/*`
- `app/Filament/*`

### Frontend
- `features/auth`
- `features/onboarding`
- `features/home`
- `features/threads`
- `features/brand`
- `features/library`
- `features/seo`
- `features/care`
- `features/content`
- `features/plans`
- `features/approvals`
- `features/runs`
- `features/billing`
- `features/settings`
- `features/support`

### Website
- `pages/index`
- `pages/seo`
- `pages/care`
- `pages/pricing`

---

## ۱۰. انتقال مستندات به پروژه

**در Plan mode امکان نوشتن در `C:\Users\mostafa\Desktop\Jarist` نیست.**

بعد از خروج از Plan mode:

```powershell
New-Item -ItemType Directory -Force "C:\Users\mostafa\Desktop\Jarist\docs"
Copy-Item "C:\Users\mostafa\.opencode\plan\jarist\*.md" "C:\Users\mostafa\Desktop\Jarist\docs\" -Force
```

سپس:
- `README.md` پروژه به `docs/00-INDEX.md` لینک بدهد.
- `docs/` منبع حقیقت باشد.
- تغییرات مستندات با PR.

---

## ۱۱. Definition of Done فاز ۱

- [ ] ساختار پوشه‌ها.
- [ ] backend + app + website.
- [ ] docs منتقل.
- [ ] CI.
- [ ] staging.
- [ ] seed.
- [ ] auth/org/site.
- [ ] SEO/Care MVP.
- [ ] PWA.
- [ ] admin.
- [ ] monitoring.
- [ ] tests.
- [ ] runbook.

---

## ۱۲. قواعد نگهداری

- هر قابلیت جدید: docs + test + feature flag.
- هر تغییر schema: migration + backup.
- هر provider جدید: manifest + test + cost.
- هر صفحه: RTL + accessibility + error states.
- هر release: changelog.
