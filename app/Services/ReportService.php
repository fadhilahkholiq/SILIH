<?php

namespace App\Services;

use App\Enums\LoanStatus;
use App\Enums\UnitCondition;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * @return array{
     *     most_utilized: list<array<string, mixed>>,
     *     monthly_volume: list<array<string, mixed>>,
     *     condition_breakdown: list<array<string, mixed>>,
     *     overdue_history: list<array<string, mixed>>
     * }
     */
    public function summary(): array
    {
        return [
            'most_utilized' => $this->mostUtilizedAssets(),
            'monthly_volume' => $this->monthlyLendingVolume(),
            'condition_breakdown' => $this->conditionBreakdown(),
            'overdue_history' => $this->overdueHistory(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function mostUtilizedAssets(): array
    {
        return DB::table('loan_items as li')
            ->join('assets as a', 'a.id', '=', 'li.asset_id')
            ->groupBy('a.id', 'a.sku', 'a.name', 'a.asset_type')
            ->selectRaw('a.sku, a.name, a.asset_type, COUNT(li.id) as loan_count, COALESCE(SUM(li.quantity_loaned), 0) as total_quantity_loaned')
            ->orderByDesc('total_quantity_loaned')
            ->limit(25)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function monthlyLendingVolume(): array
    {
        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', loaned_at)"
            : "DATE_FORMAT(loaned_at, '%Y-%m')";

        return DB::table('loans')
            ->selectRaw("{$monthExpr} as month, COUNT(id) as loans_count")
            ->groupByRaw($monthExpr)
            ->orderByDesc('month')
            ->limit(12)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function conditionBreakdown(): array
    {
        $counts = DB::table('asset_units')
            ->whereNull('deleted_at')
            ->selectRaw('`condition` as unit_condition, COUNT(id) as total')
            ->groupBy('condition')
            ->pluck('total', 'unit_condition');

        $rows = [];
        foreach (UnitCondition::cases() as $condition) {
            $rows[] = [
                'condition' => $condition->value,
                'total' => (int) ($counts->get($condition->value) ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function overdueHistory(): array
    {
        return DB::table('loans as l')
            ->join('borrowers as b', 'b.id', '=', 'l.borrower_id')
            ->where(function ($q): void {
                $q->where('l.status', LoanStatus::Overdue->value)
                    ->orWhereColumn('l.returned_at', '>', 'l.due_at');
            })
            ->select([
                'l.loan_code',
                'b.name as borrower_name',
                'b.phone as borrower_phone',
                'l.status',
                'l.due_at',
                'l.returned_at',
            ])
            ->orderByDesc('l.due_at')
            ->limit(50)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }
}
