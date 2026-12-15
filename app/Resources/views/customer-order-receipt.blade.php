@if (\App\Support\OrderWorkflow::supports($order))
    <section class="msp-payment-proof mt-8 rounded-lg border border-zinc-200 p-5" aria-labelledby="payment-receipt-title">
        <h2 id="payment-receipt-title" class="text-lg font-semibold text-zinc-900">{{ trans('admin::order-status.payment-proof-title') }}</h2>
        <p class="mt-2 text-sm font-semibold text-zinc-800">{{ trans('admin::order-status.current-order-stage') }}: {{ trans('admin::order-status.'.\App\Support\OrderWorkflow::current($order)) }}</p>

        @if (in_array(\App\Support\OrderWorkflow::current($order), ['awaiting_payment', 'payment_clarification'], true))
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
    </section>
    @pushOnce('styles')
        <style>
            .msp-receipt-portal { width: 100%; max-width: 48rem; margin: auto; padding: 32px 16px; }
            .msp-payment-proof { max-width: 100%; margin-top: 24px; border: 1px solid #e4e4e7; border-radius: 8px; padding: 20px; overflow-wrap: anywhere; }
        </style>
    @endPushOnce
@endif
