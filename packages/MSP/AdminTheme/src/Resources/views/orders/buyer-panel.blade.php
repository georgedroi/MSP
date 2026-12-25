@php
    $composer = \MSP\AdminTheme\Http\ViewComposers\OrdersComposer::class;
    $canView = bouncer()->hasPermission('sales.orders.view');
@endphp

<h2 tabindex="-1">{{ trans('msp-admin-theme::app.orders.history.title', ['name' => $summary['name']]) }}</h2>
<p class="msp-orders-muted">{{ trans('msp-admin-theme::app.orders.history.summary', ['count' => number_format($summary['orders']), 'amount' => core()->formatBasePrice($summary['paid'])]) }}</p>

<ol class="msp-buyer-list">
    @foreach ($rows as $order)
        @php
            $stage = $order->workspace_status;
            $shown = \App\Support\UnpaidOrderStatus::key($order, $stage);
            $unpaid = in_array($shown, \App\Support\UnpaidOrderStatus::AGES, true);
            $label = $composer::LABELS[$stage] ?? null;
            $tone = \App\Support\UnpaidOrderStatus::TONES[$shown] ?? $composer::TONES[$shown] ?? 'neutral';
        @endphp
        <li @class(['is-current' => $order->id === $current]) data-history-order="{{ $order->increment_id }}" @if ($order->id === $current) aria-current="true" @endif>
            <div class="msp-buyer-row">
                @if ($canView)
                    <a class="msp-orders-no" href="{{ route('admin.sales.orders.view', $order->id) }}">#{{ $order->increment_id }}</a>
                @else
                    <strong class="msp-orders-no">#{{ $order->increment_id }}</strong>
                @endif
                <strong>{{ core()->formatBasePrice($order->base_grand_total) }}</strong>
            </div>
            <span class="msp-buyer-items">{{ $order->items->map(fn ($item) => $item->name.' × '.(int) $item->qty_ordered)->implode(', ') }}</span>
            <div class="msp-buyer-row msp-orders-c-status">
                <span class="msp-orders-muted">{{ core()->formatDate($order->created_at, 'd M Y H:i') }}</span>
                <span class="msp-orders-pill is-{{ $tone }}" data-stage="{{ $stage }}" @if ($unpaid) data-unpaid-age="{{ $shown }}" @endif>{{ match (true) {
                    $unpaid => trans('msp-admin-theme::app.orders.tabs.awaiting_payment'),
                    (bool) $label => trans('msp-admin-theme::app.orders.status.'.$label),
                    default => trans('admin::order-status.'.$shown),
                } }}</span>
            </div>
        </li>
    @endforeach
</ol>

@if ($rows->hasMorePages())
    <a class="msp-orders-btn is-light" href="{{ route('admin.seller_workspace.orders', ['buyer' => $current]) }}">{{ trans('msp-admin-theme::app.orders.history.open', ['name' => $summary['name']]) }}</a>
@endif
