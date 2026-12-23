@php
    $proofNumber = in_array($order->payment?->method, \App\Support\ManualPaymentPolicy::METHODS, true)
        ? \App\Support\WhatsAppMessage::displayNumber()
        : null;
@endphp

@if ($proofNumber)
    <section class="mt-4 w-full" aria-label="{{ trans('payment::workflow.whatsapp-number') }}" style="overflow-wrap: anywhere;">
        <h3 class="text-base font-semibold">{{ trans('payment::workflow.whatsapp-number') }}</h3>
        <p class="mt-2 text-2xl font-semibold tracking-wide" data-whatsapp-proof-number>{{ $proofNumber }}</p>
        <p class="mt-2 text-sm">{{ trans('payment::workflow.whatsapp-number-help', ['order' => '#'.$order->increment_id]) }}</p>
    </section>
@endif
