@php
    $isBare = in_array($errorCode, [500, 503]);
    $maintenanceText = $errorCode === 503 ? core()->getCurrentChannel()->maintenance_mode_text : null;
    $whatsappNumber = \App\Support\WhatsAppMessage::displayNumber();
@endphp

<x-shop::layouts
    :bare="$isBare"
    :has-feature="false"
    :has-footer="false"
>
    <x-slot:title>
        {{ $errorTitle ?? trans("shop::app.errors.{$errorCode}.title") }}
    </x-slot>

    <div @class(['mp-error-page', 'is-bare' => $isBare])>
        <div class="mp-error-box">
            @if ($isBare)
                <p class="mp-error-brand">{{ config('app.name') }}</p>
            @endif

            <p class="mp-error-code">{{ $errorCode }}</p>

            <h1>{{ $errorTitle ?? trans("shop::app.errors.{$errorCode}.title") }}</h1>

            <p class="mp-error-text">
                {{ $maintenanceText ?: ($errorDescription ?? trans("shop::app.errors.{$errorCode}.description")) }}
            </p>

            <div class="mp-error-actions">
                <a class="is-main" href="{{ route('shop.home.index') }}">@lang('shop::app.errors.go-to-home')</a>

                @if ($errorCode !== 503)
                    <a href="{{ route('shop.cms.page', 'customer-service') }}">{{ trans('manpleasure.checkout-page.contact-us') }}</a>
                @endif
            </div>

            @if ($whatsappNumber)
                <p class="mp-error-help">{{ trans('msp-storefront::app.header.whatsapp', ['number' => $whatsappNumber]) }}</p>
            @endif
        </div>
    </div>
</x-shop::layouts>
