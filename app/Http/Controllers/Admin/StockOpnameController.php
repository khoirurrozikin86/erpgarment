<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Inventory\Queries\StockFamilyPage;
use App\Domain\Inventory\Queries\StockOpnameTableQuery;
use App\Domain\Inventory\Services\StockOpnameService;
use App\Exports\StockOpnameTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockFamilyTableRequest;
use App\Imports\StockOpnameImport;
use App\Models\StockOpname;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;
use Yajra\DataTables\Facades\DataTables;

class StockOpnameController extends Controller
{
    public function index(): View
    {
        return view('super.stock-opnames.index');
    }

    public function create(): View
    {
        return view('super.stock-opnames.create');
    }

    public function template()
    {
        return Excel::download(new StockOpnameTemplateExport(), 'template-stok-opname.xlsx');
    }

    public function import(Request $request, StockOpnameService $service): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
            'import_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $import = new StockOpnameImport($service, (int) $request->user()->id, $data['import_notes'] ?? null);
        try {
            $document = DB::transaction(function () use ($import, $request) {
                Excel::import($import, $request->file('file'), null, ExcelFormat::XLSX);

                return $import->document ?? throw ValidationException::withMessages(['file' => __('stock_opname_import.empty')]);
            });
        } catch (ExcelValidationException $exception) {
            return back()->withInput()->withErrors([
                'file' => collect($exception->failures())->take(10)->map(fn ($failure) =>
                    __('stock_opname_import.row_error', ['row' => $failure->row(), 'message' => implode(' ', $failure->errors())])
                )->implode(' '),
            ]);
        } catch (SpreadsheetReaderException) {
            return back()->withInput()->withErrors(['file' => __('stock_opname_import.invalid_file')]);
        }

        return redirect()->route('super.stock-opnames.count', $document)
            ->with('import_success', __('stock_opname_import.success'));
    }

    public function count(StockOpname $stockOpname, StockOpnameTableQuery $query): View
    {
        if (!in_array($stockOpname->status, ['draft', 'counting'], true)) {
            abort(403, 'Stock Opname ini sudah diposting.');
        }

        $stockOpname = $query->details($stockOpname);
        return view('super.stock-opnames.count', compact('stockOpname'));
    }

    public function dt(Request $request, StockOpnameTableQuery $query): JsonResponse
    {
        $filters = $this->dateFilters($request);

        return DataTables::eloquent($query->builder($filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString(), $filters['to_date'] ?? now()->toDateString()))
            ->addColumn('starter_name', fn (StockOpname $stockOpname) => $stockOpname->starter?->name ?? __('ui.workflow.deleted_user'))
            ->addColumn('counter_name', fn (StockOpname $stockOpname) => $stockOpname->counter?->name ?? '—')
            ->addColumn('poster_name', fn (StockOpname $stockOpname) => $stockOpname->poster?->name ?? '—')
            ->addColumn('status_label', fn (StockOpname $stockOpname) => match ($stockOpname->status) {
                'counting' => '<span class="badge bg-info text-dark">' . __('ui.workflow.counting') . '</span>',
                'posted' => '<span class="badge bg-success">' . __('ui.workflow.posted') . '</span>',
                default => '<span class="badge bg-secondary">' . __('ui.workflow.draft') . '</span>',
            })
            ->addColumn('actions', function (StockOpname $stockOpname) {
                $buttons = '<button type="button" class="btn btn-sm btn-outline-secondary btn-view-stock-opname" data-url="' . e(route('super.stock-opnames.show', $stockOpname)) . '" title="' . e(__('ui.workflow.view_detail')) . '"><i data-feather="eye"></i></button>';
                if (in_array($stockOpname->status, ['draft', 'counting'], true) && auth()->user()->can('stock-opnames.count')) {
                    $buttons .= ' <a class="btn btn-sm btn-outline-primary" href="' . e(route('super.stock-opnames.count', $stockOpname)) . '" title="' . e(__('ui.workflow.counting_entry')) . '"><i data-feather="edit-3"></i></a>';
                }
                if ($stockOpname->status === 'counting' && auth()->user()->can('stock-opnames.post')) {
                    $buttons .= ' <button type="button" class="btn btn-sm btn-success btn-post-stock-opname" data-url="' . e(route('super.stock-opnames.post', $stockOpname)) . '" data-number="' . e($stockOpname->number) . '" title="' . e(__('ui.workflow.post_stocktake')) . '"><i data-feather="check"></i></button>';
                }
                return $buttons;
            })
            ->rawColumns(['status_label', 'actions'])
            ->toJson();
    }

    public function productsDt(StockFamilyTableRequest $request, StockFamilyPage $families): JsonResponse
    {
        $inputs = $request->validated();
        $page = $families->get($inputs['start'], $inputs['length'], trim($inputs['search']['value'] ?? ''), searchDimensions: true);
        $rows = $families->productGroups($page['ids']->all())->map(function ($products) {
            $first = $products->first();
            $parent = $first->parentProduct ?? $first;
            return [
                'code' => $parent->code,
                'name' => $parent->name,
                'unit' => $first->unit?->symbol ?: $first->unit?->name,
                'detail_html' => view('super.stocks.partials.product-skus', compact('parent', 'products'))->render(),
            ];
        });

        return response()->json([
            'draw' => (int) $inputs['draw'],
            'recordsTotal' => $page['total'],
            'recordsFiltered' => $page['filtered'],
            'data' => $rows,
        ]);
    }

    public function store(Request $request, StockOpnameService $service): JsonResponse
    {
        $data = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $stockOpname = $service->create($data, (int) $request->user()->id);

        return response()->json([
            'message' => __('ui.workflow.stocktake_created_message', ['number' => $stockOpname->number]),
            'url' => route('super.stock-opnames.count', $stockOpname),
        ], 201);
    }

    public function show(StockOpname $stockOpname, StockOpnameTableQuery $query): JsonResponse
    {
        $stockOpname = $query->details($stockOpname);
        return response()->json([
            'number' => $stockOpname->number,
            'counted_at' => $stockOpname->counted_at?->format('d/m/Y H:i') ?? '—',
            'status' => $stockOpname->status,
            'starter' => $stockOpname->starter?->name ?? 'User dihapus',
            'counter' => $stockOpname->counter?->name ?? '—',
            'poster' => $stockOpname->poster?->name ?? '—',
            'posted_at' => $stockOpname->posted_at?->format('d/m/Y H:i') ?? '—',
            'notes' => $stockOpname->notes ?: '—',
            'items' => $stockOpname->items->map(fn ($item) => [
                'parent_code' => $item->product?->parentProduct?->code ?? $item->product?->code ?? '—',
                'code' => $item->product?->code ?? '—',
                'name' => $item->product?->name ?? 'Barang dihapus',
                'color' => $item->product?->color ?? '—',
                'size' => $item->product?->size ?? '—',
                'unit' => $item->product?->unit?->symbol ?: $item->product?->unit?->name ?: '—',
                'system_quantity' => \App\Support\DisplayNumber::format((float) $item->system_quantity, 4),
                'counted_quantity' => $item->counted_quantity === null ? 'Belum dihitung' : \App\Support\DisplayNumber::format((float) $item->counted_quantity, 4),
                'difference' => $item->difference === null ? '—' : \App\Support\DisplayNumber::format((float) $item->difference, 4),
            ]),
        ]);
    }

    public function saveCounts(Request $request, StockOpname $stockOpname, StockOpnameService $service): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.counted_quantity' => ['required', 'numeric', 'min:0', 'max:999999999999.9999'],
        ]);
        $stockOpname = $service->saveCounts($stockOpname, $data, (int) $request->user()->id);

        return response()->json(['message' => __('ui.workflow.stock_count_saved_message', ['number' => $stockOpname->number])]);
    }

    public function post(Request $request, StockOpname $stockOpname, StockOpnameService $service): JsonResponse
    {
        try {
            $stockOpname = $service->post($stockOpname, (int) $request->user()->id);
        } catch (ValidationException $exception) {
            throw $exception;
        }

        return response()->json(['message' => __('ui.workflow.stock_count_posted_message', ['number' => $stockOpname->number])]);
    }

    private function dateFilters(Request $request): array
    {
        return $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', function ($attribute, $value, $fail) use ($request) {
                if ($value && $request->input('from_date') && $value < $request->input('from_date')) {
                    $fail('Tanggal akhir harus sama atau setelah tanggal awal.');
                }
            }],
        ]);
    }
}
