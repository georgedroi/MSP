@include('msp-admin-theme::orders-styles')

@php
    $filters = array_filter(['search' => $search, 'payment' => $payment ?? null, 'period' => $period ?? null]);
    $bulk = $studioOrders['canGenerate'] || $studioOrders['canPrint'];
@endphp

<div class="msp-orders">
    <div class="msp-orders-head">
        <div>
            <h1 class="msp-orders-title">{{ trans('msp-admin-theme::app.orders.title') }}</h1>
            <p class="msp-orders-sub">{{ trans('msp-admin-theme::app.orders.subtitle') }}</p>
        </div>
        @if ($queue === 'to_verify' && $queues['to_verify'] && bouncer()->hasPermission('sales.orders.workflow'))
            <a class="msp-orders-btn is-gold" href="{{ route('admin.msp_studio.payments') }}" data-msp-payment-queue>{{ trans('msp-admin-theme::app.payments.start') }}</a>
        @endif
    </div>

    <nav class="msp-orders-tabs" data-msw-live="tabs" aria-label="{{ trans('msp-admin-theme::app.orders.tabs-label') }}">
        @foreach ($studioOrders['tabs'] as $tab)
            <a @class(['is-on' => $queue === $tab]) href="{{ route('admin.seller_workspace.orders', array_filter(['queue' => $tab] + $filters)) }}" @if ($queue === $tab) aria-current="page" @endif data-tab="{{ $tab ?? 'all' }}">
                {{ trans('msp-admin-theme::app.orders.tabs.'.($tab ?? 'all')) }}
                @if ($tab && $queues[$tab])
                    <span class="msp-orders-count">{{ number_format($queues[$tab]) }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <section class="msp-orders-card">
        <form class="msp-orders-filters" method="get" action="{{ route('admin.seller_workspace.orders') }}">
            @if ($queue)
                <input type="hidden" name="queue" value="{{ $queue }}">
            @endif
            @if ($workflow)
                <input type="hidden" name="workflow" value="{{ $workflow }}">
            @endif
            <label class="msp-orders-search">
                <span class="msw-hidden">{{ trans('msp-admin-theme::app.orders.search-label') }}</span>
                @include('manpleasure-admin::seller-workspace.icon', ['name' => 'search'])
                <input type="search" name="search" value="{{ $search }}" maxlength="255" placeholder="{{ trans('msp-admin-theme::app.orders.search-placeholder') }}">
            </label>
            <label>
                <span class="msw-hidden">{{ trans('msp-admin-theme::app.orders.payment-label') }}</span>
                <select name="payment">
                    <option value="">{{ trans('msp-admin-theme::app.orders.payment-all') }}</option>
                    @foreach ($paymentMethods ?? [] as $code => $title)
                        <option value="{{ $code }}" @selected(($payment ?? null) === $code)>{{ $title }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="msw-hidden">{{ trans('msp-admin-theme::app.orders.period-label') }}</span>
                <select name="period">
                    @foreach (['' => 'all', 'today' => 'today', '7d' => '7d', '30d' => '30d'] as $value => $key)
                        <option value="{{ $value }}" @selected(($period ?? '') === $value)>{{ trans('msp-admin-theme::app.orders.periods.'.$key) }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="msp-orders-btn">{{ trans('msp-admin-theme::app.orders.filter') }}</button>
            @if ($filters)
                <a class="msp-orders-reset" href="{{ route('admin.seller_workspace.orders', array_filter(['queue' => $queue])) }}">{{ trans('msp-admin-theme::app.orders.clear-filters') }}</a>
            @endif
        </form>

        <form id="msp-orders-bulk" method="post" action="{{ route('admin.seller_workspace.to_ship.generate') }}" data-msp-bulk data-labels-url="{{ route('admin.msp_studio.orders.labels') }}" data-packing-url="{{ route('admin.msp_studio.orders.packing_list') }}">
            @csrf
            @if ($bulk)
                <div class="msp-orders-bulkbar" data-msp-bulkbar hidden>
                    <strong data-msp-selected data-template="{{ trans('msp-admin-theme::app.orders.selected', ['count' => '__COUNT__']) }}"></strong>
                    <span class="msp-orders-spacer"></span>
                    @if ($studioOrders['canGenerate'])
                        <button type="submit" class="msp-orders-btn is-gold" onclick="return confirm(this.dataset.confirm)" data-confirm="{{ trans('msp-admin-theme::app.orders.generate-confirm') }}">{{ trans('msp-admin-theme::app.orders.generate') }}</button>
                    @endif
                    @if ($studioOrders['canPrint'])
                        <button type="button" class="msp-orders-btn is-light" data-msp-print-packing>{{ trans('msp-admin-theme::app.order.pack.print-list') }}</button>
                        <button type="button" class="msp-orders-btn is-light" data-msp-print>{{ trans('msp-admin-theme::app.orders.print') }}</button>
                    @endif
                    <button type="button" class="msp-orders-btn is-ghost" data-msp-clear>{{ trans('msp-admin-theme::app.orders.clear') }}</button>
                </div>
            @endif

            <div class="msp-orders-table-wrap">
                <table class="msp-orders-table">
                    <thead>
                        <tr>
                            @if ($bulk)
                                <th class="msp-orders-check"><input type="checkbox" data-msp-select-all aria-label="{{ trans('msp-admin-theme::app.orders.select-all') }}"></th>
                            @endif
                            <th>{{ trans('msp-admin-theme::app.orders.columns.order') }}</th>
                            <th>{{ trans('msp-admin-theme::app.orders.columns.customer') }}</th>
                            <th>{{ trans('msp-admin-theme::app.orders.columns.total') }}</th>
                            <th>{{ trans('msp-admin-theme::app.orders.columns.payment') }}</th>
                            <th>{{ trans('msp-admin-theme::app.orders.columns.status') }}</th>
                            <th><span class="msw-hidden">{{ trans('msp-admin-theme::app.orders.columns.action') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $order)
                            @php
                                $stage = $order->workspace_status;
                                $action = $queue === 'returns' ? 'review' : (\MSP\AdminTheme\Http\ViewComposers\OrdersComposer::ACTIONS[$stage] ?? 'view');
                                $remind = $action === 'remind' ? \App\Support\WhatsAppMessage::linkFor($order, \App\Support\WhatsAppMessage::RECEIVED) : null;
                                $action = match (true) {
                                    $action === 'remind' && ! $remind => 'view',
                                    $action === 'mark-shipped' && ($order->shipments->isEmpty() || ! $studioOrders['canPrint']) => 'pack',
                                    default => $action,
                                };
                                $label = \MSP\AdminTheme\Http\ViewComposers\OrdersComposer::LABELS[$stage] ?? null;
                                $address = $order->addresses->firstWhere('address_type', \Webkul\Sales\Models\OrderAddress::ADDRESS_TYPE_SHIPPING);
                                $url = $studioOrders['canView'] ? route('admin.sales.orders.view', [$order->id] + ($queue ? ['queue' => $queue] : [])) : null;
                                $actionUrl = $studioOrders['tngVerify'][$order->id] ?? $url;
                            @endphp
                            <tr data-order="{{ $order->increment_id }}">
                                @if ($bulk)
                                    <td class="msp-orders-check"><input type="checkbox" name="order_ids[]" value="{{ $order->id }}" data-msp-select aria-label="{{ trans('msp-admin-theme::app.orders.select-order', ['order' => $order->increment_id]) }}"></td>
                                @endif
                                <td class="msp-orders-c-order">
                                    @if ($url)
                                        <a class="msp-orders-no" href="{{ $url }}">#{{ $order->increment_id }}</a>
                                    @else
                                        <strong class="msp-orders-no">#{{ $order->increment_id }}</strong>
                                    @endif
                                    <small>{{ core()->formatDate($order->created_at, 'd M Y, H:i') }} · {{ trans_choice('msp-admin-theme::app.orders.items', (int) $order->total_qty_ordered, ['count' => (int) $order->total_qty_ordered]) }}</small>
                                </td>
                                <td class="msp-orders-c-customer">{{ trim($order->customer_first_name.' '.$order->customer_last_name) }}<small>{{ $address?->city }}</small></td>
                                <td class="msp-orders-total msp-orders-c-total">{{ core()->formatBasePrice($order->base_grand_total) }}</td>
                                <td class="msp-orders-c-payment">{{ $order->payment?->method_title ?: ($paymentMethods[$order->payment?->method] ?? $order->payment?->method) }}</td>
                                <td class="msp-orders-c-status"><span class="msp-orders-pill is-{{ \MSP\AdminTheme\Http\ViewComposers\OrdersComposer::TONES[$stage] ?? 'neutral' }}" data-stage="{{ $stage }}">{{ $label ? trans('msp-admin-theme::app.orders.status.'.$label) : trans('admin::order-status.'.$stage) }}</span></td>
                                <td class="msp-orders-action">
                                    @if ($action === 'remind')
                                        <a class="msp-orders-btn is-dark" href="{{ $remind }}" target="_blank" rel="noopener noreferrer" data-action="remind">{{ trans('msp-admin-theme::app.orders.actions.remind') }}</a>
                                    @elseif ($action === 'mark-shipped')
                                        <button type="submit" class="msp-orders-btn is-dark" form="msp-ship-{{ $order->id }}" data-action="mark-shipped">{{ trans('msp-admin-theme::app.orders.actions.mark-shipped') }}</button>
                                        @php $handovers[] = $order @endphp
                                    @elseif ($actionUrl)
                                        <a @class(['msp-orders-btn', 'is-dark' => $action !== 'view', 'is-light' => $action === 'view']) href="{{ $actionUrl }}" data-action="{{ $action }}">{{ trans('msp-admin-theme::app.orders.actions.'.$action) }}</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="msp-orders-empty" colspan="{{ $bulk ? 7 : 6 }}">{{ trans('msp-admin-theme::app.orders.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        @foreach ($handovers ?? [] as $order)
            <form id="msp-ship-{{ $order->id }}" method="post" action="{{ route('admin.sales.orders.workflow.update', $order->id) }}" hidden>
                @csrf
                <input type="hidden" name="workflow_status" value="handed_to_courier">
                <input type="hidden" name="expected_status" value="{{ $order->workspace_status }}">
                <input type="hidden" name="return_list" value="1">
            </form>
        @endforeach

        <div class="msp-orders-foot">
            <span>{{ trans('msp-admin-theme::app.orders.showing', ['from' => $rows->firstItem() ?? 0, 'to' => $rows->lastItem() ?? 0, 'total' => $rows->total()]) }}</span>
            <span class="msp-orders-pages">
                <a @if ($rows->previousPageUrl()) href="{{ $rows->previousPageUrl() }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.orders.previous') }}">‹</a>
                <a @if ($rows->nextPageUrl()) href="{{ $rows->nextPageUrl() }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.orders.next') }}">›</a>
            </span>
        </div>
    </section>
</div>

<script>
    (function () {
        const form = document.querySelector('[data-msp-bulk]');
        const bar = document.querySelector('[data-msp-bulkbar]');

        if (! form || ! bar) {
            return;
        }

        const boxes = () => Array.from(form.querySelectorAll('[data-msp-select]'));
        const chosen = () => boxes().filter((box) => box.checked);
        const all = form.querySelector('[data-msp-select-all]');
        const label = bar.querySelector('[data-msp-selected]');

        const refresh = () => {
            const count = chosen().length;

            bar.hidden = count === 0;
            label.textContent = label.dataset.template.replace('__COUNT__', count);
            boxes().forEach((box) => box.closest('tr').classList.toggle('is-picked', box.checked));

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
