<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Services\FixedAssetService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FixedAssetController extends Controller
{
    public function index(FixedAssetService $service): View
    {
        $assets = $service->assets()->withSum('depreciations as depreciated', 'amount')->orderBy('code')->paginate(25);

        return view('super.fixed-assets.index', compact('assets'));
    }

    public function create(FixedAssetService $service): View
    {
        return view('super.fixed-assets.create', ['accounts' => $service->accountOptions()]);
    }

    public function store(Request $request, FixedAssetService $service): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:150'],
            'acquired_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'start_month' => ['required', 'date_format:Y-m'],
            'cost' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,50000000000000'],
            'residual_value' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'lte:cost'],
            'useful_life_months' => ['required', 'integer', 'between:1,1200'],
            'asset_account_id' => ['required', 'integer', 'min:1'],
            'expense_account_id' => ['required', 'integer', 'min:1'],
            'accumulated_account_id' => ['required', 'integer', 'min:1'],
        ]);
        if ($data['start_month'] < substr($data['acquired_date'], 0, 7)) {
            throw ValidationException::withMessages(['start_month' => __('ui.fixed_assets.invalid_start')]);
        }
        $data['depreciation_start'] = $data['start_month'].'-01';
        unset($data['start_month']);
        $asset = $service->register($data, $request->user()->id);

        return to_route('super.fixed-assets.show', $asset)->with('asset_status', __('ui.fixed_assets.registered'));
    }

    public function show(int $asset, FixedAssetService $service): View
    {
        $asset = $service->assets()->with(['assetAccount', 'expenseAccount', 'accumulatedAccount'])
            ->withSum('depreciations as depreciated', 'amount')->withCount('depreciations')->findOrFail($asset);
        $next = $asset->depreciations_count < $asset->useful_life_months && $asset->cost > $asset->residual_value
            ? $asset->depreciation_start->copy()->addMonthsNoOverflow($asset->depreciations_count)
            : null;
        $history = $asset->depreciations()->with('journal:id,number,journal_date')
            ->orderByDesc('period_month')->paginate(24);

        return view('super.fixed-assets.show', compact('asset', 'next', 'history'));
    }

    public function depreciate(Request $request, int $asset, FixedAssetService $service): RedirectResponse
    {
        $data = $request->validate(['period' => ['required', 'date_format:Y-m']]);
        $period = Carbon::parse($data['period'].'-01')->toDateString();
        $service->post($asset, $period, $request->user()->id);

        return to_route('super.fixed-assets.show', $asset)->with('asset_status', __('ui.fixed_assets.posted'));
    }
}
