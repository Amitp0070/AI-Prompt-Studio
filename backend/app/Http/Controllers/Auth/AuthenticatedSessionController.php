<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * Documentation note: the GET form page is HTML-only, intentionally
     * not annotated for Swagger. Only POST /login (below) is a documented
     * "API" endpoint, since that's the one a programmatic caller cares about.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    #[OA\Post(
        path: '/login',
        operationId: 'authLogin',
        tags: ['Auth'],
        summary: 'Sign in (session login)',
        description: <<<MARKDOWN
            Authenticates a user against the `web` (session) guard.
            On success, regenerates the session ID + sets the
            `laravel_session` cookie, then redirects to `/dashboard`
            (or to the originally intended URL if one was stored).

            This endpoint accepts both `application/x-www-form-urlencoded`
            (the Blade login form) and `application/json` (programmatic).
            JSON callers receive 422 on validation failure; HTML callers
            are redirected back with errors flashed into the session.
            MARKDOWN,
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['email', 'password'],
                        properties: [
                            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ada@example.com'),
                            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'super-secret'),
                            new OA\Property(property: 'remember', type: 'boolean', example: false, description: 'If true, sets a long-lived `remember_web_*` cookie alongside the session cookie.'),
                        ],
                    ),
                ),
                new OA\MediaType(
                    mediaType: 'application/json',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['email', 'password'],
                        properties: [
                            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ada@example.com'),
                            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'super-secret'),
                            new OA\Property(property: 'remember', type: 'boolean', example: false),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(
                response: 302,
                description: 'Successful login. Sets `laravel_session` cookie; redirects to `/dashboard` (or the intended URL).',
                headers: [
                    new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/dashboard')),
                    new OA\Header(header: 'Set-Cookie', schema: new OA\Schema(type: 'string', example: 'laravel_session=...; Path=/; HttpOnly')),
                ],
            ),
            new OA\Response(response: 422, description: 'Validation failure (missing email, bad format, wrong password, or rate-limit hit).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
            new OA\Response(response: 429, description: 'Rate limited after too many failed attempts.', content: new OA\JsonContent(ref: '#/components/schemas/RateLimit')),
        ],
    )]
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    #[OA\Post(
        path: '/logout',
        operationId: 'authLogout',
        tags: ['Auth'],
        summary: 'Sign out (destroy session)',
        description: 'Logs the current user out of the `web` guard, invalidates the session, regenerates the CSRF token, and redirects to `/`. The `laravel_session` cookie is replaced with a fresh, unauthenticated session.',
        security: [['SessionAuth' => []]],
        responses: [
            new OA\Response(
                response: 302,
                description: 'Successful logout. Redirects to `/`.',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/'))],
            ),
            new OA\Response(response: 401, description: 'No active session.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
