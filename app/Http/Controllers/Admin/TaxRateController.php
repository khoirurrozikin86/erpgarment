<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Services\TaxRateService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxRateController extends Controller
{
    public function index(Request $request, TaxRateService $service): View
    {
        $filters = $request->validate(['code_filter' => ['nullable', 'regex:/^[A-Z0-9_-]{1,30}$/D']]);
        $code = $filters['code_filter'] ?? null;
        $codes = $service->rates()->select('code')->distinct()->orderBy('code')->pluck('code');
        $rates = $service->rates()->when($code, fn ($query) => $query->where('code', $code))
            ->orderByDesc('effective_date')->orderBy('code')->paginate(25)->withQueryString();

        return view('super.tax-rates.index', compact('rates', 'codes', 'code'));
    }

    public function store(Request $request, TaxRateService $service): RedirectResponse
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper($request->input('code'))]);
        }
        $data = $request->validate([
            'code' => ['required', 'regex:/^[A-Z0-9_-]{1,30}$/D'],
            'name' => ['required', 'string', 'max:100'],
            'effective_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01'],
            'percentage' => ['required', 'numeric', 'decimal:0,4', 'between:0,100'],
            'reference' => ['nullable', 'string', 'max:150'],
        ]);
        $service->save($data, $request->user()->id);

        return to_route('super.tax-rates.index', ['code_filter' => $data['code']])
            ->with('tax_rate_saved', __('ui.tax_rates.saved'));
    }
}
