# Known Limitations & Risks

Honest accounting of current limitations as of launch (Phases 1–6). None are
release-blocking, but each should be understood before scaling.

## Security

### Bearer token in `localStorage` (accepted risk)
The SPA stores the Passport bearer token in `localStorage` (`src/lib/token.ts`).
- **Risk:** any successful XSS could read the token. Tokens are long-lived.
- **Why:** it's inherent to the chosen Passport-bearer SPA design (per project
  decision: Passport bearer auth, not Sanctum/cookies).
- **Mitigations in place:** strict input handling via React (no `dangerouslySetInnerHTML`),
  CORS limited to `FRONTEND_URL`, 401 → auto-logout.
- **Future option (redesign, out of current scope):** move to httpOnly, SameSite
  cookies + CSRF, or add short token TTL + refresh.

## External dependencies

### Google Gemini (content generation + AI editing)
- Generation (`/prompts`) and refine (`/prompts/{id}/refine`) call Gemini synchronously.
- **Risk:** Gemini latency/outage/quota directly affects those two actions.
- **Mitigations:** request timeout, `{ ok:false }` 502 with a friendly message,
  `Log::warning` on failure; `GEMINI_*` configurable. Other features are unaffected.

### Social platform APIs (Facebook / Instagram / LinkedIn)
- Publishing posts via `PostPromptJob` to external Graph/LinkedIn APIs.
- **Risk:** expired tokens, API changes, or rate limits cause publish failures.
- **Mitigations:** queued with `tries=3` + backoff; failures recorded as a `failed`
  `PostLog` (visible to the user) and logged (no secrets). `SOCIAL_POSTING_DRY_RUN`
  for safe demos. Twitter/X is intentionally unsupported.

## Functional / product

- **Edit history:** only the latest `updated_at` is stored — Activity shows one
  "Last edited" event per item, not a full revision history (by design).
- **AI-usage analytics start "from now":** refinements before Phase 4 tracking aren't
  counted (no backfill).
- **Scheduling model:** recurring **daily** time only (HH:MM) to all connected accounts;
  no per-date or per-platform scheduling.
- **Deferred organization features:** Templates, Tags, Collections, Categories,
  Favorites, "Most Used" sort were scoped out (would need new schema; lower value).
- **Charts** are hand-rolled (CSS/SVG) — intentionally simple (no chart dependency).

## Operational

- **No APM / error-tracking service** wired (e.g. Sentry). Observability is logs +
  `GET /health` only. Recommended before significant scale.
- **Queue/scheduler are operational requirements:** publishing and scheduled posts do
  nothing without a running `queue:work` worker and the `schedule:run` cron.
- **Day-series analytics** are grouped in PHP over a 30-day window — fine at current
  scale; revisit (SQL aggregation/caching) for very large datasets.
- **Single queue connection** (`database`); no Redis/Horizon. Adequate for launch volume.

## Technical debt
- Web (Blade) admin views from Phase 1 still exist alongside the Next.js frontend; kept
  for parity/fallback and not yet removed.
- Backend tests fake Gemini (`Http::fake`); there is no live contract test against the
  real Gemini/social APIs (intentional — avoids flaky external calls in CI).
