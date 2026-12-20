@php
    $key = 'admin::seller-workspace.manage-parcel.';
@endphp

<section class="msw-card msp-on-demand">
    <div class="msw-card-head">
        <h2>{{ trans($key.'on-demand.title') }}</h2>
    </div>

    <div class="msw-table msw-table-soft msp-ship-table"><table>
        <thead><tr>
            <th>{{ trans($key.'parcel') }}</th>
            <th>{{ trans('admin::seller-workspace.columns.order') }}</th>
            <th>{{ trans('admin::seller-workspace.to-ship.ep-status') }}</th>
            <th>{{ trans('admin::seller-workspace.to-ship.ep-price') }}</th>
            <th>{{ trans($key.'menu.cancel') }}</th>
        </tr></thead>
        <tbody>
            @foreach ($onDemand as $delivery)
                @php
                    $booking = $delivery['booking'];
                @endphp
                <tr data-msp-on-demand="{{ $booking->parcel_no }}">
                    <td data-label="{{ trans($key.'parcel') }}">
                        <strong>{{ $booking->parcel_no }}</strong>
                        <small>{{ $booking->courier }}</small>
                        <small>{{ core()->formatDate($booking->created_at, 'd M Y H:i') }}</small>
                    </td>
                    <td data-label="{{ trans('admin::seller-workspace.columns.order') }}">
                        @if (bouncer()->hasPermission('sales.orders.view'))
                            <a href="{{ route('admin.sales.orders.view', $booking->order_id) }}"><strong>#{{ $booking->order->increment_id }}</strong></a>
                        @else
                            <strong>#{{ $booking->order->increment_id }}</strong>
                        @endif
                    </td>
                    <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-status') }}">
                        {{ $booking->status === 'cancelled' ? trans($key.'statuses.cancelled') : ($delivery['status'] ?: '—') }}
                        @if ($booking->tracking_url)
                            <small><a href="{{ $booking->tracking_url }}" target="_blank" rel="noopener noreferrer">{{ trans($key.'on-demand.track') }}</a></small>
                        @endif
                    </td>
                    <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-price') }}">{{ core()->formatBasePrice((float) $booking->price) }}</td>
                    <td data-label="{{ trans($key.'menu.cancel') }}">
                        @if ($delivery['cancellable'])
                            <form id="msp-on-demand-{{ $booking->id }}" class="msp-on-demand-cancel" method="post" action="{{ route('admin.seller_workspace.to_ship.parcels.on_demand.cancel', $booking->id) }}" data-msp-ship-form>
                                @csrf
                                <input type="text" name="remark" class="msp-awb msp-plain" required minlength="3" maxlength="200" autocomplete="off" aria-label="{{ trans($key.'cancel-reason') }}" placeholder="{{ trans($key.'cancel-reason-placeholder') }}">
                            </form>
                            <button type="submit" form="msp-on-demand-{{ $booking->id }}" class="msw-button msp-parcel-cancel-button">{{ trans($key.'menu.cancel') }}</button>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
</section>
