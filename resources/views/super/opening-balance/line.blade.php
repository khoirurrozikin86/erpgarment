<tr>
    <td>
        <select name="lines[{{ $index }}][chart_of_account_id]" data-field="chart_of_account_id" class="form-select" aria-label="{{ __('ui.common.account') }}" required>
            <option value="">{{ __('ui.common.choose_account') }}</option>
            @foreach ($accounts as $account)
                <option value="{{ $account->id }}" @selected(($line['chart_of_account_id'] ?? null) == $account->id)>{{ $account->code }} — {{ $account->name }}</option>
            @endforeach
        </select>
    </td>
    @foreach (['debit', 'credit'] as $side)
        <td><input type="number" name="lines[{{ $index }}][{{ $side }}]" data-field="{{ $side }}" class="form-control text-end"
            aria-label="{{ __('ui.common.' . $side) }}" min="0" max="100000000000" step="0.01" value="{{ $line[$side] ?? 0 }}" required></td>
    @endforeach
    <td><button type="button" class="btn btn-sm btn-outline-danger" data-remove-line>{{ __('ui.modules.delete') }}</button></td>
</tr>
