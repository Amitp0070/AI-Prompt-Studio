<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view (HTML; not annotated for Swagger).
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    #[OA\Post(
        path: '/register',
        operationId: 'authRegister',
        tags: ['Auth'],
        summary: 'Create a new user account',
        description: <<<MARKDOWN
            Creates a new `User` row, fires the `Registered` event (which
            triggers Laravel\'s email-verification notification when the
            `MustVerifyEmail` interface is on the model), logs the user in,
            and redirects to `/dashboard`.

            Password rules: Laravel\'s `Rules\\Password::defaults()` —
            min 8 chars, must contain mixed case + numbers + symbols
            depending on the configured `Password::defaults()` policy.
            MARKDOWN,
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['name', 'email', 'password', 'password_confirmation'],
                        properties: [
                            new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Ada Lovelace'),
                            new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'ada@example.com', description: 'Must be unique. Will be lowercased on save.'),
                            new OA\Property(property: 'password', type: 'string', format: 'password', example: 'CorrectHorse-9!', description: 'Subject to Rules\\Password::defaults().'),
                            new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'CorrectHorse-9!', description: 'Must match `password` exactly.'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(
                response: 302,
                description: 'Successful registration. User created + signed in; redirects to `/dashboard`.',
                headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/dashboard'))],
            ),
            new OA\Response(response: 422, description: 'Validation failure (missing field, weak password, duplicate email, mismatched confirmation).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
