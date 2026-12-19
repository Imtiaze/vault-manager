<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Http\Requests\Entry\StoreEntryRequest;
use App\Http\Requests\Entry\UpdateEntryRequest;
use App\Models\Credential;
use App\Models\Entry;
use App\Models\Space;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EntryController extends Controller
{
    public function __construct(
        protected ActivityLoggerService $logger,
    ) {}

    public function index(Request $request, Space $space): View|JsonResponse
    {
        $type = $request->query('type');

        $entries = $space->entries()
            ->when($type, fn ($query) => $query->where('type', $type))
            ->with(['attachments', 'credentials'])
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['entries' => $entries]);
        }

        return view('entries.index', compact('space', 'entries', 'type'));
    }

    public function show(Request $request, Space $space, Entry $entry): View|JsonResponse
    {
        $entry->load(['credentials' => fn ($q) => $q->orderBy('label'), 'attachments' => fn ($q) => $q->latest()]);

        if ($request->expectsJson()) {
            return response()->json(['entry' => $entry]);
        }

        $linkableCredentials = $space->credentials()
            ->where(fn ($q) => $q->whereNull('entry_id')->orWhere('entry_id', '!=', $entry->id))
            ->orderBy('label')
            ->get(['id', 'label', 'credential_type']);

        return view('entries.show', compact('space', 'entry', 'linkableCredentials'));
    }

    public function attachCredential(Request $request, Space $space, Entry $entry): RedirectResponse
    {
        $validated = $request->validate([
            'credential_id' => [
                'required',
                'integer',
                Rule::exists('credentials', 'id')->where('space_id', $space->id),
            ],
        ]);

        $credential = $space->credentials()->findOrFail($validated['credential_id']);
        $credential->update(['entry_id' => $entry->id]);

        $this->logger->log(ActivityAction::Updated, $credential, spaceId: $space->id);

        return back()->with('status', 'Credential linked to ' . $entry->title . '.');
    }

    public function detachCredential(Space $space, Entry $entry, Credential $credential): RedirectResponse
    {
        abort_unless($credential->space_id === $space->id && $credential->entry_id === $entry->id, 404);

        $credential->update(['entry_id' => null]);
        $this->logger->log(ActivityAction::Updated, $credential, spaceId: $space->id);

        return back()->with('status', 'Credential unlinked from ' . $entry->title . '.');
    }

    public function store(StoreEntryRequest $request, Space $space): RedirectResponse|JsonResponse
    {
        $entry = $space->entries()->create($request->validated());
        $this->logger->log(ActivityAction::Created, $entry, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['entry' => $entry], 201);
        }

        return back()->with('status', 'Entry created.');
    }

    public function update(UpdateEntryRequest $request, Space $space, Entry $entry): RedirectResponse|JsonResponse
    {
        $entry->update($request->validated());
        $this->logger->log(ActivityAction::Updated, $entry, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['entry' => $entry->fresh()]);
        }

        return back()->with('status', 'Entry updated.');
    }

    public function destroy(Request $request, Space $space, Entry $entry): RedirectResponse|JsonResponse
    {
        $entry->delete();
        $this->logger->log(ActivityAction::Deleted, $entry, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Entry removed.');
    }

    public function togglePin(Space $space, Entry $entry): RedirectResponse
    {
        $entry->update(['is_pinned' => ! $entry->is_pinned]);
        $this->logger->log(ActivityAction::Updated, $entry, spaceId: $space->id);

        return back()->with('status', $entry->is_pinned ? 'Pinned to Dashboard.' : 'Unpinned from Dashboard.');
    }
}
