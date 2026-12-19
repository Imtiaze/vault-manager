<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'space_id',
        'institution_name',
        'account_type',
        'account_holder',
        'account_number',
        'branch_name',
        'routing_number',
        'swift_code',
        'currency',
        'ibanking_username',
        'ibanking_password',
        'card_number',
        'card_expiry',
        'pin_or_tpin',
        'notes',
        'is_pinned',
    ];

    protected $hidden = [
        'ibanking_username',
        'ibanking_password',
        'card_number',
        'pin_or_tpin',
    ];

    protected function casts(): array
    {
        return [
            'ibanking_username' => 'encrypted',
            'ibanking_password' => 'encrypted',
            'card_number' => 'encrypted',
            'pin_or_tpin' => 'encrypted',
            'is_pinned' => 'boolean',
        ];
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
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
