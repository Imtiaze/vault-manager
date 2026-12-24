<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Space extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'color_code',
        'icon',
        'description',
        'is_active',
        'sort_order',
        'enabled_modules',
        'enabled_entry_types',
        'custom_entry_types',
        'custom_credential_types',
        'field_templates',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'enabled_modules' => 'array',
            'enabled_entry_types' => 'array',
            'custom_entry_types' => 'array',
            'custom_credential_types' => 'array',
            'field_templates' => 'array',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function activeModules(): array
    {
        return $this->enabled_modules ?? ['entries', 'credentials', 'partners'];
    }

    public function hasModule(string $module): bool
    {
        return in_array($module, $this->activeModules(), true);
    }

    /**
     * Relevant EntryType cases for this space, keeping filter pills clutter-free.
     *
     * @return array<int, \App\Enums\EntryType>
     */
    public function allowedEntryTypes(): array
    {
        if (is_array($this->enabled_entry_types) && count($this->enabled_entry_types) > 0) {
            $resolved = array_values(array_filter(array_map(
                fn (string $val) => \App\Enums\EntryType::tryFrom($val),
                $this->enabled_entry_types
            )));

            if ($resolved !== []) {
                return $resolved;
            }
        }

        return match ($this->slug) {
            'courses' => [
                \App\Enums\EntryType::Course,
                \App\Enums\EntryType::Subscription,
                \App\Enums\EntryType::Document,
                \App\Enums\EntryType::Link,
                \App\Enums\EntryType::Note,
            ],
            'personal' => [
                \App\Enums\EntryType::Document,
                \App\Enums\EntryType::Asset,
                \App\Enums\EntryType::Utility,
                \App\Enums\EntryType::Subscription,
                \App\Enums\EntryType::WorkLog,
                \App\Enums\EntryType::Link,
                \App\Enums\EntryType::Note,
            ],
            default => [
                \App\Enums\EntryType::Project,
                \App\Enums\EntryType::Subscription,
                \App\Enums\EntryType::WorkLog,
                \App\Enums\EntryType::Document,
                \App\Enums\EntryType::Asset,
                \App\Enums\EntryType::Link,
                \App\Enums\EntryType::Note,
            ],
        };
    }

    protected static function booted(): void
    {
        static::creating(function (Space $space): void {
            if (blank($space->slug)) {
                $space->slug = Str::slug($space->name);
            }
        });
    }

    /**
     * Combined built-in + custom entry type options as [slug => label].
     *
     * @return array<string, string>
     */
    public function allEntryTypeOptions(): array
    {
        $options = [];
        foreach ($this->allowedEntryTypes() as $builtIn) {
            $options[$builtIn->value] = $builtIn->label();
        }

        foreach ($this->custom_entry_types ?? [] as $custom) {
            if (! empty($custom['slug']) && ! empty($custom['label'])) {
                $options[(string) $custom['slug']] = (string) $custom['label'];
            }
        }

        return $options;
    }

    /**
     * Combined built-in + custom credential type options as [slug => label].
     *
     * @return array<string, string>
     */
    public function allCredentialTypeOptions(): array
    {
        $options = [];
        foreach (\App\Enums\CredentialType::cases() as $builtIn) {
            $options[$builtIn->value] = $builtIn->label();
        }

        foreach ($this->custom_credential_types ?? [] as $custom) {
            if (! empty($custom['slug']) && ! empty($custom['label'])) {
                $options[(string) $custom['slug']] = (string) $custom['label'];
            }
        }

        return $options;
    }

    /**
     * Default + custom metadata field presets per entry type slug.
     *
     * @return array<string, array<int, string>>
     */
    public function resolvedFieldTemplates(): array
    {
        $templates = [
            'project' => ['github_url', 'task_management_tool', 'task_management_url', 'client', 'environment'],
            'subscription' => ['plan', 'billing_cycle', 'cost', 'renewal_date', 'status'],
            'work_log' => ['log_date', 'project_or_client', 'status', 'hours'],
            'document' => ['id_no', 'issue_date', 'expiry_date'],
            'asset' => ['serial_or_reg_no', 'purchase_date', 'warranty_until'],
            'utility' => ['account_no', 'provider'],
        ];

        foreach ($this->custom_entry_types ?? [] as $custom) {
            if (! empty($custom['slug']) && ! empty($custom['fields']) && is_array($custom['fields'])) {
                $templates[(string) $custom['slug']] = array_values(array_filter($custom['fields']));
            }
        }

        foreach ($this->field_templates ?? [] as $slug => $fields) {
            if (is_array($fields)) {
                $templates[(string) $slug] = array_values(array_filter($fields));
            }
        }

        return $templates;
    }

    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(Credential::class);
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
