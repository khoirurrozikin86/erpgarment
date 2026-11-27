<?php

namespace App\Domain\Accounting\Queries;

use App\Domain\Companies\Services\CompanyContext;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class TrialBalanceQuery
{
    public function __construct(private CompanyContext $company) {}

    public function report(string $fromDate, string $toDate): array
    {
        $companyId = $this->company->id();
        $movements = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('entries.company_id', $companyId)
            ->where('entries.status', 'posted')
            ->where('entries.journal_date', '<=', $toDate)
            ->select('lines.chart_of_account_id')
            ->selectRaw('SUM(CASE WHEN entries.journal_date < ? THEN lines.debit - lines.credit ELSE 0 END) as opening_net', [$fromDate])
            ->selectRaw('SUM(CASE WHEN entries.journal_date >= ? THEN lines.debit ELSE 0 END) as period_debit', [$fromDate])
            ->selectRaw('SUM(CASE WHEN entries.journal_date >= ? THEN lines.credit ELSE 0 END) as period_credit', [$fromDate])
            ->groupBy('lines.chart_of_account_id');

        $rows = DB::table('chart_of_accounts as accounts')
            ->leftJoinSub($movements, 'movements', function (JoinClause $join) {
                $join->on('movements.chart_of_account_id', '=', 'accounts.id');
            })
            ->where('accounts.company_id', $companyId)
            ->where('accounts.is_group', false)
            ->orderBy('accounts.code')
            ->select('accounts.id', 'accounts.code', 'accounts.name', 'accounts.account_type', 'movements.opening_net', 'movements.period_debit', 'movements.period_credit')
            ->get()
            ->map(function ($row) {
                $opening = round((float) $row->opening_net, 2);
                $debit = round((float) $row->period_debit, 2);
                $credit = round((float) $row->period_credit, 2);
                $closing = round($opening + $debit - $credit, 2);

                $row->amounts = [
                    'opening_debit' => max($opening, 0),
                    'opening_credit' => max(-$opening, 0),
                    'period_debit' => $debit,
                    'period_credit' => $credit,
                    'closing_debit' => max($closing, 0),
                    'closing_credit' => max(-$closing, 0),
                ];

                return $row;
            });

        $totals = [];
        $differences = [];

        foreach (['opening', 'period', 'closing'] as $stage) {
            $debit = $stage . '_debit';
            $credit = $stage . '_credit';
            $totals[$debit] = round($rows->sum(fn ($row) => $row->amounts[$debit]), 2);
            $totals[$credit] = round($rows->sum(fn ($row) => $row->amounts[$credit]), 2);
            $differences[$stage] = round($totals[$debit] - $totals[$credit], 2);
        }

        return compact('rows', 'totals', 'differences');
    }
}
