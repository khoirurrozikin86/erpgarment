@extends('super.reports.partials.goods-trace-results', [
    'reportDirection' => 'outgoing',
    'reportRoute' => request()->routeIs('super.reports.kite.*') ? 'super.reports.kite.pengeluaran-hasil-produksi.' : 'super.reports.outgoing.',
    'pageTitle' => __('bc_reports.trace_outgoing_goods_2'),
])
