<tr>
    <td>
        @if ($cashSale)
            <select name="lines[{{ $index }}][product_id]" data-field="product_id" class="form-select" aria-label="{{ __('ui.common.item_name') }}" required>
                <option value="">{{ __('ui.modules.select') }}</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(($line['product_id'] ?? null) == $product->id)>{{ $product->code }} — {{ $product->name }}</option>
                @endforeach
            </select>
        @else
            <input type="text" name="lines[{{ $index }}][description]" data-field="description" class="form-control" aria-label="{{ __('ui.common.description_label') }}" value="{{ $line['description'] ?? '' }}" maxlength="255" required>
        @endif
    </td>
    <td><input type="number" name="lines[{{ $index }}][quantity]" data-field="quantity" class="form-control" aria-label="{{ __('ui.common.quantity') }}" value="{{ $line['quantity'] ?? 1 }}" min="1" max="1000000" required></td>
    <td><input type="number" name="lines[{{ $index }}][unit_price]" data-field="unit_price" class="form-control" aria-label="{{ __('ui.customer_invoice.unit_price') }}" value="{{ $line['unit_price'] ?? '' }}" min="0.01" max="100000000" step="0.01" required></td>
    <td><button type="button" class="btn btn-outline-danger btn-sm" data-remove-line>{{ __('ui.modules.delete') }}</button></td>
</tr>
