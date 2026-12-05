<?php
namespace App\Http\Controllers\Admin;

use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Manufacturing\Actions\SavePackingAction;
use App\Domain\Manufacturing\Queries\PackingTableQuery;
use App\Domain\Manufacturing\Queries\ProductionStageProgressQuery;
use App\Domain\Manufacturing\Services\ProductionStageBalance;
use App\Domain\Settings\Services\DocumentNumberService;
use App\Exports\PackingExport;
use App\Http\Controllers\Controller;
use App\Models\{ProductionOrder,ProductionOrderStageEntry};
use Illuminate\Contracts\View\View;
use Illuminate\Http\{JsonResponse,Request};
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class PackingController extends Controller
{
    public function index(){return view('super.packing.index');}
    public function create(DocumentNumberService $numbers): View
    {
        return view('super.packing.form', [
            'entry' => null,
            'packingNumber' => $numbers->preview('packing'),
            'available' => null,
        ]);
    }

    public function edit(ProductionOrderStageEntry $entry, CompanyContext $company, ProductionStageBalance $balance): View
    {
        abort_unless($entry->stage === 'packing' && $entry->productionOrder()->where('company_id', $company->id())->exists(), 404);
        $entry->load(['productionOrder.outputProduct.unit', 'productionOrder.outputProduct.parentProduct:id,code', 'materialProduct.unit']);

        return view('super.packing.form', [
            'entry' => $entry,
            'packingNumber' => $entry->packing_number,
            'available' => $balance->remaining($entry->productionOrder, 'packing', $entry->id),
        ]);
    }

    public function preview(DocumentNumberService $numbers):JsonResponse{return response()->json(['number'=>$numbers->preview('packing')]);}
    private function filters(Request $r):array{return $r->validate(['from_date'=>['nullable','date_format:Y-m-d'],'to_date'=>['nullable','date_format:Y-m-d',function($a,$v,$fail)use($r){if($v&&$r->from_date&&$v<$r->from_date)$fail(__('ui.packing.invalid_range'));}]]);}
    public function dt(Request $r,CompanyContext $company,PackingTableQuery $query):JsonResponse
    {
        $f=$this->filters($r);return DataTables::eloquent($query->builder($company->id(),$f['from_date'] ?? now()->subMonthNoOverflow()->toDateString(),$f['to_date'] ?? now()->toDateString()))->addIndexColumn()
            ->addColumn('parent_code', fn ($row) => $row->productionOrder?->outputProduct?->parentProduct?->code ?? $row->productionOrder?->outputProduct?->code)
            ->addColumn('sku', fn ($row) => $row->productionOrder?->outputProduct?->code)
            ->addColumn('number',fn($x)=>$x->packing_number)->addColumn('date',fn($x)=>$x->processed_at?->format('Y-m-d'))
            ->addColumn('mo',fn($x)=>$x->productionOrder?->number)->addColumn('planning',fn($x)=>$x->productionOrder?->no_cbd?:'—')
            ->addColumn('sewing_reception',fn($x)=>$x->productionOrder?->stageEntries->sum('good_quantity')??0)
            ->addColumn('po_buyer',fn($x)=>$x->productionOrder?->buyer_po_number?:'—')->addColumn('style',fn($x)=>$x->productionOrder?->model_style?:'—')
            ->addColumn('product_code',fn($x)=>$x->productionOrder?->stageProductCode('packing'))->addColumn('product_name',fn($x)=>$x->productionOrder?->outputProduct?->name)->addColumn('color', fn ($x) => $x->productionOrder?->line_color ?: '—')->addColumn('size', fn ($x) => $x->productionOrder?->line_size ?: '—')->addColumn('order_quantity', fn ($x) => $x->productionOrder?->planned_quantity ?? 0)
            ->addColumn('unit',fn($x)=>$x->productionOrder?->outputProduct?->unit?->symbol?:$x->productionOrder?->outputProduct?->unit?->name?:'—')
            ->addColumn('cutting_product_code', fn ($entry) => $entry->productionOrder?->stageProductCode('cutting'))
            ->addColumn('material_code',fn($x)=>$x->materialProduct?->code)->addColumn('material_name',fn($x)=>$x->materialProduct?->name)->addColumn('material_unit',fn($x)=>$x->materialProduct?->unit?->symbol?:$x->materialProduct?->unit?->name?:'—')
            ->addColumn('actions', function (ProductionOrderStageEntry $entry) {
                $buttons = '<button type="button" class="btn btn-primary btn-sm py-0 px-2 btn-show-packing-detail">'.e(__('ui.common.view_detail')).'</button>';
                if (auth()->user()->can('packing.update')) {
                    $edit = e(route('super.packing.edit', $entry));
                    $label = e(__('ui.common.edit'));
                    $buttons .= '<a href="'.$edit.'" class="btn btn-outline-primary btn-sm p-1" title="'.$label.'" aria-label="'.$label.'"><i data-feather="edit-2" class="icon-sm"></i></a>';
                }
                if (auth()->user()->can('packing.delete')) {
                    $label = e(__('ui.common.delete'));
                    $buttons .= '<button type="button" class="btn btn-outline-danger btn-sm p-1 btn-delete-packing" title="'.$label.'" data-id="'.$entry->id.'" aria-label="'.$label.'"><i data-feather="trash-2" class="icon-sm"></i></button>';
                }

                return '<div class="d-flex align-items-center gap-1">'.$buttons.'</div>';
            })
            ->rawColumns(['actions'])->toJson();
    }
    public function summaryDt(Request $request, CompanyContext $company, ProductionStageProgressQuery $query): JsonResponse
    {
        $filters = $this->filters($request);
        return DataTables::eloquent($query->builder(
            $company->id(), $filters['from_date'] ?? now()->subMonthNoOverflow()->toDateString(),
            $filters['to_date'] ?? now()->toDateString(), 'sewing', 'packing',
        ))
            ->addColumn('parent_code', fn (ProductionOrder $order) => $order->outputProduct?->parentProduct?->code ?? $order->outputProduct?->code)
            ->addColumn('sku', fn (ProductionOrder $order) => $order->outputProduct?->code)
            ->addColumn('color', fn (ProductionOrder $order) => $order->line_color ?: '—')
            ->addColumn('size', fn (ProductionOrder $order) => $order->line_size ?: '—')
            ->addColumn('wip_quantity', fn (ProductionOrder $order) => round(max(0, $order->incoming_quantity - $order->processed_quantity - $order->outside_quantity), 4))
            ->addColumn('shortage_quantity', fn (ProductionOrder $order) => round(max(0, $order->planned_quantity - $order->output_quantity), 4))
            ->toJson();
    }

    public function ordersDt(CompanyContext $company,PackingTableQuery $query):JsonResponse
    {
        return DataTables::eloquent($query->productionOrders($company->id()))
            ->addColumn('parent_code', fn ($o) => $o->outputProduct?->parentProduct?->code ?? $o->outputProduct?->code ?? '—')
            ->addColumn('sku_code', fn ($o) => $o->outputProduct?->parent_product_id ? $o->outputProduct->code : '—')
            ->addColumn('category_label', fn ($o) => $o->outputProduct?->category?->name ?? '—')
            ->addColumn('style',fn($o)=>$o->model_style?:'—')->addColumn('product_code',fn($o)=>$o->stageProductCode('packing'))->addColumn('product_name',fn($o)=>$o->outputProduct?->name)->addColumn('color', fn ($o) => $o->outputProduct?->color ?: '—')->addColumn('size', fn ($o) => $o->outputProduct?->size ?: '—')->addColumn('order_quantity', fn ($o) => $o->planned_quantity ?? 0)->addColumn('unit',fn($o)=>$o->outputProduct?->unit?->symbol?:$o->outputProduct?->unit?->name?:'—')
            ->addColumn('actions',fn($o)=>'<button type="button" class="btn btn-sm btn-primary btn-select-packing-mo" data-id="'.$o->id.'" data-number="'.e($o->number).'" data-product="'.e($o->stageProductCode('packing').' — '.$o->outputProduct?->name).'" data-style="'.e($o->model_style).'" data-po="'.e($o->buyer_po_number).'" data-unit="'.e($o->outputProduct?->unit?->symbol?:$o->outputProduct?->unit?->name).'" data-available="'.e($o->available_sewing_quantity).'">'.e(__('ui.common.select')).'</button>')->rawColumns(['actions'])->toJson();
    }
    public function materialsDt(Request $r,CompanyContext $company):JsonResponse
    {
        $materials=\App\Models\ProductionOrderMaterial::query()->whereRaw('1=0');if($r->filled('production_order_id')){$d=$r->validate(['production_order_id'=>['required','integer']]);$order=ProductionOrder::query()->where('company_id',$company->id())->where('status','in_progress')->findOrFail($d['production_order_id']);$materials=\App\Models\ProductionOrderMaterial::query()->where('production_order_id',$order->id);}
        $materials->whereHas('product', fn ($product) => $product
            ->where('garment_item_type', 'packaging')
            ->orWhereHas('category', fn ($category) => $category->where('code', 'PACK')));

        return DataTables::eloquent($materials->with('product.unit')->select('production_order_materials.*'))->addColumn('code',fn($x)=>$x->product?->code)->addColumn('name',fn($x)=>$x->product?->name)->addColumn('unit',fn($x)=>$x->product?->unit?->symbol?:$x->product?->unit?->name?:'—')->addColumn('actions',fn($x)=>'<button type="button" class="btn btn-sm btn-primary btn-select-packing-material" data-id="'.$x->product_id.'" data-label="'.e($x->product?->code.' — '.$x->product?->name).'" data-unit="'.e($x->product?->unit?->symbol?:$x->product?->unit?->name).'">'.e(__('ui.common.select')).'</button>')->rawColumns(['actions'])->toJson();
    }
    public function export(Request $r,CompanyContext $company){$f=$this->filters($r);return Excel::download(new PackingExport($company->id(),$f['from_date'] ?? now()->subMonthNoOverflow()->toDateString(),$f['to_date'] ?? now()->toDateString()),'packing.xlsx');}
    public function store(Request $r,SavePackingAction $action):JsonResponse{$action->create($this->validated($r),(int)$r->user()->id);return response()->json(['message'=>__('ui.packing.saved')],201);}
    public function update(Request $r,ProductionOrderStageEntry $entry,CompanyContext $company,SavePackingAction $action):JsonResponse{abort_unless($entry->stage==='packing'&&$entry->productionOrder()->where('company_id',$company->id())->exists(),404);$action->update($entry,$this->validated($r),(int)$r->user()->id);return response()->json(['message'=>__('ui.packing.updated')]);}
    public function destroy(Request $r,ProductionOrderStageEntry $entry,CompanyContext $company,SavePackingAction $action):JsonResponse{abort_unless($entry->stage==='packing'&&$entry->productionOrder()->where('company_id',$company->id())->exists(),404);$action->delete($entry,(int)$r->user()->id);return response()->json(['message'=>__('ui.packing.deleted')]);}
    private function validated(Request $r):array{return $r->validate(['production_order_id'=>['required','integer','exists:production_orders,id'],'packing_date'=>['required','date_format:Y-m-d'],'material_product_id'=>['nullable','integer','exists:products,id'],'input_quantity'=>['required','numeric','gt:0','max:999999999999.9999'],'send_to_finished_goods'=>['required','numeric','min:0','max:999999999999.9999'],'rejected_quantity'=>['required','numeric','min:0','max:999999999999.9999'],'material_waste_quantity'=>['nullable','numeric','min:0','max:999999999999.9999']]);}
}
