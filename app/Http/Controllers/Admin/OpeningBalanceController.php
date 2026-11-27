<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Actions\PostOpeningBalanceAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpeningBalanceController extends Controller
{
    public function index(PostOpeningBalanceAction $opening): View
    {
        $journal = $opening->existing()?->load('lines.account');
        $startDate = $journal?->journal_date->copy()->addDay()->toDateString()
            ?? $opening->firstTransactionDate() ?? today()->toDateString();
        $accounts = $journal ? collect() : $opening->accounts()->orderBy('code')->get(['id', 'code', 'name']);

        return view('super.opening-balance.index', compact('journal', 'startDate', 'accounts'));
    }

    public function store(Request $request, PostOpeningBalanceAction $opening): RedirectResponse
    {
        $data = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:tomorrow'],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'lines' => ['required', 'array', 'list', 'min:2', 'max:200'],
            'lines.*.chart_of_account_id' => ['required', 'integer', 'min:1', 'distinct'],
            'lines.*.debit' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100000000000'],
            'lines.*.credit' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100000000000'],
        ]);

        $opening($data, $request->user()->id);

        return to_route('super.opening-balance.index')->with('opening_posted', __('ui.opening_balance.posted'));
    }
}
