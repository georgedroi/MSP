@php
    $studioMenu = app(\MSP\AdminTheme\Support\StudioMenu::class);
    $studioItems = $studioMenu->items();
    $studioActive = $studioMenu->activeItem();
    $studioRoute = (string) request()->route()?->getName();
    $studioBadges = $studioMenu->badges($studioItems['orders']['links'] ?? []);
    $studioBadge = array_sum($studioBadges);
    $studioAdmin = auth()->guard('admin')->user();
    $studioIcons = ['today' => 'home', 'orders' => 'box', 'products' => 'products', 'customers' => 'customers', 'promotions' => 'tag', 'finance' => 'chart', 'settings' => 'settings'];
    $studioHome = $studioItems['today']['url'] ?? route('admin.account.edit');
@endphp

@include('msp-admin-theme::menu-styles')

<aside class="msw-menu msp-studio-menu" aria-label="{{ trans('msp-admin-theme::app.menu.label') }}">
    <button type="button" class="msw-menu-toggle" data-msw-menu-toggle data-msw-collapse="{{ trans('admin::seller-workspace.menu.collapse') }}" data-msw-expand="{{ trans('admin::seller-workspace.menu.expand') }}" aria-label="{{ trans('admin::seller-workspace.menu.collapse') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'right'])</button>
    <a class="msw-logo msp-studio-logo" href="{{ $studioHome }}">
        <img class="msw-logo-mark" src="{{ asset('images/msp-admin-mark.png') }}" alt="{{ config('app.name') }}">
        <span class="msp-studio-word">MANSECRET</span>
        <span class="msp-studio-word">PLEASURE</span>
        <span class="msp-studio-tag">{{ trans('msp-admin-theme::app.menu.admin') }}</span>
    </a>
    <label class="msw-menu-search">
        <span class="msw-hidden">{{ trans('admin::seller-workspace.menu.search') }}</span>
        <input type="search" placeholder="{{ trans('admin::seller-workspace.menu.search') }}" data-msw-menu-search>
        @include('manpleasure-admin::seller-workspace.icon', ['name' => 'search'])
    </label>
    <button class="msw-menu-search-shortcut" type="button" data-msw-search-shortcut aria-label="{{ trans('admin::seller-workspace.menu.search') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'search'])</button>
    <nav class="msw-menu-list">
        @foreach ($studioItems as $item => $entry)
            <details @class(['msp-studio-item', 'msp-studio-single' => count($entry['links']) === 1, 'is-current' => $item === $studioActive]) @if ($item === $studioActive && count($entry['links']) > 1) open @endif data-msw-menu-group="{{ $item }}">
                <summary aria-controls="msw-menu-{{ $item }}" aria-expanded="{{ $item === $studioActive ? 'true' : 'false' }}" aria-label="{{ trans('admin::admin-navigation.toggle-section', ['name' => trans('msp-admin-theme::app.menu.items.'.$item)]) }}">
                    <a class="msp-studio-main" href="{{ $entry['url'] }}" @if ($item === $studioActive) aria-current="page" @endif @if ($item === 'orders') data-msw-live="menu-orders" @endif>
                        <span class="msp-studio-glyph" aria-hidden="true">@include('manpleasure-admin::seller-workspace.icon', ['name' => $studioIcons[$item] ?? 'common'])</span>
                        <span class="msp-studio-label">{{ trans('msp-admin-theme::app.menu.items.'.$item) }}</span>
                        @if ($item === 'orders' && $studioBadge > 0)
                            <span class="msp-studio-count" title="{{ trans('msp-admin-theme::app.menu.badge', ['count' => $studioBadge]) }}">{{ $studioBadge }}<span class="msw-hidden"> {{ trans('msp-admin-theme::app.menu.badge', ['count' => $studioBadge]) }}</span></span>
                        @endif
                    </a>
                    @if (count($entry['links']) > 1)
                        @include('manpleasure-admin::seller-workspace.icon', ['name' => 'up'])
                    @endif
                </summary>
                <div class="msw-menu-links" id="msw-menu-{{ $item }}">
                    @foreach ($entry['links'] as $link => $target)
                        <a href="{{ $target['url'] }}" @class(['is-active' => $target['route'] === $studioRoute]) @if ($target['route'] === $studioRoute) aria-current="page" @endif>{{ trans($target['label'] ?? 'msp-admin-theme::app.menu.links.'.$link) }}@if ($item === 'orders')<span class="msp-studio-sub" data-msw-live="menu-link-{{ $link }}">@if ($studioBadges[$link] ?? 0)<span class="msp-studio-count" title="{{ trans('msp-admin-theme::app.menu.badge', ['count' => $studioBadges[$link]]) }}">{{ $studioBadges[$link] }}<span class="msw-hidden"> {{ trans('msp-admin-theme::app.menu.badge', ['count' => $studioBadges[$link]]) }}</span></span>@endif</span>@endif</a>
                    @endforeach
                </div>
            </details>
        @endforeach
    </nav>
    <div class="msp-studio-foot">
        @if ($studioAdmin)
            <a class="msp-studio-me" href="{{ route('admin.account.edit') }}">
                <span class="msp-studio-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($studioAdmin->name, 0, 1)) }}</span>
                <span class="msp-studio-who">
                    <span class="msp-studio-name">{{ $studioAdmin->name }}</span>
                    <span class="msp-studio-role">{{ $studioAdmin->role?->name }}</span>
                </span>
            </a>
        @endif
        <a class="msp-studio-foot-link" href="{{ route('shop.home.index') }}" target="_blank" rel="noopener">
            @include('manpleasure-admin::seller-workspace.icon', ['name' => 'store'])
            <span>{{ trans('msp-admin-theme::app.menu.view-store') }}</span>
        </a>
        <form method="post" action="{{ route('admin.session.destroy') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="msp-studio-foot-link">
                @include('manpleasure-admin::seller-workspace.icon', ['name' => 'logout'])
                <span>{{ trans('msp-admin-theme::app.menu.sign-out') }}</span>
            </button>
        </form>
    </div>
</aside>
