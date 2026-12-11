@include('msp-admin-theme::orders-styles')
@include('msp-admin-theme::products-styles')
@include('msp-admin-theme::promotions-styles')

@php
    $promo = $studioPromotions;
    $can = $promo['can'];
@endphp

<div class="msp-orders msp-pr" data-msp-promotions>
    <div class="msp-orders-head msp-pl-head">
        <div>
            <h1 class="msp-orders-title">{{ trans('msp-admin-theme::app.promotions.title') }}</h1>
            <p class="msp-orders-sub">{{ trans('msp-admin-theme::app.promotions.subtitle') }}</p>
        </div>
        @if ($can['create'])
            <a class="msp-orders-btn is-gold" href="{{ route('admin.marketing.promotions.cart_rules.create') }}">+ {{ trans('msp-admin-theme::app.promotions.new') }}</a>
        @endif
    </div>

    @if (session('success'))
        <p class="msp-pr-flash" role="status">{{ session('success') }}</p>
    @endif

    <nav class="msp-pl-chips" aria-label="{{ trans('msp-admin-theme::app.promotions.tabs-label') }}">
        @foreach ($promo['counts'] as $key => $count)
            <a @class(['is-on' => $promo['tab'] === $key]) href="{{ route('admin.seller_workspace.promotions', ['tab' => $key]) }}" data-tab="{{ $key }}" @if ($promo['tab'] === $key) aria-current="page" @endif>{{ trans('msp-admin-theme::app.promotions.tabs.'.$key) }} · <span>{{ $count }}</span></a>
        @endforeach
    </nav>

    <div class="msp-pr-grid">
        @forelse ($promo['cards'] as $card)
            <article class="msp-pr-card" data-promotion="{{ $card['id'] }}">
                <div class="msp-pr-top">
                    <span class="msp-pr-kind">{{ trans('msp-admin-theme::app.promotions.kind.'.$card['kind']) }}</span>
                    <span class="msp-pr-state is-{{ $card['state'] }}" data-state="{{ $card['state'] }}">{{ trans('msp-admin-theme::app.promotions.state.'.$card['state']) }}</span>
                </div>
                <h2 class="msp-pr-headline">{{ $card['headline'] }}</h2>
                <p class="msp-pr-name">{{ $card['name'] }}</p>
                <p class="msp-pr-code">{{ $card['code'] ?? trans('msp-admin-theme::app.promotions.no-code') }}</p>
                <dl class="msp-pr-facts">
                    <div><dt>{{ trans('msp-admin-theme::app.promotions.runs') }}</dt><dd>{{ $card['dates'] }}</dd></div>
                    <div><dt>{{ trans('msp-admin-theme::app.promotions.used') }}</dt><dd>{{ $card['limit'] ? trans('msp-admin-theme::app.promotions.used-of', ['count' => $card['used'], 'limit' => $card['limit']]) : trans_choice('msp-admin-theme::app.promotions.used-times', $card['used'], ['count' => $card['used']]) }}</dd></div>
                </dl>
                <div class="msp-pr-actions">
                    @if ($can['edit'] && $card['state'] !== 'ended')
                        <form method="post" action="{{ route('admin.msp_studio.promotions.status', $card['id']) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="{{ $card['on'] ? 0 : 1 }}">
                            <button type="submit" class="msp-pl-switch" role="switch" aria-checked="{{ $card['on'] ? 'true' : 'false' }}" aria-label="{{ trans('msp-admin-theme::app.promotions.switch-for', ['name' => $card['name']]) }}"><span></span>{{ trans('msp-admin-theme::app.promotions.'.($card['on'] ? 'on' : 'off')) }}</button>
                        </form>
                    @else
                        <span></span>
                    @endif
                    <div class="msp-pr-links">
                        @if ($can['copy'])
                            <a href="{{ route('admin.marketing.promotions.cart_rules.copy', $card['id']) }}">{{ trans('msp-admin-theme::app.promotions.duplicate') }}</a>
                        @endif
                        @if ($can['edit'])
                            <a href="{{ route('admin.marketing.promotions.cart_rules.edit', $card['id']) }}">{{ trans('msp-admin-theme::app.promotions.edit') }}</a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <p class="msp-pr-empty">{{ trans('msp-admin-theme::app.promotions.empty.'.$promo['tab']) }}</p>
        @endforelse
    </div>

    @if ($can['sales'])
        <section class="msp-pr-sale">
            <div>
                <h2>{{ trans('msp-admin-theme::app.promotions.sale-title') }}</h2>
                <p>{{ trans('msp-admin-theme::app.promotions.sale-text') }} {{ trans_choice('msp-admin-theme::app.promotions.sale-count', $promo['sales'], ['count' => $promo['sales']]) }}</p>
            </div>
            <div class="msp-pr-links">
                <a href="{{ route('admin.marketing.promotions.catalog_rules.index') }}">{{ trans('msp-admin-theme::app.promotions.sale-list') }}</a>
                @if ($can['salesCreate'])
                    <a class="is-dark" href="{{ route('admin.marketing.promotions.catalog_rules.create') }}">{{ trans('msp-admin-theme::app.promotions.sale-new') }}</a>
                @endif
            </div>
        </section>
    @endif
</div>
