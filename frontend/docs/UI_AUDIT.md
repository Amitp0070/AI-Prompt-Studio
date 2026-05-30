# UI Audit — current Blade UI vs. target design

The legacy UI (`D:\Amit\ai-prompt-system`, Blade + Tailwind v3 + Alpine) is functional but utilitarian.
The target (`D:\Amit\AI Prompt design`) is a dark-first premium SaaS at Stripe/Linear/Vercel quality.

## Gaps

| Area | Current (Blade) | Target | Action |
|------|-----------------|--------|--------|
| Visual language | Generic Tailwind admin | Iris accent, Geist, Lucide, layered shadows, 8px system | Port token system (done in `globals.css`) |
| Theme | Light only | System default + light/dark toggle, no flash | next-themes + `data-theme` (done) |
| Navigation | Top links | Sidebar (256px) + topbar (64px) + profile/theme menu | Build app shell |
| AI Studio | A `topic` form + redirect | Centerpiece: prompt input, controls, streamed/"thinking" output, inline edit | Build (Phase 1) |
| Content preview | None | Platform-style preview of generated content | Build (Phase 2) |
| Publish / schedule | Blade forms | Tile platform picker, now/schedule flow | Build (Phase 3) |
| Dashboard | Counts + lists | KPI cards, recent activity, empty/getting-started states | Build (Phase 4) |
| Landing | `index.html` static | Hero+glow, features, workflow, pricing, FAQ, CTA | Build (Phase 5) |
| Auth | Blade login/register | Branded split-screen auth | Build (Phase 1) |
| Responsive | Partial | Mobile-first, collapsible sidebar | Throughout |
| A11y | Ad hoc | Focus-visible rings, semantic landmarks, Radix primitives | Throughout (shadcn) |

## Prioritized

1. App shell + theme toggle (frames everything).
2. **AI Studio** (the product).
3. Auth pages + prompt history/detail.
4. Dashboard, then distribution (publish/schedule), then analytics, then marketing.
