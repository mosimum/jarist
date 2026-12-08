# 35 — Branding Tool (Jarist Branding Studio)

> Status: Branding Studio v2 — agentic, low-friction, print-ready.
> Code: `backend/app/Modules/Branding`, `backend/config/brand_questions.php`, `phase1-demo/src/pages/branding`.

The branding tool turns a short guided conversation (or a manual form) into a complete, printable brand book, an approved logo, and a corporate visual identity — all personalized with the business logo and colors.

---

## 1. Product flow

```
Dashboard welcome modal
  → Manual entry  OR  Agentic wizard (~25 adaptive questions)
  → Strategy proposals → approve
  → Logo studio (3 candidates → select)
  → Visual identity (brand colors + office-stationery mockup)
  → Final Brand Room (kit, 33-page editorial book, CMYK PDF)
  → Brand Brain complete (green, 100%)
```

- **Welcome modal** (dashboard, first visit): the agent introduces itself, asks to register the business, and offers either manual entry or the guided brandbook. Portal-rendered, dismissible per user.
- **Welcome screen** (branding page): exact approved copy — badge «مشاور و دستیار هوشمند برندینگ شما», lead paragraph, and the reassurance box.
- **Manual mode**: users who avoid the agent fill key identity, visual identity, logo and brand fields in one simple form. It creates the kit and jumps straight to the logo stage.
- **Two-stage approval**: strategy is approved before logo work; the final brandbook is approved after visual identity.

## 2. Question bank (v2)

`config/brand_questions.php` contains **25 core questions plus a few conditional ones**, replacing the old 57-question bank.

- Every question has **two examples** shown in a green dotted box.
- `type` covers text, textarea, select, multiselect, color, vocabulary and contact blocks.
- `option_sets` adapt options to the chosen industry/business (a course business is never asked about wholesale).
- `when` / `applicable` rules skip irrelevant questions; `exclusive` handles «محدودیتی ندارم» and «سایر».
- «سایر» reveals a text box linked to the same answer.
- Vocabulary is split into separate allowed / banned boxes with guidance.
- Color step suggests palettes derived from the brand description, and accepts custom colors.
- The first question distinguishes **personal brand vs company/organization**.
- All inputs and placeholders are RTL.
- A hint button opens a **centered** live agent chat scoped to that single question (`/discovery/{id}/chat`), with an AI provider and a deterministic fallback.

## 3. Data model

| Table | Purpose |
|---|---|
| `brand_discoveries` | session state, `stage` (`discovery`/`logo`/`visual`/`final`), `entity_type`, current question, progress, meta |
| `brand_kits` | identity, palette, typography, `selected_logo_asset_id`, `mockup_path`, `pdf_path`, completeness, status |
| `brand_logo_candidates` | generated logo candidates + style, prompt, status, asset id |
| `brand_mockups` | admin-uploaded stationery base image + logo box coordinates (`x`,`y`,`width`,`height`) |
| `brand_versions` | versioned snapshots for restore |
| `brand_assets` | imported URLs/files, logos, books, catalogs + extracted text |
| `brand_proposals` | strategy proposals awaiting selection |

## 4. API (`/api/v1/projects/{project}/…`)

| Method | Path | Purpose |
|---|---|---|
| GET | `/branding` | full state (kit, discovery, proposals, versions) |
| POST | `/branding/discovery` | start wizard (`mode=new|existing`) |
| PATCH | `/branding/discovery/{id}/answers` | save answers, advance adaptively |
| POST | `/branding/discovery/{id}/skip` | skip a question |
| POST | `/branding/discovery/{id}/hint` | question hint |
| POST | `/branding/discovery/{id}/chat` | scoped live agent chat |
| POST | `/branding/discovery/{id}/colors` | palette suggestions from description |
| POST | `/branding/discovery/{id}/analyze` | analyze answers |
| POST | `/branding/discovery/{id}/proposals` | strategy proposals |
| POST | `/branding/proposals/{proposal}/select` | pick a proposal |
| POST | `/branding/discovery/{id}/finalize` | approve strategy → stage `logo` |
| POST | `/branding/manual` | create kit from manual form |
| GET/POST | `/branding/{kit}/logo-candidates` | list / generate 3 candidates |
| POST | `/branding/{kit}/logo-candidates/{candidate}/select` | select logo → stage `visual` |
| POST | `/branding/{kit}/logo-regenerate` | regenerate 1 image from feedback (charges credits) |
| POST | `/branding/{kit}/visual` | save colors/visual → stage `final` |
| GET | `/branding/{kit}/real-mockups` | render real photo mockups with the selected logo |
| GET | `/branding/{kit}/download-links` | short-lived signed download URLs |
| GET | `/branding/{kit}/signed-export/{format}` | signed export (PDF/HTML/JSON/ZIP, no CORS) |
| GET | `/branding/{kit}/mockup` | render/compose stationery mockup |
| GET | `/branding/{kit}/book` | book payload + full editorial HTML |
| GET | `/branding/{kit}/export?format=pdf` | print-ready **CMYK** PDF |
| GET | `/branding/{kit}/knowledge-profile` | Brand Brain profile |
| GET | `/branding/{kit}/versions`, POST `/versions/restore` | versioning |
| POST | `/branding/{kit}/approve`, `/qa` | final approval + QA |
| POST | `/branding/import-url`, `/import-file` | import existing brand assets |

## 5. Logo studio

- Step-by-step questions and examples, then **exactly 3 candidates** (minimal, abstract, monogram).
- Standards enforced: legibility at small size, single strong silhouette, palette match, no gradients/text-in-mark, clear space.
- User selects one candidate → moves to visual identity.
- «از لوگوها خوشم نیامد» opens a feedback box and regenerates **one** image; credits are deducted and the cost is stated before the action.
- Download as **PNG** (signed inline asset URL).

## 6. Visual identity & real mockups

- Brand colors (from suggestions or custom) applied across palette, typography and mockups.
- Real photo mockups: `brand_mockup_templates` stores a base photo, four logo corners, blend/opacity and license. A Python/Pillow compositor (`tools/mockup_compose.py`) warps the logo with perspective, adds a soft shadow and multiply blend, then caches the PNG.
- Admin manages templates in Filament (`admin/brand-mockup-templates`): upload the base photo, set `[[x,y]×4]`, blend, opacity and source/license.
- Default templates (seeded): business card, stationery, ceramic mug, flag, paper bag — sourced from Pexels/MockupWorld free licenses.
- The Brand Room renders these real composites; the brand book embeds them on the “logo on real objects” page. A CSS/vector fallback is used only when no template exists.

## 7. Brand book (33 editorial pages)

`BrandBookService::renderHtml()` builds a print-first A4 book with 30 content pages plus cover, TOC and back cover.

- Cream paper, brand-color panels, accent rules, page header/footer with brand name and page numbers.
- Fixed page frame (`@page A4 margin:0`, one `.sheet` per page, overflow hidden) to prevent print overflow.
- Pages: at a glance, story, purpose/vision/mission, positioning, personas, values, architecture, voice, messages, logo system, construction/safe zone, variants, misuse, palette, contrast, typography, layout grid, pattern, photography, packaging, stationery, real objects (flag/cup/tote), social, web, motion/campaign, accessibility, assets, AI rules, tokens, contact.
- Logo and the composited stationery mockup are embedded; palette and contrast values come from the kit.
- Object mockups (flag, cup, tote, cards, letterhead, envelope) use the real logo and brand colors.
- Empty fields are omitted instead of printing placeholders.
- Rendered with headless Chrome, then converted to CMYK with Ghostscript.

## 8. Credits

| Action | Credits |
|---|---|
| Strategy analysis + proposals | per existing AI gateway policy |
| Logo candidates (3) | 12 |
| Logo regenerate (1) | 5 |
| Book / PDF export | included |

Costs are shown before each paid action; regeneration explicitly warns that each run consumes credits.

## 9. Frontend

`phase1-demo/src/pages/branding/`:

- `BrandingStudio.tsx` — orchestrates `welcome|wizard|review|proposals|manual|logo|visual|room`.
- `BrandWizard.tsx` — adaptive questions, «سایر», colors, vocabulary, contact, centered agent chat.
- `BrandManualForm.tsx` — manual brand entry.
- `BrandLogoStudio.tsx` — 3 candidates, select, regenerate with credit warning, PNG download.
- `BrandVisual.tsx` — palette + stationery/social mockup + visual submit.
- `BrandRoom.tsx` — 3 primary tabs (خانه، کتاب برند، لوگو و نمونه‌ها) plus a «بیشتر» menu for technical knowledge, history and import. The book tab renders a scaled live iframe of the editorial HTML. Logo and applications use the selected logo, real contact data and object mockups.
- `AppHome.tsx` — dashboard welcome modal; Branding card turns green at 100%.

## 10. Tests

`backend/tests/Feature/BrandingToolTest.php` — discovery start/answers/skip/hint, adaptive option sets, exclusive options, proposals, finalize stage, manual kit, logo candidates/select/regenerate, visual stage, contact profile, ≥35-section book, export.

```
25 passed / 96 assertions
```

## 11. Configuration

```
GHOSTSCRIPT_PATH=/usr/bin/gs            # Docker, or C:/Program Files/gs/.../gswin64c.exe on Windows
CHROME_PATH=/usr/bin/chromium-browser   # headless PDF rendering
```

PHP `gd` (with freetype) is required for logo rendering and mockup compositing; the Docker image installs it, and local PHP must have it enabled.

## 12. Known limits

- Logo images are raster; vectorization and trademark similarity checks are not automated.
- CMYK conversion quality depends on the installed Ghostscript build.
- Real logo/mockup images require a media provider and credits; deterministic fallback art is used otherwise.
- GSC OAuth, Faraz SMS and ad-platform credentials are still external dependencies.
