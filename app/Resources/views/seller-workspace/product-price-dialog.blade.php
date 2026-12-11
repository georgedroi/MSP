<dialog class="msw-modal msw-modal-price" id="msw-price-{{ $product->product_id }}" aria-labelledby="msw-price-title-{{ $product->product_id }}" data-msw-load="{{ route('admin.catalog.product_pricing.show', $product->product_id) }}" data-msw-kind="price">
    <form method="post" action="{{ route('admin.catalog.product_pricing.update', $product->product_id) }}" data-msw-json>
        @csrf
        @method('PUT')
        <input type="hidden" name="special_price_from" value="">
        <input type="hidden" name="special_price_to" value="">
        <h2 class="msw-modal-title" id="msw-price-title-{{ $product->product_id }}">{{ trans('admin::seller-workspace.actions.edit-price') }}</h2>
        <button type="button" class="msw-modal-close" data-msw-close aria-label="{{ trans('admin::seller-workspace.editor.close') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'close'])</button>
        <div class="msw-modal-body">
            <table class="msw-modal-table">
                <thead><tr>
                    <th>{{ trans('admin::seller-workspace.editor.product-info') }}</th>
                    <th>{{ trans('admin::seller-workspace.editor.retail') }}</th>
                    <th>{{ trans('admin::seller-workspace.editor.daily') }}</th>
                </tr></thead>
                <tbody><tr>
                    @include('manpleasure-admin::seller-workspace.product-sku')
                    <td data-label="{{ trans('admin::seller-workspace.editor.retail') }}">
                        <label class="msw-money"><span data-msw-currency></span><input type="text" inputmode="numeric" name="price" data-msw-money required aria-label="{{ trans('admin::seller-workspace.editor.retail') }}"></label>
                    </td>
                    <td data-label="{{ trans('admin::seller-workspace.editor.daily') }}">
                        <div class="msw-money-row">
                            <label class="msw-money"><span data-msw-currency></span><input type="text" inputmode="numeric" name="special_price" data-msw-money aria-label="{{ trans('admin::seller-workspace.editor.daily') }}"></label>
                            <button type="button" class="msw-clock" data-msw-date-open title="{{ trans('admin::seller-workspace.editor.date-title') }}" aria-label="{{ trans('admin::seller-workspace.editor.date-title') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'clock'])</button>
                        </div>
                    </td>
                </tr></tbody>
            </table>
        </div>
        <section class="msw-history" data-msw-history data-msw-empty="{{ trans('admin::seller-workspace.editor.history-empty') }}" data-msw-by="{{ trans('admin::seller-workspace.editor.history-by') }}">
            <b>{{ trans('admin::seller-workspace.editor.history') }}</b>
            <ol></ol>
        </section>
        <div class="msw-modal-foot">
            <small data-msw-message role="status"></small>
            <button type="button" class="msw-button msw-modal-cancel" data-msw-close>{{ trans('admin::seller-workspace.editor.cancel') }}</button>
            <button type="submit" class="msw-button msw-primary">{{ trans('admin::seller-workspace.editor.ok') }}</button>
        </div>

        <div class="msw-date" data-msw-date hidden data-msw-prev-year="{{ trans('admin::seller-workspace.editor.prev-year') }}" data-msw-prev-month="{{ trans('admin::seller-workspace.editor.prev-month') }}" data-msw-next-month="{{ trans('admin::seller-workspace.editor.next-month') }}" data-msw-next-year="{{ trans('admin::seller-workspace.editor.next-year') }}">
            <button type="button" class="msw-date-close" data-msw-date-close aria-label="{{ trans('admin::seller-workspace.editor.close') }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'close'])</button>
            <b>{{ trans('admin::seller-workspace.editor.date-title') }}</b>
            <div class="msw-date-select">
                <button type="button" data-msw-date-mode aria-expanded="false" data-msw-placeholder="{{ trans('admin::seller-workspace.editor.date-set') }}">
                    <span></span>
                    @include('manpleasure-admin::seller-workspace.icon', ['name' => 'down'])
                </button>
                <div class="msw-date-options" data-msw-date-options hidden>
                    <button type="button" data-msw-date-pick="long">{{ trans('admin::seller-workspace.editor.long-term') }}</button>
                    <button type="button" data-msw-date-pick="set">{{ trans('admin::seller-workspace.editor.set-date') }}</button>
                </div>
            </div>
            <div class="msw-date-range" data-msw-date-range hidden>
                <button type="button" data-msw-date-field>
                    <span data-msw-date-from data-msw-placeholder="{{ trans('admin::seller-workspace.editor.start') }}"></span>
                    <i>-</i>
                    <span data-msw-date-to data-msw-placeholder="{{ trans('admin::seller-workspace.editor.end') }}"></span>
                    @include('manpleasure-admin::seller-workspace.icon', ['name' => 'calendar'])
                </button>
                <div class="msw-calendar" data-msw-calendar hidden>
                    <div class="msw-calendar-head" data-msw-calendar-head></div>
                    <div class="msw-calendar-grid" data-msw-calendar-grid></div>
                    <div class="msw-calendar-foot"><button type="button" class="msw-button msw-primary" data-msw-calendar-ok>{{ trans('admin::seller-workspace.editor.ok') }}</button></div>
                </div>
            </div>
            <div class="msw-date-foot">
                <button type="button" class="msw-button msw-modal-cancel" data-msw-date-close>{{ trans('admin::seller-workspace.editor.cancel') }}</button>
                <button type="button" class="msw-button msw-primary" data-msw-date-confirm>{{ trans('admin::seller-workspace.editor.confirm') }}</button>
            </div>
        </div>
    </form>
</dialog>
