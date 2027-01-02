<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function __construct(
        protected ActivityLoggerService $logger,
    ) {}

    public function edit(): View
    {
        return view('auth.password');
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $user->update([
            'password' => $request->string('password')->toString(),
        ]);

        $this->logger->log(ActivityAction::Updated, $user, userId: $user->id);

        if ($request->expectsJson()) {
            return response()->json(['updated' => true]);
        }

        return back()->with('status', 'Password updated successfully.');
    }

    public function updateVaultPin(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'vault_pin' => ['nullable', 'digits:4', 'confirmed'],
            'vault_pin_timeout' => ['required', 'integer', 'in:0,1,5,15,30'],
        ], [
            'vault_pin.digits' => 'The Vault PIN must be exactly 4 digits.',
            'vault_pin.confirmed' => 'The Vault PIN confirmation does not match.',
        ]);

        $newPin = $validated['vault_pin'] ?? null;
        if (blank($newPin) && ! $user->hasVaultPin()) {
            throw ValidationException::withMessages([
                'vault_pin' => 'Please enter a 4-digit Vault PIN.',
            ]);
        }

        $updates = [
            'vault_pin_timeout' => (int) $validated['vault_pin_timeout'],
        ];
        if (! blank($newPin)) {
            $updates['vault_pin'] = $newPin;
        }

        $user->update($updates);
        session()->forget('vault_pin_unlocked_until');
        $this->logger->log(ActivityAction::Updated, $user, userId: $user->id);

        return back()->with('status', 'Vault PIN settings updated.');
    }

    public function destroyVaultPin(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $user->update([
            'vault_pin' => null,
            'vault_pin_timeout' => 0,
        ]);
        session()->forget('vault_pin_unlocked_until');
        $this->logger->log(ActivityAction::Updated, $user, userId: $user->id);

        return back()->with('status', 'Vault PIN removed.');
    }
}
