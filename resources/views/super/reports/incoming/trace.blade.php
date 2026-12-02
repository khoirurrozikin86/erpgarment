@extends('super.reports.partials.goods-trace', [
    'reportDirection' => 'incoming',
    'reportRoute' => request()->routeIs('super.reports.kite.*') ? 'super.reports.kite.pemasukan-bahan-baku.' : 'super.reports.incoming.',
    'reportIndexUrl' => request()->routeIs('super.reports.kite.*')
        ? route('super.reports.kite.index', ['report' => 'pemasukan-bahan-baku'])
        : route('super.reports.incoming.index'),
    'pageTitle' => __('bc_reports.trace_incoming_materials_2'),
    'formTitle' => __('bc_reports.trace_incoming_goods'),
    'traceColor' => $selectedReceiptItem?->received_color,
    'traceSize' => $selectedReceiptItem?->received_size,
])
