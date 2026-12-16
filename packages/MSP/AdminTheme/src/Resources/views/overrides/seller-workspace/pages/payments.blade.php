@include('msp-admin-theme::orders-styles')
@include('msp-admin-theme::payments-styles')

@php
    $pq = $paymentQueue;
    $o = $pq['current'];
    $receipt = $pq['receipt'];
    $method = $o?->payment?->method;
    $isTng = in_array($method, \App\Repositories\TngPaymentAmountRepository::WALLET_METHODS, true) && $pq['tngAmount'];
    $amount = ($pq['payAmount'] ?? null) ? 'RM'.$pq['payAmount'] : ($o ? core()->formatBasePrice((float) $o->base_grand_total) : null);
    $address = $o?->addresses->firstWhere('address_type', 'order_shipping') ?? $o?->addresses->first();
    $isImage = $receipt && in_array(strtolower(pathinfo((string) $receipt->receipt_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true);
    $waited = fn ($order) => \Illuminate\Support\Carbon::parse($order->created_at)->diffForHumans(null, \Carbon\CarbonInterface::DIFF_ABSOLUTE, true);
@endphp

<div class="msp-orders msp-pq" data-msp-payments>
    <div class="msp-orders-head msp-pq-head">
        <div>
            <a class="msp-pq-back" href="{{ route('admin.seller_workspace.orders', ['queue' => 'to_verify']) }}">← {{ trans('msp-admin-theme::app.payments.back') }}</a>
            <h1 class="msp-orders-title">{{ trans('msp-admin-theme::app.payments.title') }}</h1>
            <p class="msp-orders-sub">{{ trans('msp-admin-theme::app.payments.subtitle') }}</p>
        </div>
        <p class="msp-pq-count"><b>{{ $pq['orders']->count() }}</b> {{ trans('msp-admin-theme::app.payments.waiting') }}</p>
    </div>

    @foreach (['success' => 'ok', 'tng-status' => 'ok', 'error' => 'bad', 'tng-error' => 'bad'] as $key => $tone)
        @if (session($key))
            <p class="msp-pq-flash is-{{ $tone }}" role="status">{{ session($key) }}</p>
        @endif
    @endforeach
    @if ($errors->any())
        <p class="msp-pq-flash is-bad" role="alert">{{ $errors->first() }}</p>
    @endif

    @if (! $o)
        <section class="msp-orders-card msp-pq-done">
            <h2>{{ trans('msp-admin-theme::app.payments.all-done') }}</h2>
            <p>{{ trans('msp-admin-theme::app.payments.all-done-sub') }}</p>
        </section>
    @else
        <div class="msp-pq-layout">
            <nav class="msp-orders-card msp-pq-list" aria-label="{{ trans('msp-admin-theme::app.payments.list') }}">
                @foreach ($pq['orders'] as $order)
                    <a href="{{ route('admin.msp_studio.payments', ['order' => $order->id]) }}" @class(['is-on' => $order->id === $o->id]) data-queue-order="{{ $order->id }}" @if ($order->id === $o->id) aria-current="true" @endif>
                        <span><b>#{{ $order->increment_id }}</b><small>{{ $pq['methods'][$order->payment?->method] ?? $order->payment?->method }} · {{ trans('msp-admin-theme::app.payments.waited', ['time' => $waited($order)]) }}</small></span>
                        <span class="msp-pq-amount">{{ core()->formatBasePrice((float) $order->base_grand_total) }}</span>
                    </a>
                @endforeach
            </nav>

            <section class="msp-orders-card msp-pq-current" data-current="{{ $o->id }}">
                <div class="msp-pq-look">
                    <span>{{ trans('msp-admin-theme::app.payments.look-for') }}</span>
                    <strong data-amount>{{ $amount }}</strong>
                    @if ($isTng)
                        <small>{{ trans('msp-admin-theme::app.payments.exact') }}</small>
                    @endif
                </div>
                <dl class="msp-pq-facts">
                    <div><dt>{{ trans('msp-admin-theme::app.payments.reference') }}</dt><dd><a href="{{ route('admin.sales.orders.view', ['id' => $o->id, 'queue' => 'to_verify']) }}">#{{ $o->increment_id }}</a></dd></div>
                    <div><dt>{{ trans('msp-admin-theme::app.payments.method') }}</dt><dd>{{ $pq['methods'][$method] ?? $method }}</dd></div>
                    <div><dt>{{ trans('msp-admin-theme::app.payments.customer') }}</dt><dd>{{ trim($o->customer_first_name.' '.$o->customer_last_name) }}@if ($address?->phone) · {{ $address->phone }}@endif</dd></div>
                    <div><dt>{{ trans('msp-admin-theme::app.payments.placed') }}</dt><dd>{{ core()->formatDate($o->created_at, 'j M Y, H:i') }}</dd></div>
                </dl>

                <div class="msp-pq-slip">
                    <h2>{{ trans('msp-admin-theme::app.payments.slip') }}</h2>
                    @if ($receipt)
                        @if ($isImage)
                            <a href="{{ route('admin.sales.receipts.view', $receipt->id) }}" target="_blank" rel="noopener"><img src="{{ route('admin.sales.receipts.view', $receipt->id) }}" alt="{{ trans('msp-admin-theme::app.payments.slip-alt', ['order' => $o->increment_id]) }}" data-slip></a>
                        @else
                            <a class="msp-orders-btn" href="{{ route('admin.sales.receipts.view', $receipt->id) }}" target="_blank" rel="noopener" data-slip>{{ trans('msp-admin-theme::app.payments.open-slip') }}</a>
                        @endif
                        <p class="msp-pq-note">{{ trans('msp-admin-theme::app.order.verify.slip-status.'.$receipt->status) }}</p>
                    @elseif ($isTng)
                        <p class="msp-pq-note">{{ trans('msp-admin-theme::app.payments.tng-note') }}</p>
                        @if ($pq['tngReport'])
                            <p class="msp-pq-note" data-tng-report><strong>{{ trans('msp-admin-theme::app.payments.tng-reported', ['time' => $pq['tngReport']->created_at?->diffForHumans()]) }}</strong><br>{{ trim($pq['tngReport']->title.' '.$pq['tngReport']->text) }}</p>
                        @endif
                    @else
                        <p class="msp-pq-note">{{ trans('msp-admin-theme::app.payments.no-slip') }}</p>
                    @endif
                </div>

                <div class="msp-pq-actions">
                    @if ($receipt && $receipt->status === 'pending')
                        <form method="post" action="{{ route('admin.sales.receipts.approve', $receipt->id) }}">
                            @csrf
                            <input type="hidden" name="pack_next" value="1">
                            <button type="submit" class="msp-orders-btn is-gold" data-approve>✓ {{ trans('msp-admin-theme::app.payments.found') }}</button>
                        </form>
                    @elseif ($isTng && $pq['tngAmount'] && $pq['can']['tng'])
                        <form method="post" action="{{ route('admin.seller_workspace.tng_payments.confirm', $o->id) }}">
                            @csrf
                            <input type="hidden" name="expected_status" value="{{ $pq['stage'] }}">
                            <input type="hidden" name="amount" value="{{ $pq['tngAmount'] }}">
                            <input type="hidden" name="return_payments" value="1">
                            <button type="submit" class="msp-orders-btn is-gold" data-approve>✓ {{ trans('msp-admin-theme::app.payments.found') }}</button>
                        </form>
                    @endif

                    <details class="msp-pq-problem">
                        <summary>✕ {{ trans('msp-admin-theme::app.payments.problem') }}</summary>
                        <div>
                            @if ($pq['remind'])
                                <a class="msp-orders-btn" href="{{ $pq['remind'] }}" target="_blank" rel="noopener" data-remind>{{ trans('msp-admin-theme::app.payments.remind') }}</a>
                            @endif
                            @if ($receipt && $receipt->status === 'pending')
                                @foreach (['wrong-amount', 'not-found'] as $reason)
                                    <form method="post" action="{{ route('admin.sales.receipts.reject', $receipt->id) }}">
                                        @csrf
                                        <input type="hidden" name="notes" value="{{ trans('msp-admin-theme::app.payments.notes.'.$reason) }}">
                                        <button type="submit" class="msp-orders-btn" data-reject="{{ $reason }}">{{ trans('msp-admin-theme::app.payments.reasons.'.$reason) }}</button>
                                    </form>
                                @endforeach
                            @endif
                            <a class="msp-orders-btn" href="{{ route('admin.sales.orders.view', ['id' => $o->id, 'queue' => 'to_verify']) }}">{{ trans('msp-admin-theme::app.payments.open-order') }}</a>
                        </div>
                    </details>

                    @if ($pq['skip'])
                        <a class="msp-orders-reset" href="{{ route('admin.msp_studio.payments', ['order' => $pq['skip']]) }}" data-skip>{{ trans('msp-admin-theme::app.payments.skip') }}</a>
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>
