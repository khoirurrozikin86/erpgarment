@extends('super.reports.partials.goods-trace', [
    'reportDirection' => 'outgoing',
    'reportRoute' => request()->routeIs('super.reports.kite.*') ? 'super.reports.kite.pengeluaran-hasil-produksi.' : 'super.reports.outgoing.',
    'reportIndexUrl' => request()->routeIs('super.reports.kite.*')
        ? route('super.reports.kite.index', ['report' => 'pengeluaran-hasil-produksi'])
        : route('super.reports.outgoing.index'),
    'pageTitle' => __('bc_reports.trace_outgoing_goods_2'),
    'formTitle' => __('bc_reports.trace_outgoing_goods_2'),
    'traceColor' => $selected?->line_color,
    'traceSize' => $selected?->line_size,
])
