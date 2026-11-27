<?php

namespace App\Domain\Accounting\Queries;

use App\Domain\Companies\Services\CompanyContext;
use App\Models\ChartOfAccount;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GeneralLedgerQuery
{
    public function __construct(private CompanyContext $company) {}

    public function accounts(): Collection
    {
        return ChartOfAccount::query()
            ->where('company_id', $this->company->id())
            ->where('is_group', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'normal_balance', 'is_active']);
    }

    public function report(ChartOfAccount $account, string $fromDate, string $toDate): array
    {
        $lines = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('entries.company_id', $this->company->id())
            ->where('entries.status', 'posted')
            ->where('lines.chart_of_account_id', $account->id);

        $opening = (clone $lines)
            ->where('entries.journal_date', '<', $fromDate)
            ->selectRaw('NULL as journal_date, NULL as entry_id, NULL as line_number, NULL as number, NULL as reference_number, NULL as description')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit, COALESCE(SUM(lines.credit), 0) as credit');

        $rows = $lines->whereBetween('entries.journal_date', [$fromDate, $toDate])
            ->select('entries.journal_date', 'entries.id as entry_id', 'lines.line_number', 'entries.number', 'entries.reference_number')
            ->selectRaw("COALESCE(NULLIF(lines.description, ''), entries.description) as description")
            ->addSelect('lines.debit', 'lines.credit')
            ->unionAll($opening)
            ->orderBy('journal_date')
            ->orderBy('entry_id')
            ->orderBy('line_number')
            ->get();

        $opening = $rows->firstWhere('entry_id', null);
        $rows = $rows->whereNotNull('entry_id');
        $direction = $account->normal_balance === 'credit' ? -1 : 1;
        $openingBalance = round($direction * ($opening->debit - $opening->credit), 2);
        $balance = $openingBalance;

        foreach ($rows as $row) {
            $balance = round($balance + $direction * ($row->debit - $row->credit), 2);
            $row->balance = $balance;
        }

        return [
            'rows' => $rows,
            'openingBalance' => $openingBalance,
            'totalDebit' => $rows->sum('debit'),
            'totalCredit' => $rows->sum('credit'),
            'closingBalance' => $balance,
        ];
    }
}
