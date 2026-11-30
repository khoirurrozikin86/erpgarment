<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Services\OpeningAdvanceService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OpeningAdvanceController extends Controller
{
    public function index(string $kind, OpeningAdvanceService $service): View
    {
        $line = $service->openingLine($kind);
        $customer = $kind === 'sales';
        $partyRelation = $customer ? 'customer' : 'supplier';
        $balance = $line ? (float) ($customer ? $line->credit : $line->debit) : 0;
        $unallocated = $line ? (float) (string) $service->capacity($kind, $line) : 0;
        $advances = $service->advances($kind)->whereNotNull('opening_journal_line_id')
            ->with($partyRelation)->withSum('allocations as applied', 'amount')->orderByDesc('id')->paginate(25);
        $parties = $unallocated > 0 ? ($customer ? Customer::query() : Supplier::query())->orderBy('name')->get(['id', 'code', 'name']) : collect();
        $requestId = (string) Str::uuid();

        return view('super.opening-advances.index', compact('kind', 'line', 'balance', 'unallocated', 'advances', 'parties', 'partyRelation', 'requestId'));
    }

    public function store(Request $request, string $kind, OpeningAdvanceService $service): RedirectResponse
    {
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'party_id' => ['required', 'integer', Rule::exists($kind === 'sales' ? 'customers' : 'suppliers', 'id')],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:20000000000000'],
            'reference_number' => ['nullable', 'string', 'max:150'],
        ]);
        $service->record($kind, $data, $request->user()->id);

        return to_route('super.opening-advances.index', $kind)->with('opening_document_status', __('ui.opening_advance.saved'));
    }
}
