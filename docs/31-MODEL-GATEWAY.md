# Jarist — Model Gateway & Provider Abstraction

**نسخه:** 1.0  
**تاریخ:** 2026-12-03  
**مخاطب:** بک‌اند، AI Ops، امنیت، محصول، QA  
**پیش‌نیاز:** `07-AGENT-SYSTEM.md`، `20-PROVIDERS-MODELS.md`، `30-MEDIA-ENGINE.md`

---

## ۱. هدف

همهٔ ابزارها، Subagentها و ورک‌اسپیس‌های جاریست فقط با **یک Gateway داخلی** حرف می‌زنند. هیچ ابزاری مستقیماً به API یک provider وصل نمی‌شود.

Gateway مسئول این‌هاست:

- انتخاب مدل بر اساس نقش (planner/writer/image/video/…)
- fallback و circuit breaker
- کنترل هزینه و بودجه
- rate limit و صف
- redaction و امنیت
- اندازه‌گیری مصرف
- **پنهان‌کردن provider/model از کاربر نهایی**
- نگاشت خطا به پیام فارسی
- ثبت trace برای admin

**اصل:** کاربر فقط «ایجنت جاریست» و «چه کاری انجام شد» را می‌بیند؛ نه provider، نه model، نه token.

---

## ۲. معماری

```text
Tool / Subagent / Workspace
        │
        ▼
┌───────────────────────────────────────────────┐
│            Jarist Model Gateway               │
│                                               │
│  Auth / Tenant / Run context                  │
│  Role Resolver                               │
│  Policy Engine (quality/cost/latency)         │
│  Provider Adapter                             │
│  Fallback Chain + Circuit Breaker             │
│  Budget Guard + Rate Limiter                  │
│  Cost Calculator                              │
│  Redactor / Logger / Tracer                   │
│  Error Mapper                                 │
└───────────────┬───────────────────────────────┘
                │
   ┌────────────┼────────────┬─────────────┐
   ▼            ▼            ▼             ▼
 OpenRouter   OpenAI      Anthropic     Gemini
 DeepSeek     Groq        Mistral       NVIDIA
 Media APIs   TTS APIs    Local/GPU     Mock
```

**قاعده:** هیچ کلید provider در فرانت‌اند یا ابزار نیست. فقط Gateway کلید دارد.

---

## ۳. چرخهٔ یک درخواست

```text
1. Tool/Agent درخواست می‌دهد:
   { role, workspace, run_id, input, mode, budget }
2. Gateway context را اعتبارسنجی می‌کند:
   tenant, permission, run, budget
3. Role Resolver مدل اصلی را انتخاب می‌کند.
4. Policy Engine حالت را اعمال می‌کند:
   fast / standard / precise
5. Provider Adapter درخواست را نرمال می‌کند.
6. Budget Guard سقف را بررسی می‌کند.
7. درخواست ارسال می‌شود.
8. پاسخ نرمال‌سازی می‌شود:
   text / json / tool_calls / image / video / audio
9. Redactor نام provider/model را از پاسخ کاربر حذف می‌کند.
10. usage_event ثبت می‌شود.
11. Trace برای admin ذخیره می‌شود.
12. پاسخ به Tool برمی‌گردد.
```

---

## ۴. نقش‌ها

| نقش | کاربرد | معیار انتخاب |
|---|---|---|
| `planner` | پلن/تصمیم | reasoning، JSON |
| `researcher` | جمع‌بندی/منبع | context، citation |
| `writer` | پیش‌نویس فارسی | کیفیت زبان |
| `humanizer` | روان‌سازی | لحن فارسی |
| `editor` | QA/ویرایش | دقت |
| `seo` | تحلیل سئو | reasoning + داده |
| `care` | تشخیص فنی | reasoning + tools |
| `verifier` | بررسی نتیجه | دقت/JSON |
| `summarizer` | خلاصه | سرعت/هزینه |
| `embedding` | حافظه/RAG | کیفیت/هزینه |
| `image` | تصویر | کیفیت/هزینه |
| `video` | ویدیو | کیفیت/زمان/هزینه |
| `voice` | TTS/دوبله | کیفیت فارسی |
| `music` | موسیقی | مجوز/کیفیت |
| `render` | رندر نهایی | سرعت/هزینه |

هر نقش:
- ۱ مدل اصلی.
- ۵ fallback.
- حداقل ۱ مدل ارزان.
- حداقل ۱ مدل با JSON/tools.
- eval جدا.

---

## ۵. حالت‌های کاربری (بدون افشای مدل)

| حالت | تجربه | نگاشت داخلی |
|---|---|---|
| سریع | پاسخ کوتاه‌تر، هزینهٔ کمتر | مدل ارزان/سریع |
| استاندارد | تعادل کیفیت/هزینه | مدل اصلی |
| دقیق | کیفیت بالاتر، زمان/هزینهٔ بیشتر | مدل قوی |

**قاعده:** کاربر فقط این سه حالت را می‌بیند؛ هیچ نام مدلی در UI نیست.

---

## ۶. سیاست انتخاب مدل

```text
priority =
  quality_score × role_weight
  + availability
  + latency_score
  - cost_penalty
  - error_penalty
```

**قواعد:**
- planner/writer/editor: کیفیت > هزینه.
- summarizer/humanizer: سرعت/هزینه > کیفیت.
- image/video: کیفیت + زمان + هزینه.
- اگر tenant بودجهٔ محدود دارد: مدل ارزان‌تر با هشدار کیفیت داخلی.
- اگر provider down است: fallback.
- اگر JSON/tool لازم است: فقط مدل‌های پشتیبان.
- اگر دادهٔ حساس است: local/mock یا provider با policy مناسب.

---

## ۷. Fallback و Circuit Breaker

```text
Role planner:
  1. primary
  2. fallback_1
  3. fallback_2
  4. fallback_3
  5. cheap
  6. local/mock
```

**قواعد:**
- 401/403 => disable موقت + alert.
- 429 => backoff + fallback.
- timeout => fallback.
- 5xx => fallback + health.
- 3 خطای متوالی => circuit open ۵ دقیقه.
- هزینهٔ fallback ثبت می‌شود.
- کیفیت fallback در eval بررسی می‌شود.

---

## ۸. نمای کاربر vs ادمین

| موضوع | کاربر نهایی | ادمین/AI Ops |
|---|---|---|
| نام provider | ❌ | ✅ |
| نام model | ❌ | ✅ |
| token count | ❌ | ✅ |
| هزینهٔ خام | ❌ (فقط اعتبار) | ✅ |
| خطای provider | ❌ (پیام فارسی + کد) | ✅ |
| انتخاب مدل | ❌ | ✅ |
| حالت سریع/دقیق | ✅ (بدون نام مدل) | ✅ |
| fallback | ❌ | ✅ |
| eval/quality score | ❌ | ✅ |

---

## ۹. نگاشت خطا

| خطای داخلی | پیام کاربر | کد |
|---|---|---|
| 401/403 provider | «اتصال سرویس برقرار نشد. دوباره تلاش می‌کنیم.» | `AI_AUTH` |
| 429 | «سرویس شلوغ است؛ چند لحظه بعد دوباره تلاش کن.» | `AI_BUSY` |
| timeout | «پاسخ دیر شد؛ دوباره تلاش می‌کنیم.» | `AI_TIMEOUT` |
| 5xx | «خطای موقت سرویس.» | `AI_UPSTREAM` |
| invalid JSON | «خروجی قابل استفاده نبود؛ دوباره تولید می‌کنیم.» | `AI_FORMAT` |
| budget | «اعتبار کافی نیست.» | `INSUFFICIENT_CREDITS` |
| moderation | «این محتوا مجاز نیست.» | `MEDIA_MODERATION` |
| render fail | «رندر ناموفق بود؛ اعتبار برگشت.» | `MEDIA_RENDER` |

**قاعده:** هیچ متن خام provider در پاسخ کاربر نیست. `request_id` برای پیگیری نمایش داده می‌شود.

---

## ۱۰. هزینه، بودجه و اعتبار

- Gateway `usage_event` ثبت می‌کند: tokens/images/video_seconds/audio_seconds/render_minutes.
- Cost Calculator هزینهٔ تومانی و اعتبار را حساب می‌کند.
- Budget Guard: global/provider/tenant/workspace/run.
- ۸۰٪ => هشدار.
- ۱۰۰٪ => توقف با پیام واضح.
- کاربر فقط اعتبار و دستهٔ مصرف می‌بیند.
- فاکتور: پلن، اعتبار، دستهٔ مصرف؛ بدون نام مدل.

---

## ۱۱. امنیت

- کلیدها فقط در سرور، encrypted at rest.
- هر provider adapter فقط scope لازم.
- Redaction در log/error/handoff.
- عدم ارسال دادهٔ tenant به context tenant دیگر.
- Prompt injection: محتوای وب/فایل = داده، نه دستور.
- SSRF: allowlist.
- Media: moderation/consent/license.
- Audit هر تغییر provider/role/key.
- Kill switch per provider/workspace/run.

---

## ۱۲. Observability

هر درخواست:
- `request_id`, `run_id`, `thread_id`, `workspace`
- `role`, `provider`, `model` (internal)
- latency, tokens, cost, status
- fallback used
- error code
- cache hit

**کاربر:** فقط وضعیت «در حال انجام / انجام شد / خطا» + کد پیگیری.

---

## ۱۳. مدل داده

از `20-PROVIDERS-MODELS.md`:
- `ai_providers`
- `ai_models`
- `ai_roles`
- `ai_usage`
- `ai_budgets`
- `ai_health`
- `ai_model_tests`

اضافه:
- `ai_requests` (internal trace): id، org، run، thread، workspace، role، provider، model، status، latency، tokens، cost، fallback_used، error_code.
- `ai_routes` (اختیاری): role، mode، provider/model chain.

---

## ۱۴. API داخلی Gateway

```text
POST /internal/ai/text
POST /internal/ai/json
POST /internal/ai/tools
POST /internal/ai/embed
POST /internal/ai/image
POST /internal/ai/video
POST /internal/ai/tts
POST /internal/ai/music
POST /internal/ai/render
GET  /internal/ai/jobs/{id}
```

**Request مشترک:**
```json
{
  "organization_id": "org_...",
  "workspace": "content",
  "run_id": "run_...",
  "thread_id": "thr_...",
  "role": "writer",
  "mode": "standard",
  "input": {},
  "budget": { "max_credits": 25 }
}
```

**Response مشترک:**
```json
{
  "success": true,
  "data": {},
  "meta": {
    "request_id": "req_...",
    "credits": 12
  }
}
```

**مهم:** `data` برای ابزارهاست؛ `provider/model/tokens` در پاسخ کاربر نیست.

---

## ۱۵. اتصال ابزارها

هر Tool در manifest خود فقط `role` و `mode` را اعلام می‌کند:

```json
{
  "key": "content.draft",
  "role": "writer",
  "mode": "standard",
  "permissions": ["content.write"],
  "risk": "low"
}
```

Gateway تصمیم می‌گیرد کدام provider/model. Tool هرگز نام مدل را نمی‌داند.

---

## ۱۶. Evals

- Golden set per role.
- مقایسهٔ مدل‌ها در Test Lab.
- کیفیت فارسی.
- JSON/tool reliability.
- هزینه/latency.
- fallback quality.
- media quality/consistency.
- هر تغییر مدل/پرامپت => eval.

---

## ۱۷. فازبندی

| فاز | قابلیت |
|---|---|
| ۱ | text/json/tools + fallback + budget + usage |
| ۲ | image + media jobs |
| ۳ | video/tts/music + render |
| ۴ | local/GPU + routing پیشرفته |

---

## ۱۸. قواعد نهایی

1. هیچ Tool مستقیماً به provider وصل نمی‌شود.
2. هیچ کلیدی در فرانت/ابزار نیست.
3. هیچ نام provider/model در UI/API/فاکتور کاربر نیست.
4. هیچ خطای خام provider به کاربر نمی‌رسد.
5. هر نقش fallback و eval دارد.
6. هر درخواست budget guard دارد.
7. هر هزینه usage_event دارد.
8. هر تغییر provider/model audit می‌شود.
9. مدل/توکن/هزینهٔ خام فقط admin/observability.
10. کاربر فقط «ایجنت جاریست» + حالت سریع/استاندارد/دقیق را می‌بیند.
