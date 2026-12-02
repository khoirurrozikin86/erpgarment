<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Companies\Services\CompanyPdfBrandingService;
use App\Domain\Purchasing\Queries\PurchaseOrderTableQuery;
use App\Domain\Purchasing\Services\PurchaseOrderService;
use App\Domain\Purchasing\Services\ProductionSourceSummary;
use App\Exports\PurchaseOrdersExport;
use App\Http\Controllers\Controller;
use App\Domain\Purchasing\Actions\ReviewPurchaseOrderAction;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Support\PrintableDocumentPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class PurchaseOrderController extends Controller
{
    public function index()
    {
        return view('super.purchase-orders.index');
    }

    public function export(Request $request)
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', function ($attribute, $value, $fail) use ($request) {
                if ($value && $request->input('from_date') && $value < $request->input('from_date')) {
                    $fail(__('ppic.date_range_invalid'));
                }
            }],
        ]);
        $fromDate = $filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString();
        $toDate = $filters['to_date'] ?? now()->toDateString();

        return Excel::download(
            new PurchaseOrdersExport($fromDate, $toDate),
            'purchase-orders-' . ($fromDate ?: 'all') . '-to-' . ($toDate ?: 'all') . '.xlsx'
        );
    }

    public function create(Request $request, PurchaseOrderTableQuery $query)
    {
        $initialPurchaseRequest = null;
        if ($request->filled('purchase_request') && ctype_digit((string) $request->query('purchase_request'))) {
            $initialPurchaseRequest = $query->eligiblePurchaseRequests()
                ->whereKey((int) $request->query('purchase_request'))
                ->first(['id', 'number']);
        }

        return view('super.purchase-orders.create', compact('initialPurchaseRequest'));
    }

    public function dt(Request $request, PurchaseOrderTableQuery $query, ProductionSourceSummary $sourceSummary): JsonResponse
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', function ($attribute, $value, $fail) use ($request) {
                if ($value && $request->input('from_date') && $value < $request->input('from_date')) {
                    $fail(__('ppic.date_range_invalid'));
                }
            }],
        ]);

        return DataTables::eloquent($query->builder($filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString(), $filters['to_date'] ?? now()->toDateString()))
            ->addColumn('purchase_request_number', fn (PurchaseOrder $order) => $order->purchaseRequest?->number ?? '—')
            ->addColumn('supplier_name', fn (PurchaseOrder $order) => $order->supplier?->name ?? __('ui.workflow.deleted_supplier'))
            ->addColumn('creator_name', fn (PurchaseOrder $order) => $order->creator?->name ?? __('ui.workflow.deleted_user'))
            ->addColumn('production_style_quantity', function (PurchaseOrder $order) use ($sourceSummary) {
                $lines = $sourceSummary->lines($order->purchaseRequest?->materialRequest);
                if ($lines->isEmpty()) {
                    return '—';
                }
                return $lines->map(function (array $line) {
                    $style = e($line['style'] ?: '—');
                    $color = e($line['color'] ?: '—');
                    $size = e($line['size'] ?: '—');
                    $quantity = $line['quantity'] === null
                        ? '—'
                        : \App\Support\DisplayNumber::format((float) $line['quantity'], 4);
                    return '<span class="d-block text-nowrap">' . $style . ' <span class="text-muted">/ ' . $color . ' / ' . $size . ' / ' . $quantity . '</span></span>';
                })->implode('');
            })
            ->addColumn('requested_items', function (PurchaseOrder $order) {
                if ($order->items->isEmpty()) {
                    return '—';
                }
                $items = $order->items->map(function ($item) {
                    $code = e($item->product?->code ?? '—');
                    $name = e($item->product?->variant_display_name ?? __('ui.workflow.deleted_item'));
                    $quantity = \App\Support\DisplayNumber::format((float) $item->quantity, 4);
                    $color = $item->purchaseRequestItem?->materialRequestItem?->color ?: $item->product?->color;
                    $size = $item->purchaseRequestItem?->materialRequestItem?->size ?: $item->product?->size;
                    $dimensions = collect([$color, $size])->filter()->map(fn ($value) => e($value))->implode(' / ');

                    return '<span class="badge rounded-pill bg-light text-secondary border fw-normal" title="' . $name . '">' . $code . ($dimensions ? ' [' . $dimensions . ']' : '') . ' × ' . $quantity . '</span>';
                })->implode(' ');

                return '<div class="d-flex flex-wrap gap-1" style="max-width:24rem;max-height:4.25rem;overflow:auto">' . $items . '</div>';
            })
            ->addColumn('status_label', fn (PurchaseOrder $order) => view('super.purchase-orders.partials.status', ['status' => $order->status, 'approvalStatus' => $order->approval_status])->render())
            ->addColumn('actions', function (PurchaseOrder $order) {
                $buttons = '<div class="d-inline-flex align-items-center justify-content-end gap-2 text-nowrap">'
                    . '<button type="button" class="btn btn-link btn-sm p-0 text-secondary btn-view-purchase-order" data-url="' . e(route('super.purchase-orders.show', $order)) . '" title="' . e(__('ui.workflow.view_detail')) . '" aria-label="' . e(__('ui.workflow.view_detail')) . '"><i data-feather="eye" class="icon-sm"></i></button>';
                $buttons .= '<button type="button" class="btn btn-link btn-sm p-0 text-secondary btn-email-history" data-url="' . e(route('super.purchase-orders.emails', $order)) . '" title="' . e(__('ui.workflow.po_email_history')) . '" aria-label="' . e(__('ui.workflow.po_email_history')) . '"><i data-feather="clock" class="icon-sm"></i></button>';
                $buttons .= '<a class="btn btn-link btn-sm p-0 text-primary" href="' . e(route('super.purchase-orders.pdf', $order)) . '" target="_blank" rel="noopener" title="' . e(__('ui.workflow.view_pdf')) . '" aria-label="' . e(__('ui.workflow.view_pdf')) . '"><i data-feather="file-text" class="icon-sm"></i></a>';
                $buttons .= '<a class="btn btn-link btn-sm p-0 text-secondary" href="' . e(route('super.purchase-orders.pdf.download', $order)) . '" title="' . e(__('ui.workflow.download_pdf')) . '" aria-label="' . e(__('ui.workflow.download_pdf')) . '"><i data-feather="download" class="icon-sm"></i></a>';
                $user = auth()->user();
                if ($order->purchase_request_id && $order->status === 'draft' && in_array($order->approval_status, ['draft', 'rejected'], true) && $user->can('purchase-orders.create')) {
                    $buttons .= $this->approvalButton('submit', route('super.purchase-orders.submit', $order), 'corner-up-right', 'text-primary');
                }
                if ($order->purchase_request_id && $order->status === 'draft' && $order->approval_status === 'pending' && $user->hasRole('manager_china')
                    && $user->can('purchase-orders.approve') && (int) $order->created_by !== (int) $user->id) {
                    $reviewUrl = route('super.purchase-orders.review', $order);
                    $buttons .= $this->approvalButton('approve', $reviewUrl, 'check', 'text-success');
                    $buttons .= $this->approvalButton('reject', $reviewUrl, 'x', 'text-danger');
                }
                if ($order->status === 'draft' && (! $order->purchase_request_id || $order->approval_status === 'approved') && $user->can('purchase-orders.issue')) {
                    $buttons .= '<button type="button" class="btn btn-link btn-sm p-0 text-success btn-issue-purchase-order" data-url="' . e(route('super.purchase-orders.issue', $order)) . '" title="' . e(__('ui.workflow.issue_po')) . '" aria-label="' . e(__('ui.workflow.issue_po')) . '"><i data-feather="send" class="icon-sm"></i></button>';
                }
                if (in_array($order->status, ['issued', 'partially_received', 'received'], true) && auth()->user()->can('purchase-orders.email')) {
                    $buttons .= '<button type="button" class="btn btn-link btn-sm p-0 text-primary btn-email-purchase-order" data-url="' . e(route('super.purchase-orders.email', $order)) . '" data-email="' . e($order->supplier?->email ?? '') . '" title="' . e(__('ui.workflow.email_po')) . '" aria-label="' . e(__('ui.workflow.email_po')) . '"><i data-feather="mail" class="icon-sm"></i></button>';
                }
                return $buttons . '</div>';
            })
            ->rawColumns(['status_label', 'production_style_quantity', 'requested_items', 'actions'])
            ->toJson();
    }

    public function eligible(PurchaseOrderTableQuery $query)
    {
        return DataTables::eloquent($query->eligiblePurchaseRequests())
            ->addColumn('supplier_name', fn (PurchaseRequest $request) => $request->supplier?->name ?? __('ui.workflow.deleted_supplier'))
            ->addColumn('requester_name', fn (PurchaseRequest $request) => $request->requester?->name ?? __('ui.workflow.deleted_user'))
            ->addColumn('actions', fn (PurchaseRequest $request) => '<button type="button" class="btn btn-sm btn-primary btn-select-purchase-request" data-id="' . (int) $request->id . '" data-number="' . e($request->number) . '"><i data-feather="check" class="icon-sm me-1"></i>' . e(__('ui.workflow.select_action')) . '</button>')
            ->rawColumns(['actions'])
            ->toJson();
    }

    public function source(int $purchaseRequestId, PurchaseOrderTableQuery $query): JsonResponse
    {
        $purchaseRequest = $query->sourcePurchaseRequest($purchaseRequestId);
        $purchaseRequest->load([
            'materialRequest.productionOrder.outputProduct',
            'materialRequest.productionOrderHeader.details.outputProduct',
            'materialRequest.outputProduct',
        ]);
        return response()->json([
            'id' => $purchaseRequest->id,
            'number' => $purchaseRequest->number,
            'supplier' => $purchaseRequest->supplier?->name ?? __('ui.workflow.deleted_supplier'),
            'production_details' => app(ProductionSourceSummary::class)->lines($purchaseRequest->materialRequest)->map(fn ($line) => [
                'style' => $line['style'],
                'color' => $line['color'],
                'size' => $line['size'],
                'quantity' => $line['quantity'],
            ])->values(),
            'items' => $purchaseRequest->items->map(fn ($item) => [
                'code' => $item->product?->code ?? '—',
                'name' => $item->product?->name ?? __('ui.workflow.deleted_item'),
                'color' => $item->materialRequestItem?->color ?: $item->product?->color,
                'size' => $item->materialRequestItem?->size ?: $item->product?->size,
                'quantity' => $item->quantity,
                'unit' => $item->product?->unit?->symbol ?: $item->product?->unit?->name ?: '—',
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ]),
        ]);
    }

    public function store(Request $request, PurchaseOrderService $service): JsonResponse
    {
        $data = $request->validate([
            'purchase_request_id' => ['required', 'integer', 'exists:purchase_requests,id'],
            'order_date' => ['nullable', 'date_format:Y-m-d'],
            'expected_delivery_at' => ['nullable', 'date_format:Y-m-d',
                'after_or_equal:'.($request->filled('order_date') ? 'order_date' : 'today')],
            'payment_terms' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $order = $service->create($data, (int) $request->user()->id);
        return response()->json(['message' => __('ui.workflow.purchase_order_draft_message'), 'id' => $order->id], 201);
    }

    public function show(PurchaseOrder $purchaseOrder, PurchaseOrderTableQuery $query): JsonResponse
    {
        $order = $query->details($purchaseOrder);
        $order->load([
            'purchaseRequest.materialRequest.productionOrder.outputProduct',
            'purchaseRequest.materialRequest.productionOrderHeader.details.outputProduct',
            'purchaseRequest.materialRequest.outputProduct',
        ]);
        return response()->json([
            'number' => $order->number,
            'purchase_request_number' => $order->purchaseRequest?->number ?? '—',
            'supplier' => $order->supplier?->name ?? 'Supplier dihapus',
            'creator' => $order->creator?->name ?? 'User dihapus',
            'order_date' => $order->order_date?->format('d/m/Y') ?? '—',
            'expected_delivery_at' => $order->expected_delivery_at?->format('d/m/Y') ?? '—',
            'issued_at' => $order->issued_at?->format('d/m/Y H:i') ?? '—',
            'status' => $order->status,
            'approval_status' => __('purchasing_approval.status_'.$order->approval_status),
            'approver' => $order->approver_name,
            'approved_at' => $order->approved_at?->format('d/m/Y H:i'),
            'approval_note' => $order->approval_note,
            'payment_terms' => $order->payment_terms ?: '—',
            'notes' => $order->notes ?: '—',
            'total_amount' => (float) $order->total_amount,
            'production_details' => app(ProductionSourceSummary::class)->lines($order->purchaseRequest?->materialRequest)->map(fn ($line) => [
                'style' => $line['style'],
                'color' => $line['color'],
                'size' => $line['size'],
                'quantity' => $line['quantity'],
            ])->values(),
            'items' => $order->items->map(fn ($item) => [
                'code' => $item->product?->code ?? '—',
                'product' => $item->product?->name ?? 'Barang dihapus',
                'color' => $item->purchaseRequestItem?->materialRequestItem?->color ?: $item->product?->color,
                'size' => $item->purchaseRequestItem?->materialRequestItem?->size ?: $item->product?->size,
                'quantity' => \App\Support\DisplayNumber::format((float) $item->quantity, 4),
                'received_quantity' => \App\Support\DisplayNumber::format((float) $item->received_quantity, 4),
                'unit' => $item->product?->unit?->symbol ?: $item->product?->unit?->name ?: '—',
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ]),
        ]);
    }

    private function approvalButton(string $action, string $url, string $icon, string $class): string
    {
        $label = e(__('purchasing_approval.actions.'.$action));

        return '<button type="button" class="btn btn-link btn-sm p-0 js-po-approval '.$class.'" data-action="'.$action
            .'" data-url="'.e($url).'" title="'.$label.'" aria-label="'.$label.'"><i data-feather="'.$icon.'" class="icon-sm"></i></button>';
    }

    public function submitApproval(Request $request, PurchaseOrder $purchaseOrder, ReviewPurchaseOrderAction $review): JsonResponse
    {
        $review($purchaseOrder, $request->user(), 'pending');

        return response()->json(['message' => __('purchasing_approval.status_pending')]);
    }

    public function reviewApproval(Request $request, PurchaseOrder $purchaseOrder, ReviewPurchaseOrderAction $review): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:2000'],
        ]);
        $review($purchaseOrder, $request->user(), $data['decision'], $data['note'] ?? null);

        return response()->json(['message' => __('purchasing_approval.status_'.$data['decision'])]);
    }

    public function issue(PurchaseOrder $purchaseOrder, PurchaseOrderService $service): JsonResponse
    {
        $service->issue($purchaseOrder);
        return response()->json(['message' => __('ui.workflow.purchase_order_issued_message')]);
    }

    public function email(Request $request, PurchaseOrder $purchaseOrder, PurchaseOrderService $service): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:150']]);

        try {
            $service->sendEmail($purchaseOrder, $data['email'], (int) $request->user()->id);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => __('ui.workflow.purchase_order_email_failed_message'),
            ], 500);
        }

        return response()->json(['message' => __('ui.workflow.purchase_order_email_sent_message', ['number' => $purchaseOrder->number, 'email' => $data['email']])]);
    }

    public function emailHistory(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $logs = $purchaseOrder->emailLogs()->with('sender:id,name')->get();

        return response()->json([
            'number' => $purchaseOrder->number,
            'emails' => $logs->map(fn ($log) => [
                'recipient' => $log->recipient,
                'subject' => $log->subject,
                'sent_at' => $log->sent_at?->format('d/m/Y H:i:s'),
                'sender' => $log->sender?->name ?? 'User dihapus',
            ]),
        ]);
    }

    public function pdf(PurchaseOrder $purchaseOrder, PurchaseOrderTableQuery $query, CompanyPdfBrandingService $branding)
    {
        $purchaseOrder = $query->details($purchaseOrder);
        $viewData = [
            ...$branding->data(),
            'purchaseOrder' => $purchaseOrder,
        ];
        return app(PrintableDocumentPdf::class)->loadView('super.purchase-orders.pdf', $viewData)
            ->setPaper('a4')
            ->stream($this->pdfFilename($purchaseOrder->number));
    }

    public function downloadPdf(PurchaseOrder $purchaseOrder, PurchaseOrderTableQuery $query, CompanyPdfBrandingService $branding)
    {
        $purchaseOrder = $query->details($purchaseOrder);
        $viewData = [
            ...$branding->data(),
            'purchaseOrder' => $purchaseOrder,
        ];
        return app(PrintableDocumentPdf::class)->loadView('super.purchase-orders.pdf', $viewData)
            ->setPaper('a4')
            ->download($this->pdfFilename($purchaseOrder->number));
    }

    private function pdfFilename(string $number): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $number), '-_.') . '.pdf';
    }
}
