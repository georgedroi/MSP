@php
    $key = 'admin::seller-workspace.manage-parcel.';
    $parcelNo = $parcel['shipment_no'];
    $address = $order?->shipping_address;
    $customerAddress = $address ? implode(', ', array_filter([preg_replace('/\s*\R\s*/', ', ', trim((string) $address->address)), trim($address->postcode.' '.$address->city), $address->state])) : '';
    $sender = (array) config('manpleasure-jnt.sender');
    $storeAddress = implode(', ', array_filter([preg_replace('/\s*\R\s*/', ', ', trim((string) ($sender['address'] ?? ''))), trim(($sender['postcode'] ?? '').' '.($sender['city'] ?? ''))]));
    $store = ['name' => $sender['name'] ?? '', 'phone' => $sender['phone'] ?? '', 'address' => $storeAddress];
    $customer = ['name' => $address ? trim($address->first_name.' '.$address->last_name) : '', 'phone' => $address?->phone, 'address' => $customerAddress];
    [$from, $to] = $action === 'return' ? [$customer, $store] : [$store, $customer];
    $isBooking = in_array($action, ['rebook', 'return', 'on-demand'], true);
    $report = session('parcel-report');
@endphp

<nav class="msw-crumb" aria-label="{{ trans('admin::seller-workspace.home') }}">
    <a href="{{ $overviewUrl }}">{{ trans('admin::seller-workspace.home') }}</a>
    @include('manpleasure-admin::seller-workspace.icon', ['name' => 'right'])
    <a href="{{ route('admin.seller_workspace.to_ship') }}#parcels">{{ trans('admin::seller-workspace.pages.to_ship') }}</a>
    @include('manpleasure-admin::seller-workspace.icon', ['name' => 'right'])
    <strong>{{ trans($key.'menu.'.$action) }}</strong>
</nav>
<h1>{{ trans($key.'menu.'.$action) }}</h1>

@if (session('to-ship-error'))
    <p class="msp-ship-flash is-error" role="alert">{{ session('to-ship-error') }}</p>
@endif

@if ($errors->any())
    <p class="msp-ship-flash is-error" role="alert">{{ $errors->first() }}</p>
@endif

<section class="msw-card msp-parcel-action" data-msp-parcel-action="{{ $action }}">
    <dl class="msp-parcel-facts">
        <div>
            <dt>{{ trans($key.'parcel') }}</dt>
            <dd><strong>{{ $parcelNo }}</strong> <small>{{ implode(' · ', array_filter([$parcel['courier'], $parcel['awb'], $parcel['status']])) }}</small></dd>
        </div>
        @if ($order)
            <div>
                <dt>{{ trans('admin::seller-workspace.columns.order') }}</dt>
                <dd><strong>#{{ $order->increment_id }}</strong> <small>{{ trans('admin::order-status.'.\App\Support\OrderWorkflow::current($order)) }}</small></dd>
            </div>
        @endif
        @if ($isBooking && $order && $address)
            <div>
                <dt>{{ trans($key.'action.from') }}</dt>
                <dd>{{ $from['name'] }} <small>{{ implode(' · ', array_filter([$from['phone'], $from['address']])) }}</small></dd>
            </div>
            <div>
                <dt>{{ trans($key.'action.to') }}</dt>
                <dd>{{ $to['name'] }} <small>{{ implode(' · ', array_filter([$to['phone'], $to['address']])) }}</small></dd>
            </div>
        @endif
    </dl>

    @if ($refusal)
        <p class="msp-ship-flash is-warning" role="status">{{ $refusal }}</p>
        <p class="msp-ship-toolbar"><a class="msw-button" href="{{ route('admin.seller_workspace.to_ship') }}#parcels">{{ trans($key.'action.back') }}</a></p>
    @elseif ($action === 'cancel')
        <p class="msw-add-note">{{ trans($key.'cancel-help') }}</p>

        <form id="msp-parcel-form" method="post" action="{{ route('admin.seller_workspace.to_ship.parcels.cancel') }}" data-msp-ship-form>
            @csrf
            <input type="hidden" name="parcels[]" value="{{ $parcelNo }}">
            <label class="msp-ep-field">
                <span>{{ trans($key.'cancel-reason') }}</span>
                <input type="text" name="remark" class="msp-awb msp-plain" required minlength="3" maxlength="200" autocomplete="off" value="{{ old('remark') }}" placeholder="{{ trans($key.'cancel-reason-placeholder') }}">
            </label>
        </form>
        <div class="msp-ship-toolbar">
            <button type="submit" form="msp-parcel-form" class="msw-button msp-parcel-cancel-button">{{ trans($key.'menu.cancel') }}</button>
            <a class="msw-button" href="{{ route('admin.seller_workspace.to_ship') }}#parcels">{{ trans($key.'action.back') }}</a>
        </div>
    @elseif ($action === 'report')
        @if ($report)
            <p class="msp-ship-flash" role="status">{{ trans($key.'report.ready') }}</p>
            <pre class="msp-parcel-report">{{ $report['message'] }}</pre>
            <div class="msp-ship-toolbar">
                <a class="msw-button msp-ship-gold" href="{{ $report['link'] }}" target="_blank" rel="noopener noreferrer">{{ trans($key.'report.send') }}</a>
                <a class="msw-button" href="{{ route('admin.seller_workspace.to_ship') }}#parcels">{{ trans($key.'action.back') }}</a>
            </div>
        @else
            <p class="msw-add-note">{{ trans($key.'report.help') }}</p>

            <form id="msp-parcel-form" method="post" action="{{ route('admin.seller_workspace.to_ship.parcels.report', $parcelNo) }}" data-msp-ship-form>
                @csrf
                <label class="msp-ep-field">
                    <span>{{ trans($key.'report.type') }}</span>
                    <select name="type" class="msp-ep-select" required>
                        @foreach (\App\Support\ParcelActions::REPORT_TYPES as $type)
                            <option value="{{ $type }}" @selected(old('type') === $type)>{{ trans($key.'report.types.'.$type) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="msp-ep-field">
                    <span>{{ trans($key.'report.details') }}</span>
                    <textarea name="details" class="msp-awb msp-plain msp-parcel-text" rows="4" required minlength="5" maxlength="1000">{{ old('details') }}</textarea>
                </label>
            </form>
            <div class="msp-ship-toolbar">
                <button type="submit" form="msp-parcel-form" class="msw-button msp-ship-gold">{{ trans($key.'report.prepare') }}</button>
                <a class="msw-button" href="{{ route('admin.seller_workspace.to_ship') }}#parcels">{{ trans($key.'action.back') }}</a>
            </div>
        @endif
    @else
        <p class="msw-add-note">{{ trans($key.'action.'.($action === 'return' ? 'return-help' : ($replaces ? 'replace-help' : 'extra-help')), ['order' => $order->increment_id]) }}</p>

        @if ($action === 'on-demand')
            <p class="msw-add-note">{{ trans($key.'on-demand.help') }}</p>

            <form id="msp-parcel-quote" method="post" action="{{ route('admin.seller_workspace.to_ship.parcels.on_demand.quotes', $parcelNo) }}" data-msp-ship-form>
                @csrf
                @foreach (['pickup' => [$storeAddress, $lastPickup], 'dropoff' => [$customerAddress, null]] as $point => [$place, $known])
                    <label class="msp-ep-field">
                        <span>{{ trans($key.'on-demand.'.$point) }}</span>
                        <input type="text" name="{{ $point }}" class="msp-awb msp-plain" required maxlength="2000" autocomplete="off" value="{{ $points[$point] ?? old($point, $known) }}" placeholder="4.597500, 101.090100">
                    </label>
                    <a class="msp-parcel-map" href="https://www.google.com/maps/search/?{{ http_build_query(['api' => 1, 'query' => $place]) }}" target="_blank" rel="noopener noreferrer">{{ trans($key.'on-demand.map') }}</a>
                @endforeach
                <label class="msp-ep-field">
                    <span>{{ trans($key.'on-demand.remark') }}</span>
                    <input type="text" name="remark" class="msp-awb msp-plain" maxlength="200" autocomplete="off" value="{{ $points['remark'] ?? old('remark') }}">
                </label>
            </form>
            <div class="msp-ship-toolbar">
                <button type="submit" form="msp-parcel-quote" @class(['msw-button', 'msp-ship-gold' => ! $quote])>{{ trans($key.'on-demand.quote') }}</button>
                @if (! $quote)
                    <a class="msw-button" href="{{ route('admin.seller_workspace.to_ship') }}#parcels">{{ trans($key.'action.back') }}</a>
                @endif
            </div>
        @endif

        @if ($quote)
            <form id="msp-parcel-form" method="post" action="{{ route('admin.seller_workspace.to_ship.parcels.'.str_replace('-', '_', $action), $parcelNo) }}" data-msp-ship-form>
                @csrf
                <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
                @if ($action !== 'return')
                    <input type="hidden" name="replaces" value="{{ (int) $replaces }}">
                @endif

                @if ($action === 'on-demand')
                    @foreach (['pickup', 'dropoff', 'remark'] as $field)
                        <input type="hidden" name="{{ $field }}" value="{{ $points[$field] ?? '' }}">
                    @endforeach
                    <fieldset class="msp-parcel-vehicles">
                        <legend>{{ trans($key.'on-demand.vehicle') }}</legend>
                        @foreach ($quote['quotes'] as $option)
                            <label>
                                <input type="radio" name="service_id" value="{{ $option['service_id'] }}" required @checked($loop->first)>
                                <input type="hidden" name="prices[{{ $option['service_id'] }}]" value="{{ $option['price'] }}">
                                <span>{{ trim($option['courier'].' '.$option['vehicle']) }} @if ($option['weight_limit'])<small>{{ $option['weight_limit'] }}</small>@endif</span>
                                <strong>{{ core()->formatBasePrice($option['price']) }}</strong>
                            </label>
                        @endforeach
                    </fieldset>
                @else
                    <input type="hidden" name="price" value="{{ $quote['price'] }}">
                    <p class="msp-parcel-price"><span>{{ $quote['courier'] }}</span> <strong>{{ core()->formatBasePrice($quote['price']) }}</strong></p>
                    @if ($replaces)
                        <input type="hidden" name="date" value="{{ now()->toDateString() }}">
                    @else
                        <label class="msp-ep-field">
                            <span>{{ trans($key.'action.date') }}</span>
                            <input type="date" name="date" class="msp-awb msp-plain" required min="{{ now()->toDateString() }}" max="{{ now()->addDays(\App\Support\ParcelActions::DATE_DAYS)->toDateString() }}" value="{{ old('date', now()->toDateString()) }}">
                        </label>
                    @endif
                @endif

                @if ($toCheck)
                    <label class="msp-parcel-check">
                        <input type="checkbox" name="checked" value="1" required>
                        <span>{{ trans($key.'action.checked') }}</span>
                    </label>
                @endif
            </form>

            <p class="msp-ep-credit">{{ trans($key.'credit') }} <strong>{{ core()->formatBasePrice($quote['balance']) }}</strong></p>

            <div class="msp-ship-toolbar">
                <button type="submit" form="msp-parcel-form" class="msw-button msp-ship-gold">{{ trans($key.'action.book') }}</button>
                <a class="msw-button" href="{{ route('admin.seller_workspace.to_ship') }}#parcels">{{ trans($key.'action.back') }}</a>
            </div>
        @endif
    @endif
</section>
