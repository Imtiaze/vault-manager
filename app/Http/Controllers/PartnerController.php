<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Http\Requests\Partner\StorePartnerRequest;
use App\Http\Requests\Partner\UpdatePartnerRequest;
use App\Models\Partner;
use App\Models\Space;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function __construct(
        protected ActivityLoggerService $logger,
    ) {}

    public function index(Request $request, Space $space): View|JsonResponse
    {
        $partners = $space->partners()
            ->with(['attachments', 'entry:id,title,type'])
            ->orderBy('name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['partners' => $partners]);
        }

        $entries = $space->entries()->orderBy('title')->get(['id', 'title', 'type']);

        return view('partners.index', compact('space', 'partners', 'entries'));
    }

    public function show(Request $request, Space $space, Partner $partner): View|JsonResponse
    {
        $partner->load([
            'attachments',
            'entry.credentials' => fn ($q) => $q->orderBy('label'),
            'entry.attachments' => fn ($q) => $q->latest(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['partner' => $partner]);
        }

        return view('partners.show', compact('space', 'partner'));
    }

    public function store(StorePartnerRequest $request, Space $space): RedirectResponse|JsonResponse
    {
        $partner = $space->partners()->create($request->validated());
        $this->logger->log(ActivityAction::Created, $partner, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['partner' => $partner], 201);
        }

        return back()->with('status', 'Partner added.');
    }

    public function update(UpdatePartnerRequest $request, Space $space, Partner $partner): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        if (blank($data['nid_or_voter_id'] ?? null)) {
            unset($data['nid_or_voter_id']);
        }

        $partner->update($data);
        $this->logger->log(ActivityAction::Updated, $partner, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['partner' => $partner->fresh()]);
        }

        return back()->with('status', 'Partner updated.');
    }

    public function destroy(Request $request, Space $space, Partner $partner): RedirectResponse|JsonResponse
    {
        $partner->delete();
        $this->logger->log(ActivityAction::Deleted, $partner, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Partner removed.');
    }

    public function revealNid(Partner $partner): JsonResponse
    {
        $this->logger->log(ActivityAction::ViewedNid, $partner, spaceId: $partner->space_id);

        return response()->json([
            'id' => $partner->id,
            'nid_or_voter_id' => $partner->nid_or_voter_id,
        ]);
    }
}
