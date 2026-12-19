<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Http\Requests\Space\StoreSpaceRequest;
use App\Http\Requests\Space\UpdateSpaceRequest;
use App\Models\Space;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SpaceController extends Controller
{
    public function __construct(
        protected ActivityLoggerService $logger,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $spaces = Space::query()
            ->withCount(['partners', 'entries', 'credentials'])
            ->orderBy('name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['spaces' => $spaces]);
        }

        return view('spaces.index', compact('spaces'));
    }

    public function store(StoreSpaceRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        $data['is_active'] = $request->boolean('is_active', true);

        $space = Space::create($data);
        $this->logger->log(ActivityAction::Created, $space, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['space' => $space], 201);
        }

        return redirect()->route('spaces.show', $space)->with('status', 'Space created.');
    }

    public function show(Request $request, Space $space): View|JsonResponse
    {
        $space->loadCount(['partners', 'entries', 'credentials', 'bankAccounts', 'attachments']);
        $space->load(['attachments' => fn ($q) => $q->latest()]);

        if ($request->expectsJson()) {
            return response()->json(['space' => $space]);
        }

        return view('spaces.show', compact('space'));
    }

    public function update(UpdateSpaceRequest $request, Space $space): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        if (blank($data['slug'] ?? null)) {
            $data['slug'] = $space->slug;
        }

        $space->update($data);
        $this->logger->log(ActivityAction::Updated, $space, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['space' => $space->fresh()]);
        }

        return redirect()->route('spaces.show', $space)->with('status', 'Space updated.');
    }

    public function toggleActive(Request $request, Space $space): RedirectResponse|JsonResponse
    {
        $space->update(['is_active' => ! $space->is_active]);
        $this->logger->log(ActivityAction::Updated, $space, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json([
                'space' => $space->fresh(),
                'is_active' => $space->is_active,
            ]);
        }

        return back()->with('status', 'Space status updated.');
    }

    public function destroy(Request $request, Space $space): RedirectResponse|JsonResponse
    {
        $space->delete();
        $this->logger->log(ActivityAction::Deleted, $space, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()->route('dashboard')->with('status', 'Space archived.');
    }
}
