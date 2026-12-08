# Jarist — Phase 1 Implementation Backlog

**نسخه:** 1.0  
**مخاطب:** Product Owner، تیم اجرا، QA  
**پیش‌نیاز:** `13-PHASE-1-MVP-SPEC.md`، `23-IMPLEMENTATION-STRUCTURE.md`

---

## ۱. اولویت‌بندی

| اولویت | معنی |
|---|---|
| P0 | بدون آن انتشار نمی‌کنیم |
| P1 | بعد از P0، قبل از GA |
| P2 | در صورت ظرفیت |

---

## ۲. Epicها

| Epic | نام | اولویت | وابستگی |
|---|---|---|---|
| E-00 | Foundation | P0 | — |
| E-01 | Auth & Org | P0 | E-00 |
| E-02 | Onboarding | P0 | E-01 |
| E-03 | Agent Core | P0 | E-01 |
| E-04 | SEO | P0 | E-02, E-03 |
| E-05 | Care | P0 | E-02, E-03 |
| E-06 | Billing | P0 | E-01 |
| E-07 | Admin | P0 | E-01, E-03 |
| E-08 | Monitoring | P0 | E-00 |
| E-09 | PWA | P1 | E-01 |
| E-10 | GTM/Landing | P0 | — |
| E-11 | Beta/QA | P0 | همه |
| E-12 | Agent OS (Threads/Brand/Library) | P0 | E-01, E-03 |
| E-13 | Media Engine | P1 | E-12 |
| E-14 | Pricing/Plans/Custom Builder | P0 | E-06 |
| E-15 | Branding | P1 | E-12 |
| E-16 | Web Design | P1 | E-12, E-15 |
| E-17 | Content | P1 | E-12, E-13 |
| E-18 | Marketing | P1 | E-12, E-17 |
| E-19 | Workflow | P1 | E-12 |
| E-20 | Model Gateway | P0 | E-03 |

---

## ۳. E-00 Foundation

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| F-01 | ساخت repo و ساختار پوشه‌ها | P0 | S | docs/backend/app/website/infra |
| F-02 | Docker compose محلی | P0 | M | app/db/redis/storage بالا می‌آید |
| F-03 | CI (lint/test/build) | P0 | M | PR gate |
| F-04 | staging/prod | P0 | M | دامنه/SSL/health |
| F-05 | design tokens + Storybook | P1 | M | کامپوننت پایه |
| F-06 | seed داده دمو | P0 | S | org/site/audit/incident |

---

## ۴. E-01 Auth & Org

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| A-01 | OTP send/verify | P0 | M | ۵ رقم، ۲ دقیقه، rate limit |
| A-02 | ایجاد سازمان | P0 | S | org + owner |
| A-03 | دعوت کاربر | P1 | M | نقش + پذیرش |
| A-04 | roles/policies | P0 | M | owner/admin/editor/viewer |
| A-05 | project CRUD | P0 | M | نام/صنعت/مخاطب |
| A-06 | site CRUD | P0 | M | URL/platform/status |
| A-07 | connections | P0 | M | WP/GSC status |
| A-08 | audit log پایه | P0 | M | action/object/actor |

---

## ۵. E-02 Onboarding

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| O-01 | انتخاب هدف | P0 | S | SEO/Care/هر دو |
| O-02 | پروفایل کسب‌وکار | P0 | M | ذخیره/ویرایش |
| O-03 | اتصال سایت | P0 | L | URL/پلاگین |
| O-04 | اولین بررسی | P0 | L | audit/health |
| O-05 | صفحهٔ اولین ارزش | P0 | M | ۳ یافته + CTA |
| O-06 | skip/resume | P1 | S | ذخیره وضعیت |

---

## ۶. E-03 Agent Core

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| AG-01 | Run model/state | P0 | L | draft→completed |
| AG-02 | Step/tool call | P0 | L | idempotent |
| AG-03 | Plan/estimate | P0 | L | credits/time |
| AG-04 | Approval | P0 | L | approve/reject |
| AG-05 | Run timeline UI | P0 | L | SSE |
| AG-06 | Agent dock | P0 | L | context |
| AG-07 | Memory | P1 | M | view/edit |
| AG-08 | Handoff | P0 | M | ticket + context |
| AG-09 | Kill switch | P0 | S | global/product/run |
| AG-10 | Cost/usage | P0 | M | per run |

---

## ۷. E-04 SEO

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| S-01 | WP connector skeleton | P0 | L | ping/health |
| S-02 | GSC connect | P0 | L | sync |
| S-03 | crawl | P0 | L | 500 pages |
| S-04 | audit rules | P0 | L | 50+ |
| S-05 | findings UI | P0 | L | severity/evidence |
| S-06 | fix meta | P0 | L | approval/diff/rollback |
| S-07 | keyword research | P1 | L | suggest/GSC |
| S-08 | content brief | P1 | M | editable |
| S-09 | draft + QA | P1 | L | score |
| S-10 | WP draft | P1 | M | link |
| S-11 | rank | P1 | M | GSC/snapshot |
| S-12 | report PDF | P1 | M | data |

---

## ۸. E-05 Care

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| C-01 | WP plugin | P0 | L | heartbeat |
| C-02 | health checks | P0 | M | WP/PHP/SSL/backup |
| C-03 | uptime | P0 | M | 2 regions |
| C-04 | incident detect | P0 | L | severity |
| C-05 | diagnosis | P0 | L | evidence |
| C-06 | clear cache | P0 | M | verify |
| C-07 | backup | P0 | L | restore |
| C-08 | update plugin | P1 | L | backup/approval |
| C-09 | tickets | P1 | L | chat |
| C-10 | service log | P1 | S | auto |
| C-11 | report | P1 | M | value |

---

## ۹. E-06 Billing

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| B-01 | plans/entitlements | P0 | M | limits |
| B-02 | ledger | P0 | L | double-entry |
| B-03 | reserve/settle | P0 | L | run |
| B-04 | wallet UI | P0 | M | balance |
| B-05 | payment | P0 | L | verify |
| B-06 | invoice | P1 | M | PDF |
| B-07 | trial | P0 | S | 100 credits |
| B-08 | dunning | P1 | M | grace |

---

## ۱۰. E-07 Admin

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| AD-01 | Dashboard | P0 | M | KPI |
| AD-02 | Tenants | P0 | L | list/detail |
| AD-03 | Runs inspector | P0 | L | steps/tools |
| AD-04 | Providers/models | P0 | L | test/refresh |
| AD-05 | Billing ops | P0 | M | credits/invoice |
| AD-06 | Support | P1 | M | tickets |
| AD-07 | Flags | P0 | M | per tenant |
| AD-08 | Audit | P0 | M | filter |
| AD-09 | Settings | P0 | L | AI/connectors |
| AD-10 | Monitoring | P0 | M | queue/health |

---

## ۱۱. E-08 Monitoring

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| M-01 | Sentry | P0 | S | errors |
| M-02 | structured logs | P0 | M | correlation |
| M-03 | metrics | P0 | M | API/queue/AI |
| M-04 | alerts | P0 | M | 5 alert |
| M-05 | run trace | P0 | M | steps |
| M-06 | cost dashboard | P0 | M | per run |
| M-07 | SLO | P1 | S | documented |

---

## ۱۲. E-09 PWA

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| P-01 | manifest/icons | P1 | S | install |
| P-02 | service worker | P1 | M | offline shell |
| P-03 | push | P1 | M | approval/incident |
| P-04 | install prompt | P1 | S | after value |
| P-05 | mobile nav | P1 | M | 5 items |

---

## ۱۳. E-10 GTM

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| G-01 | landing | P0 | L | CTA/video |
| G-02 | SEO page | P0 | L | copy/demo |
| G-03 | Care page | P0 | L | copy/demo |
| G-04 | pricing | P0 | M | plans |
| G-05 | signup funnel | P0 | M | analytics |
| G-06 | free tool | P1 | L | audit/health |
| G-07 | video | P1 | L | 60–90s |

---

## ۱۴. E-11 Beta/QA

| ID | Story | Priority | Estimate | Acceptance |
|---|---|---|---|---|
| Q-01 | E2E | P0 | L | signup→audit→fix |
| Q-02 | security | P0 | L | authz/isolation/SSRF |
| Q-03 | accessibility | P0 | M | WCAG AA |
| Q-04 | performance | P0 | M | p95 |
| Q-05 | 10 design partner | P0 | L | feedback |
| Q-06 | support runbook | P0 | M | ready |
| Q-07 | launch checklist | P0 | S | signed |

---

## ۱۵. Agent OS، Media، Pricing و ورک‌اسپیس‌های جدید

### E-12 Agent OS
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| AO-01 | Thread model | P0 | create/list/search/fork |
| AO-02 | Messages/parts | P0 | text/plan/run/approval/artifact |
| AO-03 | Brand Kit CRUD/version | P0 | editable/versioned |
| AO-04 | Library | P1 | artifacts + media |
| AO-05 | UI threads panel | P0 | RTL/mobile |
| AO-06 | Export/delete | P1 | policy |

### E-13 Media
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| MD-01 | image generate | P1 | 4 options + cost |
| MD-02 | image edit | P1 | inpaint/background/upscale |
| MD-03 | video storyboard | P1 | frames + prompts |
| MD-04 | video generate shot | P1 | draft/final + progress |
| MD-05 | timeline/edit | P1 | trim/reorder/captions |
| MD-06 | TTS/music | P2 | Persian voice |
| MD-07 | media library | P1 | tags/versions/license |
| MD-08 | moderation/consent | P1 | block + watermark |

### E-14 Pricing/Plans
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| PL-01 | 3 plans | P0 | Launch/Grow/Agency |
| PL-02 | credits/top-up | P0 | ledger + packs |
| PL-03 | custom builder | P0 | 3-step + total |
| PL-04 | comparison | P0 | vs standard |
| PL-05 | guardrails | P0 | estimate/reserve/refund |
| PL-06 | annual/trial | P1 | proration |

### E-15 Branding
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| BR-01 | discovery | P1 | import + questions |
| BR-02 | 3 directions | P1 | moodboard/palette/type |
| BR-03 | logo concepts | P1 | grid + variants |
| BR-04 | brand kit | P1 | tokens + export |
| BR-05 | applications | P2 | social/site preview |

### E-16 Web Design
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| WD-01 | sitemap | P1 | pages tree |
| WD-02 | page canvas | P1 | breakpoints |
| WD-03 | components | P1 | design tokens |
| WD-04 | staging preview | P2 | URL + QA |
| WD-05 | launch | P2 | approval + rollback |

### E-17 Content
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| CT-01 | content plan | P1 | calendar/kanban |
| CT-02 | editor | P1 | brief + QA |
| CT-03 | image studio | P1 | gallery + edit |
| CT-04 | video studio | P1 | storyboard + timeline |
| CT-05 | brand QA | P1 | score + fixes |

### E-18 Marketing
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| MK-01 | research | P2 | citations |
| MK-02 | campaign board | P2 | brief → live → report |
| MK-03 | calendar | P2 | channels |
| MK-04 | performance | P2 | mock/real |

### E-19 Workflow
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| WF-01 | template gallery | P2 | 8 templates |
| WF-02 | node builder | P2 | trigger/action |
| WF-03 | test/run | P2 | dry run + logs |
| WF-04 | monitor | P2 | errors/alerts |

### E-20 Model Gateway
| ID | Story | Priority | Acceptance |
|---|---|---|---|
| MG-01 | unified gateway API | P0 | text/json/tools |
| MG-02 | role resolver + fallback | P0 | primary + fallbacks |
| MG-03 | budget guard + usage | P0 | estimate/stop |
| MG-04 | error mapper | P0 | Persian code + request_id |
| MG-05 | model opacity middleware | P0 | no provider/model in user API |
| MG-06 | image/video/tts routes | P1 | media jobs |
| MG-07 | admin test lab | P1 | compare models |
| MG-08 | evals per role | P1 | golden set |

---

## ۱۶. Sprint Plan (۲ هفته‌ای)

| Sprint | تمرکز | خروجی |
|---|---|---|
| S0 | UI Foundation | shell، threads، brand، library، pricing mock |
| S1 | Foundation + Auth | repo, CI, OTP, org |
| S2 | Projects/Sites + Onboarding | اتصال سایت |
| S3 | Agent Core + Model Gateway | Run/Approval/Timeline + gateway |
| S4 | SEO Audit | crawl/findings/GSC |
| S5 | SEO Content + Care Health | draft/health |
| S6 | Care Incident + Billing | action/wallet |
| S7 | Content/Media UI | image/video mock |
| S8 | Branding/Web UI | kit/page canvas |
| S9 | Marketing/Workflow UI | campaign/node canvas |
| S10 | Admin + Monitoring | panel |
| S11 | PWA + QA + Beta | release |

**قاعده:** هر Sprint باید یک demo end-to-end داشته باشد.

---

## ۱۷. Definition of Ready

- [ ] user story روشن.
- [ ] acceptance مشخص.
- [ ] design آماده.
- [ ] API/Data مشخص.
- [ ] permission/risk مشخص.
- [ ] test قابل نوشتن.
- [ ] وابستگی‌ها حل.

---

## ۱۸. Definition of Done

- [ ] code + review.
- [ ] test.
- [ ] docs.
- [ ] feature flag.
- [ ] audit.
- [ ] monitoring.
- [ ] RTL/accessibility.
- [ ] demo.
