@foreach (\App\Domain\Customs\Queries\KiteInventoryReportQuery::REPORTS as $report)
    @canany([$report === 'pemasukan-bahan-baku' ? 'purchase-report.view' : 'inventory-report.view', 'bc-reports.view'])
        <li class="nav-item">
            <a href="{{ route('super.reports.kite.index', ['report' => $report]) }}"
               class="nav-link {{ (request()->routeIs('super.reports.kite.index') && request()->route('report') === $report) || request()->routeIs('super.reports.kite.'.$report.'.*') ? 'active' : '' }}"
               title="{{ __('kite_reports.reports.'.$report) }}">
                <i class="link-icon" data-feather="file-text"></i><span class="link-title">{{ __($report === 'wip-subkontrak' ? 'kite_reports.wip_menu' : 'kite_reports.reports.'.$report) }}</span>
            </a>
        </li>
    @endcanany
@endforeach
