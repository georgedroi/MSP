@include('msp-admin-theme::orders-styles')
@include('msp-admin-theme::returns-styles')

@php
    $text = fn (string $key, array $replace = []) => trans('admin::order-status.returns.'.$key, $replace);
    $money = fn ($amount) => core()->formatBasePrice((float) $amount);
    $closed = \Webkul\RMA\Repositories\RMARepository::CLOSED_STATUSES;
@endphp

<div class="msp-orders">
    <div>
        <h1 class="msp-orders-title">{{ $text('title') }}</h1>
        <p class="msp-orders-sub">{{ $text('subtitle') }}</p>
    </div>

    @foreach (['success' => 'status', 'error' => 'alert'] as $key => $role)
        @if (session($key))
            <p @class(['msp-ship-flash', 'is-error' => $key === 'error']) role="{{ $role }}">{{ session($key) }}</p>
        @endif
    @endforeach

    @if (isset($errors) && $errors->any())
        <p class="msp-ship-flash is-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <nav class="msp-orders-tabs" aria-label="{{ $text('title') }}">
        @foreach (['review', 'refund', 'done'] as $name)
            <a @class(['is-on' => $tab === $name]) href="{{ route('admin.seller_workspace.returns', ['tab' => $name]) }}" @if ($tab === $name) aria-current="page" @endif data-tab="{{ $name }}">
                {{ $text('tab-'.$name) }}
                @if ($studioReturns['counts'][$name] ?? 0)
                    <span class="msp-orders-count">{{ number_format($studioReturns['counts'][$name]) }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="msp-orders-body msp-return-list">
        @forelse ($rows as $row)
            @php
                $isRefund = $tab === 'refund';
                $order = $row->order;
                $refund = $isRefund ? $row : ($studioReturns['refunds'][$row->id] ?? null);
                $item = $isRefund ? null : $row->item;
                $amount = $isRefund ? $row->base_grand_total : ($refund?->base_grand_total ?? $studioReturns['amounts'][$row->id]);
                $shipping = $isRefund ? 0 : $studioReturns['shipping'][$row->id];
                $isOpen = ! $isRefund && ! in_array((int) $row->rma_status_id, $closed, true);
                $toReplace = $isOpen && $row->outcome === \Webkul\RMA\Repositories\RMARepository::OUTCOME_REPLACEMENT;
                $undecided = $isOpen && ! $row->outcome;
                $returnId = $isRefund ? $row->rma_id : $row->id;
            @endphp

            <article class="msp-orders-item" data-return="{{ $returnId ?: 'void' }}" data-order="{{ $order?->increment_id }}">
                <div class="msp-orders-item-head">
                    <div class="msp-orders-item-left">
                        <strong>{{ $returnId ? $text('request', ['id' => $returnId]) : $text('voided') }}</strong>
                        <span class="msp-orders-muted">{{ trim($order?->customer_first_name.' '.$order?->customer_last_name) }}</span>
                    </div>
                    <span class="msp-orders-muted">
                        @if ($order && $studioReturns['canOpenOrder'])
                            <a class="msp-orders-no" href="{{ route('admin.sales.orders.view', $order->id) }}">#{{ $order->increment_id }}</a>
                        @else
                            #{{ $order?->increment_id }}
                        @endif
                        · {{ core()->formatDate($row->created_at, 'd M Y H:i') }}
                    </span>
                </div>

                <div class="msp-return">
                    <div>
                        @if ($isRefund)
                            @foreach ($row->items as $line)
                                <span>{{ $line->name }} × {{ (int) $line->qty }}</span>
                            @endforeach
                        @elseif ($item)
                            <strong>{{ $item->orderItem?->name }} × {{ (int) $item->quantity }}</strong>
                            <span class="msp-orders-muted">{{ $text('reason') }}: {{ $item->reason?->title ?: '—' }}</span>
                        @endif
                        @if (! $isRefund && $row->information)
                            <span class="msp-orders-muted">{{ \Illuminate\Support\Str::limit($row->information, 200) }}</span>
                        @endif
                    </div>

                    <div>
                        @if ($amount)
                            <span class="msp-orders-total">{{ $money($amount) }}</span>
                        @endif
                        @if ($refund?->payback_status === \Webkul\Sales\Repositories\RefundRepository::PAYBACK_DUE)
                            <span class="msp-refund-due" data-refund="due">{{ trans('admin::order-status.refund-due', ['amount' => $money($refund->base_grand_total)]) }}</span>
                        @elseif ($refund)
                            <span class="msp-orders-pill is-ok">{{ trans('admin::order-status.refund-sent') }}</span>
                            <span class="msp-orders-muted">{{ $refund->payback_date }} · {{ $refund->payback_reference }}</span>
                        @elseif ($toReplace)
                            <span class="msp-orders-pill is-gold" data-replacement="due">{{ $text('replace-due') }}</span>
                        @elseif (! $isRefund && $row->replacement_reference)
                            <span class="msp-orders-pill is-ok">{{ $text('replace-sent') }}</span>
                            <span class="msp-orders-muted">{{ $row->replacement_reference }}</span>
                        @elseif (! $isRefund)
                            <span class="msp-orders-pill">{{ $row->getRelation('status')?->title }}</span>
                        @endif
                    </div>

                    <div class="msp-return-actions">
                        @if ($isRefund && $studioReturns['canRefund'])
                            <details class="msp-orders-more" data-msp-more>
                                <summary class="msp-orders-btn">{{ trans('admin::order-status.refund-sent') }}</summary>
                                <form id="msp-refund-{{ $row->id }}" class="msp-orders-more-menu msp-refund-menu" method="post" action="{{ route('admin.sales.orders.refund_sent', $row->order_id) }}">
                                    @csrf
                                    <input type="hidden" name="refund_id" value="{{ $row->id }}">
                                    @include('msp-admin-theme::orders.refund-fields', ['form' => 'msp-refund-'.$row->id])
                                </form>
                            </details>
                        @endif

                        @if ($undecided && $studioReturns['canDecide'])
                            @if ($amount && $studioReturns['canRefund'])
                                <details class="msp-orders-more" data-msp-more data-decide="refund">
                                    <summary class="msp-orders-btn">{{ $text('refund') }}</summary>
                                    <form class="msp-orders-more-menu msp-refund-menu" method="post" action="{{ route('admin.returns.refund', $row->id) }}">
                                        @csrf
                                        <p class="msp-refund-help">{{ $text('refund-help') }}</p>
                                        @if ($shipping > 0)
                                            <label class="msp-return-check"><input type="checkbox" name="with_shipping" value="1"> {{ $text('with-shipping', ['amount' => $money($shipping)]) }}</label>
                                        @endif
                                        <button type="submit" class="msp-orders-btn">{{ $text('refund') }}</button>
                                    </form>
                                </details>
                            @endif

                            @if ($item && $item->resolution !== \Webkul\RMA\Enums\DefaultRMAResolution::CANCEL_ITEMS->value)
                                <details class="msp-orders-more" data-msp-more data-decide="replace">
                                    <summary class="msp-orders-btn is-light">{{ $text('replace') }}</summary>
                                    <form class="msp-orders-more-menu msp-refund-menu" method="post" action="{{ route('admin.returns.replace', $row->id) }}">
                                        @csrf
                                        <p class="msp-refund-help">{{ $text('replace-help') }}</p>
                                        <button type="submit" class="msp-orders-btn">{{ $text('replace') }}</button>
                                    </form>
                                </details>
                            @endif

                            <details class="msp-orders-more" data-msp-more data-decide="decline">
                                <summary class="msp-orders-btn is-light">{{ $text('decline') }}</summary>
                                <form class="msp-orders-more-menu msp-refund-menu" method="post" action="{{ route('admin.returns.decline', $row->id) }}">
                                    @csrf
                                    <label class="msp-refund-field">
                                        <span>{{ $text('decline-reason') }}</span>
                                        <textarea name="reason" maxlength="500" required></textarea>
                                    </label>
                                    <button type="submit" class="msp-orders-btn">{{ $text('decline') }}</button>
                                </form>
                            </details>
                        @elseif ($toReplace && $studioReturns['canDecide'])
                            <details class="msp-orders-more" data-msp-more data-decide="replacement-sent">
                                <summary class="msp-orders-btn">{{ $text('replace-sent') }}</summary>
                                <form class="msp-orders-more-menu msp-refund-menu" method="post" action="{{ route('admin.returns.replacement_sent', $row->id) }}">
                                    @csrf
                                    <label class="msp-refund-field">
                                        <span>{{ $text('tracking') }}</span>
                                        <input type="text" name="reference" maxlength="100" required autocomplete="off">
                                    </label>
                                    <button type="submit" class="msp-orders-btn">{{ $text('replace-sent') }}</button>
                                </form>
                            </details>
                        @endif

                        @if ($returnId && $studioReturns['canDecide'])
                            <a class="msp-orders-btn is-light" href="{{ route('admin.sales.rma.requests.view', $returnId) }}">{{ $text('open') }}</a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <p class="msp-return-empty">{{ $text('empty') }}</p>
        @endforelse
    </div>

    @if ($rows->hasPages())
        @include('manpleasure-admin::seller-workspace.pager')
    @endif
</div>
