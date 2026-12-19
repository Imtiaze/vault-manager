<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLoggerService
{
    public function log(
        ActivityAction $action,
        ?Model $subject = null,
        ?int $spaceId = null,
        ?int $userId = null,
        ?Request $request = null,
    ): ActivityLog {
        $resolvedRequest = $request ?? request();
        $resolvedSpaceId = $spaceId ?? ($subject && isset($subject->space_id) ? (int) $subject->space_id : null);

        return ActivityLog::create([
            'user_id' => $userId ?? auth()->id(),
            'space_id' => $resolvedSpaceId,
            'action' => $action->value,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip_address' => $resolvedRequest?->ip() ?? '127.0.0.1',
            'created_at' => now(),
        ]);
    }
}
