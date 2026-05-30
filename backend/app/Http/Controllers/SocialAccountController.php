<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSocialAccountRequest;
use App\Http\Requests\UpdateSocialAccountRequest;
use App\Models\SocialAccount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class SocialAccountController extends Controller
{
    #[OA\Get(
        path: '/social-accounts',
        operationId: 'webSocialAccountsIndex',
        tags: ['Social Accounts'],
        summary: 'List the user\'s connected social accounts',
        description: 'HTML view of the user\'s connected platforms. See `SocialAccountResource` schema for the persisted row shape (access_token is encrypted at rest and excluded from any serialization).',
        security: [['SessionAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Blade list view.', content: new OA\MediaType(mediaType: 'text/html')),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
        ],
    )]
    public function index(Request $request): View
    {
        $accounts = $request->user()
            ->socialAccounts()
            ->latest()
            ->get();

        return view('social-accounts.index', ['accounts' => $accounts]);
    }

    public function create(): View
    {
        return view('social-accounts.create');
    }

    #[OA\Post(
        path: '/social-accounts',
        operationId: 'webSocialAccountsStore',
        tags: ['Social Accounts'],
        summary: 'Connect a new social platform',
        description: <<<MARKDOWN
            Adds a new `SocialAccount` row owned by the caller.
            The `access_token` is encrypted at rest (encrypted cast
            on the model). For `platform=linkedin`, `author_urn` is
            required by the form-request rule
            `required_if:platform,linkedin`; for facebook and
            instagram it must be null/absent.
            MARKDOWN,
        security: [['SessionAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        required: ['platform', 'access_token', 'page_id'],
                        properties: [
                            new OA\Property(property: 'platform', type: 'string', enum: ['facebook', 'instagram', 'linkedin'], example: 'facebook'),
                            new OA\Property(property: 'access_token', type: 'string', minLength: 16, example: 'EAAJ...', description: 'Platform-issued access token. Encrypted at rest.'),
                            new OA\Property(property: 'page_id', type: 'string', example: '123456789012345', description: 'Platform-specific page/profile identifier. See SocialAccountResource for per-platform semantics.'),
                            new OA\Property(property: 'author_urn', type: 'string', nullable: true, example: 'urn:li:person:abc123', description: 'LinkedIn-only. Required when platform=linkedin.'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(response: 302, description: 'Connected. Redirects to /social-accounts with `status` flashed.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/social-accounts'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 422, description: 'Validation failure (unknown platform, missing token/page_id, missing author_urn on linkedin).', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function store(StoreSocialAccountRequest $request): RedirectResponse
    {
        $request->user()->socialAccounts()->create($request->validated());

        return redirect()
            ->route('social-accounts.index')
            ->with('status', 'Social account connected.');
    }

    #[OA\Get(
        path: '/social-accounts/{social_account}',
        operationId: 'webSocialAccountsShow',
        tags: ['Social Accounts'],
        summary: 'View a social account (redirects to edit)',
        description: 'There is no dedicated detail page for social accounts; this route 302-redirects to the edit form. Documented for completeness.',
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'social_account', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 7),
        ],
        responses: [
            new OA\Response(response: 302, description: 'Redirects to /social-accounts/{id}/edit.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/social-accounts/7/edit'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 404, description: 'Account does not exist.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
        ],
    )]
    public function show(SocialAccount $socialAccount): RedirectResponse
    {
        // No dedicated detail page; show -> edit.
        return redirect()->route('social-accounts.edit', $socialAccount);
    }

    public function edit(Request $request, SocialAccount $socialAccount): View
    {
        $this->authorizeOwnership($request, $socialAccount);

        return view('social-accounts.edit', ['account' => $socialAccount]);
    }

    #[OA\Put(
        path: '/social-accounts/{social_account}',
        operationId: 'webSocialAccountsUpdate',
        tags: ['Social Accounts'],
        summary: 'Update a connected social account',
        description: 'Update `access_token`, `page_id`, or `author_urn` for an owned social account. The platform itself is immutable (would change the routing semantics).',
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'social_account', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 7),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: [
                new OA\MediaType(
                    mediaType: 'application/x-www-form-urlencoded',
                    schema: new OA\Schema(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'access_token', type: 'string', example: 'EAAJ...'),
                            new OA\Property(property: 'page_id', type: 'string', example: '123456789012345'),
                            new OA\Property(property: 'author_urn', type: 'string', nullable: true, example: 'urn:li:person:abc123'),
                        ],
                    ),
                ),
            ],
        ),
        responses: [
            new OA\Response(response: 302, description: 'Updated. Redirects to /social-accounts with `status` flashed.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/social-accounts'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 403, description: 'Cross-user access.', content: new OA\JsonContent(ref: '#/components/schemas/Forbidden')),
            new OA\Response(response: 404, description: 'Account does not exist.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
            new OA\Response(response: 422, description: 'Validation failure.', content: new OA\JsonContent(ref: '#/components/schemas/FormErrors')),
        ],
    )]
    public function update(UpdateSocialAccountRequest $request, SocialAccount $socialAccount): RedirectResponse
    {
        // authorize() on the request already asserted ownership; double-check
        // here defensively in case the rule is later relaxed.
        $this->authorizeOwnership($request, $socialAccount);

        $socialAccount->update($request->validated());

        return redirect()
            ->route('social-accounts.index')
            ->with('status', 'Social account updated.');
    }

    #[OA\Delete(
        path: '/social-accounts/{social_account}',
        operationId: 'webSocialAccountsDestroy',
        tags: ['Social Accounts'],
        summary: 'Disconnect a social account',
        description: 'Hard-deletes the social account row. Existing PostLog rows are NOT cascade-deleted — they reference the prompt, not the account.',
        security: [['SessionAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'social_account', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 7),
        ],
        responses: [
            new OA\Response(response: 302, description: 'Disconnected. Redirects to /social-accounts with `status` flashed.', headers: [new OA\Header(header: 'Location', schema: new OA\Schema(type: 'string', example: '/social-accounts'))]),
            new OA\Response(response: 401, description: 'Not logged in.', content: new OA\JsonContent(ref: '#/components/schemas/Unauthenticated')),
            new OA\Response(response: 403, description: 'Cross-user access.', content: new OA\JsonContent(ref: '#/components/schemas/Forbidden')),
            new OA\Response(response: 404, description: 'Account does not exist.', content: new OA\JsonContent(ref: '#/components/schemas/NotFound')),
        ],
    )]
    public function destroy(Request $request, SocialAccount $socialAccount): RedirectResponse
    {
        $this->authorizeOwnership($request, $socialAccount);

        $socialAccount->delete();

        return redirect()
            ->route('social-accounts.index')
            ->with('status', 'Social account disconnected.');
    }

    private function authorizeOwnership(Request $request, SocialAccount $socialAccount): void
    {
        if ($socialAccount->user_id !== $request->user()->id) {
            throw new AuthorizationException;
        }
    }
}
