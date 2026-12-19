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

class Entry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'space_id',
        'title',
        'type',
        'url',
        'metadata',
        'notes',
        'is_pinned',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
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

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
