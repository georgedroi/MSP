@php
    $statusTabs = [null, ...array_keys(\App\Support\EasyParcelClient::STATUSES)];
    $parcelRows = $parcels['parcels'];
@endphp

<section class="msw-card msp-parcels" data-msp-parcels>
    <div class="msw-card-head">
        <h2>{{ trans('admin::seller-workspace.manage-parcel.parcels') }}</h2>
        <form method="post" action="{{ route('admin.seller_workspace.to_ship.parcels.refresh') }}" class="msp-parcels-refresh">
            @csrf
            @if ($parcelStatus !== null)
                <input type="hidden" name="parcel_status" value="{{ $parcelStatus }}">
            @endif
            <button type="submit" class="msw-button">{{ trans('admin::seller-workspace.manage-parcel.refresh') }}</button>
        </form>
    </div>

    <p class="msw-add-note">{{ trans('admin::seller-workspace.manage-parcel.help') }}</p>

    <nav class="msp-parcel-tabs" aria-label="{{ trans('admin::seller-workspace.manage-parcel.tabs-label') }}">
        @foreach ($statusTabs as $tab)
            <a href="{{ route('admin.seller_workspace.to_ship', array_filter(['parcel_status' => $tab], fn ($value) => $value !== null)) }}#parcels" @if ($tab === $parcelStatus) aria-current="page" @endif>{{ trans('admin::seller-workspace.manage-parcel.statuses.'.($tab === null ? 'all' : \App\Support\EasyParcelClient::STATUSES[$tab])) }}</a>
        @endforeach
    </nav>

    <span id="parcels" class="msp-parcel-anchor"></span>

    @if ($parcelRows->isEmpty())
        <p class="msw-empty">{{ trans('admin::seller-workspace.manage-parcel.empty') }}</p>
    @else
        @php
            $anyCancellable = $parcelRows->contains('cancellable', true);
        @endphp

        @if ($anyCancellable)
            <form id="msp-parcel-cancel" method="post" action="{{ route('admin.seller_workspace.to_ship.parcels.cancel') }}" data-msp-ship-form>
                @csrf
                @if ($parcelStatus !== null)
                    <input type="hidden" name="parcel_status" value="{{ $parcelStatus }}">
                @endif
            </form>

            <div class="msp-ship-toolbar msp-parcel-cancel">
                <label class="msp-ep-field">
                    <span>{{ trans('admin::seller-workspace.manage-parcel.cancel-reason') }}</span>
                    <input type="text" name="remark" form="msp-parcel-cancel" class="msp-awb" required minlength="3" maxlength="200" autocomplete="off" placeholder="{{ trans('admin::seller-workspace.manage-parcel.cancel-reason-placeholder') }}">
                </label>
                <button type="submit" form="msp-parcel-cancel" class="msw-button msp-parcel-cancel-button">{{ trans('admin::seller-workspace.manage-parcel.cancel') }}</button>
            </div>

            <p class="msw-add-note">{{ trans('admin::seller-workspace.manage-parcel.cancel-help') }}</p>
        @endif

        <div class="msw-table msw-table-soft msp-ship-table msp-parcel-table"><table>
            <thead><tr>
                @if ($anyCancellable)
                    <th class="msp-ship-check"><input type="checkbox" data-msp-select-all="parcels" aria-label="{{ trans('admin::seller-workspace.manage-parcel.select-all') }}"></th>
                @endif
                <th>{{ trans('admin::seller-workspace.manage-parcel.parcel') }}</th>
                <th>{{ trans('admin::seller-workspace.columns.order') }}</th>
                <th>{{ trans('admin::seller-workspace.manage-parcel.receiver') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.awb') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.ep-status') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.ep-price') }}</th>
                <th>{{ trans('admin::seller-workspace.to-ship.ep-label') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($parcelRows as $parcel)
                    <tr data-msp-parcel="{{ $parcel['shipment_no'] }}">
                        @if ($anyCancellable)
                            <td class="msp-ship-check">
                                @if ($parcel['cancellable'])
                                    <input type="checkbox" name="parcels[]" value="{{ $parcel['shipment_no'] }}" form="msp-parcel-cancel" data-msp-select-row="parcels" aria-label="{{ trans('admin::seller-workspace.manage-parcel.select', ['parcel' => $parcel['shipment_no']]) }}">
                                @endif
                            </td>
                        @endif
                        <td data-label="{{ trans('admin::seller-workspace.manage-parcel.parcel') }}">
                            <strong>{{ $parcel['shipment_no'] }}</strong>
                            @if ($parcel['collection_date'])
                                <small>{{ trans('admin::seller-workspace.manage-parcel.collection', ['date' => substr($parcel['collection_date'], 0, 10)]) }}</small>
                            @endif
                            @if ($parcel['courier'])
                                <small>{{ $parcel['courier'] }}</small>
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.columns.order') }}">
                            @if ($parcel['order'])
                                @if (bouncer()->hasPermission('sales.orders.view'))
                                    <a href="{{ route('admin.sales.orders.view', $parcel['order']->id) }}"><strong>#{{ $parcel['order']->increment_id }}</strong></a>
                                @else
                                    <strong>#{{ $parcel['order']->increment_id }}</strong>
                                @endif
                                <small>{{ trans('admin::order-status.'.\App\Support\OrderWorkflow::current($parcel['order'])) }}</small>
                            @else
                                <small>{{ trans('admin::seller-workspace.manage-parcel.outside') }}</small>
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.manage-parcel.receiver') }}">
                            {{ $parcel['receiver'] ?: '—' }}
                            @if ($parcel['receiver_postcode'])
                                <small>{{ $parcel['receiver_postcode'] }}</small>
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.awb') }}">
                            @if ($parcel['awb'] && $parcel['tracking_url'])
                                <a href="{{ $parcel['tracking_url'] }}" target="_blank" rel="noopener noreferrer">{{ $parcel['awb'] }}</a>
                            @else
                                {{ $parcel['awb'] ?: '—' }}
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-status') }}">
                            <span @class(['msp-parcel-status', 'is-'.($parcel['status_code'] ?? 'unknown')])>{{ isset(\App\Support\EasyParcelClient::STATUSES[$parcel['status_code'] ?? -1]) ? trans('admin::seller-workspace.manage-parcel.statuses.'.\App\Support\EasyParcelClient::STATUSES[$parcel['status_code']]) : ($parcel['status'] ?: '—') }}</span>
                            @if ($parcel['tracking'])
                                <details class="msp-parcel-track">
                                    <summary>{{ $parcel['tracking']['status'] ?: trans('admin::seller-workspace.manage-parcel.track') }}@if ($parcel['tracking']['date']) <small>{{ $parcel['tracking']['date'] }}</small>@endif</summary>
                                    <ol>
                                        @foreach ($parcel['tracking']['events'] as $event)
                                            <li>
                                                <span>{{ $event['status'] }}</span>
                                                <small>{{ implode(' · ', array_filter([$event['date'], $event['location']])) }}</small>
                                            </li>
                                        @endforeach
                                    </ol>
                                </details>
                            @endif
                        </td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-price') }}">{{ $parcel['price'] !== null ? core()->formatBasePrice($parcel['price']) : '—' }}</td>
                        <td data-label="{{ trans('admin::seller-workspace.to-ship.ep-label') }}">
                            @if ($parcel['label_url'] && $parcel['status_code'] !== 0)
                                <a class="msw-button" href="{{ $parcel['label_url'] }}" target="_blank" rel="noopener noreferrer">{{ trans('admin::seller-workspace.to-ship.ep-print') }}</a>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endif

    @if ($parcelBefore || $parcels['next'])
        <nav class="msp-parcel-pager" aria-label="{{ trans('admin::seller-workspace.manage-parcel.pages') }}">
            @if ($parcelBefore)
                <a class="msw-button" href="{{ route('admin.seller_workspace.to_ship', array_filter(['parcel_status' => $parcelStatus], fn ($value) => $value !== null)) }}#parcels">{{ trans('admin::seller-workspace.manage-parcel.newest') }}</a>
            @endif
            @if ($parcels['next'])
                <a class="msw-button" href="{{ route('admin.seller_workspace.to_ship', array_filter(['parcel_status' => $parcelStatus, 'parcel_before' => $parcels['next']], fn ($value) => $value !== null)) }}#parcels">{{ trans('admin::seller-workspace.manage-parcel.older') }}</a>
            @endif
        </nav>
    @endif
</section>
