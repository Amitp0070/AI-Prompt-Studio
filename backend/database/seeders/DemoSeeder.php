<?php

namespace Database\Seeders;

use App\Enums\PostLogStatus;
use App\Enums\PromptStatus;
use App\Models\AiRefinement;
use App\Models\PostLog;
use App\Models\Prompt;
use App\Models\Schedule;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Optional demo data for product demonstrations (Phase 6).
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Idempotent: re-running won't duplicate. Creates demo@example.com / password
 * with realistic content across every status, two connected accounts, an
 * active + a paused schedule, publish logs (success + failed), and a spread
 * of AI refinements so all dashboards/analytics render with real data.
 *
 * NOT run by DatabaseSeeder — demo data is opt-in and should never seed prod.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Demo User', 'password' => 'password'],
        );

        if ($user->prompts()->exists()) {
            $this->command?->info('DemoSeeder: demo@example.com already has data — skipping.');

            return;
        }

        // Connected accounts.
        $linkedin = $user->socialAccounts()->create([
            'platform' => 'linkedin',
            'access_token' => 'demo-linkedin-token-000000',
            'author_urn' => 'urn:li:person:demo',
        ]);
        $user->socialAccounts()->create([
            'platform' => 'facebook',
            'access_token' => 'demo-facebook-token-000000',
            'page_id' => '1234567890',
        ]);

        // Content across statuses.
        $published = $user->prompts()->create([
            'title' => 'Spring launch announcement',
            'content' => "We're live! Our spring release ships faster workflows and a cleaner editor. Try it free this week. 🚀",
            'status' => PromptStatus::Posted,
        ]);
        PostLog::create([
            'prompt_id' => $published->id,
            'platform' => 'linkedin',
            'response' => '{"id":"urn:li:share:demo-success"}',
            'status' => PostLogStatus::Success,
        ]);
        PostLog::create([
            'prompt_id' => $published->id,
            'platform' => 'facebook',
            'response' => 'Graph API error: invalid page token (demo)',
            'status' => PostLogStatus::Failed,
        ]);

        $scheduledPrompt = $user->prompts()->create([
            'title' => 'Daily productivity tip',
            'content' => 'Tip: block your first 90 minutes for deep work — no meetings, no Slack. Protect the morning and the day follows.',
        ]);
        $user->schedules()->create([
            'prompt_id' => $scheduledPrompt->id,
            'post_time' => '09:00:00',
            'is_active' => true,
        ]);

        // A paused schedule on its own prompt.
        $pausedPrompt = $user->prompts()->create([
            'title' => 'Weekly newsletter teaser',
            'content' => 'This week: 3 automations that saved our team 6 hours. Subscribe for the full breakdown.',
        ]);
        $user->schedules()->create([
            'prompt_id' => $pausedPrompt->id,
            'post_time' => '17:30:00',
            'is_active' => false,
        ]);

        // Plain drafts.
        $drafts = collect([
            ['title' => 'Product Hunt launch copy', 'content' => 'We just launched on Product Hunt! An AI writing studio that drafts, refines, and schedules your social posts in one place.'],
            ['title' => 'Hiring: senior engineer', 'content' => "We're hiring a senior full-stack engineer. Remote-first, async culture, real ownership. Come build with us."],
            ['title' => 'Customer story draft', 'content' => 'How Acme cut content turnaround from 2 days to 20 minutes using AI-assisted editing.'],
        ])->map(fn ($p) => $user->prompts()->create($p));

        // AI refinement history (spread across actions) for AI-usage analytics.
        $actionsByCount = [
            'shorter' => 4, 'rewrite' => 3, 'professional' => 2,
            'improve' => 2, 'casual' => 1, 'grammar' => 1, 'custom' => 1,
        ];
        $promptPool = [$published->id, $scheduledPrompt->id, $pausedPrompt->id, ...$drafts->pluck('id')->all()];
        $i = 0;
        foreach ($actionsByCount as $action => $count) {
            for ($n = 0; $n < $count; $n++) {
                AiRefinement::create([
                    'user_id' => $user->id,
                    'prompt_id' => $promptPool[$i % count($promptPool)],
                    'action' => $action,
                ]);
                $i++;
            }
        }

        $this->command?->info('DemoSeeder: seeded demo@example.com (password: "password").');
    }
}
