<tr>
    <td>
        <select name="items[{{ $index }}][product_id]" data-field="product_id" class="form-select" aria-label="{{ __('ui.common.item_name') }}" required>
            <option value="">{{ __('ui.modules.select') }}</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" data-track-stock="{{ (int) $product->track_stock }}" @selected(($item['product_id'] ?? null) == $product->id)>{{ $product->code }} — {{ $product->name }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="number" name="items[{{ $index }}][quantity]" data-field="quantity" class="form-control" aria-label="{{ __('ui.common.quantity') }}"
        min="0.0001" max="1000000" step="0.0001" value="{{ $item['quantity'] ?? 1 }}" required></td>
    <td><input type="number" name="items[{{ $index }}][unit_price]" data-field="unit_price" class="form-control" aria-label="{{ __('ui.common.unit_price') }}"
        min="0" max="100000000" step="0.01" value="{{ $item['unit_price'] ?? '' }}" required></td>
    <td><input name="items[{{ $index }}][lot_number]" data-field="lot_number" class="form-control"
        aria-label="{{ __('ui.direct_purchase.lot') }}" maxlength="100" value="{{ $item['lot_number'] ?? '' }}"></td>
    <td><button type="button" class="btn btn-outline-danger btn-sm" data-remove>{{ __('ui.modules.delete') }}</button></td>
</tr>
