<?php

namespace App\Exports;

use App\Domain\Customs\Queries\KiteInventoryReportQuery;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KiteInventoryWorkbookExport implements WithMultipleSheets
{
    public function __construct(private KiteInventoryReportQuery $query, private int $companyId, private array $filters) {}

    public function sheets(): array
    {
        return array_map(
            fn (string $report) => new KiteInventoryReportExport($this->query, $report, $this->companyId, $this->filters),
            KiteInventoryReportQuery::REPORTS,
        );
    }
}
