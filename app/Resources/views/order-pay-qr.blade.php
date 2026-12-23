@php
    $payMethod = $order->payment?->method;
    $payQr = \App\Support\OrderWorkflow::supports($order) && in_array(\App\Support\OrderWorkflow::current($order), ['awaiting_payment', 'payment_clarification'], true)
        ? \Webkul\Payment\Payment::getInstructions($payMethod)['qr_image']
        : null;
@endphp

@if ($payQr)
    <figure data-order-pay-qr style="margin: 0; width: 200px; max-width: 100%;">
        <img
            src="{{ $payQr }}"
            alt="{{ trans($payMethod === 'tngewallet' ? 'payment::app.tngewallet-details' : 'payment::app.duitnowqr-details') }}"
            width="200"
            height="200"
            style="display: block; width: 100%; height: auto; padding: 8px; border-radius: 8px; background: #fff;"
        >

        <figcaption class="mt-2 text-xs">{{ trans($payMethod === 'tngewallet' ? 'payment::app.tngewallet-scan' : 'payment::app.duitnowqr-scan') }}</figcaption>
    </figure>
@endif
