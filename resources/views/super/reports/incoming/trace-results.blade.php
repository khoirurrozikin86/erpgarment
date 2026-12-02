@extends('super.reports.partials.goods-trace-results', [
    'reportDirection' => 'incoming',
    'reportRoute' => request()->routeIs('super.reports.kite.*') ? 'super.reports.kite.pemasukan-bahan-baku.' : 'super.reports.incoming.',
    'pageTitle' => __('bc_reports.trace_incoming_materials_2'),
])
