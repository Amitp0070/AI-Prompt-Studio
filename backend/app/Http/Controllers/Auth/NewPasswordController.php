<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view (HTML form; not annotated).
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    #[OA\Post(
        path: '/reset-password',
        operationId: 'authResetPassword',
        tags: ['Auth'],
        summary: 'Complete a password reset',
        description: <<<MARKDOWN
            Consumes a one-time `token` (delivered to the user via the
            email sent by `POST /forgot-password`), updates the
            `password` column on the matching `User`, fires the
            `PasswordReset` event, and redirects to `/login`. The
            token is invalidated on success.
            MARKDOWN,
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['token', 'email', 'password', 'password_confirmation'],
                        properties: [
                            new OA\Property(property: 'token', type: 'string', example: 'eyJ0eXAi...', description: 'One-time reset token from the password-reset email.'),
                            new OA\Property(property: 'email', type: 'string', format: 'email', example: 'ada@example.com'),
                            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'NewSecret-12!'),
                            new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'NewSecret-12!'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(
                response: 302,
                description: 'On success: redirects to `/login` with `status` flashed. On failure: 302 back with errors.',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/login'))],
            ),
            new OA\Response(response: 422, description: 'Validation failure (missing field, expired token, weak password, mismatched confirmation, unknown email).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
