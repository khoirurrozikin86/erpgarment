<?php

namespace App\Domain\Purchasing\Queries;

use App\Models\CustomsDocumentItem;
use App\Models\WipIssueLine;
use Illuminate\Support\Collection;

class GoodsTraceDocuments
{
    public function wipSection(int $companyId, Collection $orderIds): array
    {
        $lines = WipIssueLine::query()->whereIn('production_order_id', $orderIds)
            ->whereHas('document', fn ($documents) => $documents->where('company_id', $companyId))
            ->with(['document', 'productionOrder', 'product.parentProduct', 'product.category', 'product.unit'])
            ->orderBy('id')->get();

        return [
            'quantity_column' => 3,
            'title' => __('wip_trace.report_title'),
            'headers' => [__('bc_reports.mo_no'), __('ui.wip_issue.number'), __('ui.wip_issue.date'),
                __('ui.wip_issue.quantity'), ...GoodsTraceItemColumns::headings(), __('bc_reports.unit'), __('ui.common.description')],
            'rows' => $lines->map(fn (WipIssueLine $line) => [
                $line->productionOrder?->number, $line->document->number,
                $line->document->transaction_date->format('d-m-Y'), $line->quantity,
                ...GoodsTraceItemColumns::values($line->product, $line->product?->color, $line->product?->size),
                $line->product?->unit?->symbol ?: $line->product?->unit?->name, $line->description,
            ]),
            'wip_document_column' => 1,
            'note' => __('wip_trace.report_note'),
        ];
    }

    public function incoming(int $companyId, Collection $receipts): Collection
    {
        return $this->references($companyId, 'goods_receipt_item_id', $receipts);
    }

    public function outgoing(int $companyId, Collection $deliveries): Collection
    {
        return $this->references($companyId, 'goods_sent_note_item_id', $deliveries);
    }

    private function references(int $companyId, string $foreignKey, Collection $items): Collection
    {
        return CustomsDocumentItem::query()->whereIn($foreignKey, $items->pluck('id'))
            ->whereHas('document', fn ($documents) => $documents->where('company_id', $companyId))
            ->with('document:id,submission_number,document_type,document_number,document_date')
            ->orderBy('id')->get()->groupBy($foreignKey)
            ->map(function (Collection $lines) {
                $documents = $lines->pluck('document')->filter()->unique('id');
                $join = fn (Collection $values) => $values->filter()->unique()->implode(', ') ?: null;

                return [
                    $join($documents->pluck('submission_number')),
                    $join($documents->pluck('document_type')),
                    $join($documents->pluck('document_number')),
                    $join($documents->map(fn ($document) => $document->document_date?->format('d-m-Y'))),
                ];
            });
    }
}
