<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class EnsureVaultPinUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->hasVaultPin()) {
            return $next($request);
        }

        if ($user->isVaultPinUnlocked()) {
            return $next($request);
        }

        $pin = (string) ($request->header('X-Vault-Pin') ?? $request->input('vault_pin', ''));
        if ($pin === '') {
            return response()->json([
                'pin_required' => true,
                'message' => 'Enter your 4-digit Vault PIN.',
            ], 423);
        }

        $rateKey = 'vault-pin:' . $user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return response()->json([
                'pin_required' => true,
                'message' => "Too many incorrect PIN attempts. Try again in {$seconds}s.",
            ], 429);
        }

        if (! preg_match('/^\d{4}$/', $pin) || ! Hash::check($pin, (string) $user->vault_pin)) {
            RateLimiter::hit($rateKey, 60);

            return response()->json([
                'pin_required' => true,
                'message' => 'Incorrect 4-digit PIN.',
            ], 422);
        }

        RateLimiter::clear($rateKey);

        if ((int) $user->vault_pin_timeout > 0) {
            session([
                'vault_pin_unlocked_until' => now()->addMinutes((int) $user->vault_pin_timeout)->timestamp,
            ]);
        }

        return $next($request);
    }
}
