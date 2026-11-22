@foreach($items as $item)
                @php($values = \App\Domain\Inventory\Queries\CapitalGoodsMutationReportQuery::values($item))
                <tr><td>{{ $items->firstItem() + $loop->index }}</td><td>{{ $item->parentProduct?->code ?? $item->code }}</td><td>{{ $item->parent_product_id ? $item->code : '—' }}</td><td class="item-name">{{ $item->name }}</td><td>{{ $item->category?->name ?? '—' }}</td><td>{{ ($item->parent_product_id ? $item->color : null) ?: '—' }}</td><td>{{ ($item->parent_product_id ? $item->size : null) ?: '—' }}</td><td>{{ $item->unit?->symbol ?: $item->unit?->name }}</td><td class="text-end" title="{{ __('bc_reports.item_quantity_definition_awaits_confirmation') }}">—</td>
                @foreach(['opening', 'incoming', 'outgoing', 'adjustment', 'closing', 'counted', 'difference'] as $key)<td class="text-end">{{ $values[$key] === null ? '—' : \App\Support\DisplayNumber::format($values[$key], 2) }}</td>@endforeach
                <td>{{ $values['notes'] ?? '—' }}</td></tr>
            @endforeach
