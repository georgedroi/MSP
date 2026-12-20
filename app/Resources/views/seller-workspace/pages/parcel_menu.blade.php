@php
    $menuKey = 'admin::seller-workspace.manage-parcel.menu.';
    $labels = $parcel['status_code'] === 0 || ! $parcel['label_url'] ? [] : ($parcel['labels'] ?: ['' => $parcel['label_url']]);
    $icons = ['rebook' => 'cart', 'on-demand' => 'car', 'return' => 'return', 'report' => 'flag', 'cancel' => 'cancel'];
    $closed = array_filter(['return' => $parcel['status_code'] === 0, 'cancel' => ! $parcel['cancellable']]);
@endphp

<div class="msp-parcel-menu">
    @foreach (array_slice($labels, 0, 1, true) as $format => $url)
        <a class="msw-button" href="{{ $url }}" target="_blank" rel="noopener noreferrer">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ $format ? trans($menuKey.'awb', ['format' => $format]) : trans('admin::seller-workspace.to-ship.ep-print') }}</a>
    @endforeach

    <div class="msw-more">
        <button type="button" data-msw-more aria-expanded="false" aria-label="{{ trans($menuKey.'for', ['parcel' => $parcel['shipment_no']]) }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'more']) {{ trans($menuKey.'more') }}</button>
        <div class="msw-more-menu" hidden>
            @foreach ($labels as $format => $url)
                @if ($format)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'printer']) {{ trans($menuKey.'print', ['format' => $format]) }}</a>
                @endif
            @endforeach
            @foreach (\App\Support\ParcelActions::ACTIONS as $menuAction)
                @if ($closed[$menuAction] ?? false)
                    <span aria-disabled="true">@include('manpleasure-admin::seller-workspace.icon', ['name' => $icons[$menuAction]]) {{ trans($menuKey.$menuAction) }}</span>
                @else
                    <a href="{{ route('admin.seller_workspace.to_ship.parcels.action', [$parcel['shipment_no'], $menuAction]) }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => $icons[$menuAction]]) {{ trans($menuKey.$menuAction) }}</a>
                @endif
            @endforeach
        </div>
    </div>
</div>
