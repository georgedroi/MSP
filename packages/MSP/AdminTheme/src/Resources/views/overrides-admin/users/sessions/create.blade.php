<x-admin::layouts.anonymous>
    <x-slot:title>
        @lang('admin::app.users.sessions.title')
    </x-slot>

    @php
        $loginDesign = app(\App\Repositories\LoginPageSettingRepository::class)->published();
        $loginSanitizer = app(\App\Support\ManPleasureLoginPageSanitizer::class);
        $logo = core()->getConfigData('general.design.admin_logo.logo_image');
    @endphp

    <div class="msp-lg" data-msp-studio-login>
        <aside class="msp-lg-brand">
            @if ($loginDesign)
                <div class="msp-login-branding" data-published-login-design v-pre>
                    {!! $loginSanitizer->cleanHtml($loginDesign->published_html) !!}
                </div>
            @else
                <p class="msp-lg-mark">
                    @if ($logo)
                        <img src="{{ Storage::url($logo) }}" alt="{{ config('app.name') }}">
                    @else
                        <b>{{ config('app.name') }}</b>
                    @endif
                    <span>{{ trans('msp-admin-theme::app.login.admin') }}</span>
                </p>
                <p class="msp-lg-line">{{ trans('msp-admin-theme::app.login.tagline') }}</p>
            @endif
        </aside>

        <main class="msp-lg-main">
            <form class="msp-lg-card" method="post" action="{{ route('admin.session.store') }}">
                @csrf

                <h1>{{ trans('msp-admin-theme::app.login.title') }}</h1>
                <p class="msp-lg-sub">{{ trans('msp-admin-theme::app.login.subtitle') }}</p>

                @foreach (['error', 'warning', 'success'] as $key)
                    @if (session($key))
                        <p @class(['msp-lg-flash', 'is-ok' => $key === 'success']) role="alert">{{ session($key) }}</p>
                    @endif
                @endforeach
                @if ($errors->any())
                    <p class="msp-lg-flash" role="alert">{{ $errors->first() }}</p>
                @endif

                <label class="msp-lg-field">
                    <span>@lang('admin::app.users.sessions.email')</span>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username" autofocus>
                </label>

                <label class="msp-lg-field">
                    <span>@lang('admin::app.users.sessions.password')</span>
                    <span class="msp-lg-pass">
                        <input type="password" id="password" name="password" required minlength="6" autocomplete="current-password">
                        <button type="button" id="visibilityIcon" onclick="switchVisibility()" aria-label="{{ trans('admin::app.users.sessions.show-password') }}" aria-controls="password" aria-pressed="false">{{ trans('msp-admin-theme::app.login.show') }}</button>
                    </span>
                </label>

                <div class="msp-lg-row">
                    <label class="msp-lg-remember">
                        <input type="checkbox" name="remember" value="1">
                        {{ trans('msp-admin-theme::app.login.remember') }}
                    </label>
                    <a href="{{ route('admin.forget_password.create') }}">@lang('admin::app.users.sessions.forget-password-link')</a>
                </div>

                <button type="submit" class="msp-lg-submit">@lang('admin::app.users.sessions.submit-btn')</button>

                <p class="msp-lg-note">{{ trans('msp-admin-theme::app.login.note') }}</p>
            </form>
        </main>
    </div>

    @push('scripts')
        @if ($loginDesign)
            <script type="module">
                const brandingStyle = document.createElement('style');
                brandingStyle.textContent = @js($loginSanitizer->cleanCss($loginDesign->published_css));
                document.head.appendChild(brandingStyle);
            </script>
        @endif
        <script>
            /**
             * Toggle password visibility and expose the current state to assistive technology.
             */
            function switchVisibility() {
                const passwordField = document.getElementById("password");
                const visibilityIcon = document.getElementById("visibilityIcon");

                passwordField.type = passwordField.type === "password" ? "text" : "password";
                visibilityIcon.setAttribute("aria-pressed", String(passwordField.type === "text"));
            }
        </script>
    @endpush

    @pushOnce('styles')
        <style>
            body:has(.msp-lg) { background: #f4f1ea; }
            .msp-lg { display: grid; grid-template-columns: minmax(0, 1fr) minmax(320px, 480px); min-height: 100vh; }
            .msp-lg-brand { display: flex; flex-direction: column; justify-content: flex-end; gap: 16px; min-width: 0; padding: 48px; background: #0e0e0f; color: #f4f1ea; overflow-wrap: anywhere; }
            .msp-lg-brand img { max-width: 100%; height: auto; }
            .msp-lg-mark { display: flex; flex-direction: column; gap: 6px; margin: 0; }
            .msp-lg-mark b { font-size: 28px; letter-spacing: .08em; }
            .msp-lg-mark img { max-width: 240px; }
            .msp-lg-mark span { color: #c9a24a; font-size: 13px; letter-spacing: .3em; }
            .msp-lg-line { max-width: 420px; margin: 0; color: #b9b4aa; font-size: 15px; line-height: 1.6; }
            .msp-lg-main { display: flex; align-items: center; justify-content: center; padding: 32px 20px; }
            .msp-lg-card { display: flex; flex-direction: column; gap: 14px; width: 100%; max-width: 380px; }
            .msp-lg-card h1 { margin: 0; color: #141414; font-size: 26px; }
            .msp-lg-sub { margin: -8px 0 4px; color: #6b665e; font-size: 14px; }
            .msp-lg-flash { margin: 0; padding: 10px 14px; border-radius: 8px; background: #f6e3e6; color: #9b2c3a; font-size: 13px; }
            .msp-lg-flash.is-ok { background: #e3f1e6; color: #2f6b3c; }
            .msp-lg-field { display: flex; flex-direction: column; gap: 6px; color: #4a463f; font-size: 13px; }
            .msp-lg-field input { width: 100%; min-height: 48px; padding: 10px 14px; border: 1px solid #ddd6c8; border-radius: 10px; background: #fff; color: #141414; font: inherit; font-size: 16px; }
            .msp-lg-field input:focus { border-color: #c9a24a; outline: 2px solid rgba(201, 162, 74, .35); }
            .msp-lg-pass { position: relative; display: block; }
            .msp-lg-pass input { padding-right: 72px; }
            .msp-lg-pass button { position: absolute; top: 0; right: 0; min-width: 64px; height: 48px; border: 0; background: none; color: #6b665e; font: inherit; font-size: 13px; cursor: pointer; }
            .msp-lg-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; font-size: 13px; }
            .msp-lg-row a { color: #141414; }
            .msp-lg-remember { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; color: #4a463f; }
            .msp-lg-remember input { width: 20px; height: 20px; accent-color: #c9a24a; }
            .msp-lg-submit { min-height: 50px; border: 0; border-radius: 10px; background: #c9a24a; color: #141414; font: inherit; font-size: 16px; font-weight: 700; cursor: pointer; }
            .msp-lg-submit:hover { background: #b8913b; }
            .msp-lg-note { margin: 0; color: #8a847a; font-size: 12px; }

            @media (max-width: 760px) {
                .msp-lg { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto 1fr; }
                .msp-lg-main { align-items: flex-start; padding-top: 28px; }
                .msp-lg-brand { padding: 28px 20px; }
                .msp-lg-mark b { font-size: 22px; }
                .msp-lg-line { display: none; }
            }
        </style>
    @endPushOnce
</x-admin::layouts.anonymous>
