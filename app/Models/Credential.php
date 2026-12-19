<?php

namespace App\Models;

use App\Enums\CredentialType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Credential extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'space_id',
        'entry_id',
        'label',
        'credential_type',
        'host_or_url',
        'database_name',
        'username',
        'password',
        'extra_data',
    ];

    protected $hidden = [
        'username',
        'password',
        'extra_data',
    ];

    protected function casts(): array
    {
        return [
            'username' => 'encrypted',
            'password' => 'encrypted',
            'extra_data' => 'encrypted:array',
        ];
    }

    protected function credentialType(): Attribute
    {
        return Attribute::make(
            set: fn (CredentialType|string $value) => $value instanceof CredentialType ? $value->value : $value,
        );
    }

    public function typeLabel(?Space $space = null): string
    {
        $enum = CredentialType::tryFrom((string) $this->credential_type);
        if ($enum) {
            return $enum->label();
        }

        $targetSpace = $space ?? $this->space;
        if ($targetSpace) {
            foreach ($targetSpace->custom_credential_types ?? [] as $custom) {
                if (($custom['slug'] ?? null) === $this->credential_type && ! empty($custom['label'])) {
                    return (string) $custom['label'];
                }
            }
        }

        return ucfirst(str_replace(['_', '-'], ' ', (string) $this->credential_type));
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject');
    }
}
