@include('msp-admin-theme::orders-styles')
@include('msp-admin-theme::products-styles')

@php
    $can = $studioProducts['can'];
    $keep = array_filter(['search' => $search, 'category' => $category ?? null]);
    $low = \App\Repositories\ProductStockRepository::LOW_STOCK_LIMIT;
    $editable = \MSP\AdminTheme\Http\Controllers\ProductQuickEditController::EDITABLE_TYPES;
    $money = app(\App\Support\ProductCurrency::class);
@endphp

<div class="msp-orders msp-pl" data-msp-products data-token="{{ csrf_token() }}" data-saving="{{ trans('msp-admin-theme::app.products.saving') }}" data-failed="{{ trans('msp-admin-theme::app.products.failed') }}" data-low="{{ trans('msp-admin-theme::app.products.low') }}" data-out="{{ trans('msp-admin-theme::app.products.out') }}" data-low-limit="{{ $low }}">
    <div class="msp-orders-head msp-pl-head">
        <div>
            <h1 class="msp-orders-title">{{ trans('msp-admin-theme::app.products.title') }}</h1>
            <p class="msp-orders-sub">{{ trans('msp-admin-theme::app.products.subtitle') }}</p>
        </div>
        @if ($can['add'])
            <a class="msp-orders-btn is-gold" href="{{ route('admin.seller_workspace.add_product') }}">+ {{ trans('msp-admin-theme::app.products.add') }}</a>
        @endif
    </div>

    <nav class="msp-pl-chips" aria-label="{{ trans('msp-admin-theme::app.products.chips-label') }}">
        @foreach ($studioProducts['chips'] as $key => $query)
            <a @class(['is-on' => $studioProducts['chip'] === $key]) href="{{ route('admin.seller_workspace.products', $query + $keep) }}" data-chip="{{ $key }}" @if ($studioProducts['chip'] === $key) aria-current="page" @endif>{{ trans('msp-admin-theme::app.products.chips.'.$key) }} · <span>{{ number_format($studioProducts['counts'][$key]) }}</span></a>
        @endforeach
    </nav>

    <section class="msp-orders-card">
        <form class="msp-orders-filters" method="get" action="{{ route('admin.seller_workspace.products') }}">
            @if ($stockFilter)
                <input type="hidden" name="stock" value="{{ $stockFilter }}">
            @else
                <input type="hidden" name="tab" value="{{ $tab }}">
            @endif
            <label class="msp-orders-search">
                <span class="msw-hidden">{{ trans('msp-admin-theme::app.products.search-label') }}</span>
                @include('manpleasure-admin::seller-workspace.icon', ['name' => 'search'])
                <input type="search" name="search" value="{{ $search }}" maxlength="255" placeholder="{{ trans('msp-admin-theme::app.products.search-placeholder') }}">
            </label>
            <label>
                <span class="msw-hidden">{{ trans('msp-admin-theme::app.products.category-label') }}</span>
                <select name="category">
                    <option value="">{{ trans('msp-admin-theme::app.products.category-all') }}</option>
                    @foreach ($studioProducts['categories'] as $option)
                        <option value="{{ $option['id'] }}" @selected(($category ?? null) === $option['id'])>{{ str_repeat('— ', $option['depth']) }}{{ $option['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="msp-orders-btn">{{ trans('msp-admin-theme::app.orders.filter') }}</button>
            @if ($keep)
                <a class="msp-orders-reset" href="{{ route('admin.seller_workspace.products', $stockFilter ? ['stock' => $stockFilter] : ['tab' => $tab]) }}">{{ trans('msp-admin-theme::app.orders.clear-filters') }}</a>
            @endif
        </form>

        <div class="msp-orders-table-wrap">
            <table class="msp-orders-table msp-pl-table">
                <thead>
                    <tr>
                        <th>{{ trans('msp-admin-theme::app.products.columns.product') }}</th>
                        <th>{{ trans('msp-admin-theme::app.products.columns.price') }}</th>
                        <th>{{ trans('msp-admin-theme::app.products.columns.stock') }}</th>
                        <th>{{ trans('msp-admin-theme::app.products.columns.status') }}</th>
                        <th><span class="msw-hidden">{{ trans('msp-admin-theme::app.orders.columns.action') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $product)
                        @php
                            $id = (int) $product->product_id;
                            $own = in_array($product->type, $editable, true);
                            $qty = (int) $product->quantity;
                            $tracked = $own && $product->manage_stock !== 0 && $product->manage_stock !== '0';
                            $flag = $tracked ? ($qty <= 0 ? 'out' : ($qty <= $low ? 'low' : null)) : null;
                            $deal = $studioProducts['deals'][$id] ?? null;
                            $onDeal = $deal && $deal['state'] === 'on';
                        @endphp
                        <tr data-product="{{ $id }}">
                            <td class="msp-pl-c-name">
                                <strong>{{ $product->name }}</strong>
                                <small>{{ $studioProducts['rowCategories'][$id] ?? trans('msp-admin-theme::app.products.no-category') }} · {{ trans('msp-admin-theme::app.order.sku', ['sku' => $product->sku]) }}</small>
                            </td>
                            <td class="msp-pl-c-price">
                                <span class="msp-pl-price">
                                    <strong @class(['is-deal' => $onDeal])>{{ $money->format($onDeal ? $deal['special'] : (float) $product->price) }}</strong>
                                    @if ($own && $can['price'])
                                        <button type="button" class="msp-pl-pen" data-msw-open="msw-price-{{ $id }}" aria-label="{{ trans('msp-admin-theme::app.products.edit-price', ['name' => $product->name]) }}" title="{{ trans('msp-admin-theme::app.products.edit-price', ['name' => $product->name]) }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'pencil'])</button>
                                    @endif
                                </span>
                                @if ($onDeal)
                                    <s class="msp-pl-was">{{ $money->format((float) $product->price) }}</s>
                                @endif
                                @if ($deal)
                                    <small @class(['msp-pl-deal', 'is-on' => $onDeal]) data-msp-deal="{{ $deal['state'] }}">{{ trans('msp-admin-theme::app.products.deal.'.($onDeal && $deal['to'] ? 'until' : $deal['state']), ['percent' => $deal['percent'], 'price' => $money->format($deal['special']), 'from' => $deal['from'], 'to' => $deal['to']]) }}</small>
                                @endif
                            </td>
                            <td class="msp-pl-c-stock">
                                <span class="msp-pl-stock">
                                    @if ($tracked && $can['stock'])
                                        <label class="msp-pl-cell">
                                            <span class="msw-hidden">{{ trans('msp-admin-theme::app.products.stock-for', ['name' => $product->name]) }}</span>
                                            <input type="number" inputmode="numeric" min="0" step="1" value="{{ $qty }}" data-msp-quick="stock" data-url="{{ route('admin.msp_studio.products.stock', $id) }}" required>
                                        </label>
                                    @elseif ($own)
                                        {{ number_format($qty) }}
                                    @else
                                        <span class="msp-op-muted">{{ trans('msp-admin-theme::app.products.variants') }}</span>
                                    @endif
                                    <span @class(['msp-orders-pill', 'is-gold' => $flag === 'low', 'is-wine' => $flag === 'out']) data-msp-flag @if (! $flag) hidden @endif>{{ $flag ? trans('msp-admin-theme::app.products.'.$flag) : '' }}</span>
                                </span>
                                <small class="msp-pl-note" data-msp-note role="status"></small>
                            </td>
                            <td class="msp-pl-c-status">
                                @if ($can['status'])
                                    <form method="post" action="{{ route('admin.seller_workspace.product_lifecycle', $id) }}">
                                        @csrf
                                        <input type="hidden" name="state" value="{{ $product->status ? 'offline' : 'online' }}">
                                        <button type="submit" class="msp-pl-switch" role="switch" aria-checked="{{ $product->status ? 'true' : 'false' }}" aria-label="{{ trans('msp-admin-theme::app.products.switch-for', ['name' => $product->name]) }}"><span></span>{{ trans('msp-admin-theme::app.products.'.($product->status ? 'shown' : 'hidden')) }}</button>
                                    </form>
                                @else
                                    {{ trans('msp-admin-theme::app.products.'.($product->status ? 'shown' : 'hidden')) }}
                                @endif
                            </td>
                            <td class="msp-orders-action">
                                @if ($can['edit'])
                                    <a class="msp-orders-btn is-light" href="{{ route('admin.seller_workspace.edit_product', $id) }}">{{ trans('msp-admin-theme::app.products.edit') }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="msp-orders-empty" colspan="5">{{ trans('msp-admin-theme::app.products.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="msp-orders-foot">
            <span>{{ trans('msp-admin-theme::app.products.showing', ['from' => $rows->firstItem() ?? 0, 'to' => $rows->lastItem() ?? 0, 'total' => $rows->total()]) }}</span>
            <span class="msp-orders-pages">
                <a @if ($rows->previousPageUrl()) href="{{ $rows->previousPageUrl() }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.orders.previous') }}">‹</a>
                <a @if ($rows->nextPageUrl()) href="{{ $rows->nextPageUrl() }}" @else aria-disabled="true" @endif aria-label="{{ trans('msp-admin-theme::app.orders.next') }}">›</a>
            </span>
        </div>
    </section>

    @if ($can['price'])
        @foreach ($rows as $product)
            @continue(! in_array($product->type, $editable, true))
            @include('manpleasure-admin::seller-workspace.product-price-dialog')
        @endforeach
    @endif
</div>

<script>
    (function () {
        const root = document.querySelector('[data-msp-products]');

        if (! root) {
            return;
        }

        const save = async (input) => {
            const cell = input.closest('td');
            const note = cell.querySelector('[data-msp-note]');
            const field = input.dataset.mspQuick;

            if (! input.checkValidity() || input.value === input.dataset.saved) {
                return;
            }

            note.className = 'msp-pl-note';
            note.textContent = root.dataset.saving;

            try {
                const response = await fetch(input.dataset.url, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.token, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ [field]: input.value }),
                });
                const body = await response.json().catch(() => ({}));

                if (! response.ok) {
                    throw new Error(body.message || root.dataset.failed);
                }

                input.value = input.dataset.saved = String(body.value);
                note.classList.add('is-ok');
                note.textContent = body.message;

                if (field === 'stock') {
                    const flag = cell.querySelector('[data-msp-flag]');
                    const qty = Number(body.value);
                    const kind = qty <= 0 ? 'out' : (qty <= Number(root.dataset.lowLimit) ? 'low' : null);

                    flag.hidden = ! kind;
                    flag.className = 'msp-orders-pill' + (kind === 'out' ? ' is-wine' : (kind === 'low' ? ' is-gold' : ''));
                    flag.textContent = kind ? root.dataset[kind] : '';
                }
            } catch (error) {
                note.classList.add('is-bad');
                note.textContent = error.message;
                input.value = input.dataset.saved;
            }
        };

        root.querySelectorAll('[data-msp-quick]').forEach((input) => {
            input.dataset.saved = input.value;
            input.addEventListener('change', () => save(input));
            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    input.blur();
                }
            });
        });
    })();
</script>
