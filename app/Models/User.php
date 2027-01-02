<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'vault_pin', 'vault_pin_timeout'])]
#[Hidden(['password', 'vault_pin', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'vault_pin' => 'hashed',
            'vault_pin_timeout' => 'integer',
        ];
    }

    public function hasVaultPin(): bool
    {
        return ! blank($this->vault_pin);
    }

    public function isVaultPinUnlocked(): bool
    {
        if (! $this->hasVaultPin()) {
            return true;
        }

        if ((int) $this->vault_pin_timeout <= 0) {
            return false;
        }

        return (int) session('vault_pin_unlocked_until', 0) > now()->timestamp;
    }
}
