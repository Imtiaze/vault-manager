<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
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
            ->orderBy('name')
            ->get();

        $recentLogs = ActivityLog::query()
            ->with(['user:id,name', 'space:id,name,slug,color_code'])
            ->latest('created_at')
            ->limit(15)
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'spaces' => $spaces,
                'recent_logs' => $recentLogs,
            ]);
        }

        return view('dashboard', compact('spaces', 'recentLogs'));
    }
}
