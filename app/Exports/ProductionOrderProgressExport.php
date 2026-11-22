<?php

namespace App\Exports;

use App\Domain\Manufacturing\Queries\ProductionOrderProgressQuery;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\{FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison};
use PhpOffice\PhpSpreadsheet\Cell\{Cell, DataType, DefaultValueBinder};

class ProductionOrderProgressExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison
{
    public function __construct(
        private readonly string $orderNumber,
        private readonly Collection $progress,
        private readonly array $documents,
    ) {}

    public function array(): array
    {
        $stages = ProductionOrderProgressQuery::STAGES;
        $rows = [
            [__('production_progress.title'), $this->orderNumber],
            [__('production_progress.production')],
            [
                __('ui.workflow.style'), __('variants.stock_parent_code'), __('variants.stock_sku'),
                __('ui.workflow.color'), __('ui.workflow.size'), __('production_progress.target'),
                ...array_map(fn ($stage) => __($stage === 'finishing' ? 'production_progress.finished_goods' : 'ui.workflow.stage_'.$stage), $stages),
                __('production_progress.remaining'),
            ],
        ];

        foreach ($this->progress as $variant) {
            $line = $variant['line'];
            $product = $line->outputProduct;
            $rows[] = [
                $line->model_style, $product?->parentProduct?->code ?? $product?->code,
                $product?->parent_product_id ? $product->code : null, $line->line_color, $line->line_size,
                (float) $variant['target'],
                ...array_map(fn ($stage) => $variant['recorded'][$stage] ? (float) $variant['quantities'][$stage] : null, $stages),
                (float) $variant['remaining'],
            ];
        }

        foreach ($this->documents as $kind => $documents) {
            $rows[] = [];
            $rows[] = [__('production_progress.'.$kind)];
            $rows[] = [
                __('ui.common.number'), __('ui.common.date'), __('ui.common.status'),
                __('variants.stock_parent_code'), __('variants.stock_sku'), __('ui.common.item_name'),
                __('ui.workflow.color'), __('ui.workflow.size'), __('ui.common.quantity'), __('ui.common.unit'),
            ];

            foreach ($documents as $document) {
                $header = [$document['number'], $document['date'], $document['status']];
                if ($document['items']->isEmpty()) {
                    $rows[] = $header;
                }
                foreach ($document['items'] as $item) {
                    $rows[] = [
                        ...$header, $item['parent_code'], $item['sku_code'], $item['name'],
                        $item['color'], $item['size'], (float) $item['quantity'], $item['unit'],
                    ];
                }
            }
        }

        return $rows;
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
