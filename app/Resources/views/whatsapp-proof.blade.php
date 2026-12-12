@php
    $proofLink = \App\Support\WhatsAppMessage::proofLinkFor($order);
    $proofNumber = \App\Support\WhatsAppMessage::displayNumber();
@endphp

@if ($proofLink && $proofNumber)
    <section class="mt-4 w-full" aria-label="{{ trans('payment::workflow.whatsapp-number') }}" style="overflow-wrap: anywhere;">
        <h3 class="text-base font-semibold">{{ trans('payment::workflow.whatsapp-number') }}</h3>
        <p class="mt-2 text-2xl font-semibold tracking-wide">
            <a data-whatsapp-proof-number href="{{ $proofLink }}" target="_blank" rel="noopener noreferrer">{{ $proofNumber }}</a>
        </p>
        <p class="mt-2 text-sm">{{ trans('payment::workflow.whatsapp-number-help', ['order' => '#'.$order->increment_id]) }}</p>
        <a href="{{ $proofLink }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-block rounded-xl px-6 py-3 text-center font-medium" style="background-color: #128c7e; color: #fff; min-height: 44px;">
            {{ trans('payment::app.send-proof-whatsapp') }}
        </a>
    </section>
@endif
