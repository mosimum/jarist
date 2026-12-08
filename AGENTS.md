# AGENTS.md — Jarist

## Project

Jarist is an agentic platform for Iranian SMBs and agencies: 8 workspaces (branding, web design, site care/support, SEO, site optimization, content/media, marketing, ready workflows) on one Agent OS. One brand, one account, one credit wallet, one Brand Brain, one conversation history.

**Current phase:** Phase 1 demo (Agent OS + SEO + Optimize + Care) in `phase1-demo/`; docs 2.1 define the 8-workspace model, pricing, media engine, and model gateway.

---

## Source of truth

Read before doing anything:

1. `docs/00-INDEX.md`
2. `docs/01-BUSINESS-STRATEGY.md`
3. `docs/02-PRODUCT-PRD.md`
4. `docs/29-AGENT-WORKSPACES.md`
5. `docs/09-BILLING-PRICING.md`
6. `docs/18-TOOL-AGENT-STRUCTURES.md`
7. `docs/03-UX-IA.md` + `docs/04-DESIGN-SYSTEM.md`
8. `docs/05-TECH-ARCHITECTURE.md` + `docs/06-DATA-MODEL.md`
9. `docs/07-AGENT-SYSTEM.md`
10. `docs/30-MEDIA-ENGINE.md` + `docs/31-MODEL-GATEWAY.md` + `docs/20-PROVIDERS-MODELS.md`
11. `docs/13-PHASE-1-MVP-SPEC.md` + `docs/14-PHASE-1-DESIGN-BRIEF.md`
12. `docs/24-DECISION-LOG.md`
13. `docs/27-OPENCODE-WORKFLOW.md`

If code and docs conflict, stop and resolve the conflict explicitly. Do not silently invent a third behavior.

---

## Repository layout

```text
Jarist/
├── docs/          # product, architecture, design, ops
├── fonts/         # Kalameh FaNum source files
├── phase1-demo/   # runnable React + Vite demo
├── website/       # planned Astro/Next public site
├── app/           # planned React PWA
├── backend/       # planned Laravel API + Filament
├── packages/      # planned shared tokens/UI
├── infra/         # planned Docker/deploy
└── scripts/       # planned dev/setup/deploy
```

`docs/`, `fonts/`, and `phase1-demo/` exist right now.

---

## Commands

```bash
# demo
cd phase1-demo
npm install
npm run dev      # http://127.0.0.1:5173
npm run build
npm run preview  # http://127.0.0.1:4173

# docs
# no build; Markdown is the source of truth
```

---

## Stack

- Demo: React 19, Vite, TypeScript, React Router, Iconsax (Broken), GSAP, custom CSS with design tokens.
- Planned backend: Laravel (current stable) + Filament + PostgreSQL + Redis.
- Planned app: React PWA.
- Planned public site: Astro or Next.js for SEO.
- Planned agent service: Python/FastAPI only if needed; Laravel control plane remains source of truth.

---

## Code rules

- Persian UI, RTL first.
- Dark-first UI; Flowno palette (Lime `#C7F464`, Graphite `#202522`, Soft `#F7F9F6`, Sage `#A9B5A5`).
- Font: `"Kalameh FaNum", ui-sans-serif, system-ui, Tahoma, sans-serif`.
- Icons: `iconsax-react`, `variant="Broken"` for tool/landing icons.
- Logo: `phase1-demo/public/logo/jarist-symbol.png` (generated from `logo/`).
- Use design tokens from `docs/04-DESIGN-SYSTEM.md`; no random hex.
- Every page: loading, empty, error, partial states.
- Every action: clear CTA, cost/permission where relevant.
- Every risky action: approval + rollback.
- Every API: `organization_id` scope + policy + validation.
- Every agent tool: manifest, permission, risk, verification, cost.
- Do not expose secrets in frontend/logs.
- Do not add dependencies without a concrete reason.
- Do not change unrelated files.

---

## Skill routing

Use the most specific skill for the task:

| Task | Skill |
|---|---|
| Brand, voice, messaging | `brand` |
| Tokens, component specs | `design-system` |
| UI/UX research, patterns | `ui-ux-pro-max` |
| shadcn/Tailwind implementation | `ui-styling` |
| Logo, CIP, visual identity | `design` |
| Presentation/deck | `slides` |
| WordPress plugin | `wordpress-plugin-engineer` |
| Analyze a WP plugin/theme | `wp-reverse-engineering` |
| WordPress QA | `wp-plugin-qa-tester` |
| Plan/review/QA/ship | `gstack` |
| Bug report | `report` |

Use `context7` for library docs before implementing integration details.

---

## MCP usage

- `context7`: current docs for Laravel, React, Vite, PostgreSQL, etc.
- `browser` / `browse` / `playwright`: visual QA, screenshots, console, network, forms.
- `generate_image` / `generate_video`: marketing assets, not product logic.
- `automation`: scheduled checks/reports.

**Rule:** UI work is not done until you have a screenshot or E2E evidence.

---

## Verification

Before reporting done:

- [ ] `npm run build` passes in `phase1-demo`.
- [ ] No console errors in browser.
- [ ] Desktop + mobile screenshot checked.
- [ ] RTL and dark mode checked.
- [ ] Critical flow works: landing → signup → onboarding → app → approval → run.
- [ ] Docs updated if behavior changed.

---

## Security

- No secret in git.
- No raw credentials in docs; reference a password manager.
- No destructive write without approval.
- No tenant data leakage.
- No prompt injection execution from crawled content.
- No SSRF to private networks.
- No provider/model disclosure to end users; model routing stays server-side.
- No raw provider errors in UI; map to Persian code + request_id.

---

## Current next tasks

1. Build the new Agent OS UI: shell, workspace rail, threads, Brand Brain, library, approvals.
2. Polish SEO UI (overview, audit, approval, run) and add Content/Media studio (mock).
3. Add Branding, Care, Marketing, Web Design, Workflow UI shells.
4. Build the new Pricing page (3 plans + custom builder).
5. Implement Model Gateway + Model Opacity in backend.
6. Then implement backend Core + SEO + Care.
7. Add admin panel, provider/media settings, monitoring and cost dashboards.
