@php
    $logo = core()->getConfigData('general.design.admin_logo.logo_image');
    $supportEmail = core()->getAdminEmailDetails()['email'] ?? 'support@example.com';
@endphp

<x-admin::layouts.anonymous>
    <x-slot:title>
        {{ $errorTitle ?? trans("admin::app.errors.{$errorCode}.title") }}
    </x-slot>

    <div class="msp-err">
        <div class="msp-err-card">
            <p class="msp-err-brand">
                @if ($logo)
                    <img src="{{ Storage::url($logo) }}" id="logo-image" alt="{{ config('app.name') }}">
                @else
                    {{ config('app.name') }}
                @endif
            </p>

            <img class="msp-err-art" src="{{ bagisto_asset('images/error.svg', 'admin') }}" alt="">

            <p class="msp-err-code">{{ $errorCode }}</p>

            <h1>{{ $errorTitle ?? trans("admin::app.errors.{$errorCode}.title") }}</h1>

            <p class="msp-err-text">{{ $errorDescription ?? trans("admin::app.errors.{$errorCode}.description") }}</p>

            <div class="msp-err-actions">
                <a class="is-main" href="{{ route('admin.dashboard.index') }}">@lang('admin::app.errors.dashboard')</a>
                <button type="button" onclick="history.back()">@lang('admin::app.errors.go-back')</button>
            </div>

            <p class="msp-err-help">
                {!! clean_content(trans('admin::app.errors.support', [
                    'link'  => 'mailto:'.$supportEmail,
                    'email' => $supportEmail,
                    'class' => 'msp-err-link',
                ])) !!}
            </p>
        </div>
    </div>

    @push('styles')
        <style>
            .msp-err { display: grid; place-items: center; min-height: 100vh; padding: 24px 16px; background: #f4f1ea; color: #0e0e0f; }
            .msp-err-card { width: min(520px, 100%); padding: 40px 28px; border-radius: 12px; background: #fff; text-align: center; }
            .msp-err-brand { margin: 0 0 24px; font-size: 18px; font-weight: 700; letter-spacing: .1em; }
            .msp-err-brand img { max-width: 200px; margin: 0 auto; }
            .msp-err-art { height: 120px; margin: 0 auto; }
            .msp-err-code { margin: 16px 0 0; padding-bottom: 14px; color: #856315; font-size: 56px; font-weight: 700; line-height: 1; }
            .msp-err h1 { margin: 12px 0 0; font-size: 22px; font-weight: 700; }
            .msp-err-text { margin: 8px 0 0; font-size: 15px; line-height: 1.6; }
            .msp-err-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 24px; }
            .msp-err-actions :is(a, button) { display: inline-flex; align-items: center; min-height: 44px; padding: 0 22px; border: 1px solid #0e0e0f; border-radius: 8px; background: transparent; color: #0e0e0f; font-size: 14px; font-weight: 700; }
            .msp-err-actions .is-main { background: #0e0e0f; color: #fff; }
            .msp-err-help { margin: 24px 0 0; font-size: 13px; line-height: 1.6; }
            .msp-err-link { color: #856315; font-weight: 700; text-decoration: underline; }
        </style>
    @endpush
</x-admin::layouts.anonymous>
