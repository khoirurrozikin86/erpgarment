<?php

namespace App\Exports;

use App\Domain\Customs\Queries\KiteInventoryReportQuery;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class KiteInventoryReportExport extends DefaultValueBinder implements FromGenerator, WithHeadings, WithEvents, WithCustomValueBinder, WithStrictNullComparison, WithTitle
{
    public function __construct(private KiteInventoryReportQuery $query, private string $report, private int $companyId, private array $filters) {}

    public function title(): string
    {
        $label = __($this->report === 'wip-subkontrak' ? 'kite_reports.wip_menu' : 'kite_reports.reports.'.$this->report);
        $label = str_replace(['/', '\\', '?', '*', ':', '[', ']'], '-', $label);
        $number = array_search($this->report, KiteInventoryReportQuery::REPORTS, true) + 1;

        return mb_substr($number.'. '.$label, 0, 31);
    }

    public function generator(): Generator
    {
        $number = 0;
        $numericColumns = KiteInventoryReportQuery::numericColumns($this->report);

        foreach ($this->query->rows($this->report, $this->companyId, $this->filters) as $row) {
            unset($row['trace']);
            $cells = [++$number, ...$row];
            foreach ($numericColumns as $column) {
                if ($cells[$column] !== null) {
                    $cells[$column] = (float) $cells[$column];
                }
            }

            yield $cells;
        }
    }

    public function headings(): array
    {
        $top = $bottom = [];

        foreach (KiteInventoryReportQuery::headers($this->report) as $group => $label) {
            if (is_array($label)) {
                array_push($top, __('kite_reports.columns.'.$group), ...array_fill(0, count($label) - 1, null));
                array_push($bottom, ...array_map(fn (string $column) => __('kite_reports.columns.'.$column), $label));
            } else {
                $top[] = __('kite_reports.columns.'.$label);
                $bottom[] = null;
            }
        }

        return array_filter($bottom) ? [$top, $bottom] : [$top];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $headers = KiteInventoryReportQuery::headers($this->report);
            $grouped = (bool) array_filter($headers, 'is_array');
            $column = 1;

            foreach ($headers as $label) {
                $start = Coordinate::stringFromColumnIndex($column);
                $width = is_array($label) ? count($label) : 1;
                $end = Coordinate::stringFromColumnIndex($column + $width - 1);

                if ($width > 1) {
                    $sheet->mergeCells($start.'1:'.$end.'1');
                } elseif ($grouped && ! is_array($label)) {
                    $sheet->mergeCells($start.'1:'.$start.'2');
                }

                for ($index = $column; $index < $column + $width; $index++) {
                    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setWidth($label === 'name' ? 32 : 19);
                }

                $column += $width;
            }

            $lastHeaderRow = $grouped ? 2 : 1;
            $lastColumn = Coordinate::stringFromColumnIndex($column - 1);
            $sheet->getColumnDimension('A')->setWidth(7);
            $sheet->freezePane('B'.($lastHeaderRow + 1));
            $headerStyle = $sheet->getStyle('A1:'.$lastColumn.$lastHeaderRow);
            $headerStyle->getFont()->setBold(true);
            $headerStyle->getAlignment()->setWrapText(true);
            if ($grouped) {
                $sheet->getRowDimension(2)->setRowHeight(32);
            }
        }];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
