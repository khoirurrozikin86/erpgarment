<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('product_qr.labels') }}</title>
    <style>
        @page { margin: 8mm; }
        body { margin: 0; font: 7.5pt DejaVu Sans, sans-serif; line-height: 1.15; color: #17212b; }
        .sheet { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .sheet + .sheet { page-break-before: always; }
        .label { width: 33.33%; height: 35mm; border: .5pt solid #aaa; vertical-align: middle; }
        .label-content { width: 100%; table-layout: fixed; border-collapse: collapse; }
        .qr { width: 25mm; text-align: center; vertical-align: middle; }
        .qr img { width: 24mm; height: 24mm; }
        .text { padding: 1mm; overflow-wrap: break-word; }
        .code { font-size: 7pt; margin: .6mm 0; overflow-wrap: break-word; }
        .meta { font-size: 6.5pt; color: #374151; }
        .parent-code { margin-top: .6mm; }
    </style>
</head>
<body>
@foreach ($pages as $page)
    <table class="sheet">
        @foreach (array_chunk($page, 3) as $row)
            <tr>
                @foreach ($row as ['product' => $product, 'image' => $image])
                    <td class="label">
                        <table class="label-content"><tr>
                            <td class="qr"><img src="{{ $image }}" alt="QR"></td>
                            <td class="text">
                                <strong>{{ \Illuminate\Support\Str::limit($product->name, 46) }}</strong>
                                @if ($product->parent_product_id)
                                    <div class="code"><strong>{{ __('variants.stock_sku') }}: {{ $product->code }}</strong></div>
                                    @if (filled($product->color))
                                        <div class="meta">{{ __('ui.workflow.color') }} {{ $product->color }}</div>
                                    @endif
                                    @if (filled($product->size))
                                        <div class="meta">{{ __('ui.workflow.size') }} {{ $product->size }}</div>
                                    @endif
                                    <div class="meta parent-code">{{ __('variants.stock_parent_code') }}: {{ $product->parent_code ?? '—' }}</div>
                                @else
                                    <div class="code">{{ $product->code }}</div>
                                @endif
                            </td>
                        </tr></table>
                    </td>
                @endforeach
                @for ($i = count($row); $i < 3; $i++)
                    <td class="label"></td>
                @endfor
            </tr>
        @endforeach
    </table>
@endforeach
</body>
</html>
