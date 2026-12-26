@php($filters = fn (array $changes) => route('admin.seller_workspace.product_views', array_filter(array_merge(['days' => $days, 'show' => $notOrdered ? 'not_ordered' : null], $changes))))

@include('manpleasure-admin::seller-workspace.heading')

<p class="msw-note">{{ trans('admin::seller-workspace.views.intro') }}</p>

@if (! $counting)
    <p class="msw-note" role="status">
        <strong>{{ trans('admin::seller-workspace.views.off') }}</strong>
        @if (bouncer()->hasPermission('configuration'))
            <a href="{{ route('admin.configuration.index', ['general', 'content']) }}">{{ trans('admin::seller-workspace.views.open-settings') }}</a>
        @endif
    </p>
@endif

<div class="msw-tabs">
    @foreach (collect($periods)->sort() as $period)
        <a href="{{ $filters(['days' => $period]) }}" @class(['is-active' => $days === $period])>{{ trans('admin::seller-workspace.views.days', ['days' => $period]) }}</a>
    @endforeach
</div>

<section class="msw-card">
    <div class="msw-tabs msw-tabs-sm">
        <a href="{{ $filters(['show' => null]) }}" @class(['is-active' => ! $notOrdered])>{{ trans('admin::seller-workspace.views.all') }}</a>
        <a href="{{ $filters(['show' => 'not_ordered']) }}" @class(['is-active' => $notOrdered])>{{ trans('admin::seller-workspace.views.not-ordered') }}</a>
    </div>

    <div class="msw-table"><table>
        <thead><tr>
            @foreach (['product', 'views', 'ordered', 'rate'] as $column)
                <th>{{ trans('admin::seller-workspace.views.'.$column) }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>
                        @if (bouncer()->hasPermission('catalog.products.edit'))
                            <a href="{{ route('admin.catalog.products.edit', $row->product_id) }}">{{ $row->product?->name ?: trans('admin::seller-workspace.views.missing') }}</a>
                        @else
                            {{ $row->product?->name ?: trans('admin::seller-workspace.views.missing') }}
                        @endif
                        <br><small>{{ $row->product?->sku }}</small>
                    </td>
                    <td>{{ number_format($row->total_views) }}</td>
                    <td>{{ number_format($row->units) }}</td>
                    <td>{{ number_format($row->units / max(1, $row->total_views) * 100, 1) }}</td>
                </tr>
            @empty
                <tr><td colspan="4"><p class="msw-empty">{{ trans('admin::seller-workspace.views.empty') }}</p></td></tr>
            @endforelse
        </tbody>
    </table></div>
</section>
@include('manpleasure-admin::seller-workspace.pager')
