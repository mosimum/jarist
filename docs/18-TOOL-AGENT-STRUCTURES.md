# Jarist — Tool & Agent Structures

**نسخه:** 2.0  
**تاریخ:** 2026-12-03  
**مخاطب:** محصول، تیم AI، بک‌اند، طراحی، QA  
**پیش‌نیاز:** `07-AGENT-SYSTEM.md`، `29-AGENT-WORKSPACES.md`، `30-MEDIA-ENGINE.md`

---

## ۱. قاعدهٔ کلی

هر ورک‌اسپیس یک **Lead Agent** دارد و چند **Subagent** تخصصی. Lead Agent هدف را می‌فهمد، پلن می‌سازد، Subagentها را هماهنگ می‌کند، هزینه/ریسک را گزارش می‌دهد و نتیجه را تحویل می‌دهد. هیچ Subagent نباید بدون مجوز Lead و Governance عمل کند.

```text
Global Agent (router)
├── Branding Lead
├── Web Design Lead
├── Care Lead
├── SEO Lead
├── Content Lead
├── Marketing Lead
└── Workflow Lead
```

**قاعده:** Global Agent خودش write نمی‌کند؛ به Lead تخصصی delegate می‌کند و نتیجه را ترکیب می‌کند.

---

## ۲. Global Agent (Router)

**مأموریت:** تشخیص ورک‌اسپیس، مسیریابی، ترکیب بینش بین‌ابزاری، پاسخ عمومی.

**ورودی:** پیام + context صفحه + پروژه/سایت + Brand Kit + ورک‌اسپیس‌های فعال.  
**خروجی:** پاسخ، پیشنهاد ورک‌اسپیس، یا delegate به Lead.

**ابزارها:**

| ابزار | کار | ریسک |
|---|---|---|
| `context.get` | خواندن context پروژه/سایت | low |
| `workspace.list` | ورک‌اسپیس‌های فعال | low |
| `agent.delegate` | ارسال به Lead | low |
| `insight.combine` | ترکیب داده دو ورک‌اسپیس | low |
| `handoff.create` | انتقال به انسان | low |
| `thread.create` | ساخت گفتگو | low |
| `plan.quote` | برآورد اعتبار | low |

**قواعد:**
- خودش write نمی‌کند.
- اگر هدف مبهم است، حداکثر ۳ سؤال.
- اگر ورک‌اسپیس فعال نیست، پیشنهاد فعال‌سازی/ارتقا.
- اگر ریسک بالا بود، human.

---

## ۳. Agent OS مشترک

### ۳.۱ Threads
- هر گفتگو context پروژه/سایت/ورک‌اسپیس/Brand Kit/حالت.
- پیام‌ها: متن، فایل، پلن، اجرا، تأیید، خروجی، منبع.
- Fork، خلاصه، جست‌وجو، پین، آرشیو.

### ۳.۲ Brand Brain
- Brand Kit نسخه‌دار.
- هر تولید/اجرا نسخه را ثبت می‌کند.
- Brand QA روی خروجی.

### ۳.۳ Media
- `image.generate`, `image.edit`, `video.generate`, `video.edit`, `tts`, `music`, `caption`.
- صف `media`/`render`.
- metadata: prompt/seed/model/license.

### ۳.۴ Run / Approval / Artifact
- چرخه: draft → planning → awaiting_approval → queued → running → verifying → completed.
- شاخه‌ها: failed, canceled, needs_human.
- هر write => approval (مگر low-risk صریح).
- هر Run => cost + trace.

---

## ۴. Branding

**Lead Agent:** Brand Director  
**مأموریت:** ساخت و نگه‌داشتن سیستم برند.

**Subagentها:** Brand Strategist، Verbal Designer، Art Director، Logo Designer، Brand QA، Asset Librarian.

**Workflow:**
```text
Discovery → Strategy → 3 Directions → Choose → Logo → Brand Kit → Applications → Brand QA
```

**Tool Table:**

| Tool | کار | مجوز | ریسک | Approval | Verify | Rollback |
|---|---|---|---|---|---|---|
| `brand.import` | import سایت/سوشال | site.read | low | no | sources | n/a |
| `brand.strategy` | استراتژی | brand.write | low | no | schema | n/a |
| `brand.moodboard` | جهت خلاق | brand.write | low | no | assets | n/a |
| `image.generate` | تصویر | media.write | low | no | image | n/a |
| `image.vectorize` | وکتور | media.write | medium | yes | svg | version |
| `brand.logo_variants` | لوگو | brand.write | medium | yes | variants | version |
| `brand.palette` | پالت | brand.write | low | no | tokens | n/a |
| `brand.type_pair` | فونت | brand.write | low | no | pair | n/a |
| `brand.voice` | لحن | brand.write | low | no | guide | n/a |
| `brand.qa` | QA | brand.read | low | no | score | n/a |
| `asset.export` | خروجی | brand.read | low | no | files | n/a |

**داده:** `brand_kits`, `media_assets`, `artifacts`.  
**UI:** Brand room، Direction cards، Logo grid، Kit editor، Applications.  
**KPI:** time-to-first-direction، approval rate، consistency score، reuse rate.  
**Failure Modes:** logo similarity => warn; trademark => human; low quality => regenerate.

---

## ۵. Web Design

**Lead Agent:** Web Studio Lead  
**مأموریت:** از بریف تا سایت زنده.

**Subagentها:** Strategist، IA/Wireframer، Art Director، Copywriter، Builder، SEO/Performance QA، A11y QA، Launch Engineer.

**Workflow:**
```text
Brief → Sitemap → Wireframe → Art Direction → Design → Content → Staging → QA → Review → Deploy → Care
```

**Tool Table:**

| Tool | کار | مجوز | ریسک | Approval | Verify | Rollback |
|---|---|---|---|---|---|---|
| `site.inspect` | بررسی سایت | site.read | low | no | pages | n/a |
| `site.sitemap` | سایت‌مپ | web.write | low | no | schema | n/a |
| `wireframe.generate` | وایرفریم | web.write | low | no | frames | n/a |
| `design.tokens` | توکن | web.write | low | no | tokens | n/a |
| `page.generate` | صفحه | web.write | medium | yes | preview | version |
| `content.fill` | محتوا | content.write | low | no | items | n/a |
| `wp.staging.create` | staging | site.write | medium | yes | url | delete |
| `wp.page.create` | صفحه WP | site.write | medium | yes | page_id | delete |
| `qa.lighthouse` | سرعت | site.read | low | no | score | n/a |
| `qa.a11y` | دسترس‌پذیری | site.read | low | no | issues | n/a |
| `wp.deploy` | انتشار | site.write | high | yes | live | backup |
| `dns.guide` | DNS | — | critical | dual | resolved | guide |
| `care.handoff` | تحویل | care.write | low | no | plan | n/a |

**داده:** `projects`, `sites`, `artifacts`, `media_assets`.  
**UI:** Page tree، Canvas، Breakpoints، Components، Comments، Preview.  
**KPI:** time-to-first-design، revisions، Lighthouse، launch time، incidents.  
**Failure Modes:** deploy fails => rollback; a11y fail => block; content missing => draft.

---

## ۶. Care

**Lead Agent:** Site Reliability  
**مأموریت:** سایت همیشه سالم.

**Subagentها:** Monitor، Diagnostician، Security Scanner، Backup Manager، Runbook Executor، Reporter.

**Workflow:**
```text
Heartbeat → Detect → Severity → Evidence → Diagnosis → Runbook → Approval → Execute → Verify → Report → Handoff
```

**Tool Table:**

| Tool | کار | مجوز | ریسک | Approval | Verify | Rollback |
|---|---|---|---|---|---|---|
| `care.health_check` | چک سلامت | care.read | low | no | checks | n/a |
| `uptime.check` | uptime | care.read | low | no | status | n/a |
| `logs.summary` | خلاصه خطا | care.read | low | no | summary | n/a |
| `care.diagnose` | تشخیص | care.read | low | no | candidates | n/a |
| `wp.clear_cache` | کش | care.write | low | optional | page_200 | n/a |
| `wp.backup` | بکاپ | care.write | medium | yes | backup_id | n/a |
| `wp.restore` | بازیابی | care.write | high | yes | page_200 | backup |
| `wp.update_plugin` | آپدیت | care.write | high | yes | plugin_active | backup |
| `wp.deactivate_plugin` | غیرفعال | care.write | high | yes | site_200 | reactivate |
| `security.scan` | اسکن | care.read | low | no | findings | n/a |
| `care.verify` | تست بعد | care.read | low | no | checks | n/a |
| `handoff.create` | انسان | care.read | low | no | ticket | n/a |

**داده:** `care_checks`, `care_incidents`, `care_actions`, `service_logs`, `tickets`.  
**UI:** Health، Incident room، Actions، Tickets، Reports.  
**KPI:** uptime، MTTR، resolved، false positive، rollback، SLA، CSAT.  
**Failure Modes:** plugin unreachable => retry+handoff; backup fail => stop; update breaks => restore.

---

## ۷. سئو

**Lead Agent:** SEO Strategist  
**مأموریت:** رشد ترافیک ارگانیک، کشف تقاضای واقعی، تولید محتوای سئو و تحلیل رتبه.

**Subagentها:** Keyword Researcher، Competitor Analyst، Content Strategist، Writer، Humanizer، SEO QA، Internal Linker، Refresh Editor، Rank Analyst، Reporter.

**Workflow:**
```text
GSC Import → Research (Suggest / Site search / GSC) → Gap → Competitor
→ Cluster → Brief → Draft → Humanize → QA → WP Draft → Publish (approval)
→ Refresh old content → Rank → Report
```

**Tool Table:**

| Tool | کار | مجوز | ریسک | Approval | Verify | Rollback |
|---|---|---|---|---|---|---|
| `gsc.import` | ایمپورت فایل Search Console | seo.read | low | no | rows | n/a |
| `keyword.discover` | کشف از Suggest، جست‌وجوی سایت و GSC | seo.read | low | no | terms | n/a |
| `keyword.gap` | نقشهٔ شکاف و خوشه‌بندی | seo.read | low | no | clusters | n/a |
| `competitor.analyze` | استخراج عبارات و قالب برندهٔ رقبا | seo.read | low | no | domains | n/a |
| `content.brief` | بریف مقاله | seo.read | low | no | schema | n/a |
| `content.draft` | پیش‌نویس مقاله | seo.write | low | no | words | n/a |
| `content.humanize` | روان‌سازی | seo.write | low | no | score | n/a |
| `content.qa` | کیفیت، تکرار و ادعاها | seo.read | low | no | score | n/a |
| `content.refresh` | بازسازی مقالهٔ قدیمی | site.write | medium | yes | diff | ۳۰ روز |
| `wp.create_draft` | پیش‌نویس وردپرس | site.write | medium | yes | post_id | delete |
| `wp.publish` | انتشار | site.write | high | yes | url + index | unpublish |
| `link.suggest` | پیشنهاد لینک داخلی | seo.read | low | no | links | n/a |
| `rank.snapshot` | رتبه | seo.read | low | no | position | n/a |
| `report.generate` | گزارش فارسی/PDF | seo.read | low | no | file | n/a |

**داده:** `keywords`, `keyword_gaps`, `competitors`, `content_items`, `content_refreshes`, `rank_snapshots`, `gsc_rows`.  
**UI:** نمای کلی (ترافیک/رتبه)، کلمات کلیدی (کشف / شکاف / رقبا)، محتوا (تولید + بازسازی + استودیوی مقاله)، رتبه، گزارش‌ها، کارت اتصال GSC.  
**KPI:** clicks/impressions/CTR، top 10، published، refreshed، time-to-brief، success/rollback.  
**Failure Modes:** GSC قطع => فقط پژوهش داخلی؛ WP unreachable => queue + handoff؛ low quality => QA block.

---

## ۷.۱ بهینه سازی سایت

**Lead Agent:** Optimization Engineer  
**مأموریت:** سایت سریع، سالم و از نظر فنی/on-page بی‌نقص؛ با شاهد، diff و بازگشت.

**Subagentها:** Technical Auditor، Performance Analyst، On-page Specialist، Product SEO Specialist، Fixer، Monitor، Reporter.

**حالت پایش:** پایش پیوسته هر ۱۵ دقیقه برای عنوان/متا/لینک/ایندکس + اجرای کامل روزانه (خزش، ۵۲ قاعده، مقایسه با snapshot) + گزارش هفتگی. بازه و توقف در کنترل کاربر است.

**Workflow:**
```text
Connect → Crawl → Audit → Prioritize → Diff → Approval → Fix → Verify
→ Product optimization → Monitor → Before/After report
```

**Tool Table:**

| Tool | کار | مجوز | ریسک | Approval | Verify | Rollback |
|---|---|---|---|---|---|---|
| `site.connect` | اتصال وردپرس/دامنه | site.read | low | no | handshake | disconnect |
| `crawl.site` | خزش sitemap و صفحات | site.read | low | no | pages | n/a |
| `seo.audit` | ممیزی کامل (۵۲ قاعده) | seo.read | low | no | findings | n/a |
| `seo.fix` | اصلاح تک/گروهی متا، H1، alt، ریدایرکت | site.write | medium | yes | diff + recheck | revision |
| `seo.change_log` | تاریخچهٔ تغییر و بازگشت | site.write | medium | yes | change_id | restore |
| `product.audit` | ممیزی فنی/محتوایی محصول | seo.read | low | no | score | n/a |
| `product.optimize` | متن، متا و alt محصول | site.write | medium | yes | diff | revision |
| `indexnow.submit` | اعلام تغییر به Bing/Yandex | site.write | low | no | 200/202 | n/a |
| `monitor.watch` | پایش پیوسته | seo.read | low | no | events | n/a |
| `monitor.schedule` | تنظیم/توقف پایش | seo.write | low | no | schedule | restore |
| `report.generate` | گزارش قبل/بعد | seo.read | low | no | file | n/a |

**داده:** `seo_runs`, `seo_findings`, `seo_changes`, `product_seo`, `monitor_events`.  
**UI:** نمای کلی (امتیاز/CWV)، بررسی سایت (یافته‌ها + diff + تاریخچه/بازگشت)، محصولات، پایش، گزارش‌ها.  
**KPI:** site score، LCP/INP/CLS، open/critical issues، fixed، broken links، success/rollback.  
**Failure Modes:** WP unreachable => queue + handoff؛ connector token expired => re-connect؛ fix verification fail => auto-rollback.

**کانکتور اجرا (تصمیم مشترک دو ابزار):** افزونه‌های بررسی‌شده (میرزا بنویس ۱.۳۰.۱ و میرزا واژه ۱.۲.۰، GPLv2) مرجع رفتاری‌اند اما محصول ارائه‌شده نیستند. Jarist کانکتور اختصاصی وردپرس می‌سازد (توکن، REST، HTML رندرشده، change log، undo، IndexNow). در دمو فقط UI است و GSC با فایل شبیه‌سازی می‌شود.

---

## ۸. Content / Media

**Lead Agent:** Creative Director  
**مأموریت:** تولید دارایی‌های برندشده (متن/عکس/ویدیو).

**Subagentها:** Content Strategist، Copywriter، Humanizer، Art Director، Image Generator/Editor، Video Director، Video Editor، Voice/Music، Caption، Brand QA، Publisher.

**Workflow متن:**
```text
Brief → Outline → Draft → Humanize → QA → Edit → Publish
```

**Workflow عکس:**
```text
Prompt/Reference → Enrich → Estimate → 4 Options → Choose → Edit → Brand QA → Export → Library
```

**Workflow ویدیو:**
```text
Brief → Script → Storyboard → Shots → Voice/Music → Timeline → Edit → Captions → Brand QA → Export
```

**Tool Table:**

| Tool | کار | مجوز | ریسک | Approval | Verify | Rollback |
|---|---|---|---|---|---|---|
| `content.brief` | brief | content.write | low | no | schema | n/a |
| `content.draft` | متن | content.write | low | no | words | n/a |
| `content.humanize` | روان‌سازی | content.write | low | no | score | n/a |
| `content.qa` | QA | content.read | low | no | score | n/a |
| `image.generate` | عکس | media.write | low | no | image | n/a |
| `image.edit` | ادیت | media.write | low | no | image | version |
| `image.upscale` | upscale | media.write | low | no | image | n/a |
| `image.vectorize` | وکتور | media.write | medium | yes | svg | version |
| `video.script` | اسکریپت | content.write | low | no | script | n/a |
| `video.storyboard` | استوری‌بورد | content.write | low | no | frames | n/a |
| `video.generate_shot` | صحنه | media.write | medium | yes | clip | refund |
| `video.edit` | مونتاژ | media.write | medium | yes | timeline | version |
| `tts.generate` | صدا | media.write | low | no | audio | n/a |
| `music.select` | موسیقی | media.write | low | no | track | n/a |
| `caption.generate` | زیرنویس | content.write | low | no | srt | n/a |
| `brand.qa` | QA | brand.read | low | no | score | n/a |
| `asset.export` | خروجی | media.read | low | no | files | n/a |

**داده:** `content_items`, `media_assets`, `media_jobs`, `artifacts`.  
**UI:** Plan، Write، Image Studio، Video Timeline، Library.  
**KPI:** assets/week، approval rate، rework، cost/asset، time-to-publish، engagement.  
**Failure Modes:** provider timeout => retry+fallback; moderation => suggest; cost over => stop; render fail => refund.

---

## ۹. Marketing

**Lead Agent:** Market Research Lead  
**مأموریت:** تصمیم بازار با داده و کمپین قابل اجرا.

**Subagentها:** Query Planner، Source Collector، Competitor Analyst، Pricing Analyst، Audience Analyst، Channel Planner، Synthesis/Report.

**Workflow:**
```text
Goal → Research → Strategy → Channel Mix → Calendar → Assets → Landing → Approval → Launch → Monitor → Report
```

**Tool Table:**

| Tool | کار | ریسک | Approval |
|---|---|---|---|
| `web.search` | جست‌وجو | low | no |
| `web.fetch` | خواندن صفحه | low | no |
| `social.public` | داده عمومی | low | no |
| `trends.fetch` | ترند | low | no |
| `competitor.snapshot` | رقیب | low | no |
| `pricing.extract` | قیمت | low | no |
| `campaign.plan` | کمپین | low | no |
| `content.request` | درخواست محتوا | low | no |
| `landing.request` | درخواست لندینگ | low | no |
| `ads.plan` | تبلیغ | medium | yes |
| `report.generate` | گزارش | low | no |
| `monitor.create` | مانیتور | low | no |

**داده:** `campaigns`, `campaign_assets`, `market_reports`, `competitors`, `monitors`.  
**UI:** Campaign board، Calendar، Research، Performance.  
**KPI:** lead، CAC، ROAS، conversion، engagement، time-to-launch.  
**Failure Modes:** data incomplete => confidence label; hallucination => citation; social access => manual.

---

## ۱۰. Workflow

**Lead Agent:** Workflow Architect  
**مأموریت:** اتوماسیون فرایندهای تکراری.

**Subagentها:** Integration Mapper، Builder، Test Runner، Monitor، Optimizer.

**Workflow:**
```text
Template/Goal → Trigger → Condition → Action → Test → Approval → Activate → Monitor → Optimize
```

**Tool Table:**

| Tool | کار | ریسک | Approval |
|---|---|---|---|
| `workflow.design` | طراحی | low | no |
| `workflow.validate` | اعتبارسنجی | low | no |
| `workflow.test` | dry run | low | no |
| `workflow.activate` | فعال‌سازی | medium | yes |
| `http.request` | HTTP | medium | yes |
| `agent.invoke` | فراخوانی ایجنت | low | no |
| `notify.send` | اعلان | low | no |
| `run.log` | لاگ | low | no |

**داده:** `workflows`, `workflow_runs`.  
**UI:** Template gallery، Node canvas، Test panel، Run history.  
**KPI:** runs، success rate، time saved، errors، cost/run.  
**Failure Modes:** connector down => retry; invalid graph => block; permission => guide.

---

## ۱۱. قواعد مشترک همهٔ ایجنت‌ها

1. هر ابزار manifest دارد.
2. هر write => approval (مگر low-risk صریح).
3. هر اقدام => audit.
4. هر Run => cost + trace.
5. هر خطا => retry/rollback/handoff.
6. هر ورک‌اسپیس => KPI مستقل.
7. هر ایجنت => eval golden set.
8. هیچ ایجنت => دسترسی cross-tenant.
9. هیچ ایجنت => secret خام.
10. هر تولید => Brand QA.
11. هر رسانه => metadata + license + consent.
12. هر گفتگو => context و قابل export/delete.

---

## ۱۲. نمونهٔ Tool Manifest

```json
{
  "key": "media.video.generate",
  "name": "Generate video shot",
  "workspace": "content",
  "description": "Generate a short video shot from a storyboard frame",
  "input_schema": {
    "type": "object",
    "properties": {
      "project_id": { "type": "string" },
      "storyboard_frame_id": { "type": "string" },
      "duration_seconds": { "type": "number" },
      "aspect_ratio": { "type": "string" }
    },
    "required": ["project_id", "storyboard_frame_id"]
  },
  "permissions": ["media.write"],
  "risk": "medium",
  "requires_approval": true,
  "estimate": { "credits_per_second": 8, "max_seconds": 15 },
  "verification": ["job_done", "asset_exists", "duration_ok"],
  "rollback": "refund_job",
  "ui": { "card": "video_shot" }
}
```
