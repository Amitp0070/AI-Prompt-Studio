# Design System

Ported from the design reference at `D:\Amit\AI Prompt design`. The reference is the
**source of truth** for all UI/UX. Tokens live in `src/app/globals.css` as CSS variables
mapped onto shadcn/ui's token names, so shadcn components inherit the palette automatically.

## Theming

- Light + dark, toggled via `data-theme="light" | "dark"` on `<html>` (managed by `next-themes`,
  `attribute="data-theme"`, `defaultTheme="system"`, `disableTransitionOnChange`).
- No theme flash: `suppressHydrationWarning` on `<html>` + next-themes inline script.

## Color tokens

Accent (iris) — identical in both themes:

| Token | Hex |
|-------|-----|
| `--primary` / accent | `#5B5BD6` |
| accent hover | `#5151C9` |
| accent press | `#4747B8` |
| `--primary-foreground` | `#FFFFFF` |
| `--accent-soft` (light) | `#EEEEFB` |
| `--accent-soft` (dark) | `rgba(91,91,214,0.16)` |

Functional: success `#1A9C63`, warning `#B7791F`, destructive/red `#DC4A4A`, info/blue `#2F6FEB`.
Exposed as `bg-success`, `bg-warning`, `bg-info`, `bg-destructive` (+ `-foreground`).

Light surfaces: bg `#FAFAFA`, card/surface `#FFFFFF`, secondary/muted `#F4F4F5`.
Dark surfaces: bg `#09090B`, card/surface `#141417`, secondary/muted `#1C1C20`, hover `#26262B`.

Text: light fg `#18181B` / muted `#70707B`; dark fg `#FAFAFA` / muted `#7D7D87`.

## Typography

- **Geist** (sans) + **Geist Mono** (mono) via `next/font/google` → `--font-geist-sans` / `--font-geist-mono`.
- Base size 14px, line-height 1.5. Headings: semibold, tight line-height, `-0.02em` tracking.
- Scale: xs 12 · sm 13 · base 14 · md 15 · lg 17 · xl 20 · 2xl 24 · 3xl 30 · 4xl 38 · 5xl 48.

## Spacing & radii

- 8px spacing system (4px half-step).
- `--radius: 0.75rem` (12px) base; shadcn `sm/md/lg/xl` derive from it.

## Motion

- Ease `cubic-bezier(0.22,0.61,0.36,1)`, ease-out `cubic-bezier(0.16,1,0.3,1)`.
- Durations: 120ms / 180ms / 260ms.

## AI gradient (signature)

`linear-gradient(135deg, #5B5BD6 0%, #22D3EE 100%)` (violet → cyan).
Reserved for **logo, primary AI CTA, and "thinking" loaders only** — never a generic surface fill.
Utilities: `.ai-gradient` (background), `.ai-gradient-text` (clipped text).

## Icons

[Lucide](https://lucide.dev) (`lucide-react`) — stroke-based, 1.5–2px stroke.

## Components

Built on **shadcn/ui** (radix-nova style). Customize via tokens in `globals.css`, not ad-hoc classes.
Reference component specs (buttons, cards, inputs, badges, table, modal, tabs, toast, etc.) live in
`D:\Amit\AI Prompt design\styles\components.css`.
