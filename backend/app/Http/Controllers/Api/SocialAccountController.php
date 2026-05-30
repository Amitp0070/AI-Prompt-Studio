<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSocialAccountRequest;
use App\Http\Requests\UpdateSocialAccountRequest;
use App\Http\Resources\SocialAccountResource;
use App\Models\SocialAccount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON CRUD over the authenticated user's connected social accounts for
 * the Next.js frontend. Mirrors the logic in the web SocialAccountController
 * (same ownership rules, same Form Requests) but returns the `{ ok, data }`
 * envelope instead of Blade views / redirects.
 */
class SocialAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accounts = $request->user()
            ->socialAccounts()
            ->latest()
            ->get();

        return response()->json([
            'ok' => true,
            'data' => SocialAccountResource::collection($accounts),
        ]);
    }

    public function store(StoreSocialAccountRequest $request): JsonResponse
    {
        $account = $request->user()
            ->socialAccounts()
            ->create($request->validated());

        return response()->json([
            'ok' => true,
            'data' => new SocialAccountResource($account),
        ], 201);
    }

    public function show(Request $request, SocialAccount $socialAccount): JsonResponse
    {
        $this->authorizeOwnership($request, $socialAccount);

        return response()->json([
            'ok' => true,
            'data' => new SocialAccountResource($socialAccount),
        ]);
    }

    public function update(UpdateSocialAccountRequest $request, SocialAccount $socialAccount): JsonResponse
    {
        // Ownership is enforced by UpdateSocialAccountRequest::authorize().
        $socialAccount->update($request->validated());

        return response()->json([
            'ok' => true,
            'data' => new SocialAccountResource($socialAccount),
        ]);
    }

    public function destroy(Request $request, SocialAccount $socialAccount): JsonResponse
    {
        $this->authorizeOwnership($request, $socialAccount);

        $socialAccount->delete();

        return response()->json(['ok' => true]);
    }

    private function authorizeOwnership(Request $request, SocialAccount $socialAccount): void
    {
        if ($socialAccount->user_id !== $request->user()->id) {
            throw new AuthorizationException;
        }
    }
}
