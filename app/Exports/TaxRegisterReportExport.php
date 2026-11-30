<?php

namespace App\Exports;

use App\Domain\Accounting\Queries\TaxRegisterReportQuery;
use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class TaxRegisterReportExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithCustomValueBinder, WithStrictNullComparison
{
    public function __construct(
        private TaxRegisterReportQuery $report,
        private string $from,
        private string $to,
    ) {}

    public function query(): Builder
    {
        return $this->report->entries($this->from, $this->to)
            ->orderBy('tax_date')->orderBy('kind')->orderBy('id');
    }

    public function headings(): array
    {
        return [
            __('ui.tax_register_report.kind'),
            __('ui.outgoing_tax_invoice.number'),
            __('ui.outgoing_tax_invoice.date'),
            __('ui.tax_register_report.source'),
            __('ui.tax_register_report.party'),
            __('ui.outgoing_tax_invoice.tax_base').' (Rp)',
            __('ui.outgoing_tax_invoice.tax_amount').' (Rp)',
        ];
    }

    public function map($row): array
    {
        return [
            __('ui.tax_register_report.'.$row->kind),
            $row->number,
            $row->tax_date,
            $row->source_number,
            $row->party_name,
            (float) $row->tax_base,
            (float) $row->tax_amount,
        ];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
