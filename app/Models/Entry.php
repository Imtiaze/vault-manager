<?php

namespace App\Models;

use App\Enums\EntryType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class Entry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'space_id',
        'title',
        'type',
        'url',
        'metadata',
        'sections',
        'notes',
        'is_pinned',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'sections' => 'array',
            'is_pinned' => 'boolean',
        ];
    }

    protected function type(): Attribute
    {
        return Attribute::make(
            set: fn (EntryType|string $value) => $value instanceof EntryType ? $value->value : $value,
        );
    }

    public function typeLabel(?Space $space = null): string
    {
        $enum = EntryType::tryFrom((string) $this->type);
        if ($enum) {
            return $enum->label();
        }

        $targetSpace = $space ?? $this->space;
        if ($targetSpace) {
            foreach ($targetSpace->custom_entry_types ?? [] as $custom) {
                if (($custom['slug'] ?? null) === $this->type && ! empty($custom['label'])) {
                    return (string) $custom['label'];
                }
            }
        }

        return ucfirst(str_replace(['_', '-'], ' ', (string) $this->type));
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(Credential::class);
    }

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }

    /**
     * Return custom sections with secret field values masked (safe for Blade/JSON).
     *
     * @return array<int, array<string, mixed>>
     */
    public function publicSections(): array
    {
        $sections = is_array($this->sections) ? $this->sections : [];

        return array_values(array_map(function (array $section): array {
            $fields = array_values(array_map(function (array $field): array {
                $isSecret = (bool) ($field['is_secret'] ?? false);
                $rawValue = (string) ($field['value'] ?? '');

                return [
                    'key' => (string) ($field['key'] ?? ''),
                    'value' => $isSecret ? null : $rawValue,
                    'is_secret' => $isSecret,
                    'has_value' => $rawValue !== '',
                ];
            }, $section['fields'] ?? []));

            return [
                'id' => (string) ($section['id'] ?? ''),
                'parent_id' => (string) ($section['parent_id'] ?? 'root'),
                'title' => (string) ($section['title'] ?? ''),
                'description' => (string) ($section['description'] ?? ''),
                'fields' => $fields,
                'has_secrets' => collect($fields)->contains(fn (array $f) => $f['is_secret'] === true),
            ];
        }, $sections));
    }

    /**
     * Decrypt secret fields for a single section by ID.
     *
     * @return array<int, array{key: string, value: string, is_secret: bool}>
     */
    public function revealSection(string $sectionId): array
    {
        $sections = is_array($this->sections) ? $this->sections : [];

        foreach ($sections as $section) {
            if (($section['id'] ?? null) !== $sectionId) {
                continue;
            }

            return array_values(array_map(function (array $field): array {
                $isSecret = (bool) ($field['is_secret'] ?? false);
                $rawValue = (string) ($field['value'] ?? '');

                if ($isSecret && $rawValue !== '') {
                    try {
                        $rawValue = Crypt::decryptString($rawValue);
                    } catch (Throwable) {
                        $rawValue = '';
                    }
                }

                return [
                    'key' => (string) ($field['key'] ?? ''),
                    'value' => $rawValue,
                    'is_secret' => $isSecret,
                ];
            }, $section['fields'] ?? []));
        }

        abort(404, 'Section not found.');
    }
}
