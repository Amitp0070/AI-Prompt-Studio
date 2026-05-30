<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class EmailVerificationNotificationController extends Controller
{
    #[OA\Post(
        path: '/email/verification-notification',
        operationId: 'authResendEmailVerification',
        tags: ['Auth'],
        summary: 'Re-send the email verification link',
        description: <<<MARKDOWN
            Re-sends the verification email to the authenticated user.
            If the user has already verified, this is a no-op and
            redirects to `/dashboard` instead.

            Currently inert: the `User` model does NOT implement
            `MustVerifyEmail`, so `/dashboard` does not require email
            verification today. This endpoint is present for forward
            compatibility — wire it up by adding the interface to
            `App\\Models\\User` and the `verified` middleware to the
            relevant routes.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        responses: [
            new OA\Response(
                response: 302,
                description: 'Either: verification-not-needed → redirects to `/dashboard`; OR: link sent → redirects back with `status=verification-link-sent` flashed.',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/dashboard'))],
            ),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
