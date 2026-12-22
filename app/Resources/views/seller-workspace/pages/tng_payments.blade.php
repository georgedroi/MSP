@include('manpleasure-admin::seller-workspace.heading')

<p class="msw-note">{{ trans('admin::seller-workspace.tng-payments.intro') }}</p>

@if (session('tng-status'))
    <p class="msp-ship-flash" role="status">{{ session('tng-status') }}</p>
@endif

@if (session('tng-error'))
    <p class="msp-ship-flash is-error" role="alert">{{ session('tng-error') }}</p>
@endif

@if ($errors->any())
    <p class="msp-ship-flash is-error" role="alert">{{ $errors->first() }}</p>
@endif

@php
    $canConfirm = bouncer()->hasPermission('sales.orders.workflow');
    $canViewOrder = bouncer()->hasPermission('sales.orders.view');
@endphp

<section class="msw-card">
    <form class="msp-ship-toolbar msp-ep-connect" method="get" action="{{ route('admin.seller_workspace.tng_payments') }}">
        <label class="msp-ep-field">
            <span>{{ trans('admin::seller-workspace.tng-payments.search-label') }}</span>
            <input type="text" name="amount" inputmode="decimal" autocomplete="off" class="msp-ep-select" value="{{ $amount ?? '' }}" placeholder="{{ trans('admin::seller-workspace.tng-payments.search-placeholder') }}">
        </label>
        <button type="submit" class="msw-button msp-ship-gold">{{ trans('admin::seller-workspace.tng-payments.search') }}</button>
        @if ($amount !== null)
            <a class="msw-button" href="{{ route('admin.seller_workspace.tng_payments') }}">{{ trans('admin::seller-workspace.tng-payments.clear') }}</a>
        @endif
    </form>

    @if ($amount !== null)
        @if ($rows->isEmpty())
            <p class="msp-ship-flash is-warning" role="status">{{ trans('admin::seller-workspace.tng-payments.no-match', ['amount' => 'RM'.$amount]) }}</p>
        @elseif ($rows->count() === 1)
            <p class="msp-ship-flash" role="status">{{ trans('admin::seller-workspace.tng-payments.one-match') }}</p>
        @else
            <p class="msp-ship-flash is-warning" role="status">{{ trans('admin::seller-workspace.tng-payments.many-match') }}</p>
        @endif
    @endif
</section>

<section class="msw-card">
    <div class="msw-card-head">
        <h2>{{ trans('admin::seller-workspace.tng-payments.list-title') }}</h2>
        @if ($rows->count())
            <span class="msp-ship-count" aria-label="{{ trans('admin::seller-workspace.tng-payments.count', ['count' => $rows->count()]) }}">{{ $rows->count() }}</span>
        @endif
    </div>

    @if (! $canConfirm)
        <p class="msw-add-note">{{ trans('admin::seller-workspace.tng-payments.no-permission') }}</p>
    @endif

    @if ($rows->isEmpty() && $amount === null)
        <p class="msw-empty">{{ trans('admin::seller-workspace.tng-payments.empty') }}</p>
    @elseif ($rows->isNotEmpty())
        <div class="msw-table msw-table-soft msp-ship-table"><table>
            <thead><tr>
                <th>{{ trans('admin::seller-workspace.tng-payments.amount') }}</th>
                <th>{{ trans('admin::seller-workspace.columns.order') }}</th>
                <th>{{ trans('admin::seller-workspace.columns.customer') }}</th>
                <th>{{ trans('admin::seller-workspace.tng-payments.stage') }}</th>
                <th>{{ trans('admin::seller-workspace.tng-payments.receipt') }}</th>
                @if ($canConfirm)
                    <th><span class="msw-hidden">{{ trans('admin::seller-workspace.tng-payments.confirm') }}</span></th>
                @endif
            </tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        $order = $row->order;
                        $address = $order->billing_address ?: $order->shipping_address;
                        $stage = \App\Support\OrderWorkflow::current($order);
                        $receipt = $receipts->get($order->id);
                        $report = $reported->get($order->id);
                    @endphp
                    <tr @class(['msp-tng-reported' => $report])>
                        <td data-label="{{ trans('admin::seller-workspace.tng-payments.amount') }}">
                            <strong class="msp-tng-amount">RM{{ $row->amount }}</strong>
                            @if ($row->extra_sen)
                                <small>{{ trans('admin::seller-workspace.tng-payments.total') }}: {{ core()->formatBasePrice($order->base_grand_total) }} {{ $row->extra_sen > 0 ? trans('admin::seller-workspace.tng-payments.extra', ['sen' => $row->extra_sen]) : trans('admin::seller-workspace.tng-payments.less', ['sen' => abs($row->extra_sen)]) }}</small>
                            @endif
                            @if ($report)
                                <span class="msp-ship-paid">{{ trans('admin::seller-workspace.tng-payments.reported', ['time' => $report->created_at?->diffForHumans()]) }}</span>
                                <small class="msp-tng-text">{{ trim($report->title.' '.$report->text) }}</small>
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.columns.order') }}">
                            @if ($canViewOrder)
                                <a href="{{ route('admin.sales.orders.view', $order->id) }}"><strong>#{{ $order->increment_id }}</strong></a>
                            @else
                                <strong>#{{ $order->increment_id }}</strong>
                            @endif
                            <small>{{ trans('admin::seller-workspace.tng-payments.placed') }} {{ $order->created_at?->diffForHumans() }}</small>
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.columns.customer') }}">
                            {{ $address ? trim($address->first_name.' '.$address->last_name) : trim($order->customer_first_name.' '.$order->customer_last_name) }}
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.tng-payments.stage') }}">{{ trans('admin::order-status.'.$stage) }}</td>
                        <td data-label="{{ trans('admin::seller-workspace.tng-payments.receipt') }}">
                            @if ($receipt && $canConfirm)
                                <a href="{{ route('admin.sales.receipts.view', $receipt->id) }}" target="_blank" rel="noopener">{{ trans('admin::seller-workspace.tng-payments.view-receipt') }}</a>
                            @elseif ($receipt)
                                —
                            @else
                                {{ trans('admin::seller-workspace.tng-payments.no-receipt') }}
                            @endif
                        </td>
                        @if ($canConfirm)
                            <td>
                                <form method="post" action="{{ route('admin.seller_workspace.tng_payments.confirm', $order->id) }}">
                                    @csrf
                                    <input type="hidden" name="expected_status" value="{{ $stage }}">
                                    <input type="hidden" name="amount" value="{{ $row->amount }}">
                                    <button type="submit" class="msw-button msw-primary" aria-label="{{ trans('admin::seller-workspace.tng-payments.confirm-for', ['amount' => 'RM'.$row->amount, 'order' => $order->increment_id]) }}">{{ trans('admin::seller-workspace.tng-payments.confirm') }}</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        @if ($reported->isNotEmpty())
            <p class="msw-add-note">{{ trans('admin::seller-workspace.tng-payments.reported-help') }}</p>
        @endif
    @endif
</section>

@if ($unmatched->isNotEmpty())
    <section class="msw-card" id="unmatched">
        <div class="msw-card-head">
            <h2>{{ trans('admin::seller-workspace.tng-payments.unmatched-title') }}</h2>
            <span class="msp-ship-count">{{ $unmatched->count() }}</span>
        </div>
        <p class="msw-add-note">{{ trans('admin::seller-workspace.tng-payments.unmatched-help') }}</p>
        <ul class="msp-tng-notes">
            @foreach ($unmatched as $note)
                <li>
                    <div>
                        <strong class="msp-tng-amount">{{ $note->amount !== null ? 'RM'.$note->amount : trans('admin::seller-workspace.tng-payments.no-amount') }}</strong>
                        <small>{{ $note->created_at?->diffForHumans() }}</small>
                        <small class="msp-tng-text">{{ trim($note->title.' '.$note->text) }}</small>
                    </div>
                    <div class="msp-tng-note-actions">
                        @if ($note->amount !== null)
                            <a class="msw-button" href="{{ route('admin.seller_workspace.tng_payments', ['amount' => $note->amount]) }}">{{ trans('admin::seller-workspace.tng-payments.search') }}</a>
                        @endif
                        @if ($canConfirm)
                            <form method="post" action="{{ route('admin.seller_workspace.tng_payments.dismiss', $note->id) }}">
                                @csrf
                                <button type="submit" class="msw-button" aria-label="{{ trans('admin::seller-workspace.tng-payments.dismiss-for', ['time' => $note->created_at?->diffForHumans()]) }}">{{ trans('admin::seller-workspace.tng-payments.dismiss') }}</button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif

<section class="msw-card">
    <div class="msw-card-head">
        <h2>{{ trans('admin::seller-workspace.tng-payments.forwarder-title') }}</h2>
    </div>
    <p class="msw-note">{{ trans('admin::seller-workspace.tng-payments.forwarder-intro') }}</p>

    @if (! $forwarder)
        <p>{{ trans('admin::seller-workspace.tng-payments.forwarder-off') }}</p>
    @elseif ($forwarder->last_used_at)
        <p><span class="msp-ship-paid">{{ trans('admin::seller-workspace.tng-payments.forwarder-on', ['time' => $forwarder->last_used_at->diffForHumans()]) }}</span></p>
    @else
        <p class="msp-ship-flash is-warning">{{ trans('admin::seller-workspace.tng-payments.forwarder-waiting', ['time' => $forwarder->created_at?->diffForHumans()]) }}</p>
    @endif

    @if (session('tng-forwarder-key') && $isOwner)
        <dl class="msp-tng-key">
            <dt>{{ trans('admin::seller-workspace.tng-payments.forwarder-url') }}</dt>
            <dd><code>{{ route('tng.payment_notifications.store') }}</code></dd>
            <dt>{{ trans('admin::seller-workspace.tng-payments.forwarder-key') }}</dt>
            <dd><code>{{ session('tng-forwarder-key') }}</code></dd>
        </dl>
    @endif

    @if ($isOwner)
        <p class="msw-add-note">{{ trans('admin::seller-workspace.tng-payments.forwarder-steps') }}</p>
        <div class="msp-tng-note-actions">
            <form method="post" action="{{ route('admin.seller_workspace.tng_payments.forwarder') }}">
                @csrf
                <button type="submit" class="msw-button msp-ship-gold">{{ trans($forwarder ? 'admin::seller-workspace.tng-payments.forwarder-replace' : 'admin::seller-workspace.tng-payments.forwarder-issue') }}</button>
            </form>
            @if ($forwarder)
                <form method="post" action="{{ route('admin.seller_workspace.tng_payments.forwarder.revoke') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="msw-button">{{ trans('admin::seller-workspace.tng-payments.forwarder-revoke') }}</button>
                </form>
            @endif
        </div>
    @else
        <p class="msw-add-note">{{ trans('admin::seller-workspace.tng-payments.forwarder-owner-only') }}</p>
    @endif
</section>
