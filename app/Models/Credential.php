<?php

namespace App\Models;

use App\Enums\CredentialType;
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
            'credential_type' => CredentialType::class,
            'username' => 'encrypted',
            'password' => 'encrypted',
            'extra_data' => 'encrypted:array',
        ];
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
