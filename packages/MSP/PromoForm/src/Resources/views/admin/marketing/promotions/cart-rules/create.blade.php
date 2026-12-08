@php
    $mspClassic = request()->boolean('classic')
        ? \MSP\PromoForm\Providers\PromoFormServiceProvider::classicView('create')
        : null;
@endphp

@if ($mspClassic)
    {!! view()->file($mspClassic)->render() !!}
@else
    <x-admin::layouts>
        <x-slot:title>
            @lang('msp-promo-form::app.title.create')
        </x-slot>

        @include('msp-promo-form::partials.form', ['mspRule' => null])
    </x-admin::layouts>
@endif
