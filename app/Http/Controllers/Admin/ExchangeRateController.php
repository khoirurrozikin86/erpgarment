<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Services\ExchangeRateService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExchangeRateController extends Controller
{
    public function index(Request $request, ExchangeRateService $service): View
    {
        $filters = $request->validate(['currency_filter' => ['nullable', 'regex:/^[A-Z]{3}$/D']]);
        $currency = $filters['currency_filter'] ?? null;
        $currencies = $service->rates()->select('currency')->distinct()->orderBy('currency')->pluck('currency');
        $rates = $service->rates()->when($currency, fn ($query) => $query->where('currency', $currency))
            ->orderByDesc('effective_date')->orderBy('currency')->paginate(25)->withQueryString();

        return view('super.exchange-rates.index', compact('rates', 'currencies', 'currency'));
    }

    public function store(Request $request, ExchangeRateService $service): RedirectResponse
    {
        if (is_string($request->input('currency'))) {
            $request->merge(['currency' => strtoupper($request->input('currency'))]);
        }
        $data = $request->validate([
            'currency' => ['required', 'regex:/^[A-Z]{3}$/D', 'not_in:IDR'],
            'effective_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01'],
            'rate' => ['required', 'numeric', 'decimal:0,6', 'min:0.000001', 'max:100000000'],
            'reference' => ['nullable', 'string', 'max:150'],
        ]);
        $service->save($data, $request->user()->id);

        return to_route('super.exchange-rates.index', ['currency_filter' => $data['currency']])
            ->with('exchange_rate_saved', __('ui.exchange_rates.saved'));
    }
}
