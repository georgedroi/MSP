<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ trans('msp-admin-theme::app.orders.labels.title', ['count' => $labels->count()]) }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; background: #f5f2ec; color: #111; font: 14px/1.4 Arial, Helvetica, sans-serif; }
        .msp-labels-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; max-width: 840px; margin: 0 auto 16px; }
        .msp-labels-bar button { min-height: 44px; padding: 0 20px; border: 0; border-radius: 10px; background: #0e0d0c; color: #f2ece2; font: inherit; font-weight: 600; cursor: pointer; }
        .msp-labels { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 12px; max-width: 840px; margin: 0 auto; }
        .msp-label { display: flex; flex-direction: column; gap: 10px; min-height: 260px; padding: 16px; border: 2px solid #111; background: #fff; page-break-inside: avoid; break-inside: avoid; }
        .msp-label h2 { margin: 0; font-size: 11px; letter-spacing: .12em; text-transform: uppercase; }
        .msp-label-to { font-size: 17px; line-height: 1.35; }
        .msp-label-to strong { display: block; font-size: 20px; }
        .msp-label-from { padding-top: 10px; border-top: 1px dashed #111; font-size: 12px; }
        .msp-label-meta { display: flex; justify-content: space-between; gap: 8px; margin-top: auto; font-size: 12px; }
        @media (max-width: 420px) { .msp-labels { grid-template-columns: 1fr; } }
        @media print {
            @page { size: A6; margin: 6mm; }
            body { padding: 0; background: #fff; }
            .msp-labels-bar { display: none; }
            .msp-labels { display: block; max-width: none; }
            .msp-label { min-height: 0; height: calc(148mm - 12mm); margin: 0; page-break-after: always; break-after: page; }
        }
    </style>
</head>
<body>
    <div class="msp-labels-bar">
        <strong>{{ trans('msp-admin-theme::app.orders.labels.title', ['count' => $labels->count()]) }}</strong>
        <button type="button" onclick="window.print()">{{ trans('msp-admin-theme::app.orders.labels.print') }}</button>
    </div>
    <main class="msp-labels">
        @foreach ($labels as $label)
            <article class="msp-label" data-order="{{ $label['order'] }}">
                <h2>{{ trans('msp-admin-theme::app.orders.labels.to') }}</h2>
                <div class="msp-label-to">
                    @if ($address = $label['address'])
                        <strong>{{ trim($address->first_name.' '.$address->last_name) }}</strong>
                        @foreach (preg_split('/\R/', (string) $address->address) as $line)
                            {{ $line }}<br>
                        @endforeach
                        {{ $address->postcode }} {{ $address->city }}<br>
                        {{ $address->state }}<br>
                        {{ trans('msp-admin-theme::app.orders.labels.phone') }}: {{ $address->phone }}
                    @else
                        {{ trans('msp-admin-theme::app.orders.labels.no-address') }}
                    @endif
                </div>
                <div class="msp-label-from">
                    <h2>{{ trans('msp-admin-theme::app.orders.labels.from') }}</h2>
                    {{ $sender['name'] ?? '' }}@if (! empty($sender['phone'])) · {{ $sender['phone'] }}@endif<br>
                    {{ $sender['address'] ?? '' }} {{ $sender['postcode'] ?? '' }} {{ $sender['city'] ?? '' }} {{ $sender['state'] ?? '' }}
                </div>
                <div class="msp-label-meta">
                    <span>{{ trans('msp-admin-theme::app.orders.labels.order') }} #{{ $label['order'] }}</span>
                    <span>{{ trans('msp-admin-theme::app.orders.labels.contents') }}: {{ $contents }}</span>
                </div>
            </article>
        @endforeach
    </main>
</body>
</html>
