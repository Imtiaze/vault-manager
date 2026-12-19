<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Http\Requests\Entry\StoreEntryRequest;
use App\Http\Requests\Entry\UpdateEntryRequest;
use App\Models\Entry;
use App\Models\Space;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}
