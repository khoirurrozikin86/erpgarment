@extends('layouts.admin')
@section('title', __('ui.finished_goods.title'))
@section('breadcrumb')<nav class="page-breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item">{{ __('ui.nav.production') }}</li><li class="breadcrumb-item active">{{ __('ui.finished_goods.title') }}</li></ol></nav>@endsection
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="page-title mb-0">{{ __('ui.finished_goods.title') }}</h4>@can('finished-goods.create')<a class="btn btn-primary btn-sm" href="{{ route('super.finished-goods.create') }}"><i data-feather="plus" class="icon-sm me-1"></i>{{ __('ui.finished_goods.new') }}</a>@endcan</div>
<div class="card"><div class="card-body"><div class="row g-2 align-items-end mb-3"><div class="col-sm-3"><label class="form-label">{{ __('ui.common.from_date') }}</label><input type="date" id="finishedFrom" class="form-control form-control-sm" value="{{ now()->subMonthNoOverflow()->toDateString() }}"></div><div class="col-sm-3"><label class="form-label">{{ __('ui.common.to_date') }}</label><input type="date" id="finishedTo" class="form-control form-control-sm" value="{{ now()->toDateString() }}"></div><div class="col-auto"><button class="btn btn-primary btn-sm" id="finishedFilter"><i data-feather="search" class="icon-sm me-1"></i>{{ __('ui.common.show_data') }}</button></div><div class="col-auto"><a class="btn btn-outline-success btn-sm" id="finishedExport" href="{{ route('super.finished-goods.export') }}"><i data-feather="download" class="icon-sm me-1"></i>{{ __('ui.common.export_excel') }}</a></div></div>
    <section class="mb-4" aria-labelledby="finishedSummaryTitle">
        <h6 id="finishedSummaryTitle">{{ __('variants.finished_progress_summary') }}</h6>
        <div class="table-responsive">
            <table id="finishedSummaryTable" class="table table-sm table-bordered align-middle w-100">
                <thead class="table-light"><tr>
                    <th>{{ __('ui.finished_goods.mo') }}</th>
                    <th>{{ __('variants.stock_parent_code') }}</th>
                    <th>{{ __('variants.stock_sku') }}</th>
                    <th>{{ __('ui.workflow.color') }}</th>
                    <th>{{ __('ui.workflow.size') }}</th>
                    <th>{{ __('variants.sewing_order_target') }}</th>
                    <th>{{ __('ui.packing.send_to_finished_goods') }}</th>
                    <th>{{ __('ui.finished_goods.receive_from_packing') }}</th>
                    <th>{{ __('ui.finished_goods.finished_good_quantity') }}</th>
                    <th>{{ __('variants.sewing_wip_quantity') }}</th>
                    <th>{{ __('variants.sewing_shortage_quantity') }}</th>
                    <th>{{ __('ui.common.status') }}</th>
                </tr></thead>
            </table>
        </div>
    </section>
<div class="table-responsive"><table id="finishedTable" class="table table-sm table-bordered table-hover align-middle w-100"><thead><tr><th>{{ __('ui.common.no') }}</th><th>{{ __('ui.common.action') }}</th><th>{{ __('ui.finished_goods.number') }}</th><th>{{ __('ui.finished_goods.date') }}</th><th>{{ __('ui.finished_goods.style') }}</th><th>{{ __('variants.stock_parent_code') }}</th><th>{{ __('variants.stock_sku') }}</th><th>{{ __('ui.workflow.color') }}</th><th>{{ __('ui.workflow.size') }}</th><th>{{ __('ui.finished_goods.item_name') }}</th><th>{{ __('ui.finished_goods.receive_from_packing') }}</th><th>{{ __('ui.finished_goods.finished_good_quantity') }}</th><th>{{ __('ui.finished_goods.mo') }}</th><th>{{ __('ui.finished_goods.po_buyer') }}</th><th>{{ __('ui.workflow.order_quantity') }}</th></tr></thead></table></div></div></div>
@endsection
@push('scripts')
<script>
$(function(){
 const table=$('#finishedTable').DataTable({processing:true,serverSide:true,responsive:true,ajax:{url:@json(route('super.finished-goods.dt')),data:d=>{d.from_date=$('#finishedFrom').val();d.to_date=$('#finishedTo').val()}},columns:[{data:'DT_RowIndex',orderable:false,searchable:false},{data:'actions',orderable:false,searchable:false,className:'text-nowrap'},{data:'finished_goods_number',name:'finished_goods_number'},{data:'date',name:'processed_at',render:d=>d?new Date(d+'T00:00:00').toLocaleDateString():''},{data:'style',orderable:false,searchable:false},{data:'parent_code',name:'productionOrder.outputProduct.parentProduct.code',defaultContent:'—'},{data:'sku',name:'productionOrder.outputProduct.code',defaultContent:'—'},{data:'color',name:'productionOrder.outputProduct.color'},{data:'size',name:'productionOrder.outputProduct.size'},{data:'item_name',orderable:false,searchable:false},{data:'input_quantity',className:'text-end'},{data:'good_quantity',className:'text-end'},{data:'mo',orderable:false,searchable:false},{data:'po_buyer',orderable:false,searchable:false},{data:'order_quantity',name:'productionOrder.planned_quantity',className:'text-end'}],order:[[3,'desc']],drawCallback:()=>window.feather&&feather.replace()});
 const formatQty = new Intl.NumberFormat(@json(app()->getLocale()), {maximumFractionDigits: 4});
 const progressTable = $('#finishedSummaryTable').DataTable({
    processing: true,
    language: @include('admin.partials.datatable-language'),
    serverSide: true,
    ordering: false,
    pageLength: 10,
    ajax: {
        url: @json(route('super.finished-goods.summary.dt')),
        data: data => {
            data.from_date = $('#finishedFrom').val();
            data.to_date = $('#finishedTo').val();
        },
    },
    columns: [
        {data: 'number', name: 'number'},
        {data: 'parent_code', name: 'outputProduct.parentProduct.code', defaultContent: '—'},
        {data: 'sku', name: 'outputProduct.code', defaultContent: '—'},
        {data: 'color', searchable: false},
        {data: 'size', searchable: false},
        ...['planned_quantity', 'incoming_quantity', 'processed_quantity', 'output_quantity', 'wip_quantity', 'shortage_quantity'].map(field => ({
            data: field, searchable: false, className: 'text-end', render: value => formatQty.format(value ?? 0),
        })),
        {data: null, searchable: false, render: (data, type, row) => {
            if (Number(row.shortage_quantity) === 0) {
                return '<span class="badge bg-success">' + @json(__('variants.sewing_target_met')) + '</span>';
            }
            if (Number(row.wip_quantity) > 0) {
                return '<span class="badge bg-warning text-dark">' + @json(__('variants.sewing_wip_open')) + '</span>';
            }
            return '<span class="badge bg-danger">' + @json(__('variants.sewing_target_short')) + '</span>';
        }},
    ],
 });
 $('#finishedFilter').on('click',()=>{table.ajax.reload();progressTable.ajax.reload()});$('#finishedExport').on('click',function(e){e.preventDefault();const q=new URLSearchParams();if($('#finishedFrom').val())q.set('from_date',$('#finishedFrom').val());if($('#finishedTo').val())q.set('to_date',$('#finishedTo').val());location.href=this.href+'?'+q.toString()});
 $(document).on('click','.js-delete-finished',function(){const id=$(this).data('id');Swal.fire({icon:'warning',title:@json(__('ui.common.confirm_delete')),showCancelButton:true,confirmButtonText:@json(__('ui.common.delete')),cancelButtonText:@json(__('ui.common.cancel'))}).then(r=>{if(r.isConfirmed)$.ajax({url:@json(route('super.finished-goods.destroy',['entry'=>'__ID__'])).replace('__ID__',id),method:'DELETE',data:{_token:@json(csrf_token())}}).done(x=>{table.ajax.reload(null,false);progressTable.ajax.reload(null,false);Swal.fire({icon:'success',text:x.message})}).fail(x=>Swal.fire({icon:'error',text:x.responseJSON?.message||'Error'}))})});
});
</script>
@endpush
