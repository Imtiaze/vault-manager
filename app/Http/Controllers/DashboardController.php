<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BankAccount;
use App\Models\Entry;
use App\Models\Space;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $spaces = Space::query()
            ->withCount(['partners', 'entries', 'credentials'])
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $pinnedEntries = Entry::query()
            ->with('space:id,name,slug,color_code')
            ->where('is_pinned', true)
            ->latest()
            ->get();

        $pinnedBankAccounts = BankAccount::query()
            ->with('space:id,name,slug,color_code')
            ->where('is_pinned', true)
            ->orderBy('institution_name')
            ->get();

        $recentLogs = ActivityLog::query()
            ->with(['user:id,name', 'space:id,name,slug,color_code'])
            ->latest('created_at')
            ->limit(15)
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'spaces' => $spaces,
                'pinned_entries' => $pinnedEntries,
                'pinned_bank_accounts' => $pinnedBankAccounts,
                'recent_logs' => $recentLogs,
            ]);
        }

        return view('dashboard', compact('spaces', 'pinnedEntries', 'pinnedBankAccounts', 'recentLogs'));
    }
}
