<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ trans('msp-admin-theme::app.orders.packing.title', ['count' => $orders->count()]) }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; background: #f5f2ec; color: #111; font: 14px/1.4 Arial, Helvetica, sans-serif; }
        .msp-pack-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; max-width: 840px; margin: 0 auto 16px; }
        .msp-pack-bar button { min-height: 44px; padding: 0 20px; border: 0; border-radius: 10px; background: #0e0d0c; color: #f2ece2; font: inherit; font-weight: 600; cursor: pointer; }
        .msp-packs { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 12px; max-width: 840px; margin: 0 auto; }
        .msp-pack { display: flex; flex-direction: column; gap: 10px; padding: 16px; border: 2px solid #111; background: #fff; page-break-inside: avoid; break-inside: avoid; }
        .msp-pack header { display: flex; justify-content: space-between; gap: 8px; align-items: baseline; }
        .msp-pack h2 { margin: 0; font-size: 20px; }
        .msp-pack-meta { font-size: 12px; }
        .msp-pack table { width: 100%; border-collapse: collapse; }
        .msp-pack th { padding: 4px 0; border-bottom: 2px solid #111; font-size: 11px; letter-spacing: .08em; text-align: left; text-transform: uppercase; }
        .msp-pack td { padding: 8px 0; border-bottom: 1px solid #bbb; vertical-align: top; }
        .msp-pack td small { display: block; font-size: 11px; color: #444; }
        .msp-pack .msp-pack-box { width: 28px; }
        .msp-pack .msp-pack-box span { display: inline-block; width: 16px; height: 16px; border: 2px solid #111; }
        .msp-pack .msp-pack-qty { width: 48px; font-size: 18px; font-weight: 700; text-align: right; }
        .msp-pack-total { display: flex; justify-content: space-between; font-weight: 700; }
        .msp-pack-note { margin: 0; font-size: 11px; color: #444; }
        @media (max-width: 420px) { .msp-packs { grid-template-columns: 1fr; } }
        @media print {
            @page { size: A6; margin: 6mm; }
            body { padding: 0; background: #fff; }
            .msp-pack-bar { display: none; }
            .msp-packs { display: block; max-width: none; }
            .msp-pack { margin: 0; border: 0; padding: 0; page-break-after: always; break-after: page; }
        }
    </style>
</head>
<body>
    <div class="msp-pack-bar">
        <strong>{{ trans('msp-admin-theme::app.orders.packing.title', ['count' => $orders->count()]) }}</strong>
        <button type="button" onclick="window.print()">{{ trans('msp-admin-theme::app.orders.labels.print') }}</button>
    </div>
    <main class="msp-packs">
        @foreach ($orders as $order)
            @php $address = $order->addresses->firstWhere('address_type', \Webkul\Sales\Models\OrderAddress::ADDRESS_TYPE_SHIPPING) ?? $order->addresses->first() @endphp
            <article class="msp-pack" data-order="{{ $order->increment_id }}">
                <header>
                    <h2>{{ trans('msp-admin-theme::app.orders.labels.order') }} #{{ $order->increment_id }}</h2>
                    <span class="msp-pack-meta">{{ core()->formatDate($order->created_at, 'd M Y, H:i') }}</span>
                </header>
                <div class="msp-pack-meta">
                    {{ trans('msp-admin-theme::app.orders.labels.to') }}: <strong>{{ $address ? trim($address->first_name.' '.$address->last_name) : trim($order->customer_first_name.' '.$order->customer_last_name) }}</strong>@if ($address?->city) · {{ $address->city }}@endif
                </div>
                <table>
                    <thead>
                        <tr>
                            <th class="msp-pack-box" aria-label="{{ trans('msp-admin-theme::app.orders.packing.packed') }}"></th>
                            <th>{{ trans('msp-admin-theme::app.orders.packing.item') }}</th>
                            <th class="msp-pack-qty">{{ trans('msp-admin-theme::app.orders.packing.qty') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr data-sku="{{ $item->sku }}">
                                <td class="msp-pack-box"><span></span></td>
                                <td>{{ $item->name }}<small>{{ trans('msp-admin-theme::app.order.sku', ['sku' => $item->sku]) }}</small></td>
                                <td class="msp-pack-qty">× {{ (int) $item->qty_ordered }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="msp-pack-total">
                    <span>{{ trans('msp-admin-theme::app.orders.packing.total') }}</span>
                    <span data-total-qty>{{ (int) $order->items->sum('qty_ordered') }}</span>
                </div>
                <p class="msp-pack-note">{{ trans('msp-admin-theme::app.orders.packing.keep') }}</p>
            </article>
        @endforeach
    </main>
</body>
</html>
