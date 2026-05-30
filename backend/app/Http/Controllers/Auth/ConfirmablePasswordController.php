<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class ConfirmablePasswordController extends Controller
{
    /**
     * Show the confirm password view (HTML; not annotated).
     */
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    #[OA\Post(
        path: '/confirm-password',
        operationId: 'authConfirmPassword',
        tags: ['Auth'],
        summary: 'Re-confirm the authenticated user\'s password',
        description: <<<MARKDOWN
            Used as a step-up confirmation gate for sensitive actions
            (e.g. profile deletion). Stamps `auth.password_confirmed_at`
            on the session; subsequent requests within
            `config(auth.password_timeout)` skip this challenge.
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
            new OA\Response(
                response: 302,
                description: 'Confirmation accepted. Redirects to the originally intended URL (or `/dashboard` if none stored).',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/dashboard'))],
            ),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Password does not match.', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
