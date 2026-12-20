@include('manpleasure-admin::seller-workspace.heading')

<p class="msw-note">{{ trans('admin::seller-workspace.to-ship.intro') }}</p>

@if ($generator === 'easyparcel' && $easyParcelConnection && $easyParcelConnection->environment !== 'live')
    <p class="msp-ship-flash is-warning" role="status">{{ trans('admin::seller-workspace.to-ship.ep-sandbox') }}</p>
@endif

@if (session('to-ship-status'))
    <p class="msp-ship-flash" role="status">{{ session('to-ship-status') }}</p>
@endif

@if (session('to-ship-warning'))
    <p class="msp-ship-flash is-warning" role="status">{{ session('to-ship-warning') }}</p>
@endif

@if (session('to-ship-error'))
    <p class="msp-ship-flash is-error" role="alert">{{ session('to-ship-error') }}</p>
@endif

@if (session('to-ship-errors'))
    <div class="msp-ship-flash is-error" role="alert">
        {{ session('to-ship-errors-title', trans('admin::seller-workspace.to-ship.not-shipped')) }}
        <ul>
            @foreach ((array) session('to-ship-errors') as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($errors->any())
    <p class="msp-ship-flash is-error" role="alert">{{ $errors->first() }}</p>
@endif

@if ($generator === 'easyparcel')
    <section class="msw-card msp-ep-account">
        <div class="msw-card-head">
            <h2>{{ trans('admin::seller-workspace.to-ship.ep-account') }}</h2>
        </div>

        @if ($easyParcelConnection)
            <p class="msw-add-note">{{ trans('admin::seller-workspace.to-ship.ep-connected-as', [
                'account' => $easyParcelConnection->account_name ?: trans('admin::seller-workspace.to-ship.ep-account-unnamed'),
                'environment' => trans('admin::seller-workspace.to-ship.ep-environments.'.$easyParcelConnection->environment),
                'date' => core()->formatDate($easyParcelConnection->created_at, 'd M Y'),
            ]) }}</p>

            @if ($parcels && $parcels['balance'] !== null)
                <p class="msp-ep-credit">{{ trans('admin::seller-workspace.manage-parcel.credit') }} <strong>{{ core()->formatBasePrice($parcels['balance']) }}</strong></p>
            @endif

            @if ($isOwner ?? false)
                <form class="msp-ship-toolbar" method="post" action="{{ route('admin.seller_workspace.easyparcel.disconnect') }}">
                    @csrf
                    <button type="submit" class="msw-button">{{ trans('admin::seller-workspace.to-ship.ep-disconnect') }}</button>
                </form>
            @endif
        @elseif (! ($isOwner ?? false))
            <p class="msw-add-note">{{ trans('admin::seller-workspace.to-ship.ep-owner-only') }}</p>
        @else
            <p class="msw-add-note">{{ trans('admin::seller-workspace.to-ship.ep-connect-help') }}</p>

            <form class="msp-ship-toolbar msp-ep-connect" method="post" action="{{ route('admin.seller_workspace.easyparcel.connect') }}">
                @csrf
                <label class="msp-ep-field">
                    <span>{{ trans('admin::seller-workspace.to-ship.ep-environment') }}</span>
                    <select name="environment" class="msp-ep-select">
                        @foreach (['sandbox', 'live'] as $environment)
                            <option value="{{ $environment }}" @selected(old('environment', app()->isProduction() ? 'live' : 'sandbox') === $environment)>{{ trans('admin::seller-workspace.to-ship.ep-environments.'.$environment) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="msw-button msp-ship-gold">{{ trans('admin::seller-workspace.to-ship.ep-connect') }}</button>
            </form>
        @endif
    </section>
@endif

<section class="msw-card">
    <div class="msw-card-head">
        <h2>{{ trans('admin::seller-workspace.to-ship.list-title') }}</h2>
        @if ($rows->total())
            <span class="msp-ship-count" aria-label="{{ trans('admin::seller-workspace.to-ship.count', ['count' => $rows->total()]) }}">{{ $rows->total() }}</span>
        @endif
    </div>

    @if (! $rows->total())
        <p class="msw-empty">{{ trans('admin::seller-workspace.to-ship.empty') }}</p>
    @else
        <p class="msw-add-note">{{ trans('admin::seller-workspace.to-ship.'.match ($generator) { 'easyparcel' => 'ep-help', 'jnt' => 'api-help', default => 'manual-help' }) }}</p>

        @if ($generator)
            <form id="msp-ship-generate" method="post" action="{{ route('admin.seller_workspace.to_ship.generate') }}" data-msp-ship-form>
                @csrf
            </form>
        @endif

        <form id="msp-ship-awb" method="post" action="{{ route('admin.seller_workspace.to_ship.awb') }}" data-msp-ship-form>
            @csrf
        </form>

        <div class="msp-ship-toolbar">
            @if ($generator)
                <button type="submit" form="msp-ship-generate" class="msw-button msp-ship-gold">{{ trans('admin::seller-workspace.to-ship.'.($generator === 'easyparcel' ? 'generate-ep' : 'generate')) }}</button>
            @endif
            <button type="submit" form="msp-ship-awb" class="msw-button msw-primary">{{ trans('admin::seller-workspace.to-ship.save-awb') }}</button>
        </div>

        <div class="msw-table msw-table-soft msp-ship-table"><table>
            <thead><tr>
                @if ($generator)
                    <th class="msp-ship-check"><input type="checkbox" data-msp-select-all aria-label="{{ trans('admin::seller-workspace.to-ship.select-all') }}"></th>
                @endif
                <th>{{ trans('admin::seller-workspace.columns.order') }}</th>
                <th>{{ trans('admin::seller-workspace.columns.customer') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.items') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.payment') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.total') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.awb') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($rows as $order)
                    @php
                        $address = $order->shipping_address;
                        $quantity = $order->items->sum(fn ($item) => max(0, (int) $item->qty_to_ship));
                        $method = $order->payment ? (core()->getConfigData('sales.payment_methods.'.$order->payment->method.'.title') ?: $order->payment->method_title ?: $order->payment->method) : '—';
                    @endphp
                    <tr>
                        @if ($generator)
                            <td class="msp-ship-check"><input type="checkbox" name="order_ids[]" value="{{ $order->id }}" form="msp-ship-generate" data-msp-select-row aria-label="{{ trans('admin::seller-workspace.to-ship.select-order', ['order' => $order->increment_id]) }}"></td>
                        @endif
                        <td data-label="{{ trans('admin::seller-workspace.columns.order') }}">
                            @if (bouncer()->hasPermission('sales.orders.view'))
                                <a href="{{ route('admin.sales.orders.view', $order->id) }}"><strong>#{{ $order->increment_id }}</strong></a>
                            @else
                                <strong>#{{ $order->increment_id }}</strong>
                            @endif
                            <small>{{ $order->created_at?->diffForHumans() }}</small>
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.columns.customer') }}">
                            {{ $address ? trim($address->first_name.' '.$address->last_name) : trim($order->customer_first_name.' '.$order->customer_last_name) }}
                            <small>{{ $address ? implode(', ', array_filter([$address->city, trim($address->state.' '.$address->postcode)])) : '' }}</small>
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.items') }}">{{ number_format($quantity) }}</td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.payment') }}"><span class="msp-ship-paid">{{ $method }}</span></td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.total') }}"><strong>{{ core()->formatBasePrice($order->base_grand_total) }}</strong></td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.awb') }}">
                            <input type="text" name="awb[{{ $order->id }}]" form="msp-ship-awb" class="msp-awb" maxlength="40" pattern="[A-Za-z0-9\-]+" autocomplete="off" spellcheck="false" placeholder="{{ trans('admin::seller-workspace.to-ship.awb-placeholder') }}" aria-label="{{ trans('admin::seller-workspace.to-ship.awb-for', ['order' => $order->increment_id]) }}">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
</section>

@if ($rows->lastPage() > 1)
    @include('manpleasure-admin::seller-workspace.pager')
@endif

@if ($parcels && ! $parcels['error'])
    @include('manpleasure-admin::seller-workspace.pages.parcels')
@endif

@if ($onDemand->isNotEmpty())
    @include('manpleasure-admin::seller-workspace.pages.on_demand')
@endif

@if ($parcels && $parcels['error'])
    <p class="msp-ship-flash is-warning" role="status">{{ trans('admin::seller-workspace.manage-parcel.unavailable', ['message' => $parcels['error']]) }}</p>
@endif

@if ($generator === 'easyparcel' && $bookings->isNotEmpty())
    <section class="msw-card msp-ep-bookings">
        <div class="msw-card-head">
            <h2>{{ trans('admin::seller-workspace.to-ship.ep-bookings') }}</h2>
        </div>

        <p class="msw-add-note">{{ trans('admin::seller-workspace.to-ship.ep-bookings-help') }}</p>

        <div class="msw-table msw-table-soft msp-ship-table"><table>
            <thead><tr>
                <th>{{ trans('admin::seller-workspace.columns.order') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.ep-booking') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.awb') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.ep-price') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.ep-status') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.ep-label') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td data-label="{{ trans('admin::seller-workspace.columns.order') }}">
                            <strong>#{{ $booking->order?->increment_id ?? $booking->order_id }}</strong>
                            <small>{{ $booking->updated_at?->diffForHumans() }}</small>
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-booking') }}">
                            {{ $booking->parcel_no ?: '—' }}
                            @if ($booking->mode !== 'live')
                                <small>{{ trans('admin::seller-workspace.to-ship.ep-sandbox-booking') }}</small>
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.awb') }}">
                            @if ($booking->awb && $booking->tracking_url)
                                <a href="{{ $booking->tracking_url }}" target="_blank" rel="noopener noreferrer">{{ $booking->awb }}</a>
                            @else
                                {{ $booking->awb ?: '—' }}
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-price') }}">{{ $booking->price !== null ? core()->formatBasePrice((float) $booking->price) : '—' }}</td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-status') }}">
                            {{ trans('admin::seller-workspace.to-ship.ep-statuses.'.$booking->status) }}
                            @if ($booking->status !== 'shipped' && $booking->message)
                                <small>{{ $booking->message }}</small>
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-label') }}">
                            @if ($booking->label_url)
                                <a class="msw-button" href="{{ $booking->label_url }}" target="_blank" rel="noopener noreferrer">{{ trans('admin::seller-workspace.to-ship.ep-print') }}</a>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </section>
@endif
