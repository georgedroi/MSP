@include('manpleasure-admin::seller-workspace.product-form.styles')

<nav class="msw-crumb" aria-label="{{ trans('admin::seller-workspace.home') }}">
    <a href="{{ $overviewUrl }}">{{ trans('admin::seller-workspace.home') }}</a>
    @include('manpleasure-admin::seller-workspace.icon', ['name' => 'right'])
    <a href="{{ route('admin.seller_workspace.products') }}">{{ trans('admin::seller-workspace.pages.products') }}</a>
    @include('manpleasure-admin::seller-workspace.icon', ['name' => 'right'])
    <strong>{{ trans(isset($editing) ? 'admin::seller-workspace.add.edit-title' : 'admin::seller-workspace.pages.add-product') }}</strong>
</nav>
<h1>{{ trans(isset($editing) ? 'admin::seller-workspace.add.edit-title' : 'admin::seller-workspace.titles.add-product') }}</h1>
<p class="msw-pf-intro">{{ trans('admin::seller-workspace.form.intro') }}</p>

<div class="msw-pf" data-msw-add data-msw-form="new">
    <div class="msw-pf-main">
        <section class="msw-pf-card" id="msw-pf-basics" aria-labelledby="msw-pf-basics-title">
            <h2 id="msw-pf-basics-title">{{ trans('admin::seller-workspace.form.basics') }}</h2>

            <div class="msw-pf-field" role="group" aria-labelledby="msw-pf-photos-label">
                <div class="msw-pf-label" id="msw-pf-photos-label">{{ trans('admin::seller-workspace.form.photos') }}</div>
                <div class="msw-pf-photos" id="msw-images">
                    <ul class="msw-pf-photo-list" id="msw-pf-photo-list"></ul>
                    <label class="msw-pf-drop" id="msw-images-add" data-msw-field="images">
                        @include('manpleasure-admin::seller-workspace.icon', ['name' => 'image'])
                        <span><b>{{ trans('admin::seller-workspace.form.photos-add') }}</b><small>{{ trans('admin::seller-workspace.form.photos-add-hint') }}</small></span>
                        <input type="file" id="msw-images-input" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="msw-images-note">
                    </label>
                </div>
                <p class="msw-pf-note" id="msw-images-note" data-msw-note="{{ trans('admin::seller-workspace.form.photos-note') }}" aria-live="polite">{{ trans('admin::seller-workspace.form.photos-note') }}</p>
            </div>

            <div class="msw-pf-field">
                <label class="msw-pf-label" for="msw-name">{{ trans('admin::seller-workspace.form.name') }}</label>
                <div class="msw-pf-count-wrap">
                    <input type="text" class="msw-pf-input" id="msw-name" maxlength="255" autocomplete="off" placeholder="{{ trans('admin::seller-workspace.form.name-placeholder') }}" data-msw-field="name">
                    <small class="msw-pf-count" id="msw-name-count" aria-hidden="true">0/255</small>
                </div>
                <p class="msw-pf-error" id="msw-error-name" hidden></p>
            </div>
        </section>

        <section class="msw-pf-card" id="msw-pf-category" aria-labelledby="msw-pf-category-title">
            <div class="msw-pf-head">
                <h2 id="msw-pf-category-title">{{ trans('admin::seller-workspace.form.category') }}</h2>
                <input type="search" class="msw-pf-input msw-pf-search" id="msw-category" autocomplete="off" aria-label="{{ trans('admin::seller-workspace.form.category-find') }}" placeholder="{{ trans('admin::seller-workspace.form.category-find') }}" data-msw-field="category_id">
            </div>
            <div class="msw-pf-cats" id="msw-pf-mains" role="group" aria-label="{{ trans('admin::seller-workspace.form.category-mains') }}"></div>
            <div class="msw-pf-subs">
                <div class="msw-pf-sublabel" id="msw-pf-sublabel"></div>
                <div class="msw-pf-pills" id="msw-pf-subs" role="group" aria-labelledby="msw-pf-sublabel"></div>
            </div>
            <p class="msw-pf-error" id="msw-error-category_id" hidden></p>
            <div>
                <button type="button" class="msw-pf-link" id="msw-extra-toggle" aria-expanded="false" aria-controls="msw-extra-category">{{ trans('admin::seller-workspace.form.extra-show') }}</button>
                <div class="msw-pf-extra" id="msw-extra-category" hidden>
                    <p class="msw-pf-note">{{ trans('admin::seller-workspace.form.extra-help') }}</p>
                    <div id="msw-pf-extra-groups"></div>
                </div>
                <p class="msw-pf-error" id="msw-error-extra_category_ids" hidden></p>
            </div>
        </section>
    </div>

    <aside class="msw-pf-side" id="msw-pf-side" aria-label="{{ trans('admin::seller-workspace.form.side') }}"></aside>
</div>

<dialog class="msw-modal msw-pf-dialog" id="msw-pf-change" aria-labelledby="msw-pf-change-title">
    <h2 class="msw-modal-title" id="msw-pf-change-title">{{ trans('admin::seller-workspace.form.change-title') }}</h2>
    <div class="msw-modal-body"><p>{{ trans('admin::seller-workspace.form.change-body') }}</p></div>
    <div class="msw-modal-foot">
        <button type="button" class="msw-button msw-modal-cancel" data-msw-pf-change="keep">{{ trans('admin::seller-workspace.form.change-keep') }}</button>
        <button type="button" class="msw-button msw-primary" data-msw-pf-change="confirm">{{ trans('admin::seller-workspace.form.change-confirm') }}</button>
    </div>
</dialog>

<script type="application/json" id="msw-entry">{!! json_encode([
    'categories' => $entry['categories'],
    'families' => $entry['families'],
    'productTypes' => $entry['productTypes'],
    'numeric' => $entry['numeric'],
    'currency' => preg_replace('/[\d.,\s]/u', '', core()->formatBasePrice(0)),
    'csrf' => csrf_token(),
    'product' => $editing ?? null,
    'urls' => [
        'store' => isset($editing) ? route('admin.catalog.product_entry.update', $editing['id']) : $entry['urls']['store'],
        'sku' => $entry['urls']['sku'],
        'descriptionImage' => $entry['urls']['descriptionImage'],
        'done' => [
            0 => $back ?? route('admin.seller_workspace.products', ['tab' => 'inactive']),
            1 => $back ?? route('admin.seller_workspace.products', ['tab' => 'active']),
            'draft' => $back ?? route('admin.seller_workspace.products', ['tab' => 'draft']),
        ],
    ],
    'text' => [
        'form' => trans('admin::seller-workspace.form'),
        'add' => trans('admin::seller-workspace.add'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@include('manpleasure-admin::seller-workspace.product-form.script')
