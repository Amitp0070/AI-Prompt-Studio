<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view (HTML; not annotated).
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    #[OA\Post(
        path: '/forgot-password',
        operationId: 'authForgotPassword',
        tags: ['Auth'],
        summary: 'Send a password-reset link email',
        description: <<<MARKDOWN
            Generates a single-use password reset token and emails it
            (along with a `/reset-password/{token}` link) to the supplied
            address. Always returns 302 — never reveals whether the
            email exists (anti-enumeration).
            MARKDOWN,
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['email'],
                        properties: [
                            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ada@example.com'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(
                response: 302,
                description: 'Always 302. Success flashes `status` with the reset-link-sent message; failure flashes errors but does NOT disclose whether the email exists.',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/forgot-password'))],
            ),
            new OA\Response(response: 422, description: 'Email is missing or malformed.', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
