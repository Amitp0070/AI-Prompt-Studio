<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form (HTML; not annotated for Swagger).
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    #[OA\Patch(
        path: '/profile',
        operationId: 'webProfileUpdate',
        tags: ['Profile'],
        summary: 'Update the authenticated user\'s profile',
        description: 'Updates `name` and/or `email`. If `email` changes, `email_verified_at` is cleared (the user will need to re-verify).',
        security: [['SessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Ada Lovelace'),
                            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ada@example.com'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(response: 302, description: 'Updated. Redirects to /profile with `status=profile-updated` flashed.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/profile'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Validation failure.', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    #[OA\Delete(
        path: '/profile',
        operationId: 'webProfileDestroy',
        tags: ['Profile'],
        summary: 'Delete the authenticated user\'s account',
        description: <<<MARKDOWN
            Hard-deletes the authenticated user. Cascade-deletes all owned
            Prompts, Schedules, SocialAccounts via the FK on_delete=cascade
            rules. PostLog rows belong to prompts and are taken with them.

            Requires the user\'s current password as a confirmation gate
            (errors land in the `userDeletion` bag). After deletion: logs
            the user out, invalidates the session, regenerates the CSRF
            token, redirects to `/`.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['password'],
                        properties: [
                            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'super-secret'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(response: 302, description: 'Account deleted. Redirects to /.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Password did not match (errors land in the `userDeletion` bag).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
