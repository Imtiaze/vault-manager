<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Http\Requests\Credential\StoreCredentialRequest;
use App\Http\Requests\Credential\UpdateCredentialRequest;
use App\Models\Credential;
use App\Models\Space;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CredentialController extends Controller
{
    public function __construct(
        protected ActivityLoggerService $logger,
    ) {}

    public function index(Request $request, Space $space): View|JsonResponse
    {
        $type = $request->query('type');

        $credentials = $space->credentials()
            ->when($type, fn ($query) => $query->where('credential_type', $type))
            ->with('entry:id,title,type')
            ->orderBy('label')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['credentials' => $credentials]);
        }

        $entries = $space->entries()->orderBy('title')->get(['id', 'title', 'type']);

        return view('credentials.index', compact('space', 'credentials', 'type', 'entries'));
    }

    public function store(StoreCredentialRequest $request, Space $space): RedirectResponse|JsonResponse
    {
        $credential = $space->credentials()->create($request->validated());
        $this->logger->log(ActivityAction::Created, $credential, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['credential' => $credential], 201);
        }

        return back()->with('status', 'Credential saved.');
    }

    public function update(UpdateCredentialRequest $request, Space $space, Credential $credential): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        if (blank($data['username'] ?? null)) {
            unset($data['username']);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $credential->update($data);
        $this->logger->log(ActivityAction::Updated, $credential, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['credential' => $credential->fresh()]);
        }

        return back()->with('status', 'Credential updated.');
    }

    public function destroy(Request $request, Space $space, Credential $credential): RedirectResponse|JsonResponse
    {
        $credential->delete();
        $this->logger->log(ActivityAction::Deleted, $credential, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Credential removed.');
    }

    public function reveal(Credential $credential): JsonResponse
    {
        $this->logger->log(ActivityAction::ViewedCredential, $credential, spaceId: $credential->space_id);

        return response()->json([
            'id' => $credential->id,
            'username' => $credential->username,
            'password' => $credential->password,
            'extra_data' => $credential->extra_data,
        ]);
    }

    public function copy(Request $request, Credential $credential): JsonResponse
    {
        $field = $request->string('field')->toString();

        $this->logger->log(ActivityAction::Copied, $credential, spaceId: $credential->space_id);

        $allowedFields = ['username', 'password', 'host_or_url', 'database_name', 'extra_data'];

        if ($field !== '' && in_array($field, $allowedFields, true)) {
            return response()->json([
                'id' => $credential->id,
                'field' => $field,
                'value' => $credential->{$field},
            ]);
        }

        return response()->json([
            'id' => $credential->id,
            'username' => $credential->username,
            'password' => $credential->password,
            'extra_data' => $credential->extra_data,
        ]);
    }
}
