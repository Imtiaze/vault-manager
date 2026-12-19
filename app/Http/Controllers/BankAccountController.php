<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Http\Requests\BankAccount\StoreBankAccountRequest;
use App\Http\Requests\BankAccount\UpdateBankAccountRequest;
use App\Models\BankAccount;
use App\Models\Space;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BankAccountController extends Controller
{
    public function __construct(
        protected ActivityLoggerService $logger,
    ) {}

    public function index(Request $request, Space $space): View|JsonResponse
    {
        $type = $request->query('type');

        $bankAccounts = $space->bankAccounts()
            ->when($type, fn ($q) => $q->where('account_type', $type))
            ->with('attachments')
            ->orderBy('institution_name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['bank_accounts' => $bankAccounts]);
        }

        return view('bank-accounts.index', compact('space', 'bankAccounts', 'type'));
    }

    public function store(StoreBankAccountRequest $request, Space $space): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['currency'] = ($data['currency'] ?? null) ?: 'BDT';

        $account = $space->bankAccounts()->create($data);
        $this->logger->log(ActivityAction::Created, $account, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['bank_account' => $account], 201);
        }

        return back()->with('status', 'Bank account saved.');
    }

    public function update(UpdateBankAccountRequest $request, Space $space, BankAccount $bankAccount): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['currency'] = ($data['currency'] ?? null) ?: $bankAccount->currency;

        foreach (['ibanking_username', 'ibanking_password', 'card_number', 'pin_or_tpin'] as $secretField) {
            if (blank($data[$secretField] ?? null)) {
                unset($data[$secretField]);
            }
        }

        $bankAccount->update($data);
        $this->logger->log(ActivityAction::Updated, $bankAccount, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['bank_account' => $bankAccount->fresh()]);
        }

        return back()->with('status', 'Bank account updated.');
    }

    public function destroy(Request $request, Space $space, BankAccount $bankAccount): RedirectResponse|JsonResponse
    {
        $bankAccount->delete();
        $this->logger->log(ActivityAction::Deleted, $bankAccount, spaceId: $space->id);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Bank account removed.');
    }

    public function togglePin(Space $space, BankAccount $bankAccount): RedirectResponse
    {
        $bankAccount->update(['is_pinned' => ! $bankAccount->is_pinned]);
        $this->logger->log(ActivityAction::Updated, $bankAccount, spaceId: $space->id);

        return back()->with('status', $bankAccount->is_pinned ? 'Pinned to Dashboard.' : 'Unpinned from Dashboard.');
    }

    public function reveal(BankAccount $bankAccount): JsonResponse
    {
        $this->logger->log(ActivityAction::ViewedCredential, $bankAccount, spaceId: $bankAccount->space_id);

        return response()->json([
            'id' => $bankAccount->id,
            'ibanking_username' => $bankAccount->ibanking_username,
            'ibanking_password' => $bankAccount->ibanking_password,
            'card_number' => $bankAccount->card_number,
            'card_expiry' => $bankAccount->card_expiry,
            'pin_or_tpin' => $bankAccount->pin_or_tpin,
        ]);
    }
}
