@if ($logo = core()->getConfigData('general.design.admin_logo.logo_image'))
    <img
        class="msp-admin-login-logo"
        src="{{ Storage::url($logo) }}"
        alt="{{ config('app.name') }}"
    />
@else
    <h1 class="msp-admin-login-brand">{{ config('app.name') }}</h1>

    @pushOnce('styles')
        <style>
            body:has(.msp-admin-login-brand){background:#1d1f24 url('{{ asset('images/msp-admin-login-pattern.jpg') }}') center/480px auto repeat fixed!important}
            body:has(.msp-admin-login-brand)::before{content:"";position:fixed;inset:0;z-index:-1;background:rgba(18,19,23,.45);pointer-events:none}
            .msp-admin-login-brand{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
            .msp-admin-login-brand + div{box-shadow:0 24px 60px rgba(0,0,0,.55)}
        </style>
    @endPushOnce
@endif

@pushOnce('styles')
    <style>
        .msp-admin-login-logo{display:block;width:240px;max-width:88vw;height:auto;object-fit:contain}
    </style>
@endPushOnce
