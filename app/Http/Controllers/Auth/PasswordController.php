<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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
}
