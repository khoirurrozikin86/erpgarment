@unless ($reportKey === 'daily-production-status')
    @push('styles')
        <style>
            .bc-report-numbered > thead > tr:first-child > th:first-child,
            .bc-report-numbered > tbody > tr > td:first-child:not([colspan]) {
                width: 1%;
                min-width: 0;
                padding-inline: .4rem;
                text-align: center;
                white-space: nowrap;
            }
        </style>
    @endpush
@endunless

@push('scripts')
<script>
$(function () {
    const sortable = @json(array_map(fn ($column) => $column !== null, \App\Domain\Customs\Queries\BcReportDataTable::columns($reportKey)));
    const report = $('#bc-report-table');
    @unless ($reportKey === 'daily-production-status')
        report.addClass('bc-report-numbered');
    @endunless
    const table = report.DataTable({
        processing: true,
        language: @include('admin.partials.datatable-language'),
        serverSide: true,
        scrollX: true,
        searchDelay: 500,
        search: {search: @json(is_string(request('search')) ? request('search') : '')},
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [],
        ajax: {
            url: @json(url()->current()),
            data: function (data) {
                data.from_date = document.getElementById('from_date').value;
                data.to_date = document.getElementById('to_date').value;
            }
        },
        columns: sortable.map((orderable, index) => ({data: 'cells.' + index, orderable: orderable})),
        createdRow: function (row, data) {
            data.classes.forEach((className, index) => { row.cells[index].className = className; });
        }
    });
    const returnTableContainer = document.querySelector('.return-report-table-container');
    if (returnTableContainer && typeof ResizeObserver === 'function') {
        let lastWidth = returnTableContainer.clientWidth;
        const observer = new ResizeObserver(() => {
            const width = returnTableContainer.clientWidth;
            if (!width || width === lastWidth) return;

            lastWidth = width;
            table.columns.adjust();
        });
        observer.observe(returnTableContainer);
    }

    const exportSearch = document.getElementById('report-export-search');
    table.on('search.dt', function () { exportSearch.value = table.search(); });
    exportSearch.value = table.search();
});
</script>
@endpush
