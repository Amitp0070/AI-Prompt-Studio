<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'stats' => [
                'prompts' => $user->prompts()->count(),
                'social_accounts' => $user->socialAccounts()->count(),
                'schedules' => $user->schedules()->where('is_active', true)->count(),
            ],
            'recent_prompts' => $user->prompts()
                ->latest()
                ->limit(5)
                ->get(),
            'recent_logs' => \App\Models\PostLog::query()
                ->whereIn('prompt_id', $user->prompts()->select('id'))
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
