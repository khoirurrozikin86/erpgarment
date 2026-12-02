@extends('layouts.admin')
@section('title', __('ui.gsn.title'))
@section('breadcrumb')<nav class="page-breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item">{{ __('ui.nav.production') }}</li><li class="breadcrumb-item active">{{ __('ui.gsn.title') }}</li></ol></nav>@endsection
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="page-title mb-0">{{ __('ui.gsn.title') }}</h4>@can('goods-sent-notes.create')<a class="btn btn-primary btn-sm" href="{{ route('super.goods-sent-notes.create') }}"><i data-feather="plus" class="icon-sm me-1"></i>{{ __('ui.gsn.new') }}</a>@endcan</div>
<div class="card mb-4"><div class="card-body"><div class="row g-2 align-items-end mb-3"><div class="col-sm-3"><label class="form-label">{{ __('ui.common.from_date') }}</label><input type="date" id="gsnFrom" class="form-control form-control-sm" value="{{ now()->subMonthNoOverflow()->toDateString() }}"></div><div class="col-sm-3"><label class="form-label">{{ __('ui.common.to_date') }}</label><input type="date" id="gsnTo" class="form-control form-control-sm" value="{{ now()->toDateString() }}"></div><div class="col-auto"><button class="btn btn-primary btn-sm" id="gsnFilter"><i data-feather="search" class="icon-sm me-1"></i>{{ __('ui.common.show_data') }}</button></div><div class="col-auto"><a class="btn btn-outline-success btn-sm" id="gsnExport" href="{{ route('super.goods-sent-notes.export') }}"><i data-feather="download" class="icon-sm me-1"></i>{{ __('ui.common.export_excel') }}</a></div></div>
<section class="mb-4" aria-labelledby="gsnSummaryTitle">
    <h6 id="gsnSummaryTitle">{{ __('gsn_summary.title') }}</h6>
    <p class="small text-muted">{{ __('gsn_summary.period') }}</p>
    <div class="table-responsive">
        <table id="gsnSummaryTable" class="table table-sm table-bordered align-middle w-100">
            <thead class="table-light"><tr>
                <th>{{ __('ui.gsn.mo') }}</th>
                <th>{{ __('variants.stock_parent_code') }}</th>
                <th>{{ __('variants.stock_sku') }}</th>
                <th>{{ __('ui.workflow.color') }}</th>
                <th>{{ __('ui.workflow.size') }}</th>
                <th>{{ __('variants.sewing_order_target') }}</th>
                <th>{{ __('ui.finished_goods.finished_good_quantity') }}</th>
                <th>{{ __('gsn_summary.approved') }}</th>
                <th>{{ __('gsn_summary.pending') }}</th>
                <th>{{ __('gsn_summary.available') }}</th>
                <th>{{ __('variants.sewing_shortage_quantity') }}</th>
                <th>{{ __('ui.common.status') }}</th>
            </tr></thead>
        </table>
    </div>
</section>
<div class="table-responsive"><table id="gsnTable" class="table table-sm table-bordered table-hover align-middle w-100"><thead><tr><th>{{ __('ui.common.no') }}</th><th>{{ __('ui.common.action') }}</th><th>{{ __('ui.gsn.mo') }}</th><th>{{ __('ui.gsn.number') }}</th><th>{{ __('ui.gsn.contract_number') }}</th><th>{{ __('ui.gsn.date') }}</th><th>{{ __('ui.gsn.order_date') }}</th><th>{{ __('ui.gsn.vehicle_number') }}</th><th>{{ __('ui.gsn.user_input') }}</th></tr></thead></table></div></div></div>
<div class="card d-none" id="gsnDetailCard"><div class="card-header py-2"><strong>{{ __('ui.gsn.detail_title') }} <span class="text-primary" id="gsnDetailNo"></span></strong></div><div class="card-body"><div class="table-responsive"><table id="gsnDetailTable" class="table table-sm table-bordered align-middle w-100"><thead><tr><th>{{ __('ui.common.no') }}</th><th>{{ __('ui.gsn.style') }}</th><th scope="col" class="text-nowrap">{{ __('ui.gsn.parent_code') }}</th><th scope="col" class="text-nowrap">{{ __('ui.gsn.sku_code') }}</th><th scope="col" class="text-nowrap">{{ __('ui.gsn.color') }}</th><th scope="col" class="text-nowrap">{{ __('ui.gsn.size') }}</th><th>{{ __('ui.gsn.item_name') }}</th><th>{{ __('ui.gsn.unit') }}</th><th>{{ __('ui.gsn.quantity') }}</th><th>{{ __('ui.gsn.cartons') }}</th><th>{{ __('ui.gsn.mo') }}</th><th>{{ __('ui.gsn.po_buyer') }}</th><th>{{ __('ui.gsn.customer') }}</th></tr></thead><tbody></tbody></table></div></div></div>
@endsection
@push('scripts')
<script>
$(function(){
 const table=$('#gsnTable').DataTable({processing:true,serverSide:true,responsive:true,ajax:{url:@json(route('super.goods-sent-notes.dt')),data:d=>{d.from_date=$('#gsnFrom').val();d.to_date=$('#gsnTo').val()}},columns:[{data:'DT_RowIndex',orderable:false,searchable:false},{data:'actions',orderable:false,searchable:false,className:'text-nowrap'},{data:'mo',orderable:false,searchable:false},{data:'number',name:'number'},{data:'contract_number',name:'contract_number',defaultContent:'—'},{data:'date',name:'sent_date',render:d=>d?new Date(d+'T00:00:00').toLocaleDateString():''},{data:'order_date',orderable:false,searchable:false},{data:'vehicle_number',name:'vehicle_number',defaultContent:'—'},{data:'user_input',orderable:false,searchable:false}],order:[[5,'desc']],drawCallback:()=>window.feather&&feather.replace()});
 const formatQuantity = new Intl.NumberFormat(@json(app()->getLocale()), {maximumFractionDigits: 4});
 const summary = $('#gsnSummaryTable').DataTable({
    processing: true,
    serverSide: true,
    ordering: false,
    language: @include('admin.partials.datatable-language'),
    ajax: {
        url: @json(route('super.goods-sent-notes.summary.dt')),
        data: data => {
            data.from_date = $('#gsnFrom').val();
            data.to_date = $('#gsnTo').val();
        }
    },
    columns: [
        {data: 'number'},
        {data: 'parent_code', name: 'outputProduct.parentProduct.code', defaultContent: '—'},
        {data: 'sku', name: 'outputProduct.code', defaultContent: '—'},
        {data: 'color', searchable: false, defaultContent: '—'},
        {data: 'size', searchable: false, defaultContent: '—'},
        ...['planned_quantity', 'finished_quantity', 'approved_quantity', 'awaiting_approval', 'available_quantity', 'shortage_quantity']
            .map(data => ({data, searchable: false, className: 'text-end', render: value => formatQuantity.format(value ?? 0)})),
        {data: null, searchable: false, render: (data, type, row) => {
            if (Number(row.shortage_quantity) === 0) {
                return '<span class="badge bg-success">' + @json(__('variants.sewing_target_met')) + '</span>';
            }
            if (Number(row.available_quantity) > 0 || Number(row.awaiting_approval) > 0) {
                return '<span class="badge bg-warning text-dark">' + @json(__('gsn_summary.in_progress')) + '</span>';
            }
            return '<span class="badge bg-danger">' + @json(__('variants.sewing_target_short')) + '</span>';
        }},
    ],
 });
 $('#gsnFilter').on('click',()=>{table.ajax.reload();summary.ajax.reload()});$('#gsnExport').on('click',function(e){e.preventDefault();const q=new URLSearchParams();if($('#gsnFrom').val())q.set('from_date',$('#gsnFrom').val());if($('#gsnTo').val())q.set('to_date',$('#gsnTo').val());location.href=this.href+'?'+q.toString()});
 $(document).on('click','.js-show-gsn',function(){const id=$(this).data('id');$.get(@json(route('super.goods-sent-notes.show',['note'=>'__ID__'])).replace('__ID__',id)).done(note=>{const rows=(note.items||[]).map((line,i)=>{const order=line.production_order;const p=line.product||{};return `<tr><td>${i+1}</td><td>${esc(order?.style_code ?? p.style_code)}</td><td>${esc(p.parent_product?.code ?? p.code)}</td><td>${esc(p.parent_product_id ? p.code : null)}</td><td>${esc(order?.order_color ?? p.color)}</td><td>${esc(order?.order_size ?? p.size)}</td><td>${esc(p.name)}</td><td>${esc(p.unit?.symbol||p.unit?.name)}</td><td class="text-end">${line.quantity}</td><td class="text-end">${line.cartons}</td><td>${esc(order?.number)}</td><td>${esc(order?.buyer_po_number)}</td><td>${esc(line.customer?.name)}</td></tr>`}).join('');$('#gsnDetailNo').text(note.number);$('#gsnDetailTable tbody').html(rows);$('#gsnDetailCard').removeClass('d-none');document.getElementById('gsnDetailCard').scrollIntoView({behavior:'smooth',block:'start'})}).fail(()=>Swal.fire({icon:'error',text:@json(__('ui.gsn.detail_failed'))}))});
 function esc(v){return $('<div>').text(v||'—').html()}
 $(document).on('click','.js-delete-gsn',function(){const id=$(this).data('id');Swal.fire({icon:'warning',title:@json(__('ui.common.confirm_delete')),text:@json(__('ui.gsn.delete_help')),showCancelButton:true,confirmButtonText:@json(__('ui.common.delete')),cancelButtonText:@json(__('ui.common.cancel'))}).then(r=>{if(r.isConfirmed)$.ajax({url:@json(route('super.goods-sent-notes.destroy',['note'=>'__ID__'])).replace('__ID__',id),method:'DELETE',data:{_token:@json(csrf_token())}}).done(x=>{table.ajax.reload(null,false);summary.ajax.reload(null,false);Swal.fire({icon:'success',text:x.message})}).fail(x=>Swal.fire({icon:'error',text:Object.values(x.responseJSON?.errors||{}).flat().join('\n')||x.responseJSON?.message||'Error'}))})});
});
</script>
@endpush
