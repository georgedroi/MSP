@php
    $tngAmount = in_array($order->payment?->method, \App\Repositories\TngPaymentAmountRepository::METHODS, true)
        ? app(\App\Repositories\TngPaymentAmountRepository::class)->forOrder($order->id)
        : null;
@endphp

@if ($tngAmount)
    @once
        <style>
            .msp-tng-exact { margin: 12px 0; padding: 12px 14px; border: 1px solid #c9a24b; border-radius: 8px; background: #fbf7ee; overflow-wrap: anywhere; }
            .msp-tng-exact-amount { margin: 0 0 4px; font-size: 16px; font-weight: 700; }
            .msp-tng-exact-figure { display: block; font-size: 36px; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }
            .msp-tng-exact p { margin: 4px 0 0; font-size: 14px; }
        </style>
    @endonce

    <div class="msp-tng-exact" role="note">
        <p class="msp-tng-exact-amount">{!! str_replace('@@AMOUNT@@', '<strong class="msp-tng-exact-figure">'.e('RM'.$tngAmount->amount).'</strong>', e(trans('payment::app.tng-pay-exactly', ['amount' => '@@AMOUNT@@']))) !!}</p>
        <p>{{ trans('payment::app.tng-exact-note') }}</p>
        @if ($tngAmount->extra_sen > 0)
            <p>{{ trans('payment::app.tng-extra-sen', ['sen' => $tngAmount->extra_sen]) }}</p>
        @elseif ($tngAmount->extra_sen < 0)
            <p>{{ trans('payment::app.tng-less-sen', ['sen' => abs($tngAmount->extra_sen)]) }}</p>
        @endif
    </div>
@endif
