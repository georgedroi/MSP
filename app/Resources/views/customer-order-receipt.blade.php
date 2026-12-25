@if (\App\Support\OrderWorkflow::supports($order))
    @php
        $orderEvents = app(\App\Repositories\OrderEventRepository::class)->forOrder((int) $order->id);
    @endphp

    <section class="msp-payment-proof mt-8 rounded-lg border border-zinc-200 p-5" aria-labelledby="payment-receipt-title">
        <h2 id="payment-receipt-title" class="text-lg font-semibold text-zinc-900">{{ trans('admin::order-status.payment-proof-title') }}</h2>
        <p class="mt-2 text-sm font-semibold text-zinc-800">{{ trans('admin::order-status.current-order-stage') }}: {{ trans('admin::order-status.'.\App\Support\OrderWorkflow::current($order)) }}</p>

        @if (in_array(\App\Support\OrderWorkflow::current($order), ['awaiting_payment', 'payment_clarification'], true))
            @include('manpleasure-admin::order-pay-by', ['order' => $order])

            @include('manpleasure-admin::tng-exact-amount', ['order' => $order])

            @include('manpleasure-admin::whatsapp-proof')
        @endif

        @if ($receipts->isNotEmpty())
            <ul class="mt-4 grid gap-2" v-pre>
                @foreach ($receipts as $receipt)
                    <li class="text-sm text-zinc-700">{{ $receipt->original_name ?: trans('payment::app.receipt') }} · {{ trans('admin::order-status.receipt-'.$receipt->status) }} @if ($receipt->admin_notes) — {{ $receipt->admin_notes }} @endif</li>
                @endforeach
            </ul>
        @endif

        <h3 class="mt-5 text-sm font-semibold text-zinc-900">{{ trans('manpleasure.order-events.title') }}</h3>

        <ol class="mt-2 grid gap-1.5" v-pre>
            <li class="flex flex-wrap justify-between gap-x-4 text-sm text-zinc-700">
                <span>{{ trans('manpleasure.order-events.placed') }}</span>
                <time class="text-zinc-500" datetime="{{ $order->created_at?->toIso8601String() }}">{{ core()->formatDate($order->created_at, 'd M Y, h:i:s A') }}</time>
            </li>

            @foreach ($orderEvents as $event)
                <li class="flex flex-wrap justify-between gap-x-4 text-sm text-zinc-700">
                    <span>{{ $event->label() }}</span>
                    <time class="text-zinc-500" datetime="{{ $event->created_at?->toIso8601String() }}">{{ core()->formatDate($event->created_at, 'd M Y, h:i:s A') }}</time>
                </li>
            @endforeach
        </ol>

        @include('manpleasure-admin::order-live-watch', ['liveVersion' => \App\Support\OrderWorkflow::current($order).':'.(int) $orderEvents->max('id')])
    </section>
    @pushOnce('styles')
        <style>
            .msp-receipt-portal { width: 100%; max-width: 48rem; margin: auto; padding: 32px 16px; }
            .msp-payment-proof { max-width: 100%; margin-top: 24px; border: 1px solid #e4e4e7; border-radius: 8px; padding: 20px; overflow-wrap: anywhere; }
        </style>
    @endPushOnce
@endif
