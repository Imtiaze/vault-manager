<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Space;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $logs = ActivityLog::query()
            ->with(['user:id,name', 'space:id,name,slug,color_code'])
            ->when($request->filled('space_id'), fn ($q) => $q->where('space_id', $request->integer('space_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')->toString()))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($logs);
        }

        $spaces = Space::query()->orderBy('name')->get(['id', 'name', 'color_code']);
        $actions = ActivityAction::cases();

        return view('activity-logs.index', compact('logs', 'spaces', 'actions'));
    }
}
