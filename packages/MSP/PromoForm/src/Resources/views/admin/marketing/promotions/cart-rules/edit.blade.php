@php
    $mspClassic = (request()->boolean('classic') || $cartRule->use_auto_generation)
        ? \MSP\PromoForm\Providers\PromoFormServiceProvider::classicView('edit')
        : null;
@endphp

@if ($mspClassic)
    {!! view()->file($mspClassic, ['cartRule' => $cartRule])->render() !!}
@else
    <x-admin::layouts>
        <x-slot:title>
            @lang('msp-promo-form::app.title.edit')
        </x-slot>

        @include('msp-promo-form::partials.form', ['mspRule' => $cartRule])
    </x-admin::layouts>
@endif
