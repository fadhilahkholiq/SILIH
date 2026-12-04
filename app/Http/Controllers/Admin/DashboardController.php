<?php

namespace App\Http\Controllers\Admin;

use App\Enums\IncidentResolution;
use App\Enums\LoanStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\RenewalRequestStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetUnit;
use App\Models\IncidentReport;
use App\Models\Loan;
use App\Models\Maintenance;
use App\Models\RenewalRequest;
use App\Models\Reservation;
use App\Services\ActivityFormatter;
use App\Services\OrganizationSettingsService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        OrganizationSettingsService $orgSettings,
        WhatsAppLinkBuilder $waBuilder,
        ActivityFormatter $activityFormatter,
    ): Response|RedirectResponse {
        $user = $request->user();
        if ($user !== null && $user->hasRole(UserRole::Member->value) && ! $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Operator->value,
            UserRole::Auditor->value,
        ])) {
            return redirect()->route('member.dashboard');
        }

        $timezone = $orgSettings->all()['timezone'] ?: config('app.timezone', 'Asia/Jakarta');
        $nowLocal = now($timezone);
        $todayStart = $nowLocal->copy()->startOfDay()->utc();
        $todayEnd = $nowLocal->copy()->endOfDay()->utc();
        $upcomingEnd = $nowLocal->copy()->addDays(2)->endOfDay()->utc();

        $overdueLoans = Loan::query()
            ->with('borrower:id,name,phone')
            ->withCount('items')
            ->where(function ($q): void {
                $q->where('status', LoanStatus::Overdue->value)
                    ->orWhere(function ($sub): void {
                        $sub->whereIn('status', [LoanStatus::Active->value, LoanStatus::PartiallyReturned->value])
                            ->where('due_at', '<', now());
                    });
            })
            ->orderBy('due_at')
            ->limit(10)
            ->get()
            ->map(fn (Loan $loan): array => [
                'id' => $loan->id,
                'loan_code' => $loan->loan_code,
                'borrower_name' => $loan->borrower?->name ?? '',
                'items_count' => $loan->items_count,
                'due_at' => $loan->due_at?->toIso8601String(),
                'is_overdue' => true,
                'days_until_due' => 0,
                'whatsapp_url' => $waBuilder->forLoan($loan),
            ])
            ->values()
            ->all();

        $attentionLoans = Loan::query()
            ->with('borrower:id,name,phone')
            ->withCount('items')
            ->where(function ($q) use ($upcomingEnd): void {
                $q->where('status', LoanStatus::Overdue->value)
                    ->orWhere(function ($sub) use ($upcomingEnd): void {
                        $sub->whereIn('status', [LoanStatus::Active->value, LoanStatus::PartiallyReturned->value])
                            ->where('due_at', '<=', $upcomingEnd);
                    });
            })
            ->orderBy('due_at')
            ->limit(8)
            ->get()
            ->map(function (Loan $loan) use ($waBuilder, $timezone, $nowLocal): array {
                $dueLocal = $loan->due_at?->copy()->setTimezone($timezone);
                $isOverdue = $loan->status === LoanStatus::Overdue || ($dueLocal !== null && $dueLocal->lessThan($nowLocal));
                $daysUntil = $dueLocal !== null ? (int) $nowLocal->copy()->startOfDay()->diffInDays($dueLocal->copy()->startOfDay(), false) : 0;

                return [
                    'id' => $loan->id,
                    'loan_code' => $loan->loan_code,
                    'borrower_name' => $loan->borrower?->name ?? '',
                    'items_count' => $loan->items_count,
                    'due_at' => $loan->due_at?->toIso8601String(),
                    'is_overdue' => $isOverdue,
                    'days_until_due' => $daysUntil,
                    'whatsapp_url' => $waBuilder->forLoan($loan),
                ];
            })
            ->values()
            ->all();

        $dueTodayCount = Loan::query()
            ->whereIn('status', [LoanStatus::Active->value, LoanStatus::PartiallyReturned->value])
            ->whereBetween('due_at', [$todayStart, $todayEnd])
            ->count();

        $recentActivities = Activity::query()
            ->with(['causer:id,name', 'subject'])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Activity $activity): array => $activityFormatter->format($activity))
            ->values()
            ->all();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'assets_count' => Asset::query()->count(),
                'active_loans_count' => Loan::query()->whereIn('status', [
                    LoanStatus::Active->value,
                    LoanStatus::PartiallyReturned->value,
                    LoanStatus::Overdue->value,
                ])->count(),
                'due_today_count' => $dueTodayCount,
                'overdue_count' => count($overdueLoans),
                'pending_reservations_count' => Reservation::query()->where('status', ReservationStatus::Pending->value)->count(),
                'pending_renewals_count' => RenewalRequest::query()->where('status', RenewalRequestStatus::Pending->value)->count(),
                'maintenance_count' => Maintenance::query()->where('status', MaintenanceStatus::InProgress->value)->count(),
                'units_in_maintenance_count' => AssetUnit::query()->where('status', 'maintenance')->count(),
                'open_incidents_count' => IncidentReport::query()->where('resolution', IncidentResolution::Open->value)->count(),
            ],
            'overdueLoans' => $overdueLoans,
            'attentionLoans' => $attentionLoans,
            'recentActivities' => $recentActivities,
        ]);
    }
}
