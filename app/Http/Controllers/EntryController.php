<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Http\Requests\Entry\StoreEntryRequest;
use App\Http\Requests\Entry\UpdateEntryRequest;
use App\Models\Credential;
use App\Models\Entry;
use App\Models\Partner;
use App\Models\Space;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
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
            ->with(['attachments', 'credentials', 'partners:id,entry_id,name,role'])
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['entries' => $entries]);
        }

        return view('entries.index', compact('space', 'entries', 'type'));
    }

    public function show(Request $request, Space $space, Entry $entry): View|JsonResponse
    {
        $entry->load([
            'credentials' => fn ($q) => $q->orderBy('label'),
            'partners' => fn ($q) => $q->with('attachments')->orderBy('name'),
            'attachments' => fn ($q) => $q->latest(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['entry' => $entry]);
        }

        $linkableCredentials = $space->credentials()
            ->where(fn ($q) => $q->whereNull('entry_id')->orWhere('entry_id', '!=', $entry->id))
            ->orderBy('label')
            ->get(['id', 'label', 'credential_type']);

        $linkablePartners = $space->partners()
            ->where(fn ($q) => $q->whereNull('entry_id')->orWhere('entry_id', '!=', $entry->id))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('entries.show', compact('space', 'entry', 'linkableCredentials', 'linkablePartners'));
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

    public function attachPartner(Request $request, Space $space, Entry $entry): RedirectResponse
    {
        $validated = $request->validate([
            'partner_id' => [
                'required',
                'integer',
                Rule::exists('partners', 'id')->where('space_id', $space->id),
            ],
        ]);

        $partner = $space->partners()->findOrFail($validated['partner_id']);
        $partner->update(['entry_id' => $entry->id]);

        $this->logger->log(ActivityAction::Updated, $partner, spaceId: $space->id);

        return back()->with('status', 'Client / Partner linked to ' . $entry->title . '.');
    }

    public function detachPartner(Space $space, Entry $entry, Partner $partner): RedirectResponse
    {
        abort_unless($partner->space_id === $space->id && $partner->entry_id === $entry->id, 404);

        $partner->update(['entry_id' => null]);
        $this->logger->log(ActivityAction::Updated, $partner, spaceId: $space->id);

        return back()->with('status', 'Client / Partner unlinked from ' . $entry->title . '.');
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
        $data = $request->validated();
        if (! array_key_exists('metadata', $data)) {
            $data['metadata'] = null;
        }

        $entry->update($data);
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

    public function storeSection(Request $request, Space $space, Entry $entry): RedirectResponse|JsonResponse
    {
        $validated = $this->validateSection($request);
        $sections = is_array($entry->sections) ? $entry->sections : [];

        $sectionId = 'sec_' . Str::lower(Str::random(10));
        $sections[] = [
            'id' => $sectionId,
            'parent_id' => $validated['parent_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'fields' => $this->encryptSectionFields($validated['fields'], []),
        ];

        $entry->update(['sections' => $sections]);
        $this->logger->log(ActivityAction::Updated, $entry, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['section_id' => $sectionId, 'sections' => $entry->fresh()->publicSections()], 201);
        }

        return back()->with('status', 'Section added.');
    }

    public function updateSection(Request $request, Space $space, Entry $entry, string $sectionId): RedirectResponse|JsonResponse
    {
        $validated = $this->validateSection($request);
        $sections = is_array($entry->sections) ? $entry->sections : [];
        $found = false;

        foreach ($sections as $idx => $existing) {
            if (($existing['id'] ?? null) === $sectionId) {
                $parentId = $validated['parent_id'] === $sectionId ? 'root' : $validated['parent_id'];
                $sections[$idx] = [
                    'id' => $sectionId,
                    'parent_id' => $parentId,
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'fields' => $this->encryptSectionFields($validated['fields'], $existing['fields'] ?? []),
                ];
                $found = true;
                break;
            }
        }

        abort_unless($found, 404, 'Section not found.');

        $entry->update(['sections' => array_values($sections)]);
        $this->logger->log(ActivityAction::Updated, $entry, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['sections' => $entry->fresh()->publicSections()]);
        }

        return back()->with('status', 'Section updated.');
    }

    public function destroySection(Request $request, Space $space, Entry $entry, string $sectionId): RedirectResponse|JsonResponse
    {
        $sections = is_array($entry->sections) ? $entry->sections : [];
        $filtered = array_values(array_filter($sections, fn (array $s) => ($s['id'] ?? null) !== $sectionId));

        abort_if(count($filtered) === count($sections), 404, 'Section not found.');

        $entry->update(['sections' => $filtered]);
        $this->logger->log(ActivityAction::Updated, $entry, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Section removed.');
    }

    public function revealSection(Entry $entry, string $sectionId): JsonResponse
    {
        $fields = $entry->revealSection($sectionId);
        $this->logger->log(ActivityAction::ViewedCredential, $entry, spaceId: $entry->space_id);

        return response()->json([
            'section_id' => $sectionId,
            'fields' => $fields,
        ], 200, [
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * @return array{parent_id: string, title: string, description: string, fields: array<int, array{key: string, value: ?string, is_secret: bool}>}
     */
    protected function validateSection(Request $request): array
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'string', 'max:64'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'fields' => ['nullable', 'array'],
            'fields.*.key' => ['nullable', 'string', 'max:255'],
            'fields.*.value' => ['nullable', 'string', 'max:5000'],
            'fields.*.is_secret' => ['sometimes', 'boolean'],
        ]);

        $fields = array_values(array_filter(array_map(function (array $f): ?array {
            $key = trim((string) ($f['key'] ?? ''));
            if ($key === '') {
                return null;
            }

            return [
                'key' => $key,
                'value' => $f['value'] ?? '',
                'is_secret' => (bool) ($f['is_secret'] ?? false),
            ];
        }, $data['fields'] ?? [])));

        return [
            'parent_id' => ($data['parent_id'] ?? null) ?: 'root',
            'title' => $data['title'],
            'description' => trim((string) ($data['description'] ?? '')),
            'fields' => $fields,
        ];
    }

    /**
     * @param array<int, array{key: string, value: ?string, is_secret: bool}> $incoming
     * @param array<int, array<string, mixed>> $existing
     * @return array<int, array{key: string, value: string, is_secret: bool}>
     */
    protected function encryptSectionFields(array $incoming, array $existing): array
    {
        $existingByKey = [];
        foreach ($existing as $old) {
            if (! empty($old['key'])) {
                $existingByKey[(string) $old['key']] = $old;
            }
        }

        return array_values(array_map(function (array $field, int $index) use ($existing, $existingByKey): array {
            $isSecret = $field['is_secret'];
            $value = (string) ($field['value'] ?? '');

            if ($isSecret) {
                if ($value === '') {
                    $prev = $existingByKey[$field['key']] ?? ($existing[$index] ?? null);
                    if ($prev && ! empty($prev['is_secret']) && ! empty($prev['value'])) {
                        $value = (string) $prev['value'];
                    }
                } else {
                    $value = Crypt::encryptString($value);
                }
            }

            return [
                'key' => $field['key'],
                'value' => $value,
                'is_secret' => $isSecret,
            ];
        }, $incoming, array_keys($incoming)));
    }
}
