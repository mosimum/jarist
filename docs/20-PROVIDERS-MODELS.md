# Jarist — AI Providers, Models & Routing

**نسخه:** 1.0  
**مخاطب:** AI Ops، بک‌اند، محصول، امنیت  
**پیش‌نیاز:** `07-AGENT-SYSTEM.md`، `19-ADMIN-PANEL.md`، `31-MODEL-GATEWAY.md`

---

## ۱. هدف

یک لایهٔ Provider-agnostic که:

- چند ارائه‌دهنده را پشتیبانی کند.
- کلیدها را امن نگه دارد.
- مدل‌ها و قابلیت‌ها را کشف/تست کند.
- نقش‌ها را به مدل‌ها map کند.
- fallback و circuit breaker داشته باشد.
- هزینه و مصرف را دقیق اندازه بگیرد.
- در پنل ادمین کامل قابل مدیریت باشد.
- **برای کاربر نهایی کاملاً شفاف‌نما (opaque) باشد؛ کاربر نمی‌داند از چه provider/modelی استفاده می‌شود.**

---

## ۱.۱ اصل: مدل، جزئیات داخلی است

**قاعدهٔ محصولی:**

> کاربر فقط «ایجنت جاریست» و «چه کاری انجام شد» را می‌بیند؛ نه نام provider، نه نام model، نه توکن.

- هیچ نامی از `OpenAI`، `Claude`، `Gemini`، `DeepSeek`، `OpenRouter` یا مدل‌ها در UI کاربر نیست.
- هیچ خطای خام provider به کاربر نشان داده نمی‌شود؛ فقط پیام فارسی + کد پیگیری.
- هیچ selector مدل در تنظیمات کاربر نیست.
- هیچ token count / model name در فاکتور یا ریز مصرف کاربر نیست؛ فقط «اعتبار» و «دستهٔ مصرف» (متن/تصویر/ویدیو/صدا).
- انتخاب مدل، fallback، کیفیت و هزینه تماماً داخلی است.
- **استثنا:** پنل ادمین داخلی برای AI Ops / هزینه / eval / health، دسترسی کامل به provider/model دارد.

**چرا؟**
1. تجربهٔ برند یکدست می‌ماند.
2. کاربر درگیر تغییر مدل/قیمت provider نمی‌شود.
3. مهاجرت بین providerها بدون تغییر UX ممکن است.
4. از افشای معماری و وابستگی‌ها جلوگیری می‌شود.
5. قیمت‌گذاری بر اساس ارزش/اعتبار می‌ماند، نه token.

**در عوض کاربر چه می‌بیند؟**
- «ایجنت جاریست»
- «حالت سریع / حالت دقیق» (اختیاری، بدون نام مدل)
- «این کار ۲۵ اعتبار و حدود ۲ دقیقه زمان می‌برد.»
- «خروجی با کیفیت بالا آماده شد.»
- «اجرای ناموفق بود؛ اعتبار برگشت.»

---

## ۲. معماری

```text
Agent / Product
      ↓
AI Gateway (Laravel/Python)
  ├── Role Resolver
  ├── Provider Adapter
  ├── Model Registry
  ├── Fallback Chain
  ├── Budget Guard
  ├── Rate Limiter
  ├── Cost Calculator
  ├── Redactor
  └── Tester/Health
      ↓
┌──────────────┬──────────────┬──────────────┐
│ OpenRouter   │ OpenAI       │ Anthropic    │
│ Gemini       │ DeepSeek     │ NVIDIA NIM   │
│ Groq         │ Mistral      │ xAI          │
│ Together     │ Fireworks    │ Cerebras     │
│ Ollama       │ Local/Compat │ Mock         │
└──────────────┴──────────────┴──────────────┘
```

---

## ۳. Provider Registry

### ۳.۱ فیلدهای Provider
| فیلد | توضیح |
|---|---|
| `id` | slug |
| `name` | نمایش |
| `api_style` | openai-compatible / anthropic / gemini / custom |
| `base_url` | endpoint |
| `auth_type` | bearer / x-api-key / query |
| `key_encrypted` | write-only |
| `status` | active/disabled/error |
| `priority` | ترتیب |
| `capabilities` | text/vision/json/tools/embedding/image/audio |
| `rate_limit` | rpm/tpm |
| `timeout` | ثانیه |
| `cost_profile` | input/output per 1M |
| `notes` | quirks |
| `last_checked_at` | |

### ۳.۲ Providerهای هدف

#### OpenRouter
- **نوع:** aggregator، OpenAI-compatible.
- **مزیت:** دسترسی به چند مدل، fallback، free tier.
- **ملاحظه:** rate limit متغیر، مدل‌ها/قیمت‌ها متغیر، برخی مدل‌ها ناپایدار.
- **کاربرد:** fallback عمومی، مدل‌های ارزان، تست.

#### OpenAI (GPT)
- **نوع:** native/OpenAI-compatible.
- **مزیت:** کیفیت، tool calling، JSON، vision.
- **ملاحظه:** هزینه، دسترسی/تحریم، rate limit.
- **کاربرد:** planner، writer، verifier.

#### Anthropic (Claude)
- **نوع:** native.
- **مزیت:** context طولانی، reasoning، نوشتار.
- **ملاحظه:** هزینه، دسترسی.
- **کاربرد:** استراتژی، تحلیل، محتوای بلند.

#### Google Gemini
- **نوع:** native.
- **مزیت:** multimodal، context، free tier.
- **ملاحظه:** quota، تفاوت API.
- **کاربرد:** vision، research، fallback.

#### DeepSeek
- **نوع:** OpenAI-compatible.
- **مزیت:** هزینهٔ مناسب، کیفیت کد/استدلال.
- **ملاحظه:** دسترسی، rate limit.
- **کاربرد:** حجم، draft، coding.

#### NVIDIA NIM
- **نوع:** OpenAI-compatible.
- **مزیت:** مدل‌های open، free tier محدود.
- **ملاحظه:** مدل‌های متنوع، latency.
- **کاربرد:** fallback، تست، مدل‌های open.

#### Groq
- **نوع:** OpenAI-compatible.
- **مزیت:** سرعت بالا.
- **ملاحظه:** محدودیت مدل/rate.
- **کاربرد:** humanize، summarize، latency-sensitive.

#### Mistral
- **نوع:** OpenAI-compatible.
- **مزیت:** مدل‌های سبک/ارزان.
- **کاربرد:** fallback، embedding.

#### xAI
- **نوع:** OpenAI-compatible.
- **مزیت:** مدل‌های جدید.
- **ملاحظه:** دسترسی/هزینه.
- **کاربرد:** آزمایشی.

#### Together / Fireworks / Cerebras
- **نوع:** OpenAI-compatible.
- **مزیت:** مدل‌های open، سرعت.
- **کاربرد:** fallback، حجم.

#### Ollama / Local
- **نوع:** OpenAI-compatible محلی.
- **مزیت:** حریم خصوصی، هزینهٔ صفر، تست.
- **ملاحظه:** کیفیت/سخت‌افزار.
- **کاربرد:** dev، mock، دادهٔ حساس.

#### Mock
- **مزیت:** تست بدون هزینه.
- **کاربرد:** CI، دمو، dry-run.

#### واسطه‌های داخلی (OpenAI-compatible)
- AvalAI / Metis / Gilas / Liara AI و مشابه‌ها.
- **مزیت:** پرداخت ریالی، دسترسی پایدار.
- **ملاحظه:** کیفیت/مدل/قیمت متفاوت.
- **کاربرد:** production ایران.

> **مهم:** نام و لیست مدل‌ها dynamically از provider دریافت می‌شود. جدول زیر «خانواده» است، نه تعهد به مدل مشخص.

#### Media Providers (Image)
- **Gemini Image / OpenAI Image / Flux / Ideogram / Recraft / SDXL local / Pollinations.**
- قابلیت: text-to-image، image-to-image، inpaint، upscale.
- ملاحظه: هزینه، کیفیت فارسی، سرعت، دسترسی.
- کاربرد: پلن راه‌اندازی/رشد/آژانس.

#### Media Providers (Video)
- **Runway / Kling / Luma / Pika / Veo / Wan / Hunyuan / LTX / Mock.**
- قابلیت: text-to-video، image-to-video، extend، edit.
- ملاحظه: هزینه، مدت، کیفیت، دسترسی، صف.
- کاربرد: ویدیوی کوتاه (۵–۱۵ ثانیه).

#### Voice & Music
- **ElevenLabs / Azure Speech / Local TTS / کتابخانهٔ موسیقی.**
- قابلیت: TTS، دوبله، زیرنویس، موسیقی.
- ملاحظه: مجوز، کیفیت فارسی، هزینه.

### ۳.۳ نمونهٔ مدل‌ها (برای seed اولیه)

| Provider | نمونه مدل‌ها | کاربرد پیشنهادی |
|---|---|---|
| OpenRouter | `openai/gpt-4.1`, `anthropic/claude-sonnet-4`, `google/gemini-2.5-pro`, `deepseek/deepseek-chat`, `meta-llama/llama-3.3-70b`, `qwen/qwen-2.5-72b` | fallback عمومی، تست |
| OpenAI | `gpt-4.1`, `gpt-4.1-mini`, `o4-mini`, `text-embedding-3-large` | planner، writer، verifier، embedding |
| Anthropic | `claude-sonnet-4`, `claude-opus-4`, `claude-haiku-3.5` | strategy، long context، writer |
| Gemini | `gemini-2.5-pro`, `gemini-2.5-flash`, `text-embedding-004` | vision، research، fallback |
| DeepSeek | `deepseek-chat`, `deepseek-reasoner` | draft، coding، هزینهٔ پایین |
| NVIDIA NIM | `meta/llama-3.3-70b-instruct`, `mistralai/mistral-large`, `qwen/qwen2.5-72b-instruct` | fallback open-source |
| Groq | `llama-3.3-70b-versatile`, `mixtral-8x7b`, `gemma2-9b` | سرعت، summarize، humanize |
| Mistral | `mistral-large`, `mistral-small`, `codestral` | fallback، code |
| xAI | `grok-3`, `grok-3-mini` | experimental |
| Together | `llama-3.3-70b`, `qwen-2.5-72b`, `deepseek-v3` | حجم/fallback |
| Fireworks | `llama-3.3-70b`, `deepseek-v3`, `qwen-2.5` | حجم/سرعت |
| Cerebras | `llama-3.3-70b`, `qwen-2.5-72b` | latency پایین |
| Ollama | `llama3.3`, `qwen2.5`, `deepseek-r1` | local/dev/privacy |
| Mock | `mock-fast`, `mock-quality` | CI/demo |
| Image | `gemini-image`, `gpt-image`, `flux`, `ideogram`, `recraft` | تصویر |
| Video | `runway`, `kling`, `luma`, `pika`, `veo`, `wan` | ویدیو |
| Voice | `elevenlabs`, `azure-tts`, `local-tts` | صدا |
| Music | `licensed-library`, `suno` (با احتیاط) | موسیقی |

**مدل انتخاب نقش (پیشنهاد اولیه):**

| نقش | اولویت ۱ | اولویت ۲ | اولویت ارزان |
|---|---|---|---|
| planner | Claude Sonnet / GPT-4.1 | Gemini Pro | DeepSeek |
| researcher | Gemini Pro | Claude Sonnet | DeepSeek |
| writer | GPT-4.1 / Claude | Gemini Pro | DeepSeek |
| humanizer | Gemini Flash / Groq | GPT-4.1-mini | Llama |
| editor/QA | GPT-4.1 | Claude | DeepSeek |
| seo | GPT-4.1 / Claude | Gemini | DeepSeek |
| care | GPT-4.1 / Claude | Gemini | DeepSeek |
| verifier | GPT-4.1-mini | DeepSeek | Groq |
| summarizer | Groq / Gemini Flash | GPT-4.1-mini | Llama |
| embedding | OpenAI large | Gemini | local |
| image | Gemini image / OpenAI image | Flux/OpenRouter | Pollinations |
| video | Runway / Kling | Luma / Pika | Wan local |
| voice | ElevenLabs | Azure TTS | Local TTS |
| music | Licensed library | Suno (با احتیاط) | Local |
| render | FFmpeg/Remotion | Cloud render | CPU worker |

**معیار انتخاب:** کیفیت فارسی > JSON/tool reliability > هزینه > latency. هر تغییر با eval.

---

## ۴. Model Registry

### ۴.۱ فیلدها
| فیلد | توضیح |
|---|---|
| `id` | provider/model |
| `provider_id` | |
| `model_key` | API id |
| `label` | نمایش |
| `type` | text/vision/code/embedding/image/audio/rerank |
| `context_window` | tokens |
| `max_output` | tokens |
| `supports_json` | boolean |
| `supports_tools` | boolean |
| `supports_vision` | boolean |
| `input_cost` | per 1M |
| `output_cost` | per 1M |
| `free` | boolean |
| `latency_ms` | میانگین |
| `quality_score` | 0–100 داخلی |
| `status` | active/testing/disabled |
| `last_tested_at` | |
| `meta` | raw |

### ۴.۲ Refresh
- دکمهٔ «Refresh models» از provider.
- کش TTL (مثلاً ۲۴h).
- نمایش تفاوت‌ها.
- فعال/غیرفعال دستی.
- مدل ناشناخته => disabled.

### ۴.۳ تست
- Ping.
- تست تک‌مدل با prompt.
- تست JSON.
- تست tool call.
- تست vision.
- تست image.
- تست video (short).
- تست TTS.
- ذخیره latency/tokens/cost/error.
- تاریخچه.

---

## ۵. Role Mapping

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

هر نقش:
- ۱ مدل اصلی.
- ۵ fallback.
- حداقل ۱ مدل ارزان.
- حداقل ۱ مدل با JSON/tools.

### ۵.۱ نمای کاربر vs نمای ادمین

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

### ۵.۲ حالت‌های کاربری (بدون افشای مدل)
| حالت | تجربه | نگاشت داخلی |
|---|---|---|
| سریع | پاسخ کوتاه‌تر، هزینهٔ کمتر | مدل ارزان/سریع |
| استاندارد | تعادل کیفیت/هزینه | مدل اصلی |
| دقیق | کیفیت بالاتر، زمان/هزینهٔ بیشتر | مدل قوی |

**قاعده:** کاربر فقط «سریع/استاندارد/دقیق» را می‌بیند؛ نگاشت به مدل در سرور است.

---

## ۶. Fallback & Circuit Breaker

```text
Role planner:
  1. openai/gpt-... 
  2. openrouter/anthropic/...
  3. gemini/...
  4. deepseek/...
  5. ollama/local
```

**قواعد:**
- خطای 401/403 => provider را disable موقت.
- 429 => backoff.
- timeout => fallback.
- 5xx => fallback + health.
- 3 خطای متوالی => circuit open ۵ دقیقه.
- هزینهٔ fallback ثبت شود.
- کیفیت fallback eval شود.

---

## ۷. Budget Guard

| سطح | سقف | اقدام |
|---|---|---|
| Global | ماهانه | هشدار/kill |
| Provider | روزانه | throttle |
| Tenant | ماهانه | pause |
| Product | ماهانه | pause |
| Run | estimate | stop |

**قواعد:**
- قبل از هر call: بررسی بودجه.
- ۸۰٪ => هشدار.
- ۱۰۰٪ => توقف (نه شکست ناگهانی؛ پیام واضح).
- مصرف واقعی بعد از call ثبت.

---

## ۸. Rate Limit

- per provider (rpm/tpm).
- per tenant.
- per role.
- per model.
- صف اولویت‌دار.
- backoff + jitter.
- صف `ai` جدا از `heavy`.

---

## ۹. Cost Calculation

```text
cost = (tokens_in / 1M * input_cost) + (tokens_out / 1M * output_cost)
credits = cost_toman / credit_rate
```

- نرخ ارز/تومان قابل تنظیم.
- markup قابل تنظیم.
- هزینهٔ تصویر/صدا per unit.
- هزینهٔ ویدیو per second.
- هزینهٔ رندر per minute.
- هزینهٔ crawl/SERP جدا.
- گزارش per run/tenant/product.

---

## ۱۰. Security

- کلید write-only.
- رمزنگاری at rest.
- هرگز در فرانت/log.
- redaction.
- rotation.
- revoke.
- audit هر استفاده.
- IP allowlist (اختیاری).
- عدم ارسال دادهٔ tenant به provider با context tenant دیگر.
- سیاست retention provider.
- **عدم افشای provider/model به کاربر نهایی در API/UI/فاکتور.**
- **نگاشت خطای provider به کد فارسی؛ log داخلی با correlation_id.**
- **مدل/توکن فقط در admin و observability داخلی.**

---

## ۱۱. Data Model

### `ai_providers`
`id`, `name`, `api_style`, `base_url`, `auth_type`, `key_encrypted`, `status`, `priority`, `capabilities`, `rate_limit`, `timeout`, `meta`, timestamps.

### `ai_models`
`id`, `provider_id`, `model_key`, `label`, `type`, `context_window`, `max_output`, `supports_json`, `supports_tools`, `supports_vision`, `input_cost`, `output_cost`, `free`, `latency_ms`, `quality_score`, `status`, `last_tested_at`, `meta`.

### `ai_roles`
`id`, `role`, `primary_model_id`, `fallback_model_ids` (json), `budget_monthly`, `active`.

### `ai_model_tests`
`id`, `model_id`, `prompt_hash`, `latency_ms`, `tokens_in`, `tokens_out`, `cost`, `status`, `error`, `created_by`, `created_at`.

### `ai_usage`
`id`, `organization_id`, `workspace`, `run_id`, `model_id`, `tokens_in`, `tokens_out`, `cost`, `credits`, `created_at`.

### `ai_budgets`
`id`, `scope` (global/provider/tenant/workspace), `scope_id`, `period`, `limit`, `used`, `action`, `updated_at`.

### `ai_health`
`id`, `provider_id`, `status`, `latency_ms`, `error_rate`, `last_error`, `checked_at`.

---

## ۱۲. Admin UI

### ۱۲.۱ Providers
- لیست با status/latency/error.
- Add provider.
- Key input (write-only).
- Test.
- Disable.
- Priority.
- Notes.

### ۱۲.۲ Models
- جدول با فیلتر provider/type/free/status.
- Refresh.
- Test.
- Enable/disable.
- Score.
- Cost.

### ۱۲.۳ Roles
- ۷ نقش.
- Primary + 5 fallback.
- Budget.
- Test chain.
- Preview.

### ۱۲.۴ Test Lab
- Prompt.
- Model.
- JSON/tool/vision.
- Run.
- Result.
- History.

### ۱۲.۵ Usage
- نمودار هزینه.
- per provider/model/tenant.
- errors.
- rate limit.

### ۱۲.۶ Budgets
- Global/tenant/product.
- Alert threshold.
- Action.

### ۱۲.۷ Health
- status.
- error rate.
- latency.
- quota.
- incidents.

---

## ۱۳. Admin API

| Method | Path | کار |
|---|---|---|
| GET/POST | `/admin/providers` | لیست/ایجاد |
| PATCH | `/admin/providers/{id}` | ویرایش |
| POST | `/admin/providers/{id}/test` | تست |
| POST | `/admin/providers/{id}/rotate-key` | rotation |
| GET | `/admin/models` | لیست |
| POST | `/admin/models/refresh` | refresh |
| POST | `/admin/models/{id}/test` | تست |
| GET/POST | `/admin/roles` | نقش‌ها |
| GET | `/admin/ai/usage` | مصرف |
| GET/POST | `/admin/ai/budgets` | بودجه |
| GET | `/admin/ai/health` | سلامت |

---

## ۱۴. Phase 1 Minimum

- Providers: OpenRouter + یک OpenAI-compatible داخلی + Mock.
- Models: refresh + دستی.
- Roles: planner, writer, humanizer, seo, care, verifier.
- Fallback: ۲ سطح.
- Budget: tenant + run.
- Test: ping + single prompt.
- Usage: per run.
- Admin UI: providers/models/roles/usage.
- **Media:** یک provider تصویر + Mock؛ video در فاز بعد.
- **Media jobs:** صف جدا + progress + cost.

---

## ۱۵. Failure Modes

| خطا | رفتار |
|---|---|
| کلید نامعتبر | disable + alert |
| 429 | backoff + fallback |
| timeout | fallback + هشدار |
| مدل حذف‌شده | disable + refresh |
| هزینهٔ جهشی | budget guard |
| خروجی JSON نامعتبر | retry + fallback |
| tool call نامعتبر | reject + repair |
| provider down | circuit breaker |
| video render timeout | retry + fallback + refund |
| moderation reject | پیام + پیشنهاد اصلاح |
| media cost spike | budget guard |
| render queue full | priority + wait |

---

## ۱۶. قواعد نهایی

1. هیچ کلیدی در فرانت نیست.
2. هیچ مدلی بدون test فعال نمی‌شود.
3. هیچ نقشی بدون fallback نیست.
4. هیچ Run بدون بودجه شروع نمی‌شود.
5. هیچ هزینه‌ای بدون usage_event نیست.
6. هیچ provider down بدون alert نیست.
7. هیچ تغییر provider بدون audit نیست.
8. هیچ مدل جدیدی بدون eval در production استفاده نمی‌شود.
9. هیچ نام provider/model در UI/API/فاکتور کاربر نیست.
10. هیچ خطای خام provider به کاربر نمایش داده نمی‌شود.
11. انتخاب مدل، fallback و cost فقط در سرور/ادمین است.
12. کاربر فقط «ایجنت جاریست» + حالت سریع/استاندارد/دقیق را می‌بیند.
