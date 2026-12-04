<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\Deposit;
use App\Models\IncidentReport;
use App\Models\LendingPolicy;
use App\Models\Loan;
use App\Models\Location;
use App\Models\Maintenance;
use App\Models\RenewalRequest;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class ActivityFormatter
{
    /**
     * Format an activity log entry with localized, human-readable labels and sentences.
     *
     * @return array{
     *     id: int,
     *     description: string,
     *     event_label: string,
     *     subject_type: ?string,
     *     subject_id: ?int,
     *     subject_label: string,
     *     summary: string,
     *     causer_name: string,
     *     causer: ?array{id: int, name: string, email: string},
     *     properties: array<string, mixed>,
     *     created_at: ?string
     * }
     */
    public function format(Activity $activity): array
    {
        $causerName = $activity->causer?->name ?? __('reports.system_actor');
        $shortType = $activity->subject_type ? class_basename($activity->subject_type) : null;
        $subjectTypeLabel = $shortType ? $this->translateSubjectType($shortType) : __('reports.subjects.Record');
        $subjectName = $this->resolveSubjectIdentifier($activity, $shortType);
        $subjectPhrase = trim($subjectName !== '' ? "{$subjectTypeLabel} {$subjectName}" : $subjectTypeLabel);

        $eventKey = $this->normalizeEventKey($activity->description);
        $eventLabel = __("reports.events.{$eventKey}");
        $actionPhrase = __("reports.sentences.{$eventKey}", ['subject' => $subjectPhrase]);
        $summary = __('reports.sentences.full', [
            'actor' => $causerName,
            'action' => $actionPhrase,
        ]);

        return [
            'id' => $activity->id,
            'description' => $activity->description,
            'event_label' => $eventLabel,
            'subject_type' => $activity->subject_type,
            'subject_id' => $activity->subject_id,
            'subject_label' => $subjectPhrase,
            'summary' => $summary,
            'causer_name' => $causerName,
            'causer' => $activity->causer ? [
                'id' => $activity->causer->id,
                'name' => $activity->causer->name,
                'email' => $activity->causer->email ?? '',
            ] : null,
            'properties' => $activity->properties?->toArray() ?? [],
            'created_at' => $activity->created_at?->toIso8601String(),
        ];
    }

    public function translateSubjectType(string $shortType): string
    {
        $key = "reports.subjects.{$shortType}";
        $translated = __($key);

        return $translated !== $key ? $translated : $shortType;
    }

    private function normalizeEventKey(string $description): string
    {
        return match ($description) {
            'created', 'updated', 'deleted', 'bulk_stock_adjusted', 'policy_overridden' => $description,
            default => 'updated',
        };
    }

    private function resolveSubjectIdentifier(Activity $activity, ?string $shortType): string
    {
        $subject = $activity->subject;
        $props = $activity->properties?->toArray() ?? [];
        $attrs = is_array($props['attributes'] ?? null) ? $props['attributes'] : [];
        $old = is_array($props['old'] ?? null) ? $props['old'] : [];
        $merged = [...$old, ...$attrs];

        $name = match (true) {
            $subject instanceof Asset => $subject->name.($subject->sku ? " ({$subject->sku})" : ''),
            $subject instanceof AssetUnit => $subject->unit_code,
            $subject instanceof Loan => $subject->loan_code,
            $subject instanceof Reservation => $subject->reservation_code,
            $subject instanceof Borrower => $subject->name,
            $subject instanceof Category => $subject->name,
            $subject instanceof Location => $subject->name.($subject->code ? " ({$subject->code})" : ''),
            $subject instanceof User => $subject->name,
            $subject instanceof Setting => (string) $subject->key,
            $subject instanceof Maintenance => $subject->description ? str($subject->description)->limit(40)->toString() : '',
            $subject instanceof IncidentReport => $subject->description ? str($subject->description)->limit(40)->toString() : '',
            $subject instanceof LendingPolicy => $subject->category_id ? "#{$subject->category_id}" : __('policies.global_default'),
            $subject instanceof Deposit => (string) ($subject->type?->value ?? ''),
            $subject instanceof RenewalRequest => "#{$subject->loan_id}",
            default => '',
        };

        if ($name !== '') {
            return $name;
        }

        foreach (['loan_code', 'reservation_code', 'unit_code', 'name', 'sku', 'code', 'key'] as $fallbackKey) {
            if (! empty($merged[$fallbackKey]) && is_scalar($merged[$fallbackKey])) {
                return (string) $merged[$fallbackKey];
            }
        }

        return $activity->subject_id ? "#{$activity->subject_id}" : ($shortType ? '' : '');
    }
}
