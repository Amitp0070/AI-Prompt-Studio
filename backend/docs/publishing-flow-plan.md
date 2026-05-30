# Publish Center — minimal extension plan

> **This plan supersedes the previous over-architected one** (which proposed a new `Publication` model, refactored `PostPromptJob`'s constructor, and deleted `SocialPostService`). The user explicitly course-corrected: *extend, don't rebuild*. No new table, no model refactors, no service deletions. The Publication-based design is preserved in git history (commits `e99f6cf` and `f853060` were reverted from this branch) and can be revisited later if the simple extension proves insufficient.

---

## 1. Decision

Add a **Publish Center** as a thin new layer on top of the existing system. Touch the absolute minimum to make the new flow work.

## 2. What changes (and what doesn't)

### Changes

| File | Change |
|---|---|
| `app/Http/Controllers/PromptController.php` (API) | Remove the `$service->post($prompt)` call. Generation persists only. |
| `app/Http/Controllers/PromptManagementController.php` (UI) | Same — remove the `$service->post($prompt)` call + the try/catch around it. Flash message becomes "Prompt generated. Visit Publish Center to send it." |
| `app/Services/SocialPostService.php` | **Add** a second method `postToAccounts(Prompt $prompt, array $accountIds, ?Carbon $publishAt = null): int`. The existing `post(Prompt $prompt): int` method stays exactly as-is so any future broadcast-to-all callers (e.g. the recurring `Schedule` cron) still work without a single edit. |
| `tests/Feature/Api/GeneratePromptTest.php` | Flip the happy-path assertion: no longer asserts a job is dispatched on generation. |
| `routes/web.php` | Add two routes inside the existing `Route::middleware('auth')->group(...)`: `GET /publish` and `POST /publish`. |
| `resources/views/layouts/partials/sidebar.blade.php` | Add a "Publish Center" nav link. Relabel "Social accounts" → "Accounts" per the new menu list. |

### Net new files

| File | Purpose |
|---|---|
| `app/Http/Controllers/PublishController.php` | Two actions: `index()` renders the page; `store()` validates + dispatches. |
| `app/Http/Requests/PublishPromptRequest.php` | Validates `prompt_id` (ownership), `account_ids[]` (ownership), `publish_at` (nullable, after_or_equal:now), `schedule_mode` (now\|later). |
| `resources/views/publish/index.blade.php` | The Publish Center page. |
| `tests/Feature/Publish/PublishCenterTest.php` | Feature tests for the new flow. |

### Things this plan **does not** touch

- `app/Jobs/PostPromptJob.php` — constructor stays `($account, $prompt)`. Behavior unchanged.
- `app/Models/*` — no new model, no new column, no new relationship.
- `database/migrations/` — no new migration.
- `app/Console/Commands/PostToSocial.php` — the recurring `Schedule` cron path is untouched.
- `app/Http/Requests/Auth/*`, `app/Http/Controllers/Auth/*` — Breeze, untouched.
- The other Phase 5 admin pages (`/prompts/*`, `/social-accounts/*`, `/schedules/*`, `/post-logs`) — untouched.
- The new design-system components from Phase 5b — used by the new page, but no edits to the components themselves.

## 3. How scheduling works (no new infrastructure)

When the user picks **Schedule later** + a future timestamp, the controller calls:

```php
PostPromptJob::dispatch($account, $prompt)->delay($publishAt);
```

Laravel's queue driver already supports delayed dispatch. The job sits in the existing `jobs` table with `available_at = <future timestamp>`. The same `php artisan queue:work` worker picks it up at the right moment. **No new table, no new scheduler tick, no new service.**

Trade-off (explicit): there is no UI to cancel a scheduled publish in V1. The user lives with what they queued. If we need cancellation later, that's the moment to add a Publication model (as proposed in the previous, now-reverted plan). For V1 — out of scope.

## 4. The `postToAccounts` method

```php
namespace App\Services;

class SocialPostService
{
    // EXISTING method — keep exactly as-is, do not touch.
    public function post(Prompt $prompt): int { … }

    /**
     * Dispatch PostPromptJob for the given prompt to the specified accounts only.
     * Optional $publishAt schedules each job via Laravel's delayed dispatch.
     *
     * Assumes the caller has already validated that every account belongs to
     * the prompt's owner (PublishPromptRequest does this via the exists rule).
     *
     * Returns the number of jobs dispatched.
     */
    public function postToAccounts(Prompt $prompt, array $accountIds, ?Carbon $publishAt = null): int
    {
        $accounts = $prompt->user
            ->socialAccounts()
            ->whereIn('id', $accountIds)
            ->whereNotNull('access_token')
            ->get();

        foreach ($accounts as $account) {
            $job = PostPromptJob::dispatch($account, $prompt);

            if ($publishAt && $publishAt->isFuture()) {
                $job->delay($publishAt);
            }
        }

        return $accounts->count();
    }
}
```

That's the only new piece of service logic. Twenty lines.

## 5. The Publish Center page

A single Blade view at `resources/views/publish/index.blade.php`. Two-column layout on `md+`, single column on mobile.

```
┌────────────────────────────────────────────────────────────┐
│ topbar: <x-page-header title="Publish Center" … />          │
├────────────────────────────────────────────────────────────┤
│                                                            │
│ ┌── 1. Choose a prompt ─────────────────────────────────┐  │
│ │ • radio cards of the user's prompts, latest 50        │  │
│ │ • each card shows title + first ~120 chars + age      │  │
│ └───────────────────────────────────────────────────────┘  │
│                                                            │
│ ┌── 2. Choose accounts ─────────────────────────────────┐  │
│ │ grid of platform cards (1 column sm, 2 columns md+)   │  │
│ │ each card: platform icon, name, page_id/urn excerpt,  │  │
│ │   checkbox; click to toggle                           │  │
│ │ Empty state if no accounts: link to Accounts page     │  │
│ └───────────────────────────────────────────────────────┘  │
│                                                            │
│ ┌── 3. When ───────────────────────────────────────────┐  │
│ │ ◉ Publish now                                        │  │
│ │ ○ Schedule for [datetime-local input]                │  │
│ └──────────────────────────────────────────────────────┘  │
│                                                            │
│ [Publish] button — disabled until prompt + ≥1 account     │
│                                                            │
└────────────────────────────────────────────────────────────┘
```

Alpine handles:
- The selected-accounts state (`x-data="{ selectedAccounts: [], scheduleMode: 'now', submitting: false }"`)
- Toggling cards on click
- Showing/hiding the datetime input based on `scheduleMode`
- Disabling the submit button + flipping the label while submitting

Reuses Phase 5b components: `<x-card>` for each section, `<x-button>` for the submit, `<x-empty-state>` for the no-accounts case, `<x-icon>` for the platform marks.

## 6. Routes

```php
Route::middleware('auth')->group(function () {
    // ... existing routes ...

    Route::get('/publish',  [PublishController::class, 'index'])->name('publish.index');
    Route::post('/publish', [PublishController::class, 'store'])->name('publish.store');
});
```

## 7. Form request

```php
class PublishPromptRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $userId = $this->user()->id;
        return [
            'prompt_id'      => ['required', 'integer', "exists:prompts,id,user_id,{$userId}"],
            'account_ids'    => ['required', 'array', 'min:1', 'max:20'],
            'account_ids.*'  => ['integer', "exists:social_accounts,id,user_id,{$userId}"],
            'schedule_mode'  => ['required', 'in:now,later'],
            'publish_at'     => ['required_if:schedule_mode,later', 'nullable', 'date', 'after_or_equal:now'],
        ];
    }
}
```

The two `exists:…,user_id,X` rules give us cross-user 403-equivalent (validation 422) protection at the request layer. Same pattern already in use by `ScheduleController::validateInput()`.

## 8. Commit plan (5 small commits)

1. **`chore(api): disable auto-publish on generation paths`** — remove the `$service->post($prompt)` calls from `PromptController::generate` and `PromptManagementController::store`. Update `GeneratePromptTest`. Flash messages re-worded.
2. **`feat(services): add SocialPostService::postToAccounts`** — additive method, ~20 lines. Existing `post()` untouched.
3. **`feat(api): PublishController + POST /publish`** — controller, `PublishPromptRequest`, both routes. Tests: cross-user prompt 422, cross-user account 422, no-selection 422, schedule_mode=now dispatches immediately, schedule_mode=later with future timestamp delays the job.
4. **`feat(ui): Publish Center page + sidebar entry`** — new Blade view, sidebar nav link added, "Social accounts" label kept as-is at the route name but relabeled to "Accounts" in the nav per the user's new menu list.
5. **`test: end-to-end publish center smoke`** — register → connect account → generate prompt → POST /publish → assert PostLog (or `[DRY RUN]`) appears.

Expected suite: 56 → ~60.

## 9. Verification after each commit

- `php artisan test` — must stay green
- `npm run build` — must succeed
- Manual probe of the 10 admin routes (all still 200) via `curl -b $JAR …` to confirm no existing page broke
- After commit 4: visit `/publish` in browser to eyeball

## 10. Recovery if anything breaks

Each commit is small and self-contained. A `git revert <sha>` on any of the 5 commits leaves the rest working. No migration to roll back (no schema changes).

## 11. Out of scope (acknowledged)

- Cancelling a scheduled publish from the UI (needs a domain row to flip — that's the Publication model we revisited)
- Editing a scheduled publish after creation
- Bulk re-publish UI
- "Already published to FB" warning on the publish page
- Dashboard widget for upcoming scheduled publishes
- Public API endpoint mirror of `/publish`
- Any change to the recurring `Schedule` model

All deferred until the basics ship and prove useful.
