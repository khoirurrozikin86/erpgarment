<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounting\Queries\AccountsPayableQuery;
use App\Domain\Accounting\Queries\CashBankQuery;
use App\Domain\Accounting\Services\AccountsPayableService;
use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AccountPayableController extends Controller
{
    public function index(CashBankQuery $cashBank): View
    {
        return view('super.account-payable.index', ['cashBankAccounts' => $cashBank->activeAccounts()]);
    }

    public function dt(Request $request, AccountsPayableQuery $query): JsonResponse
    {
        $filters = $this->dateFilters($request);
        return DataTables::eloquent($query->receipts($filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString(), $filters['to_date'] ?? now()->toDateString()))
            ->addColumn('supplier_name', fn (GoodsReceipt $receipt) => $receipt->supplier?->name ?? __('ui.modules.supplier_deleted'))
            ->addColumn('purchase_order_number', fn (GoodsReceipt $receipt) => $receipt->purchaseOrder?->number ?? '—')
            ->addColumn('receipt_amount_value', fn (GoodsReceipt $receipt) => round((float) ($receipt->receipt_amount ?? 0), 2))
            ->addColumn('returned_amount_value', fn (GoodsReceipt $receipt) => round((float) ($receipt->returned_amount ?? 0), 2))
            ->addColumn('paid_amount_value', fn (GoodsReceipt $receipt) => round((float) ($receipt->paid_amount ?? 0), 2))
            ->addColumn('advance_amount_value', fn (GoodsReceipt $receipt) => round((float) ($receipt->advance_amount ?? 0), 2))
            ->addColumn('outstanding_amount', fn (GoodsReceipt $receipt) => $this->outstanding($receipt))
            ->addColumn('payment_status', function (GoodsReceipt $receipt) {
                $paid = ($receipt->paid_amount ?? 0) + ($receipt->advance_amount ?? 0);
                if ($this->outstanding($receipt) <= 0) return '<span class="badge bg-success">' . e(__('ui.modules.paid_status')) . '</span>';
                return $paid > 0 ? '<span class="badge bg-info text-dark">' . e(__('ui.modules.partial_status')) . '</span>' : '<span class="badge bg-warning text-dark">' . e(__('ui.modules.unpaid_status')) . '</span>';
            })
            ->addColumn('actions', function (GoodsReceipt $receipt) {
                $due = $this->outstanding($receipt);
                $buttons = '';
                if ($due > 0 && auth()->user()->can('account-payable.pay')) {
                    $buttons .= '<button type="button" class="btn btn-sm btn-outline-success btn-pay-supplier" data-url="' . e(route('super.account-payable.payments.store', $receipt)) . '" data-number="' . e($receipt->number) . '" data-outstanding="' . $due . '" title="' . e(__('ui.modules.record_payment')) . '"><i data-feather="dollar-sign"></i></button> ';
                }
                $buttons .= '<button type="button" class="btn btn-sm btn-outline-secondary btn-supplier-payment-history" data-url="' . e(route('super.account-payable.payments.history', $receipt)) . '" data-number="' . e($receipt->number) . '" title="' . e(__('ui.modules.payment_history')) . '"><i data-feather="clock"></i></button>';
                if (auth()->user()->can('incoming-tax-invoice.view') && auth()->user()->can('incoming-tax-invoice.create')) {
                    $buttons .= ' <a class="btn btn-sm btn-outline-secondary" href="' . e(route('super.incoming-tax-invoices.index', ['receipt' => $receipt->id]))
                        . '" title="' . e(__('ui.incoming_tax_invoice.title')) . '"><i data-feather="file-text"></i></a>';
                }
                return $buttons;
            })
            ->rawColumns(['payment_status', 'actions'])->toJson();
    }

    public function pay(Request $request, GoodsReceipt $goodsReceipt, AccountsPayableService $service): JsonResponse
    {
        $data = $request->validate([
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'cash_bank_account_id' => ['required', 'integer', 'exists:cash_bank_accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $payment = $service->pay($goodsReceipt, $data, (int) $request->user()->id);
        return response()->json(['message' => __('ui.modules.payment_success', ['number' => $payment->number]), 'payment_number' => $payment->number], 201);
    }

    public function history(GoodsReceipt $goodsReceipt, AccountsPayableQuery $query): JsonResponse
    {
        $receipt = $query->find($goodsReceipt->id);
        $gross = (float) $receipt->items()->sum('line_total');
        $returned = (float) $receipt->purchaseReturns()->sum('total_amount');
        $paid = (float) $receipt->supplierPayments->sum('amount');
        $advance = (float) $receipt->supplierAdvanceAllocations->sum('amount');
        return response()->json([
            'number' => $receipt->number, 'supplier' => $receipt->supplier?->name ?? __('ui.modules.supplier_deleted'),
            'total_amount' => round($gross, 2), 'returned_amount' => round($returned, 2),
            'paid_amount' => round($paid, 2), 'advance_amount' => round($advance, 2),
            'outstanding_amount' => max(0, round($gross - $returned - $paid - $advance, 2)),
            'payments' => $receipt->supplierPayments->map(fn ($payment) => [
                'number' => $payment->number, 'payment_date' => $payment->payment_date?->format('d/m/Y'),
                'amount' => (float) $payment->amount, 'account' => $payment->cashBankAccount?->name ?? __('ui.modules.account_deleted'),
                'reference_number' => $payment->reference_number ?: '—', 'notes' => $payment->notes ?: '—',
                'payer' => $payment->payer?->name ?? __('ui.modules.user_deleted'),
            ]),
        ]);
    }

    private function outstanding(GoodsReceipt $receipt): float
    {
        return max(0, round(($receipt->receipt_amount ?? 0) - ($receipt->returned_amount ?? 0)
            - ($receipt->paid_amount ?? 0) - ($receipt->advance_amount ?? 0), 2));
    }

    private function dateFilters(Request $request): array
    {
        return $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', function ($attribute, $value, $fail) use ($request) {
                if ($value && $request->input('from_date') && $value < $request->input('from_date')) $fail(__('ui.modules.date_end_invalid'));
            }],
        ]);
    }
}
