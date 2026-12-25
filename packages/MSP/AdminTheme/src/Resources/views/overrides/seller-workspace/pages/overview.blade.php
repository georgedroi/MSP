@include('msp-admin-theme::today-styles')

@php
    $tones = [
        'awaiting_payment' => 'gold', 'awaiting_verification' => 'gold', 'payment_clarification' => 'gold',
        'confirmed' => 'wine', 'packing' => 'wine', 'ready_to_ship' => 'wine',
        'delivered' => 'ok',
    ] + \App\Support\UnpaidOrderStatus::TONES;
@endphp

<div class="msp-today">
    <div class="msp-today-head">
        <div>
            <p class="msp-today-date">{{ $today['date'] }}</p>
            <h1 class="msp-today-title">{{ trans('msp-admin-theme::app.today.greeting.'.$today['greeting']) }}</h1>
        </div>
        @if ($today['addProduct'] || $today['newVoucher'])
            <div class="msp-today-actions">
                @if ($today['addProduct'])
                    <a class="msp-btn" href="{{ $today['addProduct'] }}">{{ trans('msp-admin-theme::app.today.add-product') }}</a>
                @endif
                @if ($today['newVoucher'])
                    <a class="msp-btn msp-btn-dark" href="{{ $today['newVoucher'] }}">{{ trans('msp-admin-theme::app.today.new-voucher') }}</a>
                @endif
            </div>
        @endif
    </div>

    @if ($today['tasks'])
        <section class="msp-today-section" aria-labelledby="msp-today-attention">
            <h2 id="msp-today-attention" class="msp-today-kicker">{{ trans('msp-admin-theme::app.today.attention') }}</h2>
            <div class="msp-today-tasks" data-msw-live="tasks">
                @foreach ($today['tasks'] as $task)
                    @isset ($task['ages'])
                        <div @class(['msp-today-task', 'msp-today-task-split', 'is-urgent' => $task['urgent'] && $task['count'] > 0]) data-task-card="{{ $task['key'] }}">
                            <a class="msp-today-task-main" href="{{ $task['url'] }}" data-task="{{ $task['key'] }}">
                                <span class="msp-today-task-label">{{ trans('msp-admin-theme::app.today.tasks.'.$task['key'].'.label') }}</span>
                                <span class="msp-today-task-count">{{ number_format($task['count']) }}</span>
                            </a>
                            <span class="msp-today-task-ages">
                                @foreach ($task['ages'] as $age => $shortlist)
                                    @if ($shortlist['url'])
                                        <a href="{{ $shortlist['url'] }}" data-age="{{ $age }}">{{ trans('admin::order-status.'.$age) }} <b>{{ number_format($shortlist['count']) }}</b></a>
                                    @else
                                        <span data-age="{{ $age }}">{{ trans('admin::order-status.'.$age) }} <b>{{ number_format($shortlist['count']) }}</b></span>
                                    @endif
                                @endforeach
                            </span>
                            @if ($task['count'])
                                <span class="msp-today-task-action">{{ trans('msp-admin-theme::app.today.tasks.'.$task['key'].'.action') }} →</span>
                            @endif
                        </div>
                    @else
                        <a @class(['msp-today-task', 'is-urgent' => $task['urgent'] && $task['count'] > 0]) href="{{ $task['url'] }}" data-task="{{ $task['key'] }}">
                            <span class="msp-today-task-label">{{ trans('msp-admin-theme::app.today.tasks.'.$task['key'].'.label') }}</span>
                            <span class="msp-today-task-count">{{ number_format($task['count']) }}</span>
                            <span class="msp-today-task-sub">{{ trans('msp-admin-theme::app.today.tasks.'.$task['key'].'.sub') }}</span>
                            @if ($task['count'])
                                <span class="msp-today-task-action">{{ trans('msp-admin-theme::app.today.tasks.'.$task['key'].'.action') }} →</span>
                            @endif
                        </a>
                    @endisset
                @endforeach
            </div>
        </section>
    @endif

    <div class="msp-today-row">
        @if ($today['sales'] !== null)
            <section class="msp-today-card msp-today-sales" aria-labelledby="msp-today-sales">
                <div class="msp-today-card-head">
                    <h2 id="msp-today-sales">{{ trans('msp-admin-theme::app.today.sales') }}</h2>
                    <nav class="msp-today-ranges" aria-label="{{ trans('msp-admin-theme::app.today.period') }}">
                        @foreach (array_keys(\MSP\AdminTheme\Http\ViewComposers\TodayComposer::RANGES) as $range)
                            <a @class(['is-on' => $range === $today['range']]) href="{{ request()->fullUrlWithQuery(['range' => $range]) }}" @if ($range === $today['range']) aria-current="true" @endif>{{ trans('msp-admin-theme::app.today.ranges.'.$range) }}</a>
                        @endforeach
                    </nav>
                </div>
                <div class="msp-today-figures" data-msw-live="figures">
                    <div><p>{{ trans('msp-admin-theme::app.today.figures.sales', ['period' => trans('msp-admin-theme::app.today.range-words.'.$today['range'])]) }}</p><strong data-figure="sales">{{ core()->formatBasePrice($today['sales']['sales']) }}</strong></div>
                    <div><p>{{ trans('msp-admin-theme::app.today.figures.orders') }}</p><strong data-figure="orders">{{ number_format($today['sales']['orders']) }}</strong></div>
                    <div><p>{{ trans('msp-admin-theme::app.today.figures.average') }}</p><strong data-figure="average">{{ core()->formatBasePrice($today['sales']['average']) }}</strong></div>
                    <div><p>{{ trans('msp-admin-theme::app.today.figures.customers') }}</p><strong data-figure="customers">{{ number_format($today['sales']['customers']) }}</strong></div>
                </div>
                <p class="msp-today-note">{{ trans('msp-admin-theme::app.today.paid-only') }}</p>
            </section>
        @endif

        @if ($recent !== null)
            <section class="msp-today-card msp-today-orders" aria-labelledby="msp-today-orders" data-msw-live="recent">
                <div class="msp-today-card-head">
                    <h2 id="msp-today-orders">{{ trans('msp-admin-theme::app.today.latest') }}</h2>
                    <a class="msp-today-link" href="{{ route($orderRoute) }}">{{ trans('msp-admin-theme::app.today.all-orders') }} →</a>
                </div>
                <div class="msp-today-list">
                    @forelse ($recent as $order)
                        @php $shown = \App\Support\UnpaidOrderStatus::key($order, $order->workspace_status) @endphp
                        <a class="msp-today-order" href="{{ $order->workspace_status === 'awaiting_verification' && in_array($order->payment?->method, \App\Repositories\TngPaymentAmountRepository::WALLET_METHODS, true) && bouncer()->hasPermission('sales.tng_payments') ? route('admin.seller_workspace.tng_payments') : (bouncer()->hasPermission('sales.orders.view') ? route('admin.sales.orders.view', $order->id) : route($orderRoute, ['search' => $order->increment_id])) }}" data-order="{{ $order->increment_id }}">
                            <span class="msp-today-order-no">#{{ $order->increment_id }}</span>
                            <span class="msp-today-order-name">{{ trim($order->customer_first_name.' '.$order->customer_last_name) }}</span>
                            <span class="msp-today-order-total">{{ core()->formatBasePrice($order->base_grand_total) }}</span>
                            <span class="msp-today-pill is-{{ $tones[$shown] ?? 'neutral' }}">{{ trans('admin::order-status.'.$shown) }}</span>
                        </a>
                    @empty
                        <p class="msp-today-empty msp-today-empty-row">{{ trans('msp-admin-theme::app.today.no-orders') }}</p>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
</div>
