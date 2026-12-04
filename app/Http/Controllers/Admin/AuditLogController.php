<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityFormatter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request, ActivityFormatter $formatter): Response
    {
        abort_unless($request->user()?->can('audit.view'), 403);

        $causerId = $request->query('causer_id');
        $subjectType = (string) $request->query('subject_type', '');
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        $logs = Activity::query()
            ->with(['causer:id,name,email', 'subject'])
            ->when($causerId, fn ($q) => $q->where('causer_id', (int) $causerId))
            ->when($subjectType !== '', fn ($q) => $q->where('subject_type', $subjectType))
            ->when($from !== '', fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Activity $activity): array => $formatter->format($activity));

        $users = User::query()->orderBy('name')->get(['id', 'name']);
        $subjectTypes = Activity::query()
            ->whereNotNull('subject_type')
            ->distinct()
            ->pluck('subject_type')
            ->map(fn (string $type): array => [
                'value' => $type,
                'label' => $formatter->translateSubjectType(class_basename($type)),
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
            'users' => $users,
            'subjectTypes' => $subjectTypes,
            'filters' => [
                'causer_id' => $causerId ? (string) $causerId : '',
                'subject_type' => $subjectType,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }
}
