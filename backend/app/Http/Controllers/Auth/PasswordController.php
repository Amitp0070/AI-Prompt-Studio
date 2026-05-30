<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use OpenApi\Attributes as OA;

class PasswordController extends Controller
{
    #[OA\Put(
        path: '/password',
        operationId: 'authUpdatePassword',
        tags: ['Auth'],
        summary: 'Change the authenticated user\'s password',
        description: 'Updates the password for the currently authenticated user. Requires the **current** password as a confirmation gate. Used from the dashboard\'s Profile page (`/profile`).',
        security: [['SessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['current_password', 'password', 'password_confirmation'],
                        properties: [
                            new OA\Property(property: 'current_password', type: 'string', format: 'password', example: 'old-secret-9!', description: 'Must match the user\'s current password exactly.'),
                            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'NewSecret-12!', description: 'Subject to Rules\\Password::defaults().'),
                            new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'NewSecret-12!'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(
                response: 302,
                description: 'On success: redirects back to the referer with `status=password-updated` flashed.',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/profile'))],
            ),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Validation failure (wrong current password, weak new password, mismatched confirmation). Errors land in the `updatePassword` bag.', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'password-updated');
    }
}
