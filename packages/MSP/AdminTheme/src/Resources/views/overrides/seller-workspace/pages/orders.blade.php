@include('msp-admin-theme::orders-styles')

@php
    $filters = array_filter(['search' => $search, 'payment' => $payment ?? null, 'period' => $period ?? null, 'buyer' => $buyer ?? null]);
    $bulk = $studioOrders['canGenerate'] || $studioOrders['canPrint'];
    $here = array_filter(['queue' => $queue, 'workflow' => $workflow, 'search' => $search, 'period' => $period ?? null, 'age' => $age ?? null, 'buyer' => $buyer ?? null]);
    $kpis = [
        'to_verify' => 'is-bad',
        'to_ship' => 'is-warn',
        'failed_delivery' => 'is-bad',
        'returns' => 'is-warn',
    ];
@endphp

<div class="msp-orders-split">
<div class="msp-orders">
    <div class="msp-orders-title-panel">
        <nav class="msp-orders-crumbs" aria-label="{{ trans('msp-admin-theme::app.orders.breadcrumb') }}">
            <a href="{{ route('admin.seller_workspace.home') }}">{{ trans('msp-admin-theme::app.orders.home') }}</a>
            <span aria-hidden="true">›</span>
            <span aria-current="page">{{ trans('msp-admin-theme::app.orders.title') }}</span>
        </nav>

        <div class="msp-orders-title-area">
            <h1 class="msp-orders-title">{{ trans('msp-admin-theme::app.orders.title') }}</h1>

            <div class="msp-orders-action-area">
                <div class="msp-orders-kpi" data-msw-live="kpis">
                    @foreach ($kpis as $key => $tone)
                        <a class="msp-orders-kpi-box" href="{{ route('admin.seller_workspace.orders', ['queue' => $key]) }}" data-kpi="{{ $key }}">
                            <span class="msp-orders-kpi-label">{{ trans('msp-admin-theme::app.orders.tabs.'.$key) }}</span>
                            <span @class(['msp-orders-kpi-value', $tone => ($queues[$key] ?? 0) > 0])>{{ number_format($queues[$key] ?? 0) }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="msp-orders-kpi msp-orders-kpi-note">
                    <span>{{ trans('msp-admin-theme::app.orders.logistics-note') }}</span>
                </div>
            </div>
        </div>
    </div>

    @foreach (['success' => 'status', 'error' => 'alert'] as $key => $role)
        @if (session($key))
            <p @class(['msp-ship-flash', 'is-error' => $key === 'error']) role="{{ $role }}" data-msp-flash="{{ $key }}">{{ session($key) }}</p>
        @endif
    @endforeach

    @if ($queues['to_verify'] ?? 0)
        <div class="msp-orders-notice" role="status" data-msp-notice>
            <span class="msp-orders-notice-icon" aria-hidden="true">i</span>
            <span>
                <a href="{{ route('admin.seller_workspace.orders', ['queue' => 'to_verify']) }}">{{ number_format($queues['to_verify']) }}</a>
                {{ trans_choice('msp-admin-theme::app.orders.notice-verify', $queues['to_verify']) }}
            </span>
            <button type="button" class="msp-orders-notice-close" data-msp-notice-close aria-label="{{ trans('msp-admin-theme::app.orders.dismiss') }}">×</button>
        </div>
    @endif

    @if ($buyerSummary ?? null)
        <section class="msp-orders-history" data-msp-history>
            <span class="msp-orders-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($buyerSummary['name'] ?: '?', 0, 1)) }}</span>
            <div>
                <h2>{{ trans('msp-admin-theme::app.orders.history.title', ['name' => $buyerSummary['name']]) }}</h2>
                <p>{{ trans('msp-admin-theme::app.orders.history.summary', ['count' => number_format($buyerSummary['orders']), 'amount' => core()->formatBasePrice($buyerSummary['paid'])]) }}</p>
            </div>
            <a class="msp-orders-btn is-light" href="{{ route('admin.seller_workspace.orders') }}">{{ trans('msp-admin-theme::app.orders.history.back') }}</a>
        </section>
    @endif

    <nav class="msp-orders-tabs" data-msw-live="tabs" aria-label="{{ trans('msp-admin-theme::app.orders.tabs-label') }}">
        @foreach ($studioOrders['tabs'] as $tab)
            <a @class(['is-on' => $queue === $tab]) href="{{ route('admin.seller_workspace.orders', array_filter(['queue' => $tab] + $filters)) }}" @if ($queue === $tab) aria-current="page" @endif data-tab="{{ $tab ?? 'all' }}">
                {{ trans('msp-admin-theme::app.orders.tabs.'.($tab ?? 'all')) }}
                @if ($tab && $queues[$tab])
                    <span class="msp-orders-count">{{ number_format($queues[$tab]) }}</span>
                @endif
                @if ($tab === 'void' && $studioOrders['refundsDue'])
                    <span class="msp-refund-due" data-refunds-due>{{ trans('admin::order-status.refund-due', ['amount' => number_format($studioOrders['refundsDue'])]) }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <form class="msp-orders-filters" method="get" action="{{ route('admin.seller_workspace.orders') }}">
        @if ($queue)
            <input type="hidden" name="queue" value="{{ $queue }}">
        @endif
        @if ($workflow)
            <input type="hidden" name="workflow" value="{{ $workflow }}">
        @endif
        @if ($payment ?? null)
            <input type="hidden" name="payment" value="{{ $payment }}">
        @endif
        @if ($buyer ?? null)
            <input type="hidden" name="buyer" value="{{ $buyer }}">
        @endif
        @if ($age ?? null)
            <input type="hidden" name="age" value="{{ $age }}">
        @endif

        @if ($queue === 'awaiting_payment')
            <div class="msp-orders-chip-row">
                <span class="msp-orders-chip-label">{{ trans('msp-admin-theme::app.orders.age-label') }}</span>
                <div class="msp-orders-chips">
                    <a @class(['msp-orders-chip', 'is-on' => ! ($age ?? null)]) href="{{ route('admin.seller_workspace.orders', array_diff_key($here, ['age' => true]) + array_filter(['payment' => $payment ?? null])) }}" @if (! ($age ?? null)) aria-current="true" @endif>{{ trans('msp-admin-theme::app.orders.tabs.all') }}</a>
                    @foreach (\App\Support\UnpaidOrderStatus::AGES as $unpaidAge)
                        <a @class(['msp-orders-chip', 'is-on' => ($age ?? null) === $unpaidAge]) href="{{ route('admin.seller_workspace.orders', ['age' => $unpaidAge] + array_diff_key($here, ['queue' => true]) + array_filter(['payment' => $payment ?? null])) }}" @if (($age ?? null) === $unpaidAge) aria-current="true" @endif data-age="{{ $unpaidAge }}">{{ trans('admin::order-status.'.$unpaidAge) }}</a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="msp-orders-chip-row">
            <span class="msp-orders-chip-label">{{ trans('msp-admin-theme::app.orders.payment-label') }}</span>
            <div class="msp-orders-chips">
                <a @class(['msp-orders-chip', 'is-on' => ! ($payment ?? null)]) href="{{ route('admin.seller_workspace.orders', $here) }}" @if (! ($payment ?? null)) aria-current="true" @endif>{{ trans('msp-admin-theme::app.orders.tabs.all') }}</a>
                @foreach ($paymentMethods ?? [] as $code => $title)
                    <a @class(['msp-orders-chip', 'is-on' => ($payment ?? null) === $code]) href="{{ route('admin.seller_workspace.orders', $here + ['payment' => $code]) }}" @if (($payment ?? null) === $code) aria-current="true" @endif data-payment="{{ $code }}">{{ $title }}</a>
                @endforeach
            </div>
        </div>

        <div class="msp-orders-fields">
            <label class="msp-orders-field msp-orders-search">
                <span class="msp-orders-field-label">{{ trans('msp-admin-theme::app.orders.search-label') }}</span>
                <input type="search" name="search" value="{{ $search }}" maxlength="255" placeholder="{{ trans('msp-admin-theme::app.orders.search-placeholder') }}">
                <button type="submit" class="msp-orders-search-go" aria-label="{{ trans('msp-admin-theme::app.orders.filter') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'search'])</button>
            </label>
            <label class="msp-orders-field">
                <span class="msp-orders-field-label">{{ trans('msp-admin-theme::app.orders.period-label') }}</span>
                <select name="period" onchange="this.form.submit()">
                    @foreach (['' => 'all', 'today' => 'today', '7d' => '7d', '30d' => '30d'] as $value => $key)
                        <option value="{{ $value }}" @selected(($period ?? '') === $value)>{{ trans('msp-admin-theme::app.orders.periods.'.$key) }}</option>
                    @endforeach
                </select>
            </label>
            @if ($filters || ($age ?? null))
                <a class="msp-orders-reset" href="{{ route('admin.seller_workspace.orders', array_filter(['queue' => $queue])) }}">{{ trans('msp-admin-theme::app.orders.clear-filters') }}</a>
            @endif
        </div>
    </form>

    <form id="msp-orders-bulk" class="msp-orders-list" method="post" action="{{ route('admin.seller_workspace.to_ship.generate') }}" data-msp-bulk data-labels-url="{{ route('admin.msp_studio.orders.labels') }}" data-packing-url="{{ route('admin.msp_studio.orders.packing_list') }}">
        @csrf

        <div class="msp-orders-toolbar" data-msp-bulkbar>
            <div class="msp-orders-toolbar-head">
                @if ($bulk)
                    <span class="msp-orders-check"><input type="checkbox" data-msp-select-all aria-label="{{ trans('msp-admin-theme::app.orders.select-all') }}"></span>
                @endif
                <span class="msp-orders-indicator">{{ trans('msp-admin-theme::app.orders.page-indicator', ['page' => $rows->currentPage(), 'from' => $rows->firstItem() ?? 0, 'to' => $rows->lastItem() ?? 0, 'total' => $rows->total()]) }}</span>
                @if ($bulk)
                    <strong class="msp-orders-selected" data-msp-selected data-template="{{ trans('msp-admin-theme::app.orders.selected', ['count' => '__COUNT__']) }}"></strong>
                @endif
            </div>
            @if ($bulk)
                <div class="msp-orders-toolbar-actions">
                    @if ($studioOrders['canPrint'])
                        <button type="button" disabled class="msp-orders-btn is-light" data-msp-print title="{{ trans('msp-admin-theme::app.orders.print') }}" aria-label="{{ trans('msp-admin-theme::app.orders.print') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.labels') }}</button>
                        <button type="button" disabled class="msp-orders-btn is-light" data-msp-print-packing title="{{ trans('msp-admin-theme::app.order.pack.print-list') }}" aria-label="{{ trans('msp-admin-theme::app.order.pack.print-list') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.list') }}</button>
                    @endif
                    @if ($studioOrders['canGenerate'])
                        <button type="submit" disabled class="msp-orders-btn is-gold" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ trans('msp-admin-theme::app.orders.generate-confirm') }}">{{ trans('msp-admin-theme::app.orders.generate') }}</button>
                    @endif
                    <button type="button" disabled class="msp-orders-btn is-ghost" data-msp-clear>{{ trans('msp-admin-theme::app.orders.clear') }}</button>
                </div>
            @endif
        </div>

        <div class="msp-orders-header" aria-hidden="true">
            @if ($bulk)
                <span class="msp-orders-check"></span>
            @endif
            <div class="msp-orders-grid">
                <span>{{ trans('msp-admin-theme::app.orders.heads.product') }}</span>
                <span>{{ trans('msp-admin-theme::app.orders.heads.amount') }}</span>
                <span>{{ trans('msp-admin-theme::app.orders.heads.delivery') }}</span>
                <span>{{ trans('msp-admin-theme::app.orders.heads.status') }}</span>
                <span>{{ trans('msp-admin-theme::app.orders.heads.actions') }}</span>
            </div>
        </div>

        <div class="msp-orders-body" data-msw-live="list">
            @forelse ($rows as $order)
                @php
                    $stage = $order->workspace_status;
                    $shown = \App\Support\UnpaidOrderStatus::key($order, $stage);
                    $action = $queue === 'returns' ? 'review' : (\MSP\AdminTheme\Http\ViewComposers\OrdersComposer::ACTIONS[$stage] ?? 'view');
                    $contact = $action === 'contact' ? \App\Support\WhatsAppMessage::format(\App\Support\WhatsAppMessage::phoneFor($order)) : null;
                    $action = match (true) {
                        $action === 'contact' && ! $contact => 'view',
                        $action === 'mark-shipped' && ($order->shipments->isEmpty() || ! $studioOrders['canPrint']) => 'ship',
                        default => $action,
                    };
                    $label = \MSP\AdminTheme\Http\ViewComposers\OrdersComposer::LABELS[$stage] ?? null;
                    $address = $order->addresses->firstWhere('address_type', \Webkul\Sales\Models\OrderAddress::ADDRESS_TYPE_SHIPPING);
                    $shipment = $order->shipments->first(fn ($shipment) => filled($shipment->track_number)) ?? $order->shipments->first();
                    $url = $studioOrders['canView'] ? route('admin.sales.orders.view', [$order->id] + ($queue ? ['queue' => $queue] : [])) : null;
                    $actionUrl = $studioOrders['tngVerify'][$order->id] ?? $url;
                    $awb = $studioOrders['awb'][$order->id] ?? null;
                    $canPrintOrder = $studioOrders['canPrint'] && $queue !== 'returns' && isset(\MSP\AdminTheme\Http\ViewComposers\OrdersComposer::ACTIONS[$stage]);
                    $refund = $studioOrders['refunds'][$order->id] ?? null;
                    $refundDue = $refund?->payback_status === \Webkul\Sales\Repositories\RefundRepository::PAYBACK_DUE;
                    $customer = trim($order->customer_first_name.' '.$order->customer_last_name);
                @endphp
                <article class="msp-orders-item" data-order="{{ $order->increment_id }}">
                    <header class="msp-orders-item-head">
                        @if ($bulk)
                            <span class="msp-orders-check"><input type="checkbox" name="order_ids[]" value="{{ $order->id }}" data-msp-select aria-label="{{ trans('msp-admin-theme::app.orders.select-order', ['order' => $order->increment_id]) }}"></span>
                        @endif
                        <div class="msp-orders-item-left">
                            <span class="msp-orders-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($customer ?: '?', 0, 1)) }}</span>
                            <a class="msp-orders-customer" data-msp-buyer-open="{{ route('admin.seller_workspace.buyer_orders', $order->id) }}" href="{{ route('admin.seller_workspace.orders', ['buyer' => $order->id]) }}" title="{{ trans('msp-admin-theme::app.orders.history.open', ['name' => $customer]) }}">{{ $customer ?: '—' }}</a>
                            <span class="msp-orders-muted">({{ trans_choice('msp-admin-theme::app.orders.items', (int) $order->total_qty_ordered, ['count' => (int) $order->total_qty_ordered]) }})</span>
                            @if ($order->coupon_code)
                                <span class="msp-orders-tag">{{ $order->coupon_code }}</span>
                            @endif
                        </div>
                        <div class="msp-orders-item-right">
                            <span>
                                <span class="msp-orders-muted">{{ trans('msp-admin-theme::app.orders.order-number') }}:</span>
                                @if ($url)
                                    <a class="msp-orders-no" href="{{ $url }}">#{{ $order->increment_id }}</a>
                                @else
                                    <strong class="msp-orders-no">#{{ $order->increment_id }}</strong>
                                @endif
                            </span>
                            <span><span class="msp-orders-muted">{{ trans('msp-admin-theme::app.orders.placed') }}:</span> {{ core()->formatDate($order->created_at, 'd M Y H:i') }}</span>
                        </div>
                    </header>

                    <div class="msp-orders-grid msp-orders-item-body">
                        <div class="msp-orders-c-product">
                            @foreach ($order->items as $item)
                                <div class="msp-orders-line">
                                    <span class="msp-orders-thumb">
                                        @if ($image = $item->product?->base_image_url)
                                            <img src="{{ $image }}" alt="" loading="lazy" width="60" height="60">
                                        @endif
                                    </span>
                                    <div class="msp-orders-line-text">
                                        <span class="msp-orders-line-name">{{ $item->name }}</span>
                                        <span class="msp-orders-muted">{{ trans('msp-admin-theme::app.orders.sku') }}: {{ $item->sku }}</span>
                                    </div>
                                    <div class="msp-orders-line-price">
                                        <span>{{ core()->formatBasePrice($item->base_price) }}</span>
                                        <span class="msp-orders-muted">× {{ (int) $item->qty_ordered }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="msp-orders-c-total">
                            <strong class="msp-orders-total">{{ core()->formatBasePrice($order->base_grand_total) }}</strong>
                            <span class="msp-orders-muted msp-orders-c-payment">{{ $order->payment?->method_title ?: ($paymentMethods[$order->payment?->method] ?? $order->payment?->method) }}</span>
                        </div>

                        <div class="msp-orders-c-delivery">
                            @if ($order->shipping_title)
                                <span>{{ str_contains($order->shipping_title, 'J&T') ? 'J&T' : $order->shipping_title }}</span>
                            @endif
                            @if ($address?->city)
                                <span class="msp-orders-muted">{{ $address->city }}</span>
                            @endif
                            <span @class(['msp-orders-awb', 'is-done' => (bool) $shipment?->track_number])>{{ $shipment?->track_number ? trans('msp-admin-theme::app.orders.awb').': '.$shipment->track_number : trans('msp-admin-theme::app.orders.no-awb') }}</span>
                        </div>

                        <div class="msp-orders-c-status">
                            @if (in_array($shown, \App\Support\UnpaidOrderStatus::AGES, true))
                                <span class="msp-orders-pill is-{{ \App\Support\UnpaidOrderStatus::TONES[$shown] }}" data-stage="{{ $stage }}" data-unpaid-age="{{ $shown }}" title="{{ trans('admin::order-status.'.$shown) }}">{{ trans('msp-admin-theme::app.orders.tabs.awaiting_payment') }}</span>
                            @else
                                <span class="msp-orders-pill is-{{ \App\Support\UnpaidOrderStatus::TONES[$shown] ?? \MSP\AdminTheme\Http\ViewComposers\OrdersComposer::TONES[$shown] ?? 'neutral' }}" data-stage="{{ $stage }}">{{ $label ? trans('msp-admin-theme::app.orders.status.'.$label) : trans('admin::order-status.'.$shown) }}</span>
                            @endif
                            @if ($refundDue)
                                <span class="msp-refund-due" data-refund="due">{{ trans('admin::order-status.refund-due', ['amount' => core()->formatBasePrice($refund->base_grand_total)]) }}</span>
                            @elseif ($refund)
                                <span class="msp-orders-muted msp-refund-done" data-refund="sent">{{ trans('admin::order-status.refund-sent-on', ['amount' => core()->formatBasePrice($refund->base_grand_total), 'date' => $refund->payback_date, 'reference' => $refund->payback_reference]) }}</span>
                            @endif
                            @if ($canPrintOrder)
                                <div class="msp-orders-prints">
                                    @if ($awb)
                                        <a href="{{ $awb }}" target="_blank" rel="noopener" data-print="awb" title="{{ trans('msp-admin-theme::app.order.shipped.print') }}" aria-label="{{ trans('msp-admin-theme::app.order.shipped.print') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.awb') }}</a>
                                    @else
                                        <button type="button" disabled title="{{ trans('msp-admin-theme::app.orders.awb-first') }}" data-print="awb" aria-label="{{ trans('msp-admin-theme::app.order.shipped.print') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.awb') }}</button>
                                    @endif
                                    <a href="{{ route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]) }}" target="_blank" rel="noopener" data-print="pl" title="{{ trans('msp-admin-theme::app.orders.print-pl') }}" aria-label="{{ trans('msp-admin-theme::app.orders.print-pl') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.pl') }}</a>
                                </div>
                            @endif
                        </div>

                        <div class="msp-orders-action">
                            @if ($action === 'contact')
                                <span class="msp-orders-contact" data-action="contact">WhatsApp<br><strong>{{ $contact }}</strong></span>
                            @elseif ($action === 'mark-shipped')
                                <button type="submit" class="msp-orders-btn is-dark" form="msp-ship-{{ $order->id }}" data-action="mark-shipped">{{ trans('msp-admin-theme::app.orders.actions.mark-shipped') }}</button>
                                @php $handovers[] = $order @endphp
                            @elseif ($action === 'packed' && $studioOrders['canPrint'])
                                @if ($stage === 'packing' && isset($studioOrders['awb'][$order->id]))
                                    <button type="submit" class="msp-orders-btn is-dark" form="msp-pack-{{ $order->id }}" data-action="packed">{{ trans('msp-admin-theme::app.orders.actions.packed') }}</button>
                                    @php $packs[] = $order @endphp
                                @else
                                    <button type="button" class="msp-orders-btn is-dark" disabled title="{{ trans('msp-admin-theme::app.orders.awb-first') }}" data-action="packed">{{ trans('msp-admin-theme::app.orders.actions.packed') }}</button>
                                @endif
                            @elseif ($actionUrl && ! in_array($action, ['view', 'packed'], true))
                                <a class="msp-orders-btn is-dark" href="{{ $actionUrl }}" data-action="{{ $action }}">{{ trans('msp-admin-theme::app.orders.actions.'.$action) }}</a>
                            @endif
                            @if ($refundDue && $studioOrders['canRefund'])
                                <details class="msp-orders-more" data-msp-more data-refund-form>
                                    <summary class="msp-orders-btn is-dark">{{ trans('admin::order-status.refund-sent') }}</summary>
                                    <div class="msp-orders-more-menu msp-refund-menu">
                                        @include('msp-admin-theme::orders.refund-fields', ['form' => 'msp-refund-'.$order->id])
                                    </div>
                                </details>
                                @php $paybacks[] = $order @endphp
                            @endif
                            @php
                                $parcelNo = $studioOrders['parcels'][$order->id] ?? null;
                                $rebookUrl = match (true) {
                                    (bool) $parcelNo => route('admin.seller_workspace.to_ship.parcels.action', [$parcelNo, 'rebook']),
                                    $action === 'packed' && ! $shipment => $url,
                                    default => null,
                                };
                                $more = match (true) {
                                    $queue === 'returns' => [],
                                    in_array($stage, ['awaiting_verification', 'payment_clarification'], true) => array_filter([
                                        'verify' => $studioOrders['canVerify'],
                                        'awb' => $studioOrders['canPrint'],
                                        'pl' => $studioOrders['canPrint'],
                                    ]),
                                    $stage === 'awaiting_payment' => array_filter([
                                        'verify' => $studioOrders['canVerify'],
                                        'awb' => $studioOrders['canPrint'],
                                        'pl' => $studioOrders['canPrint'],
                                        'cancel' => $studioOrders['canCancel'] && $order->canCancel(true),
                                    ]),
                                    $action === 'packed' || $stage === 'ready_to_ship' => array_filter([
                                        'awb' => $studioOrders['canPrint'],
                                        'pl' => $studioOrders['canPrint'],
                                        'awb-pl' => $studioOrders['canPrint'],
                                        'rebook' => $studioOrders['canBook'],
                                        'booking' => $studioOrders['canBook'],
                                        'void' => $studioOrders['canVoid'],
                                    ]),
                                    default => [],
                                };
                            @endphp
                            @if ($more)
                                <details class="msp-orders-more" data-msp-more>
                                    <summary class="msp-orders-btn is-light">{{ trans('msp-admin-theme::app.orders.actions.more') }}</summary>
                                    <div class="msp-orders-more-menu">
                                        @isset($more['verify'])
                                            <a href="{{ route('admin.seller_workspace.tng_payments') }}#unmatched" data-more="verify">{{ trans('msp-admin-theme::app.menu.links.verify-payments') }}</a>
                                        @endisset
                                        @isset($more['awb'])
                                            @if ($awb)
                                                <a href="{{ $awb }}" target="_blank" rel="noopener" data-more="awb" title="{{ trans('msp-admin-theme::app.order.shipped.print') }}" aria-label="{{ trans('msp-admin-theme::app.order.shipped.print') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.awb') }}</a>
                                            @else
                                                <button type="button" disabled title="{{ trans('msp-admin-theme::app.orders.awb-first') }}" data-more="awb" aria-label="{{ trans('msp-admin-theme::app.order.shipped.print') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.awb') }}</button>
                                            @endif
                                        @endisset
                                        @isset($more['pl'])
                                            <a href="{{ route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]) }}" target="_blank" rel="noopener" data-more="pl" title="{{ trans('msp-admin-theme::app.orders.print-pl') }}" aria-label="{{ trans('msp-admin-theme::app.orders.print-pl') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.pl') }}</a>
                                        @endisset
                                        @isset($more['awb-pl'])
                                            <button type="button" @if ($awb) data-msp-print-both data-awb="{{ $awb }}" data-pl="{{ route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]) }}" @else disabled title="{{ trans('msp-admin-theme::app.orders.awb-first') }}" @endif data-more="awb-pl" aria-label="{{ trans('msp-admin-theme::app.orders.print-both') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans('msp-admin-theme::app.orders.paper.both') }}</button>
                                        @endisset
                                        @isset($more['rebook'])
                                            @if ($rebookUrl)
                                                <a href="{{ $rebookUrl }}" data-more="rebook">{{ trans('admin::seller-workspace.manage-parcel.menu.rebook') }}</a>
                                            @else
                                                <button type="button" disabled title="{{ trans('admin::order-status.no-booking') }}" data-more="rebook">{{ trans('admin::seller-workspace.manage-parcel.menu.rebook') }}</button>
                                            @endif
                                        @endisset
                                        @isset($more['booking'])
                                            @if ($parcelNo)
                                                <a href="{{ route('admin.seller_workspace.to_ship.parcels.action', [$parcelNo, 'cancel']) }}" class="is-danger" data-more="booking">{{ trans('admin::order-status.cancel-booking') }}</a>
                                            @else
                                                <button type="button" disabled title="{{ trans('admin::order-status.no-booking') }}" data-more="booking">{{ trans('admin::order-status.cancel-booking') }}</button>
                                            @endif
                                        @endisset
                                        @isset($more['void'])
                                            <button type="submit" form="msp-void-{{ $order->id }}" class="is-danger" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ trans('admin::order-status.void-confirm', ['order' => $order->increment_id, 'amount' => core()->formatBasePrice($order->base_grand_total_invoiced - $order->base_grand_total_refunded)]) }}" data-more="void">{{ trans('admin::order-status.void-order') }}</button>
                                            @php $voids[] = $order @endphp
                                        @endisset
                                        @isset($more['cancel'])
                                            <button type="submit" form="msp-cancel-{{ $order->id }}" class="is-danger" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ trans('msp-admin-theme::app.orders.cancel-confirm', ['order' => $order->increment_id]) }}" data-more="cancel">{{ trans('msp-admin-theme::app.orders.actions.cancel') }}</button>
                                            @php $cancels[] = $order @endphp
                                        @endisset
                                    </div>
                                </details>
                            @elseif ($url)
                                <a class="msp-orders-btn is-light" href="{{ $url }}" @if ($action === 'view') data-action="view" @endif>{{ trans('msp-admin-theme::app.orders.actions.view') }}</a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <p class="msp-orders-empty">{{ trans('msp-admin-theme::app.orders.empty') }}</p>
            @endforelse
        </div>
    </form>

    <div data-msw-live="handovers">
        @foreach ($handovers ?? [] as $order)
            <form id="msp-ship-{{ $order->id }}" method="post" action="{{ route('admin.sales.orders.workflow.update', $order->id) }}" hidden>
                @csrf
                <input type="hidden" name="workflow_status" value="handed_to_courier">
                <input type="hidden" name="expected_status" value="{{ $order->workspace_status }}">
                <input type="hidden" name="return_list" value="1">
            </form>
        @endforeach
    </div>

    <div data-msw-live="packs">
        @foreach ($packs ?? [] as $order)
            <form id="msp-pack-{{ $order->id }}" method="post" action="{{ route('admin.sales.orders.workflow.update', $order->id) }}" hidden>
                @csrf
                <input type="hidden" name="workflow_status" value="ready_to_ship">
                <input type="hidden" name="expected_status" value="{{ $order->workspace_status }}">
                <input type="hidden" name="return_list" value="1">
            </form>
        @endforeach
    </div>

    <div data-msw-live="cancels">
        @foreach ($cancels ?? [] as $order)
            <form id="msp-cancel-{{ $order->id }}" method="post" action="{{ route('admin.sales.orders.void_unpaid', $order->id) }}" hidden>
                @csrf
            </form>
        @endforeach
    </div>

    <div data-msw-live="voids">
        @foreach ($voids ?? [] as $order)
            <form id="msp-void-{{ $order->id }}" method="post" action="{{ route('admin.sales.orders.void', $order->id) }}" hidden>
                @csrf
            </form>
        @endforeach
    </div>

    <div data-msw-live="paybacks">
        @foreach ($paybacks ?? [] as $order)
            <form id="msp-refund-{{ $order->id }}" method="post" action="{{ route('admin.sales.orders.refund_sent', $order->id) }}" hidden>
                @csrf
            </form>
        @endforeach
    </div>

    <nav class="msp-orders-foot" aria-label="{{ trans('msp-admin-theme::app.orders.pages') }}">
        <div class="msp-orders-pages">
            <a @if ($rows->previousPageUrl()) href="{{ $rows->previousPageUrl() }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.orders.previous') }}">‹</a>
            @foreach ($rows->getUrlRange(max(1, $rows->currentPage() - 2), min($rows->lastPage(), $rows->currentPage() + 2)) as $number => $link)
                <a @class(['is-on' => $number === $rows->currentPage()]) href="{{ $link }}" @if ($number === $rows->currentPage()) aria-current="page" @endif>{{ $number }}</a>
            @endforeach
            <a @if ($rows->nextPageUrl()) href="{{ $rows->nextPageUrl() }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.orders.next') }}">›</a>
        </div>
        <span>{{ trans('msp-admin-theme::app.orders.per-page', ['count' => $rows->perPage()]) }}</span>
    </nav>
</div>

<aside class="msp-buyer-panel" data-msp-buyer aria-label="{{ trans('msp-admin-theme::app.orders.columns.customer') }}" hidden>
    <button type="button" class="msp-buyer-close" data-msp-buyer-close aria-label="{{ trans('msp-admin-theme::app.orders.dismiss') }}">×</button>
    <div data-msp-buyer-body></div>
</aside>
</div>

<script>
    (function () {
        document.querySelector('[data-msp-notice-close]')?.addEventListener('click', (event) => {
            event.currentTarget.closest('[data-msp-notice]').hidden = true;
        });

        document.addEventListener('click', (event) => {
            const both = event.target.closest('[data-msp-print-both]');

            if (both) {
                window.open(both.dataset.pl, '_blank', 'noopener');
                window.open(both.dataset.awb, '_blank', 'noopener');
            }

            document.querySelectorAll('details[data-msp-more][open]').forEach((menu) => {
                if (! menu.contains(event.target)) {
                    menu.open = false;
                }
            });
        });

        const panel = document.querySelector('[data-msp-buyer]');
        const body = panel.querySelector('[data-msp-buyer-body]');
        let openedFrom = null;
        let request = 0;

        const closePanel = () => {
            request++;
            panel.hidden = true;
            document.querySelector('[data-msp-buyer-open="' + openedFrom + '"]')?.focus({ preventScroll: true });
        };

        document.addEventListener('click', async (event) => {
            const link = event.target.closest('[data-msp-buyer-open]');

            if (! link || event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }

            event.preventDefault();

            const current = ++request;

            openedFrom = link.dataset.mspBuyerOpen;
            panel.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(openedFrom, { credentials: 'same-origin', headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });

                if (! response.ok || response.redirected) {
                    throw new Error(response.status);
                }

                const html = await response.text();

                if (current !== request) {
                    return;
                }

                body.innerHTML = html;
                panel.hidden = false;
                panel.scrollTop = 0;
                panel.removeAttribute('aria-busy');
                body.querySelector('h2')?.focus({ preventScroll: true });
            } catch (error) {
                window.location.assign(link.href);
            }
        });

        panel.querySelector('[data-msp-buyer-close]').addEventListener('click', closePanel);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && ! panel.hidden) {
                closePanel();
            }
        });

        const form = document.querySelector('[data-msp-bulk]');
        const bar = document.querySelector('[data-msp-bulkbar]');

        if (! form || ! bar) {
            return;
        }

        const boxes = () => Array.from(form.querySelectorAll('[data-msp-select]'));
        const chosen = () => boxes().filter((box) => box.checked);
        const all = form.querySelector('[data-msp-select-all]');
        const label = bar.querySelector('[data-msp-selected]');
        const buttons = Array.from(bar.querySelectorAll('.msp-orders-toolbar-actions button'));

        const refresh = () => {
            const count = chosen().length;

            buttons.forEach((button) => { button.disabled = count === 0; });

            if (label) {
                label.textContent = count ? label.dataset.template.replace('__COUNT__', count) : '';
            }

            boxes().forEach((box) => box.closest('[data-order]').classList.toggle('is-picked', box.checked));

            if (all) {
                all.checked = count > 0 && count === boxes().length;
                all.indeterminate = count > 0 && count < boxes().length;
            }
        };

        form.addEventListener('change', (event) => {
            if (event.target === all) {
                boxes().forEach((box) => { box.checked = all.checked; });
            }

            refresh();
        });

        bar.querySelector('[data-msp-clear]')?.addEventListener('click', () => {
            boxes().forEach((box) => { box.checked = false; });
            refresh();
        });

        bar.querySelector('[data-msp-print]')?.addEventListener('click', () => {
            const query = chosen().map((box) => 'ids[]=' + encodeURIComponent(box.value)).join('&');

            window.open(form.dataset.labelsUrl + '?' + query, '_blank', 'noopener');
        });

        bar.querySelector('[data-msp-print-packing]')?.addEventListener('click', () => {
            const query = chosen().map((box) => 'ids[]=' + encodeURIComponent(box.value)).join('&');

            window.open(form.dataset.packingUrl + '?' + query, '_blank', 'noopener');
        });

        refresh();
    })();
</script>
