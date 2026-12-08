# Jarist — Design System

**نسخه:** 1.0  
**مخاطب:** طراح UI/UX، فرانت‌اند، برند  
**پیش‌نیاز:** `03-UX-IA.md`

---

## ۱. جهت طراحی

**Jarist = جریان + اعتماد + دقت.**

- **جریان:** خطوط پیوسته، مسیرها، حرکت آرام، بدون شلوغی.
- **اعتماد:** فضای خالی، تایپوگرافی محکم، شفافیت داده، رنگ‌های آرام.
- **دقت:** جدول‌های خوانا، وضعیت‌های روشن، جزئیات فنی قابل درک.
- **انسانی:** فارسی روان، لحن آرام، بدون ربات کلیشه‌ای.

**Dark-first** با دارک‌مود پیش‌فرض و حالت روشن اختیاری. حس «ابزار حرفه‌ای» نه «داشبورد شرکتی خسته‌کننده».

---

## ۲. پالت رنگ (فلونو)

### ۲.۱ Primitive
| توکن | Hex | کاربرد |
|---|---|---|
| Electric Lime | `#C7F464` | برند، CTA، پالس، فوکوس |
| Lime Hover | `#D6FF7A` | hover برند |
| Graphite | `#202522` | متن، سطوح تیره، متن روی Lime |
| Soft Background | `#F7F9F6` | حالت روشن |
| Pure White | `#FFFFFF` | کارت‌ها |
| Muted Sage | `#A9B5A5` | متن ثانویه، خطوط پس‌زمینه |
| Deep Canvas | `#0B0F0D` | پس‌زمینهٔ دارک |
| Dark Surface | `#171B19` | کارت دارک |
| Dark Subtle | `#1F2622` | سطح ثانویه |
| Dark Border | `#2A302C` | مرز دارک |
| Coral | `#F07A68` | خطر |
| Saffron | `#E8C15A` | هشدار |
| Green | `#7ED957` | موفق |
| Blue | `#8AB4F8` | اطلاعات |

### ۲.۲ Semantic
| توکن | Dark (پیش‌فرض) | Light | کاربرد |
|---|---|---|---|
| bg-canvas | `#0B0F0D` | `#F7F9F6` | پس‌زمینهٔ صفحه |
| bg-surface | `#171B19` | `#FFFFFF` | کارت |
| bg-subtle | `#1F2622` | `#EFF3ED` | سطح ثانویه |
| text-primary | `#F7F9F6` | `#202522` | متن اصلی |
| text-secondary | `#A9B5A5` | `#5C6A61` | متن ثانویه |
| text-muted | `#7E8A82` | `#7E8A82` | متن کم‌رنگ |
| border-default | `#2A302C` | `#DDE3DC` | مرز |
| brand-primary | `#C7F464` | `#C7F464` | CTA/Accent |
| brand-text | `#C7F464` | `#4F6B12` | لینک/متن برند |
| brand-soft | `rgba(199,244,100,.12)` | `rgba(199,244,100,.24)` | سطح برند |
| success | `#7ED957` | `#2E9E5B` | موفق |
| warning | `#E8C15A` | `#B8861F` | هشدار |
| danger | `#F07A68` | `#D95C4B` | خطر |
| info | `#8AB4F8` | `#3B82F6` | اطلاعات |
| focus-ring | `#C7F464` | `#4F6B12` | فوکوس |

### ۲.۳ Component
| توکن | مقدار |
|---|---|
| button-primary-bg | brand-primary |
| button-primary-fg | `#202522` (Graphite) |
| button-primary-hover | `#D6FF7A` |
| button-secondary-bg | transparent |
| button-secondary-border | border-default |
| card-bg | bg-surface |
| card-border | border-default |
| card-radius | 16px |
| input-bg | bg-surface |
| input-border | border-default |
| input-focus | focus-ring |
| badge-success-bg | green-100 |
| badge-warning-bg | saffron-100 |
| badge-danger-bg | coral-100 |

**قواعد:**
- Lime فقط برای اقدام اصلی، فوکوس و پالس؛ نه همه‌جا.
- روی Lime همیشه متن Graphite؛ هرگز متن سفید یا Lime روی Lime.
- Lime به‌عنوان متن روی سفید ممنوع؛ از `brand-text` تیره‌تر استفاده شود.
- زرد فقط برای هشدار/توجه.
- قرمز فقط برای خطر/خطا.
- رنگ تنها حامل معنا نباشد؛ آیکون/متن همراه.

---

## ۳. تایپوگرافی

### فونت
- کل رابط: **Kalameh FaNum**
- استک: `"Kalameh FaNum", ui-sans-serif, system-ui, Tahoma, sans-serif`
- وزن‌ها: 400، 600، 700، 800، 900
- فایل‌ها: `public/fonts/KalamehFaNum-*.woff2`
- لاتین: همان استک با fallback سیستم
- اعداد: Kalameh FaNum برای متن فارسی؛ tabular برای جدول.

### مقیاس
| توکن | اندازه | line-height | کاربرد |
|---|---|---|---|
| display-1 | 48px | 1.15 | Hero |
| display-2 | 40px | 1.2 | تیتر لندینگ |
| h1 | 32px | 1.25 | تیتر صفحه |
| h2 | 24px | 1.3 | بخش |
| h3 | 20px | 1.35 | کارت |
| body-lg | 18px | 1.7 | متن اصلی |
| body | 16px | 1.7 | متن |
| body-sm | 14px | 1.6 | کمک |
| caption | 12px | 1.5 | برچسب |
| mono | 13px | 1.6 | کد/داده |

**قواعد:**
- حداکثر عرض متن ۷۲ کاراکتر.
- تیترها ۶۰۰/۷۰۰، متن ۴۰۰/۵۰۰.
- اعداد فارسی در متن، لاتین در جدول‌های فنی.
- تاریخ شمسی پیش‌فرض، میلادی در tooltip.

---

## ۴. فاصله، شعاع، سایه

### Spacing (4px base)
`4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80, 96`

| کاربرد | مقدار |
|---|---|
| داخل کارت | 24px |
| بین کارت‌ها | 16–24px |
| بخش‌ها | 48–64px |
| فرم | 16px |
| جدول | 12px vertical |

### Radius
- sm: 8px
- md: 12px
- lg: 16px
- xl: 24px
- pill: 999px

### Shadow
| توکن | مقدار |
|---|---|
| shadow-xs | `0 1px 2px rgba(11,20,24,.06)` |
| shadow-sm | `0 2px 8px rgba(11,20,24,.08)` |
| shadow-md | `0 8px 24px rgba(11,20,24,.10)` |
| shadow-lg | `0 16px 40px rgba(11,20,24,.14)` |

---

## ۵. حرکت

| توکن | مدت | easing | کاربرد |
|---|---|---|---|
| fast | 120ms | ease-out | hover/focus |
| base | 200ms | cubic-bezier(.2,.8,.2,1) | باز/بسته |
| slow | 320ms | cubic-bezier(.2,.8,.2,1) | صفحه/مودال |
| run | 600ms | linear | progress |

**قواعد:**
- انیمیشن فقط برای توضیح تغییر وضعیت.
- بدون parallax سنگین.
- `prefers-reduced-motion` => حذف حرکت.
- اسکلت/شیمر آرام.

---

## ۶. آیکون‌گرافی

- لوگوی برند: `public/logo/jarist-symbol.png` (پس‌زمینه transparent، استخراج‌شده از لوگوی ارائه‌شده).
- کتابخانهٔ اصلی: **Iconsax** (`iconsax-react`).
- استایل اجباری آیکون‌های ابزار/لندینگ: **Broken**.
- در نبود آیکون مناسب، نزدیک‌ترین Iconsax، سپس Lucide.
- اندازه: 16, 20, 24, 32.
- آیکون + متن برای اقدامات مهم.
- آیکون کارت‌های لندینگ:
  - برندینگ: `MagicStar`
  - طراحی سایت: `PenTool`
  - پشتیبانی سایت: `ShieldTick`
  - بهینه سازی سایت: `SearchNormal`
  - تولید محتوا: `VideoPlay`
  - مارکتینگ: `Chart21`
  - ساخت ورک فلو: `Hierarchy`
- Play/Pause ویدیو: Iconsax `Play`/`Pause` با استایل Linear برای خوانایی.

---

## ۷. کامپوننت‌ها

### ۷.۱ Button
| variant | کاربرد | استایل |
|---|---|---|
| primary | CTA اصلی | Lime bg, Graphite text |
| secondary | اقدام ثانویه | transparent, border |
| ghost | لینک/ابزار | بدون border |
| danger | حذف/خطر | coral |
| subtle | داخل کارت | dark subtle bg |

State: default / hover / active / focus / disabled / loading.
- حداقل ارتفاع 44px.
- loading با spinner + متن.

### ۷.۲ Input / Textarea / Select
- label بالا، helper زیر، error زیر.
- border 1px، focus ring 2px.
- RTL کامل.
- شمارندهٔ کاراکتر برای متن‌های محدود.

### ۷.۳ Card
- padding 24px، radius 16px، border 1px.
- header: عنوان + action.
- body.
- footer اختیاری.

### ۷.۴ Stat / KPI Card
- label، value، change، sparkline.
- منبع داده در tooltip.
- وضعیت loading/empty.

### ۷.۵ Table
- header sticky.
- row hover.
- ستون اقدام.
- pagination.
- empty state.
- responsive: کارت در موبایل.

### ۷.۶ Tabs
- underline برای صفحه.
- pill برای فیلتر.
- RTL.

### ۷.۷ Badge / Status
- success / warning / danger / info / neutral.
- آیکون + متن.
- اندازهٔ sm/md.

### ۷.۸ Timeline
- vertical برای Run.
- step: آیکون، عنوان، توضیح، زمان، هزینه.
- وضعیت: pending/running/done/failed/skipped.
- کلیک => drawer جزئیات.

### ۷.۹ Approval Card
- عنوان، خلاصه، هزینه، مجوز، ریسک، rollback.
- دکمه‌ها: تأیید، رد، توضیح.
- اگر high-risk: checkbox «می‌دانم چه تغییری می‌دهم».

### ۷.۱۰ Agent Bubble / Panel
- پیام ایجنت با آواتار.
- پیام کاربر.
- کارت اقدام درون پیام.
- citation/evidence.
- «این پاسخ را مفید بود؟»

### ۷.۱۱ Cost Chip
- «~۱۵ اعتبار» + tooltip تفکیک.
- رنگ warning اگر نزدیک سقف.

### ۷.۱۲ Diff Viewer
- before/after.
- line added/removed.
- copy/rollback.

### ۷.۱۳ Chart
- Chart.js / Recharts.
- palette برند.
- tooltip فارسی.
- empty/loading.
- بدون 3D.

### ۷.۱۴ Modal / Drawer
- modal برای تأیید کوتاه.
- drawer برای جزئیات (سمت چپ در RTL).
- focus trap.
- ESC.

### ۷.۱۵ Toast
- موفق/خطا/اطلاع.
- ۴ ثانیه.
- action اختیاری.

### ۷.۱۶ Command Palette
- `Ctrl/Cmd + K`.
- جست‌وجوی صفحه/پروژه/سایت/اقدام.
- keyboard navigation.

### ۷.۱۷ Onboarding Stepper
- ۴ گام.
- progress.
- skip.
- بازگشت.

### ۷.۱۸ Empty State
- آیکون.
- عنوان.
- توضیح.
- CTA.
- لینک راهنما.

### ۷.۱۹ Thread List / Message
- لیست گفتگو با context و آخرین پیام.
- پیام: متن/فایل/پلن/اجرا/تأیید/خروجی.
- Citation و cost chip.
- Fork/retry/copy.

### ۷.۲۰ Brand Kit Editor
- پوزیشن/مخاطب/لحن.
- پالت/فونت/لوگو.
- پیش‌نمایش زنده.
- نسخه و «فراموش کن».

### ۷.۲۱ Media Canvas / Video Timeline
- بوم عکس با ابزار ادیت.
- تایم‌لاین با ترک ویدیو/صدا/موسیقی/زیرنویس.
- کارت صحنه + هزینه.
- پیش‌نمایش نسبت تصویر.

### ۷.۲۲ Workspace Rail
- ۷ آیکون + نام.
- وضعیت badge (تأیید/خطا).
- جمع‌شو در موبایل.

### ۷.۲۳ Plan / Credit
- Plan Card با اعتبار/ظرفیت/ویژگی.
- Credit Chip با برآورد.
- Plan Builder با خلاصهٔ چسبان.
- مقایسه با پلن استاندارد.

---

## ۸. RTL

- `dir="rtl"` روی html.
- Tailwind logical properties: `ms-*`, `me-*`, `ps-*`, `pe-*`.
- آیکون‌های جهت‌دار: `rtl:rotate-180`.
- نمودارها: محور از راست.
- Drawer از چپ.
- متن لاتین در `dir="ltr"` محلی.
- اعداد: `font-variant-numeric: tabular-nums`.

---

## ۹. Responsive

| breakpoint | عرض | رفتار |
|---|---|---|
| sm | 375 | یک ستون، bottom nav |
| md | 768 | دو ستون، sidebar جمع‌شده |
| lg | 1024 | sidebar کامل |
| xl | 1280 | محتوای گسترده |
| 2xl | 1536 | max-width |

- موبایل: کارت‌ها زیر هم، جدول => کارت.
- دسکتاپ: sidebar + content + agent dock.
- tablet: sidebar icon-only.

---

## ۱۰. دارک‌مود

- **Dark پیش‌فرض** است.
- `data-theme="dark"` روی html (یا بدون attribute با توکن‌های dark).
- حالت روشن: `data-theme="light"`.
- قبل از React، تم در `index.html` ست می‌شود تا فلش سفید نباشد.
- tokens semantic عوض می‌شوند.
- کنتراست مستقل تست شود.
- تصاویر/لوگو نسخهٔ تیره.
- chart palette تیره؛ Lime روی Graphite.
- بدون سفید خالص در پس‌زمینه.

### Scrollbar
- Thumb: Lime `#C7F464`.
- Track: `#0B0F0D` در دارک، `#F7F9F6` در لایت.
- ضخامت: `10px`، گوشهٔ گرد، بدون دکمه‌های بالا/پایین.
- Hover: `#D6FF7A`.

---

## ۱۱. Tailwind / shadcn mapping

```css
@theme {
  --color-canvas: #0B0F0D;
  --color-surface: #171B19;
  --color-graphite: #202522;
  --color-soft: #F7F9F6;
  --color-sage: #A9B5A5;
  --color-lime: #C7F464;
  --color-lime-hover: #D6FF7A;
  --color-coral: #F07A68;
  --color-saffron: #E8C15A;
  --color-blue: #8AB4F8;
  --radius-card: 16px;
  --font-sans: "Kalameh FaNum", ui-sans-serif, system-ui, Tahoma, sans-serif;
}
```

- از shadcn/Radix برای dialog/dropdown/tabs/tooltip/toast.
- کامپوننت‌های سفارشی در `components/ui`.
- variant با `cva`.
- بدون hex مستقیم در کامپوننت.

---

## ۱۲. محتوا و میکروکپی

- عنوان = Benefit، نه Feature.
- دکمه = فعل + نتیجه.
- خطا = چه شد + چه کنیم.
- tooltip = منبع داده + تاریخ.
- اعداد = واحد + منبع.
- بدون اصطلاح انگلیسی بدون توضیح.

---

## ۱۳. Do / Don't

| Do | Don't |
|---|---|
| فضای خالی کافی | پرکردن همه‌چیز |
| یک CTA اصلی | چند CTA رقیب |
| رنگ برند برای اقدام | رنگین‌کمانی |
| داده با منبع | عدد بی‌منبع |
| آیکون + متن | آیکون تنها برای اقدام مهم |
| انیمیشن ظریف | حرکت دائمی |
| فارسی روان | ترجمهٔ ماشینی |
| موبایل واقعی | کوچک‌کردن دسکتاپ |

---

## ۱۴. تحویل به فرانت‌اند

- Figma با توکن‌های نام‌گذاری‌شده.
- Storybook برای کامپوننت‌ها.
- spec هر کامپوننت: state، اندازه، رفتار RTL، accessibility.
- design tokens در JSON/CSS.
- screenshot مرجع برای QA.
