# Jarist — Integrations & API

**نسخه:** 2.0  
**مخاطب:** بک‌اند، تیم WordPress، موبایل/فرانت‌اند، DevOps  
**پیش‌نیاز:** `05-TECH-ARCHITECTURE.md`، `07-AGENT-SYSTEM.md`، `31-MODEL-GATEWAY.md`

---

## ۱. اصول اتصال

1. **کمترین دسترسی.** هر connector فقط scope لازم را می‌گیرد.
2. **بدون ذخیرهٔ رمز خام.** secret رمزنگاری‌شده، قابل revoke.
3. **Idempotent.** هر callback/webhook دوبار اثر نکند.
4. **قابل مشاهده.** آخرین sync، خطا، latency.
5. **قابل قطع.** دکمهٔ disconnect + پاک‌سازی token.
6. **قابل تست.** هر اتصال دکمهٔ «تست» دارد.
7. **قابل جایگزینی.** interface مشترک برای providerها.

---

## ۲. WordPress Connector

### ۲.۱ هدف
اتصال امن سایت مشتری به جاریست برای:
- Health/heartbeat
- SEO audit و meta
- ساخت پیش‌نویس
- اقدامات امن Care
- گزارش

### ۲.۲ نصب
1. دانلود ZIP از اپ.
2. نصب و فعال‌سازی در WP.
3. کپی «Site Key» از جاریست.
4. Paste در تنظیمات پلاگین.
5. تست اتصال.

### ۲.۳ احراز هویت
- Application Password وردپرس **یا** HMAC secret.
- هدر: `X-Jarist-Site-Key` + `X-Jarist-Signature`.
- امضا: `HMAC-SHA256(method + path + body + timestamp)`.
- timestamp ± ۵ دقیقه.
- nonce برای جلوگیری از replay.

### ۲.۴ Endpointهای پلاگین (REST)
| Method | Route | کار |
|---|---|---|
| GET | `/jarist/v1/ping` | سلامت اتصال |
| GET | `/jarist/v1/health` | نسخه WP/PHP/plugins/theme/SSL/disk |
| GET | `/jarist/v1/pages?per_page=` | لیست صفحات |
| GET | `/jarist/v1/pages/{id}` | جزئیات صفحه |
| POST | `/jarist/v1/pages/{id}/meta` | به‌روزرسانی title/description |
| POST | `/jarist/v1/posts/draft` | ساخت پیش‌نویس |
| POST | `/jarist/v1/cache/clear` | پاک‌سازی کش |
| POST | `/jarist/v1/backup` | شروع بکاپ |
| GET | `/jarist/v1/backup/{id}` | وضعیت بکاپ |
| POST | `/jarist/v1/plugins/{slug}/update` | آپدیت با بکاپ |
| GET | `/jarist/v1/logs/summary` | خلاصهٔ خطا |
| POST | `/jarist/v1/verify` | اجرای تست‌های سلامت |

### ۲.۵ قواعد
- همه endpointها `permission_callback` + capability.
- غیرفعال‌کردن XML-RPC لازم نیست.
- حداقل WP 6.4، PHP 8.1.
- سازگاری HPOS برای ووکامرس.
- بدون نوشتن مستقیم در دیتابیس.
- log بدون secret.
- rate limit per site.

### ۲.۶ Heartbeat
```json
{
  "site_id": "uuid",
  "url": "https://example.com",
  "wp_version": "6.7",
  "php_version": "8.2",
  "theme": "storefront",
  "plugins_outdated": 2,
  "ssl_expiry": "2027-03-01",
  "disk_free_mb": 2048,
  "debug_log_errors": 3,
  "timestamp": "2026-12-02T10:00:00Z"
}
```

### ۲.۷ خطاها
| کد | معنی | رفتار |
|---|---|---|
| `WP_AUTH_FAILED` | کلید/امضا | قطع اتصال + راهنما |
| `WP_TIMEOUT` | کندی/فایروال | retry + هشدار |
| `WP_VERSION_UNSUPPORTED` | نسخه قدیمی | پیام ارتقا |
| `WP_PERMISSION` | دسترسی | راهنمای نقش |
| `WP_BACKUP_FAILED` | بکاپ | توقف اقدام |

---

## ۳. Google Search Console

- OAuth 2.0 یا Service Account.
- Scope: `webmasters.readonly`.
- Property انتخاب شود.
- Sync روزانه: query/page/date/device/country.
- نگهداری ۱۶ ماه.
- خطاها: 401/403/quota.
- UI: وضعیت اتصال + آخرین sync.

---

## ۴. WooCommerce (فاز ۲)

- REST API با consumer key/secret.
- Webhooks برای order/product/stock.
- Read-only اول: products, orders, inventory, reviews.
- Write با approval: price, stock, order status, coupon.
- HPOS compatibility.
- بدون دسترسی مستقیم به postmeta.
- rate limit و pagination.

---

## ۵. Telegram

- Bot Token.
- Chat ID.
- `sendMessage`, `sendPhoto`, `sendDocument`.
- اعلان: approval, incident, report.
- retry و log بدون token.
- deep link به اپ.

---

## ۶. SMS (Faraz)

- OTP pattern.
- هشدار اضطراری.
- rate limit.
- test mode.
- log بدون کد.

---

## ۷. Email / Push

- Email برای فاکتور/گزارش (فاز ۱ محدود).
- Web Push با FCM برای PWA.
- تنظیمات per user.

---

## ۸. پرداخت

- Zarinpal/Zibal.
- callback امن + verify.
- idempotency.
- فاکتور/رسید.
- کارت‌به‌کارت با تأیید ادمین.
- refund دستی (فاز ۱).

---

## ۹. AI Providers

| Provider | کاربرد | ملاحظه |
|---|---|---|
| OpenAI | planner/writer | هزینه، دسترسی |
| Anthropic | reasoning/long context | هزینه |
| Gemini | multimodal/ارزان | quota |
| OpenRouter | fallback/تنوع | rate limit |
| Groq | سرعت | محدودیت مدل |
| محلی/Ollama | تست/آفلاین | کیفیت |

**Media Providers:**
| Provider | نوع | کاربرد | ملاحظه |
|---|---|---|---|
| Gemini Image | image | تولید/ویرایش | quota |
| OpenAI Image | image | تولید/ویرایش | هزینه |
| Flux | image | کیفیت/کنترل | GPU/سرویس |
| Ideogram | image | متن در تصویر | فارسی محدود |
| Recraft | image/vector | برند/وکتور | هزینه |
| Runway | video | تولید/ادیت | هزینه |
| Kling | video | کیفیت | دسترسی |
| Luma | video | سینمایی | هزینه |
| Pika | video | سریع | مدت محدود |
| ElevenLabs | voice | TTS | هزینه |
| Azure Speech | voice | TTS فارسی | دسترسی |
| Local TTS | voice | حریم خصوصی | کیفیت |
| کتابخانهٔ موسیقی | music | لایسنس‌دار | اولویت |

**Gateway:**
- نقش‌ها و fallback.
- timeout/retry.
- cost tracking.
- JSON schema.
- redaction.
- بدون کلید در فرانت.
- صف جدا برای render.
- watermark/Moderation.

---

## ۱۰. Webhooks

### inbound
- `wordpress.health`
- `wordpress.event`
- `payment.callback`
- `telegram.update`

### outbound
- `run.completed`
- `media.job.completed`
- `media.job.failed`
- `incident.opened`
- `approval.requested`
- `invoice.paid`
- `plan.quote.created`
- `workflow.run.completed`

**قواعد:**
- امضا `X-Jarist-Signature`.
- retry با backoff.
- idempotency key.
- log status.
- allowlist URL.

---

## ۱۱. API Spec

### ۱۱.۱ قرارداد
```text
Base: https://api.jarist.ir/api/v1
Auth: Bearer <sanctum-token>
Content-Type: application/json
Accept-Language: fa
```

### ۱۱.۲ Envelope
```json
{
  "success": true,
  "data": {},
  "meta": { "request_id": "req_..." }
}
```

خطا:
```json
{
  "success": false,
  "message": "پیام فارسی",
  "code": "SEO_AUDIT_FAILED",
  "errors": {},
  "meta": { "request_id": "req_..." }
}
```

**قاعدهٔ opacity:** پاسخ‌های کاربر نباید `provider`، `model`، `tokens` یا خطای خام upstream داشته باشند. این‌ها فقط در admin/observability داخلی‌اند. خطاها به کد فارسی + `request_id` نگاشت می‌شوند.

### ۱۱.۳ Page
- `?page=1&per_page=20`
- response meta: current_page, last_page, total.

### ۱۱.۴ Endpointهای Core
| Method | Path | کار |
|---|---|---|
| POST | `/auth/otp/send` | ارسال OTP |
| POST | `/auth/otp/verify` | تأیید + token |
| POST | `/auth/logout` | خروج |
| GET | `/me` | پروفایل |
| GET/POST | `/organizations` | سازمان |
| GET/POST | `/projects` | پروژه |
| GET/POST | `/sites` | سایت |
| POST | `/sites/{id}/connect` | اتصال |
| POST | `/sites/{id}/test` | تست |
| GET | `/connections` | اتصالات |
| POST | `/connections/{id}/disconnect` | قطع |
| GET | `/wallet` | موجودی |
| GET | `/wallet/ledger` | ریز اعتبار |
| GET | `/invoices` | فاکتور |
| POST | `/invoices/{id}/pay` | پرداخت |
| GET | `/notifications` | اعلان |
| POST | `/notifications/{id}/read` | خوانده |
| GET | `/approvals` | تأییدها |
| POST | `/approvals/{id}/approve` | تأیید |
| POST | `/approvals/{id}/reject` | رد |
| GET | `/runs` | اجراها |
| GET | `/runs/{id}` | جزئیات |
| GET | `/runs/{id}/stream` | SSE |
| POST | `/runs/{id}/cancel` | لغو |
| POST | `/help/handoff` | انتقال به انسان |

### ۱۱.۵ Endpointهای Agent OS
| Method | Path | کار |
|---|---|---|
| GET/POST | `/threads` | لیست/ایجاد گفتگو |
| GET/PATCH/DELETE | `/threads/{id}` | جزئیات/ویرایش/حذف |
| POST | `/threads/{id}/messages` | پیام |
| POST | `/threads/{id}/fork` | Fork |
| GET | `/threads/search` | جست‌وجو |
| GET/POST | `/brand-kits` | Brand Kit |
| GET/PATCH | `/brand-kits/{id}` | ویرایش/نسخه |
| GET | `/library` | کتابخانهٔ خروجی/رسانه |
| POST | `/media/images` | تولید تصویر |
| POST | `/media/images/{id}/edit` | ادیت تصویر |
| POST | `/media/videos` | تولید ویدیو |
| POST | `/media/videos/{id}/edit` | ادیت ویدیو |
| POST | `/media/tts` | صدا |
| GET | `/media/jobs/{id}` | وضعیت job |
| GET/DELETE | `/media/assets/{id}` | جزئیات/حذف |
| POST | `/media/assets/{id}/approve` | تأیید |
| GET/POST | `/plans/custom` | پیش‌فاکتور سفارشی |
| GET | `/plans/custom/{id}` | جزئیات |

### ۱۱.۶ Endpointهای SEO
| Method | Path | کار |
|---|---|---|
| GET | `/seo/overview` | KPI |
| POST | `/seo/audits` | شروع audit |
| GET | `/seo/audits` | لیست |
| GET | `/seo/audits/{id}` | جزئیات |
| GET | `/seo/findings` | یافته‌ها |
| POST | `/seo/findings/{id}/fix` | پیشنهاد اصلاح |
| GET/POST | `/seo/keywords` | کلمات |
| POST | `/seo/keywords/research` | تحقیق |
| GET/POST | `/seo/content` | محتوا |
| POST | `/seo/content/{id}/brief` | brief |
| POST | `/seo/content/{id}/draft` | پیش‌نویس |
| POST | `/seo/content/{id}/publish-draft` | WP draft |
| GET | `/seo/rank` | رتبه |
| GET | `/seo/reports` | گزارش |

### ۱۱.۷ Endpointهای Care
| Method | Path | کار |
|---|---|---|
| GET | `/care/overview` | وضعیت |
| GET | `/care/health` | سلامت |
| GET | `/care/incidents` | incidentها |
| GET | `/care/incidents/{id}` | جزئیات |
| POST | `/care/incidents/{id}/diagnose` | تشخیص |
| POST | `/care/incidents/{id}/action` | اقدام |
| GET | `/care/tickets` | تیکت |
| POST | `/care/tickets` | ایجاد |
| POST | `/care/tickets/{id}/messages` | پیام |
| GET | `/care/reports` | گزارش |
| POST | `/care/emergency` | اضطراری |

### ۱۱.۸ Endpointهای سایر ورک‌اسپیس‌ها
| Method | Path | کار |
|---|---|---|
| GET/POST | `/branding/directions` | جهت خلاق |
| GET/POST | `/branding/logos` | لوگو |
| GET/POST | `/web/sitemap` | سایت‌مپ |
| GET/POST | `/web/pages` | صفحات |
| POST | `/web/launch` | انتشار |
| GET/POST | `/content/items` | محتوا |
| GET/POST | `/content/campaigns` | — |
| GET/POST | `/marketing/campaigns` | کمپین |
| GET/POST | `/marketing/research` | پژوهش |
| GET/POST | `/workflows` | ورک‌فلو |
| POST | `/workflows/{id}/test` | تست |
| POST | `/workflows/{id}/run` | اجرا |
| GET | `/workflows/{id}/runs` | اجراها |

### ۱۱.۹ Admin (internal)
- `/admin/tenants`
- `/admin/runs`
- `/admin/costs`
- `/admin/providers`
- `/admin/flags`
- `/admin/audit`

---

## ۱۲. خطاها و Rate Limit

| کد | HTTP | معنی |
|---|---|---|
| `AUTH_INVALID` | 401 | token |
| `FORBIDDEN` | 403 | نقش/مجوز |
| `NOT_FOUND` | 404 | |
| `VALIDATION` | 422 | |
| `RATE_LIMITED` | 429 | |
| `INSUFFICIENT_CREDITS` | 402 | |
| `CONNECTION_ERROR` | 502 | upstream |
| `AGENT_FAILED` | 500 | |
| `APPROVAL_REQUIRED` | 409 | |

Rate limit:
- OTP: 3/10min per phone.
- API: 60/min per user.
- audit: 5/hour per site.
- content: 20/day per site.

---

## ۱۳. Versioning

- `/v1` از روز اول.
- تغییر breaking => `/v2`.
- deprecation ۹۰ روز.
- changelog عمومی (فاز ۲).

---

## ۱۴. تست اتصال

هر connector:
- ping
- test read
- test write (dry-run)
- last checked
- error message فارسی
- disconnect
- audit
