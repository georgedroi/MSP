@if (request()->boolean('classic'))
    {!! view()->file(base_path('packages/Webkul/Admin/src/Resources/views/sales/orders/view.blade.php'), ['order' => $order])->render() !!}
@else
@php
    $o = $studio['order'];
    $list = $studio['list'];
    $address = $studio['address'];
    $receipt = $studio['receipt'];
    $can = $studio['can'];
    $total = core()->formatBasePrice($o->base_grand_total);
    $method = $o->payment?->method_title ?: (core()->getConfigData('sales.payment_methods.'.$o->payment?->method.'.title') ?: $o->payment?->method);
    $queueQuery = $list['queue'] ? ['queue' => $list['queue']] : [];
    $tones = \App\Support\UnpaidOrderStatus::TONES + \MSP\AdminTheme\Http\ViewComposers\OrdersComposer::TONES;
    $shown = \App\Support\UnpaidOrderStatus::key($o, $studio['stage']);
    $addressText = $address ? implode("\n", array_filter([trim($address->first_name.' '.$address->last_name), (string) $address->address, trim($address->postcode.' '.$address->city.', '.$address->state, ' ,'), $address->phone])) : '';
    $primary = null;
@endphp

<x-admin::layouts>
    <x-slot:title>
        {{ trans('msp-admin-theme::app.order.title', ['order' => $o->increment_id]) }}
    </x-slot>

    @pushOnce('styles')
        @include('msp-admin-theme::order-styles')
    @endPushOnce

    <div class="msp-op" v-pre data-stage="{{ $studio['stage'] }}" data-step="{{ $studio['step'] }}">
        <div class="msp-op-top">
            <a class="msp-op-back" href="{{ route('admin.seller_workspace.orders', $queueQuery) }}">← {{ trans('msp-admin-theme::app.orders.title') }}@if ($list['queue']) · {{ trans('msp-admin-theme::app.orders.tabs.'.$list['queue']) }}@endif</a>
            <span class="msp-op-spacer"></span>
            @if ($list['position'])
                <span class="msp-op-muted" data-position>{{ trans('msp-admin-theme::app.order.position', ['position' => $list['position'], 'total' => $list['total']]) }}</span>
            @endif
            <a class="msp-op-arrow" @if ($list['previous']) href="{{ route('admin.sales.orders.view', [$list['previous']] + $queueQuery) }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.order.previous') }}">‹</a>
            <a class="msp-op-arrow" @if ($list['next'] && $list['position']) href="{{ route('admin.sales.orders.view', [$list['next']] + $queueQuery) }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.order.next') }}">›</a>
        </div>

        <div class="msp-op-head">
            <div>
                <h1>#{{ $o->increment_id }} @if (in_array($shown, \App\Support\UnpaidOrderStatus::AGES, true))<span class="msp-orders-pill is-{{ $tones[$shown] }}" data-unpaid-age="{{ $shown }}" title="{{ trans('admin::order-status.'.$shown) }}">{{ trans('msp-admin-theme::app.orders.tabs.awaiting_payment') }}</span>@else<span class="msp-orders-pill is-{{ $tones[$shown] ?? 'neutral' }}" data-stage="{{ $studio['stage'] }}">{{ trans('admin::order-status.'.$shown) }}</span>@endif</h1>
                <p class="msp-op-muted">{{ core()->formatDate($o->created_at, 'd M Y, H:i') }} · {{ $method }} · {{ $total }}</p>
            </div>
            <a class="msp-orders-btn is-light" href="{{ route('admin.sales.orders.view', ['id' => $o->id, 'classic' => 1]) }}" data-classic>{{ trans('msp-admin-theme::app.order.full-details') }}</a>
        </div>

        <ol class="msp-op-progress" aria-label="{{ trans('msp-admin-theme::app.order.progress-label') }}">
            @foreach ($studio['progress'] as $step)
                <li class="is-{{ $step['state'] }}" data-progress="{{ $step['key'] }}" @if ($step['state'] === 'now') aria-current="step" @endif>
                    <span class="msp-op-mark">{{ $step['state'] === 'done' ? '✓' : $loop->iteration }}</span>
                    {{ trans('msp-admin-theme::app.order.progress.'.$step['key']) }}
                </li>
            @endforeach
        </ol>

        @foreach (['to-ship-status' => 'ok', 'tng-status' => 'ok', 'to-ship-warning' => 'bad', 'tng-error' => 'bad'] as $key => $tone)
            @if (session($key))
                <p class="msp-op-flash is-{{ $tone }}" role="status">{{ session($key) }}</p>
            @endif
        @endforeach
        @foreach ((array) session('to-ship-errors', []) as $error)
            <p class="msp-op-flash is-bad" role="alert">{{ $error }}</p>
        @endforeach

        <div class="msp-op-grid">
            <div class="msp-op-main">
                <section class="msp-op-card msp-op-next" data-next="{{ $studio['step'] }}">
                    @switch ($studio['step'])
                        @case ('verify')
                            <h2>1 · {{ trans('msp-admin-theme::app.order.verify.title', ['amount' => ($studio['payAmount'] ?? null) ? 'RM'.$studio['payAmount'] : $total]) }}</h2>
                            <p>{{ trans('msp-admin-theme::app.order.verify.search', ['method' => $method]) }} <strong>#{{ $o->increment_id }}</strong>.</p>
                            <p class="msp-op-muted">{{ trans('msp-admin-theme::app.order.verify.waiting', ['time' => $o->created_at->diffForHumans(null, true)]) }}</p>
                            @if ($receipt && $can['workflow'])
                                <p><a href="{{ route('admin.sales.receipts.view', $receipt->id) }}" target="_blank" rel="noopener" data-slip>{{ trans('msp-admin-theme::app.order.verify.slip') }}</a> · {{ trans('msp-admin-theme::app.order.verify.slip-status.'.$receipt->status) }}</p>
                            @endif

                            <div class="msp-op-actions">
                                @if ($can['workflow'] && $receipt && $receipt->status === 'pending' && $studio['stage'] === 'awaiting_verification')
                                    @php $primary = ['form' => 'msp-op-primary', 'label' => trans('msp-admin-theme::app.order.verify.received', ['amount' => ($studio['payAmount'] ?? null) ? 'RM'.$studio['payAmount'] : $total]), 'hint' => 'verify'] @endphp
                                    <form id="msp-op-primary" method="post" action="{{ route('admin.sales.receipts.approve', $receipt->id) }}">@csrf</form>
                                    <details class="msp-op-more">
                                        <summary>{{ trans('msp-admin-theme::app.order.verify.problem') }}</summary>
                                        <form method="post" action="{{ route('admin.sales.receipts.reject', $receipt->id) }}">
                                            @csrf
                                            <label for="msp-op-reject">{{ trans('msp-admin-theme::app.order.verify.problem-note') }}</label>
                                            <input id="msp-op-reject" name="notes" required maxlength="1000">
                                            <button class="msp-orders-btn is-light">{{ trans('msp-admin-theme::app.order.verify.problem-send') }}</button>
                                        </form>
                                    </details>
                                @elseif ($can['tng'] && $studio['tngAmount'])
                                    @php $primary = ['form' => 'msp-op-primary', 'label' => trans('msp-admin-theme::app.order.verify.received', ['amount' => 'RM'.$studio['tngAmount']]), 'hint' => 'verify'] @endphp
                                    <form id="msp-op-primary" method="post" action="{{ route('admin.seller_workspace.tng_payments.confirm', $o->id) }}">
                                        @csrf
                                        <input type="hidden" name="expected_status" value="{{ $studio['stage'] }}">
                                        <input type="hidden" name="amount" value="{{ $studio['tngAmount'] }}">
                                        <input type="hidden" name="return_order" value="1">
                                    </form>
                                @elseif ($can['workflow'] && in_array($studio['stage'], ['awaiting_payment', 'payment_clarification'], true))
                                    @php $primary = ['form' => 'msp-op-primary', 'label' => trans('msp-admin-theme::app.order.verify.received', ['amount' => $total]), 'hint' => 'verify'] @endphp
                                    <p class="msp-op-muted">{{ trans('payment::workflow.whatsapp-confirm-help') }}</p>
                                    <form id="msp-op-primary" method="post" action="{{ route('admin.sales.orders.receipt.whatsapp', $o->id) }}">
                                        @csrf
                                        <input type="hidden" name="expected_status" value="{{ $studio['stage'] }}">
                                    </form>
                                @endif
                                @if ($studio['whatsapp'])
                                    <p class="msp-op-muted" data-customer-whatsapp>WhatsApp: <strong>{{ $studio['whatsapp'] }}</strong></p>
                                @endif
                            </div>
                            @break

                        @case ('pack')
                            <h2>2 · {{ trans('msp-admin-theme::app.order.pack.title') }}</h2>
                            @if ($studio['shipment'])
                                <p>{{ trans('msp-admin-theme::app.order.shipped.awb') }} <strong data-awb>{{ $studio['shipment']->track_number }}</strong> · {{ $studio['shipment']->carrier_title }}</p>
                            @endif
                            <p>{{ trans('msp-admin-theme::app.order.pack.help') }}</p>
                            <ul class="msp-op-pack" data-msp-pack>
                                @foreach ($o->items as $item)
                                    <li>
                                        <label>
                                            <input type="checkbox" data-msp-packed>
                                            <span><strong>{{ $item->name }}</strong><small>{{ trans('msp-admin-theme::app.order.sku', ['sku' => $item->sku]) }}</small></span>
                                            <span class="msp-op-qty">× {{ (int) $item->qty_ordered }}</span>
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="msp-op-muted" data-msp-pack-note data-template="{{ trans('msp-admin-theme::app.order.pack.count', ['done' => '__DONE__', 'total' => '__TOTAL__']) }}" data-done="{{ trans('msp-admin-theme::app.order.pack.all') }}"></p>
                            @if ($can['workflow'])
                                <div class="msp-op-actions">
                                    <a class="msp-orders-btn is-dark" href="{{ $studio['awbUrl'] }}" target="_blank" rel="noopener" data-print-awb>{{ trans('msp-admin-theme::app.order.shipped.print') }}</a>
                                    <a class="msp-orders-btn is-light" href="{{ route('admin.msp_studio.orders.packing_list', ['ids' => [$o->id]]) }}" target="_blank" rel="noopener" data-packing-list>{{ trans('msp-admin-theme::app.order.pack.print-list') }}</a>
                                </div>
                                @php $primary = ['form' => 'msp-op-primary', 'label' => trans('msp-admin-theme::app.orders.actions.packed'), 'hint' => 'pack', 'pack' => true] @endphp
                                <form id="msp-op-primary" method="post" action="{{ route('admin.sales.orders.workflow.update', $o->id) }}">
                                    @csrf
                                    <input type="hidden" name="workflow_status" value="ready_to_ship">
                                    <input type="hidden" name="expected_status" value="{{ $studio['stage'] }}">
                                </form>
                            @endif
                            @break

                        @case ('ship')
                            <h2>2 · {{ trans('msp-admin-theme::app.order.ship.title', ['carrier' => $studio['carrier']]) }}</h2>
                            <dl class="msp-op-facts">
                                <div><dt>{{ trans('msp-admin-theme::app.order.ship.weight') }}</dt><dd data-weight>{{ number_format($studio['weight'], 2) }} kg</dd></div>
                                <div><dt>{{ trans('msp-admin-theme::app.order.ship.service') }}</dt><dd>{{ $studio['carrier'] }}</dd></div>
                                @if ($studio['sender'])
                                    <div><dt>{{ trans('msp-admin-theme::app.order.ship.sender') }}</dt><dd>{{ $studio['sender'] }}</dd></div>
                                @endif
                            </dl>
                            <p class="msp-op-muted">{{ trans('msp-admin-theme::app.order.ship.weight-help') }}</p>
                            <div class="msp-op-actions">
                                @if ($can['generate'])
                                    @php $primary = ['form' => 'msp-op-primary', 'label' => trans('msp-admin-theme::app.order.ship.generate'), 'hint' => 'ship', 'confirm' => trans('msp-admin-theme::app.orders.generate-confirm')] @endphp
                                    <form id="msp-op-primary" method="post" action="{{ route('admin.seller_workspace.to_ship.generate') }}">
                                        @csrf
                                        <input type="hidden" name="order_ids[]" value="{{ $o->id }}">
                                        <input type="hidden" name="return_order" value="{{ $o->id }}">
                                    </form>
                                @endif
                                @if ($can['ship'])
                                    <details class="msp-op-more" @if (! $can['generate']) open @endif>
                                        <summary>{{ trans('msp-admin-theme::app.order.ship.manual') }}</summary>
                                        <form method="post" action="{{ route('admin.seller_workspace.to_ship.awb') }}" @if (! $can['generate']) id="msp-op-primary" @endif>
                                            @csrf
                                            <input type="hidden" name="return_order" value="{{ $o->id }}">
                                            <label for="msp-op-awb">{{ trans('msp-admin-theme::app.order.ship.awb') }}</label>
                                            <input id="msp-op-awb" name="awb[{{ $o->id }}]" maxlength="40" pattern="[A-Za-z0-9\-]+" required autocomplete="off">
                                            @if ($can['generate'])
                                                <button class="msp-orders-btn is-light">{{ trans('msp-admin-theme::app.order.ship.save-awb') }}</button>
                                            @endif
                                        </form>
                                    </details>
                                    @if (! $can['generate'])
                                        @php $primary = ['form' => 'msp-op-primary', 'label' => trans('msp-admin-theme::app.order.ship.save-awb'), 'hint' => 'ship'] @endphp
                                    @endif
                                @endif
                                @if ($can['workflow'])
                                    <a class="msp-orders-btn is-light" href="{{ route('admin.msp_studio.orders.packing_list', ['ids' => [$o->id]]) }}" target="_blank" rel="noopener" data-packing-list>{{ trans('msp-admin-theme::app.order.pack.print-list') }}</a>
                                    <a class="msp-orders-btn is-light" href="{{ route('admin.msp_studio.orders.labels', ['ids' => [$o->id]]) }}" target="_blank" rel="noopener">{{ trans('msp-admin-theme::app.orders.print') }}</a>
                                @endif
                            </div>
                            @break

                        @case ('handover')
                            <h2>3 · {{ trans('msp-admin-theme::app.order.handover.title') }}</h2>
                            @if ($studio['shipment'])
                                <p>{{ trans('msp-admin-theme::app.order.shipped.awb') }} <strong data-awb>{{ $studio['shipment']->track_number }}</strong> · {{ $studio['shipment']->carrier_title }}</p>
                            @endif
                            <p class="msp-op-muted">{{ trans('msp-admin-theme::app.order.handover.help') }}</p>
                            @if ($can['workflow'])
                                <div class="msp-op-actions">
                                    <a class="msp-orders-btn is-dark" href="{{ $studio['awbUrl'] }}" target="_blank" rel="noopener" data-print-awb>{{ trans('msp-admin-theme::app.order.shipped.print') }}</a>
                                    <a class="msp-orders-btn is-light" href="{{ route('admin.msp_studio.orders.packing_list', ['ids' => [$o->id]]) }}" target="_blank" rel="noopener" data-packing-list>{{ trans('msp-admin-theme::app.order.pack.print-list') }}</a>
                                </div>
                                @php $primary = ['form' => 'msp-op-primary', 'label' => trans('msp-admin-theme::app.order.handover.mark'), 'hint' => 'handover'] @endphp
                                <form id="msp-op-primary" method="post" action="{{ route('admin.sales.orders.workflow.update', $o->id) }}">
                                    @csrf
                                    <input type="hidden" name="workflow_status" value="handed_to_courier">
                                    <input type="hidden" name="expected_status" value="{{ $studio['stage'] }}">
                                </form>
                            @endif
                            @break

                        @case ('shipped')
                        @case ('delivered')
                            <h2>{{ trans('msp-admin-theme::app.order.'.$studio['step'].'.title') }} ✓</h2>
                            @if ($studio['shipment'])
                                <p>{{ trans('msp-admin-theme::app.order.shipped.awb') }} <strong data-awb>{{ $studio['shipment']->track_number }}</strong> · {{ $studio['shipment']->carrier_title }}</p>
                            @endif
                            <div class="msp-op-actions">
                                @if ($can['workflow'] && $studio['awbUrl'])
                                    @php $primary = ['href' => $studio['awbUrl'], 'label' => trans('msp-admin-theme::app.order.shipped.print'), 'hint' => 'print'] @endphp
                                @endif
                                @if ($can['workflow'])
                                    <a class="msp-orders-btn is-light" href="{{ route('admin.msp_studio.orders.labels', ['ids' => [$o->id]]) }}" target="_blank" rel="noopener">{{ trans('msp-admin-theme::app.order.shipped.reprint') }}</a>
                                    @if ($o->workflow_awb_path)
                                        <a class="msp-orders-btn is-light" href="{{ route('admin.sales.orders.awb.print', $o->id) }}" target="_blank" rel="noopener">{{ trans('admin::order-status.awb-print') }}</a>
                                    @endif
                                @endif
                            </div>
                            @if ($can['workflow'] && ($next = \App\Support\OrderWorkflow::next($o)))
                                <form class="msp-op-status" method="post" action="{{ route('admin.sales.orders.workflow.update', $o->id) }}">
                                    @csrf
                                    <input type="hidden" name="expected_status" value="{{ $studio['stage'] }}">
                                    <label for="msp-op-status">{{ trans('msp-admin-theme::app.order.shipped.update') }}</label>
                                    <select id="msp-op-status" name="workflow_status" required>
                                        @foreach ($next as $status)
                                            <option value="{{ $status }}">{{ trans('admin::order-status.'.$status) }}</option>
                                        @endforeach
                                    </select>
                                    <input name="note" maxlength="1000" placeholder="{{ trans('msp-admin-theme::app.order.shipped.note') }}" aria-label="{{ trans('msp-admin-theme::app.order.shipped.note') }}">
                                    <button class="msp-orders-btn is-light">{{ trans('msp-admin-theme::app.order.shipped.save') }}</button>
                                </form>
                            @endif
                            @break

                        @default
                            @if ($refund = $studio['refund'])
                                @if ($refund->payback_status === \Webkul\Sales\Repositories\RefundRepository::PAYBACK_DUE)
                                    <h2 class="msp-refund-title" data-refund="due">{{ trans('admin::order-status.refund-due', ['amount' => core()->formatBasePrice($refund->base_grand_total)]) }}</h2>
                                    @if ($can['refund'])
                                        <form id="msp-refund-{{ $o->id }}" class="msp-refund-card" method="post" action="{{ route('admin.sales.orders.refund_sent', $o->id) }}">
                                            @csrf
                                            @include('msp-admin-theme::orders.refund-fields', ['form' => 'msp-refund-'.$o->id])
                                        </form>
                                    @endif
                                @else
                                    <h2>{{ trans('admin::order-status.refund-sent') }}</h2>
                                    <p data-refund="sent">{{ trans('admin::order-status.refund-sent-on', ['amount' => core()->formatBasePrice($refund->base_grand_total), 'date' => $refund->payback_date, 'reference' => $refund->payback_reference]) }}</p>
                                @endif
                            @else
                                <h2>{{ trans('msp-admin-theme::app.order.other.title') }}</h2>
                                <p>{{ trans('msp-admin-theme::app.order.other.help') }}</p>
                            @endif
                    @endswitch
                </section>

                <section class="msp-op-card">
                    <h2>{{ trans('msp-admin-theme::app.order.items.title') }}</h2>
                    <ul class="msp-op-items">
                        @foreach ($o->items as $item)
                            <li>
                                <span><strong>{{ $item->name }}</strong><small>{{ trans('msp-admin-theme::app.order.sku', ['sku' => $item->sku]) }} · × {{ (int) $item->qty_ordered }}</small></span>
                                <span>{{ core()->formatBasePrice($item->base_total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="msp-op-totals">
                        <div><dt>{{ trans('msp-admin-theme::app.order.items.subtotal') }}</dt><dd>{{ core()->formatBasePrice($o->base_sub_total) }}</dd></div>
                        @if ($o->base_discount_amount > 0)
                            <div><dt>{{ trans('msp-admin-theme::app.order.items.discount') }}@if ($o->coupon_code) · {{ $o->coupon_code }}@endif</dt><dd>− {{ core()->formatBasePrice($o->base_discount_amount) }}</dd></div>
                        @endif
                        <div><dt>{{ trans('msp-admin-theme::app.order.items.shipping') }}</dt><dd>{{ core()->formatBasePrice($o->base_shipping_amount) }}</dd></div>
                        <div class="is-total"><dt>{{ trans('msp-admin-theme::app.order.items.total') }}</dt><dd data-total>{{ $total }}</dd></div>
                    </dl>
                </section>
            </div>

            <aside class="msp-op-side">
                <section class="msp-op-card">
                    <h2>{{ trans('msp-admin-theme::app.order.customer.title') }}</h2>
                    <p><strong>{{ trim($o->customer_first_name.' '.$o->customer_last_name) }}</strong> · {{ trans_choice('msp-admin-theme::app.order.customer.orders', $studio['customerOrders'], ['count' => $studio['customerOrders']]) }}</p>
                    <p class="msp-op-muted">{{ $o->customer_email }}</p>
                    @if ($address?->phone)
                        <p>{{ $address->phone }}@if ($studio['whatsapp']) · WhatsApp: {{ $studio['whatsapp'] }}@endif</p>
                    @endif
                </section>

                <section class="msp-op-card">
                    <div class="msp-op-cardhead">
                        <h2>{{ trans('msp-admin-theme::app.order.ship-to.title') }}</h2>
                        @if ($address)
                            <button type="button" class="msp-op-link" data-msp-copy="{{ $addressText }}" data-copied="{{ trans('msp-admin-theme::app.order.ship-to.copied') }}">{{ trans('msp-admin-theme::app.order.ship-to.copy') }}</button>
                        @endif
                    </div>
                    @if ($address)
                        <p data-address>{!! nl2br(e($addressText)) !!}</p>
                        @if ($address->delivery_note)
                            <p class="msp-op-muted">{{ $address->delivery_note }}</p>
                        @endif
                    @else
                        <p class="msp-op-muted">{{ trans('msp-admin-theme::app.orders.labels.no-address') }}</p>
                    @endif
                </section>

                <section class="msp-op-card">
                    <h2>{{ trans('msp-admin-theme::app.order.note.title') }}</h2>
                    <form method="post" action="{{ route('admin.sales.orders.comment', $o->id) }}" class="msp-op-field">
                        @csrf
                        <label class="msw-hidden" for="msp-op-note">{{ trans('msp-admin-theme::app.order.note.title') }}</label>
                        <textarea id="msp-op-note" name="comment" rows="2" required maxlength="1000" placeholder="{{ trans('msp-admin-theme::app.order.note.placeholder') }}"></textarea>
                        <button class="msp-orders-btn is-light">{{ trans('msp-admin-theme::app.order.note.save') }}</button>
                    </form>
                    @if ($studio['comments']->isNotEmpty())
                        <ul class="msp-op-notes">
                            @foreach ($studio['comments'] as $comment)
                                <li>{{ $comment->comment }}<small>{{ core()->formatDate($comment->created_at, 'd M, H:i') }}</small></li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="msp-op-card" data-msp-order-events>
                    <h2>{{ trans('manpleasure.order-events.title') }}</h2>
                    <ol class="msp-op-notes">
                        <li>{{ trans('manpleasure.order-events.placed') }}<small><time datetime="{{ $o->created_at?->toIso8601String() }}">{{ core()->formatDate($o->created_at, 'd M Y, h:i:s A') }}</time></small></li>
                        @foreach ($studio['events'] as $event)
                            <li>{{ $event->label() }}<small><time datetime="{{ $event->created_at?->toIso8601String() }}">{{ core()->formatDate($event->created_at, 'd M Y, h:i:s A') }}</time></small></li>
                        @endforeach
                    </ol>
                </section>

                <details class="msp-op-card msp-op-more">
                    <summary>{{ trans('msp-admin-theme::app.order.more.title') }}</summary>
                    <a href="{{ route('admin.sales.orders.view', ['id' => $o->id, 'classic' => 1]) }}">{{ trans('msp-admin-theme::app.order.more.full') }}</a>
                    <p class="msp-op-muted">{{ trans($can['manage'] ? 'msp-admin-theme::app.order.more.manager-help' : 'msp-admin-theme::app.order.more.need-manager') }}</p>
                </details>
            </aside>
        </div>

        <div class="msp-op-bar">
            <span class="msp-op-bar-hint">{{ trans('msp-admin-theme::app.order.hints.'.($primary['hint'] ?? $studio['step'])) }}</span>
            <span class="msp-op-spacer"></span>
            @if (! empty($primary['href']))
                <a class="msp-orders-btn is-gold" data-primary href="{{ $primary['href'] }}" target="_blank" rel="noopener">{{ $primary['label'] }}</a>
            @elseif ($primary)
                <button type="submit" form="{{ $primary['form'] }}" class="msp-orders-btn is-gold" data-primary @if (! empty($primary['pack'])) data-msp-pack-button disabled @endif @if (! empty($primary['confirm'])) onclick="return confirm(this.dataset.confirm)" data-confirm="{{ $primary['confirm'] }}" @endif>{{ $primary['label'] }}</button>
            @endif
            @if ($list['next'])
                <a class="msp-orders-btn is-ghost" href="{{ route('admin.sales.orders.view', [$list['next']] + $queueQuery) }}" data-next-order>{{ trans('msp-admin-theme::app.order.next-order') }}</a>
            @endif
        </div>
    </div>

    @include('manpleasure-admin::seller-workspace.order-pulse-admin', ['pulseOrderId' => $o->id])

    @pushOnce('scripts')
        <script>
            (function () {
                const refresh = () => {
                    const pack = document.querySelector('[data-msp-pack]');
                    const note = document.querySelector('[data-msp-pack-note]');
                    const button = document.querySelector('[data-msp-pack-button]');

                    if (! pack || ! note) {
                        return;
                    }

                    const boxes = Array.from(pack.querySelectorAll('[data-msp-packed]'));
                    const done = boxes.filter((box) => box.checked).length;

                    boxes.forEach((box) => box.closest('li').classList.toggle('is-packed', box.checked));
                    note.textContent = done === boxes.length ? note.dataset.done : note.dataset.template.replace('__DONE__', done).replace('__TOTAL__', boxes.length);

                    if (button) {
                        button.disabled = done !== boxes.length;
                    }
                };

                document.addEventListener('change', (event) => {
                    if (event.target.closest('[data-msp-pack]')) {
                        refresh();
                    }
                });

                document.addEventListener('click', (event) => {
                    const copy = event.target.closest('[data-msp-copy]');

                    if (copy) {
                        navigator.clipboard?.writeText(copy.dataset.mspCopy).then(() => {
                            copy.textContent = copy.dataset.copied;
                        });
                    }
                });

                refresh();
                window.addEventListener('load', refresh);
            })();
        </script>
    @endPushOnce
</x-admin::layouts>
@endif
