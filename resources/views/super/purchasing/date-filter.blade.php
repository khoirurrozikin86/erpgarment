<div class="card mb-3">
    <div class="card-body py-3">
        <div class="row align-items-end g-2">
            <div class="col-sm-5 col-md-3">
                <label class="form-label mb-1" for="from_date">{{ __('ui.common.from_date') }}</label>
                <input type="date" id="from_date" class="form-control form-control-sm" value="{{ now()->subMonthNoOverflow()->toDateString() }}">
            </div>
            <div class="col-sm-5 col-md-3">
                <label class="form-label mb-1" for="to_date">{{ __('ui.common.to_date') }}</label>
                <input type="date" id="to_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
            </div>
            <div class="{{ ($compactActions ?? false) ? 'col-sm-auto mobile-list-actions d-flex flex-wrap gap-2' : 'col-sm-2 col-md-auto' }}">
                <button type="button" id="applyDateFilter" class="btn btn-sm btn-primary"><i data-feather="filter" class="icon-sm me-1"></i><span class="mobile-list-action-label">{{ __('ui.common.filter') }}</span></button>
                <button type="button" id="todayDateFilter" class="btn btn-sm btn-outline-secondary" title="{{ __('ppic.show_today') }}"><i data-feather="rotate-ccw" class="icon-sm me-1"></i><span class="mobile-list-action-label">{{ __('ppic.today') }}</span></button>
            </div>
        </div>
    </div>
</div>
