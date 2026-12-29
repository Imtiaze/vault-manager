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
            ->orderBy('sort_order')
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
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        if ($request->has('_modules_present')) {
            $data['enabled_modules'] = array_values($data['enabled_modules'] ?? []);
        }
        if ($request->has('_entry_types_present')) {
            $data['enabled_entry_types'] = array_values($data['enabled_entry_types'] ?? []);
        }
        if ($request->has('_custom_types_present')) {
            $data['custom_entry_types'] = $this->normalizeCustomEntryTypes($data['custom_entry_types'] ?? []);
            $data['custom_credential_types'] = $this->normalizeCustomCredentialTypes($data['custom_credential_types'] ?? []);
        }
        if ($request->has('_templates_present')) {
            $data['field_templates'] = $this->normalizeFieldTemplates($data['field_templates'] ?? []);
        }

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
        $space->load([
            'attachments' => fn ($q) => $q->latest(),
            'entries' => fn ($q) => $q->latest()->limit(12),
            'bankAccounts' => fn ($q) => $q->orderBy('institution_name'),
        ]);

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
        $data['sort_order'] = (int) ($data['sort_order'] ?? $space->sort_order);
        if ($request->has('_modules_present')) {
            $data['enabled_modules'] = array_values($data['enabled_modules'] ?? []);
        }
        if ($request->has('_entry_types_present')) {
            $data['enabled_entry_types'] = array_values($data['enabled_entry_types'] ?? []);
        }
        if ($request->has('_custom_types_present')) {
            $data['custom_entry_types'] = $this->normalizeCustomEntryTypes($data['custom_entry_types'] ?? []);
            $data['custom_credential_types'] = $this->normalizeCustomCredentialTypes($data['custom_credential_types'] ?? []);
        }
        if ($request->has('_templates_present')) {
            $data['field_templates'] = $this->normalizeFieldTemplates($data['field_templates'] ?? []);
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

    public function storeEntrySection(Request $request, Space $space): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'fields' => ['nullable', 'string', 'max:500'],
        ]);

        $label = trim($validated['label']);
        $baseSlug = Str::slug($label, '_') ?: 'section';
        $existingKeys = array_keys($space->allEntryTypeOptions());
        $slug = $baseSlug;
        $counter = 2;
        while (in_array($slug, $existingKeys, true)) {
            $slug = "{$baseSlug}_{$counter}";
            $counter++;
        }

        $customTypes = is_array($space->custom_entry_types) ? $space->custom_entry_types : [];
        $customTypes[] = [
            'slug' => $slug,
            'label' => $label,
        ];

        $templates = is_array($space->field_templates) ? $space->field_templates : [];
        $rawFields = trim((string) ($validated['fields'] ?? ''));
        if ($rawFields !== '') {
            $parsed = array_values(array_filter(array_map(
                fn (string $f) => Str::slug(trim($f), '_'),
                explode(',', $rawFields)
            )));
            if ($parsed !== []) {
                $templates[$slug] = $parsed;
            }
        }

        $space->update([
            'custom_entry_types' => $customTypes,
            'field_templates' => $templates,
        ]);

        $this->logger->log(ActivityAction::Updated, $space, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['slug' => $slug, 'label' => $label], 201);
        }

        return redirect()
            ->route('spaces.entries.index', [$space, 'type' => $slug])
            ->with('status', "Section '{$label}' added.");
    }

    public function updateEntrySection(Request $request, Space $space, string $slug): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
        ]);

        $label = trim($validated['label']);
        $customTypes = is_array($space->custom_entry_types) ? $space->custom_entry_types : [];
        $updated = false;

        foreach ($customTypes as $idx => $row) {
            if (($row['slug'] ?? null) === $slug) {
                $customTypes[$idx]['label'] = $label;
                $updated = true;
                break;
            }
        }

        if (! $updated) {
            $customTypes[] = [
                'slug' => $slug,
                'label' => $label,
            ];
        }

        $space->update(['custom_entry_types' => array_values($customTypes)]);
        $this->logger->log(ActivityAction::Updated, $space, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['slug' => $slug, 'label' => $label]);
        }

        return back()->with('status', "Section renamed to '{$label}'.");
    }

    public function destroyEntrySection(Request $request, Space $space, string $slug): RedirectResponse|JsonResponse
    {
        $entriesCount = $space->entries()->where('type', $slug)->count();
        if ($entriesCount > 0) {
            $message = "Cannot delete this section while {$entriesCount} " . Str::plural('entry', $entriesCount) . ' still belong to it.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['section' => $message]);
        }

        $customTypes = array_values(array_filter(
            is_array($space->custom_entry_types) ? $space->custom_entry_types : [],
            fn (array $row) => ($row['slug'] ?? null) !== $slug
        ));

        $enabledTypes = array_values(array_filter(
            is_array($space->enabled_entry_types)
                ? $space->enabled_entry_types
                : array_map(fn ($t) => $t->value, $space->allowedEntryTypes()),
            fn (string $val) => $val !== $slug
        ));

        $templates = is_array($space->field_templates) ? $space->field_templates : [];
        unset($templates[$slug]);

        $space->update([
            'custom_entry_types' => $customTypes,
            'enabled_entry_types' => $enabledTypes,
            'field_templates' => $templates,
        ]);

        $this->logger->log(ActivityAction::Updated, $space, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()
            ->route('spaces.entries.index', $space)
            ->with('status', 'Section removed.');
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

    /**
     * @param array<int, mixed> $rows
     * @return array<int, array{slug: string, label: string, fields: array<int, string>}>
     */
    protected function normalizeCustomEntryTypes(array $rows): array
    {
        $normalized = [];
        foreach ($rows as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $slug = Str::slug($row['slug'] ?? $label, '_');
            $rawFields = $row['fields'] ?? '';
            $fields = is_array($rawFields)
                ? array_values(array_filter(array_map('trim', $rawFields)))
                : array_values(array_filter(array_map('trim', explode(',', (string) $rawFields))));

            $normalized[] = [
                'slug' => $slug,
                'label' => $label,
                'fields' => $fields,
            ];
        }

        return $normalized;
    }

    /**
     * @param array<int, mixed> $rows
     * @return array<int, array{slug: string, label: string}>
     */
    protected function normalizeCustomCredentialTypes(array $rows): array
    {
        $normalized = [];
        foreach ($rows as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $normalized[] = [
                'slug' => Str::slug($row['slug'] ?? $label, '_'),
                'label' => $label,
            ];
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $templates
     * @return array<string, array<int, string>>
     */
    protected function normalizeFieldTemplates(array $templates): array
    {
        $normalized = [];
        foreach ($templates as $typeSlug => $raw) {
            $fields = is_array($raw)
                ? array_values(array_filter(array_map('trim', $raw)))
                : array_values(array_filter(array_map('trim', explode(',', (string) $raw))));

            if ($fields !== []) {
                $normalized[(string) $typeSlug] = $fields;
            }
        }

        return $normalized;
    }
}
