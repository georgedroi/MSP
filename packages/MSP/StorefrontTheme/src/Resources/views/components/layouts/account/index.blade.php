@php
    $customer = auth()->guard('customer')->user();
@endphp

<x-shop::layouts :has-feature="false">
    <x-slot:title>
        {{ $title ?? '' }}
    </x-slot>

    <div class="msp-wrap msp-account">
        <p class="msp-eyebrow">@lang('msp-storefront::app.account.eyebrow')</p>

        <h1 class="msp-heading msp-account-title">{!! trans('msp-storefront::app.account.welcome', ['name' => '<em>'.e($customer?->first_name ?: $customer?->name).'</em>']) !!}</h1>

        <div class="msp-account-body">
            {{ $slot }}
        </div>
    </div>
</x-shop::layouts>
