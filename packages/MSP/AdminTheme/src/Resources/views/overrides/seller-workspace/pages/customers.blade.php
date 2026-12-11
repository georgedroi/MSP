@include('msp-admin-theme::orders-styles')
@include('msp-admin-theme::products-styles')
@include('msp-admin-theme::customers-styles')

@php
    $studio = $studioCustomers;
    $can = $studio['can'];
    $guests = $studio['guests'];
    $list = $guests ?? $rows;
    $money = fn ($value) => core()->formatBasePrice((float) $value);
    $day = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('j M Y') : '—';
    $initial = fn (?string $first, ?string $email) => mb_strtoupper(mb_substr(trim((string) $first) ?: (string) $email, 0, 1)) ?: '?';
@endphp

<div class="msp-orders msp-cu" data-msp-customers>
    <div class="msp-orders-head msp-pl-head">
        <div>
            <h1 class="msp-orders-title">{{ trans('msp-admin-theme::app.customers.title') }}</h1>
            <p class="msp-orders-sub">{{ trans('msp-admin-theme::app.customers.subtitle') }}</p>
        </div>
    </div>

    <nav class="msp-pl-chips" aria-label="{{ trans('msp-admin-theme::app.customers.groups-label') }}">
        <a @class(['is-on' => $studio['group'] === '']) href="{{ route('admin.seller_workspace.customers') }}" data-group="" @if ($studio['group'] === '') aria-current="page" @endif>{{ trans('msp-admin-theme::app.customers.all-groups') }}</a>
        @foreach ($studio['groups'] as $group)
            <a @class(['is-on' => $studio['group'] === $group['code']]) href="{{ route('admin.seller_workspace.customers', ['group' => $group['code']]) }}" data-group="{{ $group['code'] }}" @if ($studio['group'] === $group['code']) aria-current="page" @endif>{{ $group['name'] }}</a>
        @endforeach
        <a @class(['is-on' => $guests !== null]) href="{{ route('admin.seller_workspace.customers', ['group' => 'guest']) }}" data-group="guest" @if ($guests !== null) aria-current="page" @endif>{{ trans('msp-admin-theme::app.customers.guests') }} · <span>{{ $studio['guestCount'] }}</span></a>
    </nav>

    <div class="msp-cu-layout">
        <section class="msp-orders-card">
            <form class="msp-orders-filters" method="get" action="{{ route('admin.seller_workspace.customers') }}">
                @if ($studio['group'] !== '')
                    <input type="hidden" name="group" value="{{ $studio['group'] }}">
                @endif
                <label class="msp-orders-search">
                    <span class="msw-hidden">{{ trans('msp-admin-theme::app.customers.search-label') }}</span>
                    @include('manpleasure-admin::seller-workspace.icon', ['name' => 'search'])
                    <input type="search" name="search" value="{{ $search }}" maxlength="255" placeholder="{{ trans($guests ? 'msp-admin-theme::app.customers.search-guests' : 'msp-admin-theme::app.customers.search-placeholder') }}">
                </label>
                <button type="submit" class="msp-orders-btn">{{ trans('msp-admin-theme::app.orders.filter') }}</button>
                @if ($search)
                    <a class="msp-orders-reset" href="{{ route('admin.seller_workspace.customers', array_filter(['group' => $studio['group']])) }}">{{ trans('msp-admin-theme::app.orders.clear-filters') }}</a>
                @endif
            </form>

            <div class="msp-orders-table-wrap">
                <table class="msp-orders-table msp-cu-table">
                    <thead>
                        <tr>
                            <th>{{ trans('msp-admin-theme::app.customers.columns.customer') }}</th>
                            <th>{{ trans('msp-admin-theme::app.customers.columns.orders') }}</th>
                            <th>{{ trans('msp-admin-theme::app.customers.columns.spent') }}</th>
                            <th>{{ trans('msp-admin-theme::app.customers.columns.last') }}</th>
                            <th>{{ trans('msp-admin-theme::app.customers.columns.group') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($list as $row)
                            @php
                                $stat = $guests ? $row : $studio['stats']->get($row->id);
                                $name = trim($row->first_name.' '.$row->last_name);
                                $url = $guests ? ($can['orders'] ? route('admin.seller_workspace.orders', ['search' => $row->email]) : null) : ($can['view'] ? route('admin.msp_studio.customers.edit', $row->id) : null);
                            @endphp
                            <tr data-customer="{{ $guests ? $row->email : $row->id }}">
                                <td class="msp-cu-c-who">
                                    <span class="msp-cu-avatar" aria-hidden="true">{{ $initial($row->first_name, $row->email) }}</span>
                                    <span>
                                        @if ($url)
                                            <a href="{{ $url }}"><b>{{ $name ?: $row->email }}</b></a>
                                        @else
                                            <b>{{ $name ?: $row->email }}</b>
                                        @endif
                                        <small>{{ $row->email }}</small>
                                    </span>
                                </td>
                                <td class="msp-cu-c-num" data-label="{{ trans('msp-admin-theme::app.customers.columns.orders') }}">{{ (int) ($stat->orders ?? 0) }}</td>
                                <td class="msp-cu-c-num" data-label="{{ trans('msp-admin-theme::app.customers.columns.spent') }}">{{ $money($stat->spent ?? 0) }}</td>
                                <td data-label="{{ trans('msp-admin-theme::app.customers.columns.last') }}">{{ $day($stat->last_order ?? null) }}</td>
                                <td data-label="{{ trans('msp-admin-theme::app.customers.columns.group') }}"><span class="msp-cu-group">{{ $guests ? trans('msp-admin-theme::app.customers.guest') : ($row->group?->name ?? '—') }}</span>@unless ($guests || $row->status)<span class="msp-cu-blocked">{{ trans('msp-admin-theme::app.customers.blocked') }}</span>@endunless</td>
                            </tr>
                        @empty
                            <tr><td class="msp-orders-empty" colspan="5">{{ trans('msp-admin-theme::app.customers.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="msp-orders-foot">
                <span>{{ trans('msp-admin-theme::app.products.showing', ['from' => $list->firstItem() ?? 0, 'to' => $list->lastItem() ?? 0, 'total' => $list->total()]) }}</span>
                <span class="msp-orders-pages">
                    <a @if ($list->previousPageUrl()) href="{{ $list->previousPageUrl() }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.orders.previous') }}">‹</a>
                    <a @if ($list->nextPageUrl()) href="{{ $list->nextPageUrl() }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.orders.next') }}">›</a>
                </span>
            </div>
        </section>

        @if ($can['reviews'])
            <aside class="msp-orders-card msp-cu-reviews" aria-labelledby="msp-cu-reviews-title">
                <h2 id="msp-cu-reviews-title">{{ trans('msp-admin-theme::app.customers.reviews-title') }} · <span>{{ $studio['reviewCount'] }}</span></h2>
                <p class="msp-orders-sub">{{ trans('msp-admin-theme::app.customers.reviews-sub') }}</p>
                @forelse ($studio['reviews'] as $review)
                    <article class="msp-cu-review" data-review="{{ $review->id }}">
                        <p class="msp-cu-review-head"><b>{{ $review->product?->name ?? '—' }}</b> · {{ trans('msp-admin-theme::app.customers.rating', ['rating' => (int) $review->rating]) }}</p>
                        @if ($review->title)
                            <p class="msp-cu-review-title">{{ $review->title }}</p>
                        @endif
                        <p class="msp-cu-review-text">“{{ \Illuminate\Support\Str::limit((string) $review->comment, 220) }}”</p>
                        <p class="msp-cu-review-by">{{ $review->name }}</p>
                        @if ($can['approve'])
                            <div class="msp-cu-review-actions">
                                @foreach (['approved' => 'approve', 'disapproved' => 'hide'] as $value => $label)
                                    <form method="post" action="{{ route('admin.customers.customers.review.update', $review->id) }}" data-msw-json>
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="{{ $value }}">
                                        <button type="submit" @class(['msp-orders-btn', 'is-gold' => $value === 'approved'])>{{ trans('msp-admin-theme::app.customers.'.$label) }}</button>
                                        <small data-msw-message role="status"></small>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="msp-cu-none">{{ trans('msp-admin-theme::app.customers.reviews-none') }}</p>
                @endforelse
                @if ($studio['reviewCount'] > count($studio['reviews']))
                    <a class="msp-orders-reset" href="{{ route('admin.seller_workspace.reviews', ['status' => 'pending']) }}">{{ trans('msp-admin-theme::app.customers.reviews-all') }}</a>
                @endif
            </aside>
        @endif
    </div>
</div>
