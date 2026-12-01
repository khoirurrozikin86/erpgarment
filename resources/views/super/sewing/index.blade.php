@extends('layouts.admin')
@section('title',__('ui.sewing.title'))
@section('breadcrumb')<nav class="page-breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item">{{ __('ui.nav.production') }}</li><li class="breadcrumb-item active">{{ __('ui.sewing.title') }}</li></ol></nav>@endsection
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="page-title mb-0">{{ __('ui.sewing.title') }}</h4>@can('sewing.create')<a href="{{ route('super.sewing.create') }}" class="btn btn-primary btn-sm"><i data-feather="plus" class="icon-sm me-1"></i>{{ __('ui.sewing.new') }}</a>@endcan</div>
<div class="card"><div class="card-body"><div class="row g-2 align-items-end mb-3"><div class="col-sm-3"><label class="form-label">{{ __('ui.common.from_date') }}</label><input type="date" id="sewingFrom" class="form-control form-control-sm" value="{{ now()->subMonthNoOverflow()->toDateString() }}"></div><div class="col-sm-3"><label class="form-label">{{ __('ui.common.to_date') }}</label><input type="date" id="sewingTo" class="form-control form-control-sm" value="{{ now()->toDateString() }}"></div><div class="col-auto"><button type="button" id="sewingFilter" class="btn btn-primary btn-sm"><i data-feather="search" class="icon-sm me-1"></i>{{ __('ui.common.show_data') }}</button></div><div class="col-auto"><a id="sewingExport" href="{{ route('super.sewing.export') }}" class="btn btn-outline-success btn-sm"><i data-feather="download" class="icon-sm me-1"></i>{{ __('ui.common.export_excel') }}</a></div></div>
    <div class="mb-4">
        <h6 class="mb-2">{{ __('variants.sewing_progress_summary') }}</h6>
        <div class="table-responsive">
            <table id="sewingSummaryTable" class="table table-sm table-bordered align-middle w-100">
                <thead class="table-light"><tr>
                    <th>{{ __('ui.sewing.mo') }}</th>
                    <th>{{ __('ui.workflow.color') }}</th>
                    <th>{{ __('ui.workflow.size') }}</th>
                    <th class="text-end">{{ __('variants.sewing_order_target') }}</th>
                    <th class="text-end">{{ __('ui.sewing.quantity') }}</th>
                    <th class="text-end">{{ __('ui.sewing.send_to_packing') }}</th>
                    <th class="text-end">{{ __('variants.sewing_wip_quantity') }}</th>
                    <th class="text-end">{{ __('variants.sewing_shortage_quantity') }}</th>
                    <th>{{ __('ui.common.status') }}</th>
                </tr></thead>
            </table>
        </div>
    </div>
    <h6 class="mb-2">{{ __('variants.sewing_history') }}</h6>
    <div class="table-responsive"><table id="sewingTable" class="table table-sm table-bordered table-hover align-middle w-100"><thead><tr><th>{{ __('ui.common.no') }}</th><th>{{ __('ui.common.action') }}</th><th>{{ __('ui.sewing.number') }}</th><th>{{ __('ui.sewing.date') }}</th><th>{{ __('ui.sewing.mo') }}</th><th>{{ __('ui.workflow.color') }}</th><th>{{ __('ui.workflow.size') }}</th><th>{{ __('ui.workflow.order_quantity') }}</th></tr></thead></table></div></div></div>
@canany(['sewing.create','sewing.update'])<div class="modal fade" id="sewingModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form id="sewingForm">@csrf<input type="hidden" id="sewingEntryId"><div class="modal-header"><h5 class="modal-title">{{ __('ui.sewing.form_title') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3"><div class="col-md-3"><label class="form-label">{{ __('ui.sewing.number') }}</label><input id="sewingNumber" class="form-control" readonly></div><div class="col-md-3"><label class="form-label">{{ __('ui.sewing.date') }} *</label><input type="date" name="sewing_date" id="sewingDate" class="form-control" value="{{ now()->toDateString() }}" required></div><div class="col-md-6"><label class="form-label">{{ __('ui.sewing.mo') }} *</label><div class="input-group"><input id="sewingMoLabel" class="form-control" readonly required><button type="button" id="chooseSewingMo" class="btn btn-outline-primary">{{ __('ui.common.search') }}</button></div><input type="hidden" name="production_order_id" id="sewingMoId"></div>
<div class="col-md-4"><label class="form-label">{{ __('ui.sewing.product_code') }}</label><input id="sewingProduct" class="form-control" readonly></div><div class="col-md-2"><label class="form-label">{{ __('ui.sewing.style') }}</label><input id="sewingStyle" class="form-control" readonly></div><div class="col-md-2"><label class="form-label">{{ __('ui.sewing.unit') }}</label><input id="sewingUnit" class="form-control" readonly></div><div class="col-md-2"><label class="form-label">{{ __('ui.sewing.po_buyer') }}</label><input id="sewingPoBuyer" class="form-control" readonly></div><div class="col-md-2"><label class="form-label">{{ __('ui.sewing.cutting_reception') }}</label><input type="number" id="sewingAvailable" class="form-control text-end" readonly></div>
<div class="col-md-3"><label class="form-label">{{ __('ui.sewing.quantity') }} *</label><input type="number" name="input_quantity" id="sewingQty" step="0.0001" min="0.0001" class="form-control text-end" required></div><div class="col-md-3"><label class="form-label">{{ __('ui.sewing.rejected') }} *</label><input type="number" name="rejected_quantity" id="sewingReject" step="0.0001" min="0" class="form-control text-end" value="0" required></div><div class="col-md-3"><label class="form-label">{{ __('ui.sewing.send_to_packing') }} *</label><input type="number" name="send_to_packing" id="sewingPacking" step="0.0001" min="0" class="form-control text-end" required></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">{{ __('ui.common.cancel') }}</button><button type="submit" id="saveSewing" class="btn btn-primary btn-sm"><i data-feather="save" class="icon-sm me-1"></i>{{ __('ui.common.save') }}</button></div></form></div></div></div>
<div class="modal fade" id="sewingMoModal" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">{{ __('ui.sewing.select_mo') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><table id="sewingMoTable" class="table table-sm table-bordered w-100"><thead><tr><th>{{ __('ui.sewing.mo') }}</th><th>{{ __('ui.sewing.po_buyer') }}</th><th>{{ __('ui.sewing.style') }}</th><th>{{ __('ui.sewing.product_code') }}</th><th>{{ __('ui.sewing.product_name') }}</th><th>{{ __('ui.sewing.cutting_reception') }}</th><th>{{ __('ui.common.action') }}</th><th>{{ __('ui.workflow.color') }}</th><th>{{ __('ui.workflow.size') }}</th><th>{{ __('ui.workflow.order_quantity') }}</th></tr></thead></table></div></div></div></div>
@endcanany
@endsection
@push('scripts')<script>
$(function(){
 const canCreate=@json(auth()->user()->can('sewing.create')), canUpdate=@json(auth()->user()->can('sewing.update')), canManage=canCreate||canUpdate, modalEl=document.getElementById('sewingModal'), modal=modalEl?new bootstrap.Modal(modalEl):null, moModal=canManage?new bootstrap.Modal(document.getElementById('sewingMoModal')):null;
 const table=$('#sewingTable').DataTable({processing:true,serverSide:true,responsive:true,ajax:{url:@json(route('super.sewing.dt')),data:d=>{d.from_date=$('#sewingFrom').val();d.to_date=$('#sewingTo').val()}},columns:[{data:'DT_RowIndex',orderable:false,searchable:false},{data:'actions',orderable:false,searchable:false,className:'text-nowrap'},{data:'number',name:'sewing_number'},{data:'date',name:'processed_at',render:d=>d?new Date(d+'T00:00:00').toLocaleDateString():''},{data:'mo',name:'productionOrder.number'},{data:'color',name:'productionOrder.outputProduct.color'},{data:'size',name:'productionOrder.outputProduct.size'},{data:'order_quantity',name:'productionOrder.planned_quantity',className:'text-end'}],order:[[3,'desc']],drawCallback:()=>window.feather&&feather.replace()});
 const formatQty = new Intl.NumberFormat(@json(app()->getLocale()), {maximumFractionDigits: 4});
 const progressTable = $('#sewingSummaryTable').DataTable({
    processing: true,
    serverSide: true,
    ordering: false,
    pageLength: 10,
    ajax: {
        url: @json(route('super.sewing.summary.dt')),
        data: data => {
            data.from_date = $('#sewingFrom').val();
            data.to_date = $('#sewingTo').val();
        },
    },
    columns: [
        {data: 'number', name: 'number'},
        {data: 'color', searchable: false},
        {data: 'size', searchable: false},
        ...['planned_quantity', 'sewing_quantity', 'packing_quantity', 'wip_quantity', 'shortage_quantity'].map(field => ({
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
 function safe(v){return $('<div>').text(v??'—').html()}
 function detailMarkup(d){return `<div class="p-3 bg-light-subtle"><div class="table-responsive"><table class="table table-sm table-bordered bg-white mb-0"><thead><tr><th>{{ __('ui.sewing.style') }}</th><th>{{ __('ui.sewing.product_code') }}</th><th>{{ __('ui.sewing.product_name') }}</th><th>{{ __('ui.sewing.product_code') }} /CUT</th><th>{{ __('ui.sewing.cutting_reception') }} (PCS)</th><th>{{ __('ui.sewing.quantity') }}</th><th>{{ __('ui.sewing.rejected') }}</th><th>{{ __('ui.sewing.send_to_packing') }}</th><th>{{ __('ui.sewing.po_buyer') }}</th><th>{{ __('ui.sewing.mo') }}</th></tr></thead><tbody><tr><td>${safe(d.style)}</td><td>${safe(d.product_code)}</td><td>${safe(d.product_name)}</td><td>${safe(d.cutting_product_code)}</td><td class="text-end">${safe(d.cutting_reception)}</td><td class="text-end">${safe(d.input_quantity)}</td><td class="text-end">${safe(d.rejected_quantity)}</td><td class="text-end">${safe(d.good_quantity)}</td><td>${safe(d.po_buyer)}</td><td>${safe(d.mo)}</td></tr></tbody></table></div></div>`}
 $('#sewingTable').on('click','.btn-show-sewing-detail',function(){const tr=$(this).closest('tr'),row=table.row(tr);if(row.child.isShown()){row.child.hide();tr.removeClass('shown');$(this).text(@json(__('ui.common.view_detail')))}else{row.child(detailMarkup(row.data())).show();tr.addClass('shown');$(this).text(@json(__('ui.common.close')))}});
 if(canManage){
  const moTable=canCreate?$('#sewingMoTable').DataTable({processing:true,serverSide:true,responsive:true,ajax:@json(route('super.sewing.production-orders.dt')),columns:[{data:'number',name:'number'},{data:'buyer_po_number',name:'buyer_po_number'},{data:'style',orderable:false,searchable:false},{data:'product_code',orderable:false,searchable:false},{data:'product_name',orderable:false,searchable:false},{data:'available_cutting_quantity',className:'text-end'},{data:'actions',orderable:false,searchable:false},{data:'color',name:'outputProduct.color'},{data:'size',name:'outputProduct.size'},{data:'order_quantity',name:'planned_quantity',className:'text-end'}]}):null;
  const reset=()=>{$('#sewingForm')[0].reset();$('#sewingEntryId,#sewingMoId').val('');$('#sewingDate').val(@json(now()->toDateString()));$('#sewingNumber,#sewingMoLabel,#sewingProduct,#sewingStyle,#sewingPoBuyer,#sewingUnit,#sewingAvailable').val('');$('#sewingReject').val(0);$('#saveSewing').html('<i data-feather="save" class="icon-sm me-1"></i>'+@json(__('ui.common.save')));if(canCreate)$.get(@json(route('super.sewing.number-preview'))).done(r=>$('#sewingNumber').val(r.number));};
  if(canCreate){$('#chooseSewingMo').on('click',()=>{modal.hide();moTable.ajax.reload();moModal.show()})}
  if(canCreate)$(document).on('click','.btn-select-sewing-mo',function(){const b=$(this);$('#sewingMoId').val(b.data('id'));$('#sewingMoLabel').val(b.data('number'));$('#sewingProduct').val(b.data('product'));$('#sewingStyle').val(b.data('style'));$('#sewingPoBuyer').val(b.data('po'));$('#sewingUnit').val(b.data('unit'));$('#sewingAvailable').val(b.data('available'));$('#sewingQty').attr('max',b.data('available'));moModal.hide();modal.show()});
  $('#sewingForm').on('submit',function(e){e.preventDefault();const id=$('#sewingEntryId').val(),url=id?@json(route('super.sewing.update',['entry'=>'__ID__'])).replace('__ID__',id):@json(route('super.sewing.store'));$.ajax({url,method:id?'PUT':'POST',data:$(this).serialize()}).done(r=>{modal.hide();table.ajax.reload(null,false);progressTable.ajax.reload(null,false);Swal.fire({icon:'success',title:@json(__('ui.workflow.success')),text:r.message})}).fail(x=>Swal.fire({icon:'error',title:@json(__('ui.workflow.failure')),text:Object.values(x.responseJSON?.errors||{}).flat().join('\n')||x.responseJSON?.message||'Error'}))});
  $(document).on('click','.btn-edit-sewing',function(){const b=$(this);reset();$('#sewingEntryId').val(b.data('id'));$('#sewingMoId').val(b.data('mo'));$('#sewingMoLabel').val(b.data('mo-number'));$('#sewingProduct').val(b.data('product'));$('#sewingStyle').val(b.data('style'));$('#sewingPoBuyer').val(b.data('po'));$('#sewingUnit').val(b.data('unit'));$('#sewingDate').val(b.data('date'));$('#sewingQty').val(b.data('input'));$('#sewingPacking').val(b.data('good'));$('#sewingReject').val(b.data('reject'));$('#sewingNumber').val(b.data('number'));$('#sewingAvailable').val('');$('#saveSewing').text(@json(__('ui.common.save_changes')));modal.show()});
 }
 $(document).on('click','.btn-delete-sewing',function(){const id=$(this).data('id');Swal.fire({icon:'warning',title:@json(__('ui.common.confirm_delete')),showCancelButton:true,confirmButtonText:@json(__('ui.common.delete')),cancelButtonText:@json(__('ui.common.cancel'))}).then(x=>{if(x.isConfirmed)$.ajax({url:@json(route('super.sewing.destroy',['entry'=>'__ID__'])).replace('__ID__',id),method:'DELETE',data:{_token:@json(csrf_token())}}).done(r=>{table.ajax.reload(null,false);progressTable.ajax.reload(null,false);Swal.fire({icon:'success',text:r.message})}).fail(x=>Swal.fire({icon:'error',text:Object.values(x.responseJSON?.errors||{}).flat().join('\n')||x.responseJSON?.message||'Error'}))})});
 $('#sewingFilter').on('click',()=>{table.ajax.reload();progressTable.ajax.reload();});$('#sewingExport').on('click',function(e){e.preventDefault();const q=new URLSearchParams();if($('#sewingFrom').val())q.set('from_date',$('#sewingFrom').val());if($('#sewingTo').val())q.set('to_date',$('#sewingTo').val());location.href=this.href+'?'+q.toString()});
});
</script>@endpush
