# Phase 5b — SaaS UI redesign plan

## Context

The Phase 5 UI shipped functional admin pages: every controller renders, every form posts, every CRUD round-trips correctly (verified end-to-end in `docs/qa-report.md`). But the styling is Laravel-Breeze default — top-only nav, flat gray-on-white cards, raw Tailwind pills, basic tables. It looks like an admin scaffold, not a finished product.

This phase converts the existing pages into a polished SaaS dashboard in the visual neighborhood of Linear / Notion / Vercel / shadcn. No backend changes. No new SPA framework. We stay in **Blade + Tailwind v3 + Alpine.js**.

Scope is **visual + UX polish + responsive behavior**. We are not rewriting controllers or models.

---

## Locked visual-language decisions

| Decision | Choice | Why |
|---|---|---|
| Font | Keep **Figtree** | Already loaded by Breeze; modern geometric sans, good readability. |
| Color neutrals | **Slate** (50–900) instead of gray | Slightly warmer, more SaaS-like. |
| Accent | **Indigo-600** (kept from Breeze) with secondary use of slate-900 for high-contrast actions | Single accent keeps the system simple. |
| Status colors | Emerald-500/600 success, rose-500/600 danger, amber-500 warning, sky-500 info | Avoids the generic green-100/red-100 Tailwind look. |
| Radius scale | `rounded-md` (default) and `rounded-xl` (cards) | Subtle modern feel. |
| Shadow | `shadow-sm` default; `shadow` on raised; no large soft shadows | Linear/Vercel style — restrained. |
| Spacing | Tailwind default (8px) grid | Already what we use; just be consistent. |
| Dark mode | **Not in this phase** | Doubles the work for marginal value at this stage. Pick design tokens that translate well later. |
| Icons | **Heroicons outline (v2)** inline via a Blade component | No JS dep, no CDN; works with Vite. |

These choices apply across every page in this phase; deviations need a documented reason in the relevant commit.

### Locked answers (asked at plan-start)

- **Review cadence:** Pause for visual approval after Stage A, B, and C. Then roll D → K continuously.
- **Sidebar look:** **Dark sidebar (`slate-900`)** in the Vercel/Tailwind-UI direction. White brand at top, slate-300 inactive items, slate-800 hover, slate-700 active background with white text + indigo-500 left border accent.
- **Auth pages:** **Split layout** — left brand panel + right form on `≥ md`, stacked on mobile.

---

## Layout shell

```
┌─────────────────────────────────────────────────────────────┐
│ Sidebar (desktop ≥ md)         │ Topbar (sticky)            │
│ ┌─────────────────────────┐    │ ┌────────────────────────┐ │
│ │ ▢ App name              │    │ │ Page title / breadcrumb│ │
│ │                         │    │ │                 Actions│ │
│ │ ▣ Dashboard             │    │ └────────────────────────┘ │
│ │ ▢ Prompts               │    │                            │
│ │ ▢ Social accounts       │    │ Page content slot          │
│ │ ▢ Schedules             │    │                            │
│ │ ▢ Post logs             │    │                            │
│ │ ─────                   │    │                            │
│ │ ▢ Profile               │    │                            │
│ │ ▢ Log out               │    │                            │
│ └─────────────────────────┘    │                            │
└─────────────────────────────────────────────────────────────┘
```

- **Desktop (≥ md, ≥ 768px):** sidebar fixed-left (16rem / `w-64`), topbar sticky, content scrolls.
- **Mobile (< md):** sidebar collapsed; topbar shows hamburger + brand; hamburger opens an Alpine-driven drawer overlay with the same nav. Touch-friendly hit targets (≥ 44px).
- **Tablet (sm–md):** treats as mobile (drawer). Avoids a fragile icon-only sidebar.
- Sidebar items use `request()->routeIs('group.*')` for active state. Active item: slate-100 background + indigo-600 left border + slate-900 text. Inactive: slate-600.

---

## New Blade components (the design system)

All under `resources/views/components/`. Listed by file with the props they accept.

| File | Component | Purpose | Key props |
|---|---|---|---|
| `icon.blade.php` | `<x-icon>` | Inline Heroicons SVG by name | `name`, `class` |
| `card.blade.php` | `<x-card>` | Card container with optional header/footer | `title`, `description`; slots `actions`, `footer`, default |
| `button.blade.php` | `<x-button>` | Buttons + button-styled links | `variant=primary\|secondary\|ghost\|danger`, `size=sm\|md`, `href`, `icon`, `type` |
| `badge.blade.php` | `<x-badge>` | Status pills with optional dot | `variant=success\|warning\|danger\|info\|neutral`, `:dot=true` |
| `stat.blade.php` | `<x-stat>` | Dashboard stat tile | `label`, `value`, `icon`, `href` (optional click-through), `description` |
| `empty-state.blade.php` | `<x-empty-state>` | Consistent empty UI | `icon`, `title`, `description`, slots default (CTAs) |
| `page-header.blade.php` | `<x-page-header>` | Topbar slot — title + actions | `title`, `description`; slot `actions` |
| `flash.blade.php` | `<x-flash>` | Toast-style flash from session() | (no props — reads session('status'/'error') directly, Alpine-dismissable) |
| `sidebar-link.blade.php` | `<x-sidebar-link>` | One nav item with icon + active state | `href`, `icon`, `:active` (optional override) |

Reuse rules:
- Buttons across the app should be `<x-button>`. The existing `<x-primary-button>` (Breeze) stays for auth pages where Breeze defaults work; everywhere else uses the new system.
- Status pills (in tables, timelines, badges everywhere) should be `<x-badge>`.
- Tailwind utility classes are still allowed for **layout**; for **visual styling** of recurring patterns, use the components.

---

## Page-by-page redesign brief

For each page: current weaknesses → target outcome → key changes. No code yet, just intent.

### Landing page (`resources/views/welcome.blade.php`)
**Current:** plain hero + 3-feature grid + footer with version leak. Works but feels generic.
**Target:** modern SaaS marketing page. Strong typography, refined hero, illustrative tiles, social proof slot (empty for now, structured for future use), polished CTA buttons. Footer drops the framework version (`MINOR-4` from QA).

### Auth pages (`resources/views/auth/*.blade.php` + `layouts/guest.blade.php`)
**Current:** centered card, default Breeze styling.
**Target:** **split layout** on `≥ md` — left half: brand + tagline + subtle gradient or pattern; right half: form panel with `<x-button>`-styled submit. On mobile: stacked, form takes the screen.
**Pages:** login, register, forgot-password, reset-password, verify-email, confirm-password.

### Dashboard (`resources/views/dashboard.blade.php`)
**Current:** 3 stat boxes + 2 lists in a 2-col grid. Functional.
**Target:** **welcome banner** ("Welcome back, Alice") + 3 stat tiles (`<x-stat>` with trend lines later), **recent activity panel** with prompts + post logs side by side, **next scheduled post** widget (uses existing data, no new query), and **getting-started checklist** if any stat is 0.

### Prompts (`resources/views/prompts/`)
- **index:** table → polished. Sticky header, hover row, action-icon buttons in last col (Edit, Delete), platform-aware status badge with dot. Better empty state.
- **create:** centered form card, `<x-card>` wrapper, helper text, char counter for the topic input (Alpine).
- **show:** two-column layout (≥ md): left = prompt body + meta; right = timeline of `PostLog` rows with platform icon, status badge, expandable response. Better empty timeline state.

### Social accounts (`resources/views/social-accounts/`)
- **index:** **card grid** (not a table) — each connected account is a card with platform icon (FB/IG/LI), platform name, page_id or URN, "Edit / Disconnect" actions, last-used timestamp if available. Empty state: "Connect your first account" CTA with platform tiles.
- **create / edit:** form card; platform selector becomes a **3-tile radio group** with icons (visual platform picker, much better than a `<select>`); Alpine drives the URN-field show/hide.

### Schedules (`resources/views/schedules/`)
- **index:** table with proper time formatting (fixes `MEDIUM-1` from QA), active/inactive toggle as a switch component (post-MVP, but at least a clean badge now), prompt title link, last run timestamp where available.
- **create / edit:** form card, clean prompt picker, time input visually polished.

### Post logs (`resources/views/post-logs/index.blade.php`)
**Current:** filter bar + table with truncated response.
**Target:** filter bar styled like Linear's filter chips, table with platform icon + name, status badge with dot, response shown in a collapsible row (Alpine: click to expand). Pagination polished.

### Profile (`resources/views/profile/edit.blade.php` + partials)
**Current:** Breeze defaults.
**Target:** consistent card styling with the rest of the app, three sections (info / password / danger zone) as separate cards with `<x-page-header>`.

### Navigation (`resources/views/layouts/navigation.blade.php`)
Replaced by the new sidebar (`layouts/app.blade.php` rewrite + new partials). Keep the file for now during transition; it becomes unused after the layout swap and gets deleted in the cleanup commit.

### Cross-cutting

- **Flash messages** become toasts (`<x-flash>`) in `layouts/app.blade.php`. Auto-dismiss after 5s. Inline form-error banners stay inline (separate concern).
- **Loading states** on long-running form submits (`/prompts/create`) — Alpine sets `submitting=true` on submit, button shows a spinner, form is disabled. Single Alpine pattern reused across forms.
- **Tailwind config** — extend with the slate/indigo palette aliases and font sizes used by the new typography scale.

---

## Stage breakdown (commit cadence)

Branch: `feat/saas-ui-redesign`. One PR. ~25 commits.

### Stage A — Foundation
A.1 Tailwind config: extend theme (colors, radius). Add helpful CSS variables in `app.css`. → 1 commit
A.2 `<x-icon>` component with the ~25 Heroicons we need (dashboard, document, megaphone, calendar, list-bullet, user, arrow-right, plus, etc.). → 1 commit
A.3 `<x-button>`, `<x-badge>`, `<x-card>`, `<x-empty-state>`, `<x-page-header>`, `<x-stat>`, `<x-flash>`, `<x-sidebar-link>`. One commit per component (small, easy to review) OR bundled — propose bundled (1 commit) to avoid noise.

### Stage B — Layout shell
B.1 Rewrite `layouts/app.blade.php` to sidebar+topbar shell. New partial `layouts/sidebar.blade.php` and `layouts/topbar.blade.php`. → 1 commit
B.2 Delete the now-unused `layouts/navigation.blade.php` and references. → 1 commit (delete only)
B.3 Hook `<x-flash>` into the layout. → folded into B.1

### Stage C — Dashboard
C.1 Dashboard rewrite using `<x-stat>`, `<x-card>`, welcome banner, recent activity panels, getting-started checklist on cold start. → 1 commit

### Stage D — Prompts
D.1 Prompts index: polished table, hover, action buttons, empty state. → 1 commit
D.2 Prompts create: centered card, char counter via Alpine. → 1 commit
D.3 Prompts show: two-column body + timeline. → 1 commit

### Stage E — Social accounts
E.1 Social-accounts index: card grid + platform icons. → 1 commit
E.2 Social-accounts create/edit + the shared `_form.blade.php`: tile-based platform picker. → 1 commit

### Stage F — Schedules
F.1 Schedules index: polished table, time format fix (MEDIUM-1), active badge. → 1 commit
F.2 Schedules create/edit + `_form.blade.php`: card layout. → 1 commit

### Stage G — Post logs
G.1 Post-logs index: filter chips, platform icons, expandable response rows. → 1 commit

### Stage H — Auth pages
H.1 `layouts/guest.blade.php` split layout. → 1 commit
H.2 Login + Register polish using new layout. → 1 commit
H.3 Other auth pages (forgot, reset, verify, confirm) consistency. → 1 commit

### Stage I — Landing page
I.1 `welcome.blade.php` rewrite using the new design language. Drops the version leak (MINOR-4). → 1 commit

### Stage J — Profile (Breeze pages reskinned)
J.1 Profile edit + partials. → 1 commit

### Stage K — Polish pass
K.1 Loading-state Alpine pattern on form submits. → 1 commit
K.2 Cross-page consistency sweep (button variants, spacings, responsive checks). → 1 commit
K.3 Update `docs/development-plan.md` Progress table (Phase 5b done). → 1 commit
K.4 Final review checkpoint (no commit) + merge to local main.

---

## QA report items folded into this work

| QA finding | Where it lands |
|---|---|
| **MEDIUM-1** schedule list "09" instead of "09:30" | F.1 (schedules index rewrite — we touch this file anyway) |
| **MINOR-4** Laravel/PHP version leak in landing footer | I.1 (landing rewrite) |
| **MINOR-3** show → edit redirect | Out of scope here. Doesn't affect visuals. Leave for QA pass. |

The other QA findings (CRITICAL-1 api/generate unreachable, MEDIUM-3 composer CVEs, MEDIUM-4 verified middleware, MEDIUM-5 dead is_active line, MINOR-1/2/5) are **not folded in** — they are non-visual and belong to a separate `fix/qa-pass-1` PR.

---

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Big sidebar layout rewrite breaks all admin routes simultaneously | Land B.1 + C.1 together so the dashboard at least looks coherent on first paint; smoke-test all routes via `AdminRoutesSmokeTest` after every commit |
| New components break Breeze auth pages | Keep Breeze's `<x-primary-button>`, `<x-text-input>`, etc. in place. New `<x-button>` etc. are additive, not replacing. Auth pages adopt new shell only via `<x-guest-layout>` rewrite. |
| Tailwind purge misses utility classes used in components | Sit components under `resources/views/components/` which is already in the `content` glob; no purge changes needed. |
| Alpine drawer / dropdown conflict | Each Alpine `x-data` scope is isolated; nav and toast and form-loading each have their own root. |
| Visual regression invisible to tests | After each stage I'll provide one screenshot-ready route in chat for you to eyeball in browser; user runs through it before approving next stage. |

---

## Verification

After every commit:
- `php artisan test` green (expect 56 → 56, no test changes)
- `npm run build` clean
- `curl -s -o /dev/null -w "%{http_code}\n" <route>` for each page I touched returns 200 (or 302 if not authenticated)

After every **stage**:
- I'll point at the live URLs to spot-check in browser
- We pause for your visual approval before the next stage

After **all stages**:
- Manual cross-browser walkthrough by you
- Run `AdminRoutesSmokeTest` to confirm route binding still holds
- Merge `feat/saas-ui-redesign` into local `main`

---

## Out of scope (deliberately)

- Dark mode
- Animated transitions beyond drawer open/close
- Search command palette (cmd+k)
- Charts / data viz
- Email-template styling
- i18n / multiple languages
- Accessibility audit beyond standard ARIA attributes (Phase 6 territory)
- React / Inertia / Vue
- Sanctum / API auth (separate fix)
- Backend logic changes
