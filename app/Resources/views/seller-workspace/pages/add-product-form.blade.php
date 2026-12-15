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
@includeIf('manpleasure-admin::seller-workspace.product-form.studio-top')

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
                        <span><b>{{ trans('admin::seller-workspace.form.photos-add') }}</b><small>{{ trans('admin::seller-workspace.form.photos-add-hint') }}</small><small class="msw-pf-drop-size" data-photo-size>{{ trans('admin::seller-workspace.form.photos-size') }}</small></span>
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

        <section class="msw-pf-card" id="msw-pf-price" aria-labelledby="msw-pf-price-title">
            <h2 id="msw-pf-price-title">{{ trans('admin::seller-workspace.form.price-title') }}</h2>

            <div class="msw-pf-modes" role="group" aria-label="{{ trans('admin::seller-workspace.form.price-title') }}">
                <button type="button" class="msw-pf-mode" data-msw-mode="single" aria-pressed="true"><b>{{ trans('admin::seller-workspace.form.mode-single') }}</b><small>{{ trans('admin::seller-workspace.form.mode-single-hint') }}</small></button>
                <button type="button" class="msw-pf-mode" id="msw-var-enable" data-msw-mode="multi" aria-pressed="false"><b>{{ trans('admin::seller-workspace.form.mode-multi') }}</b><small>{{ trans('admin::seller-workspace.form.mode-multi-hint') }}</small></button>
            </div>

            <div class="msw-pf-row" id="msw-pf-single">
                <div class="msw-pf-field msw-pf-grow">
                    <label class="msw-pf-label" for="msw-price">{{ trans('admin::seller-workspace.form.price') }} (<span data-msw-currency></span>)</label>
                    <input type="text" class="msw-pf-input" id="msw-price" inputmode="decimal" autocomplete="off" placeholder="0.00" data-msw-field="price" data-msw-pf-money>
                    <p class="msw-pf-error" id="msw-error-price" hidden></p>
                </div>
                <div class="msw-pf-field msw-pf-grow-small">
                    <label class="msw-pf-label" for="msw-stock">{{ trans('admin::seller-workspace.form.stock') }}</label>
                    <input type="text" class="msw-pf-input" id="msw-stock" inputmode="numeric" autocomplete="off" placeholder="0" data-msw-field="stock" data-msw-pf-integer>
                    <p class="msw-pf-error" id="msw-error-stock" hidden></p>
                </div>
            </div>

            <div class="msw-pf-field">
                <label class="msw-pf-label" for="msw-sku" id="msw-sku-label" data-msw-single-text="{{ trans('admin::seller-workspace.form.sku') }}" data-msw-multi-text="{{ trans('admin::seller-workspace.form.sku-main') }}">{{ trans('admin::seller-workspace.form.sku') }}</label>
                <div class="msw-pf-inline">
                    <div class="msw-pf-count-wrap msw-pf-grow">
                        <input type="text" class="msw-pf-input" id="msw-sku" maxlength="200" autocomplete="off" placeholder="{{ trans('admin::seller-workspace.form.sku-placeholder') }}" data-msw-field="sku">
                        <small class="msw-pf-count" id="msw-sku-count" aria-hidden="true">0/200</small>
                    </div>
                    <button type="button" class="msw-pf-button" id="msw-sku-create">{{ trans('admin::seller-workspace.form.sku-create') }}</button>
                </div>
                <p class="msw-pf-note" id="msw-sku-note" data-msw-single-text="{{ trans('admin::seller-workspace.form.sku-note') }}" data-msw-multi-text="{{ trans('admin::seller-workspace.form.sku-main-note') }}">{{ trans('admin::seller-workspace.form.sku-note') }}</p>
                <p class="msw-pf-error" id="msw-error-sku" hidden></p>
            </div>

            <div class="msw-pf-versions" id="msw-pf-versions" hidden>
                <div id="msw-variations" class="msw-pf-options"></div>
                <button type="button" class="msw-pf-dashed" id="msw-var-add">{{ trans('admin::seller-workspace.form.option-add') }}</button>
                <div id="msw-var-list" class="msw-pf-versions-list" hidden>
                    <div class="msw-pf-all" role="group" aria-labelledby="msw-var-all-title">
                        <b id="msw-var-all-title"></b>
                        <input type="text" class="msw-pf-input" id="msw-var-all-price" inputmode="decimal" autocomplete="off" data-msw-pf-money aria-label="{{ trans('admin::seller-workspace.form.all-price') }}" placeholder="{{ trans('admin::seller-workspace.form.price') }}">
                        <input type="text" class="msw-pf-input" id="msw-var-all-stock" inputmode="numeric" autocomplete="off" data-msw-pf-integer aria-label="{{ trans('admin::seller-workspace.form.all-stock') }}" placeholder="{{ trans('admin::seller-workspace.form.stock') }}">
                        <button type="button" class="msw-pf-button msw-pf-dark" id="msw-var-apply">{{ trans('admin::seller-workspace.form.all-apply') }}</button>
                        <button type="button" class="msw-pf-button" id="msw-var-skus">{{ trans('admin::seller-workspace.form.all-skus') }}</button>
                    </div>
                    <p class="msw-pf-note" id="msw-var-all-note" aria-live="polite"></p>
                    <div class="msw-pf-tablewrap" tabindex="0" role="region" aria-labelledby="msw-var-table-caption">
                        <table class="msw-pf-table" id="msw-var-table">
                            <caption id="msw-var-table-caption">{{ trans('admin::seller-workspace.form.versions') }}</caption>
                        </table>
                    </div>
                </div>
                <p class="msw-pf-error" id="msw-error-variations" hidden></p>
                <p class="msw-pf-error" id="msw-error-variation_rows" hidden></p>
            </div>

            <div class="msw-pf-row msw-pf-divided">
                <div class="msw-pf-field msw-pf-grow">
                    <label class="msw-pf-label" for="msw-weight">{{ trans('admin::seller-workspace.form.weight') }}</label>
                    <div class="msw-pf-inline msw-pf-wrap" role="group" aria-label="{{ trans('admin::seller-workspace.form.weight') }}">
                        <input type="text" class="msw-pf-input msw-pf-weight" id="msw-weight" inputmode="decimal" autocomplete="off" placeholder="0.25" aria-describedby="msw-weight-note" data-msw-field="weight">
                        @foreach (['0.1', '0.25', '0.5', '1'] as $weight)
                            <button type="button" class="msw-pf-pill msw-pf-quick" data-msw-weight="{{ $weight }}" aria-pressed="false" aria-label="{{ trans('admin::seller-workspace.form.weight-pick', ['weight' => $weight]) }}">{{ $weight }}</button>
                        @endforeach
                    </div>
                    <p class="msw-pf-note" id="msw-weight-note">{{ trans('admin::seller-workspace.form.weight-note') }}</p>
                    <p class="msw-pf-error" id="msw-error-weight" hidden></p>
                </div>
                <div class="msw-pf-field msw-pf-grow" id="msw-cost-field" hidden>
                    <label class="msw-pf-label" for="msw-cost">{{ trans('admin::seller-workspace.form.cost') }} (<span data-msw-currency></span>) <small>{{ trans('admin::seller-workspace.form.optional') }}</small></label>
                    <input type="text" class="msw-pf-input" id="msw-cost" inputmode="decimal" autocomplete="off" placeholder="0.00" aria-describedby="msw-cost-note" data-msw-field="cost" data-msw-pf-money>
                    <p class="msw-pf-note" id="msw-cost-note" aria-live="polite"></p>
                    <p class="msw-pf-error" id="msw-error-cost" hidden></p>
                </div>
            </div>

            <div class="msw-pf-divided" id="msw-pf-sale">
                <button type="button" class="msw-pf-switch" id="msw-sale-toggle" role="switch" aria-checked="false" aria-controls="msw-pf-sale-fields"><span class="msw-pf-switch-track" aria-hidden="true"><span></span></span><span><b>{{ trans('admin::seller-workspace.form.sale') }}</b></span></button>
                <div id="msw-pf-sale-fields" hidden>
                    <div class="msw-pf-row">
                        <div class="msw-pf-field msw-pf-grow-small">
                            <label class="msw-pf-label" for="msw-special-price">{{ trans('admin::seller-workspace.form.sale-price') }} (<span data-msw-currency></span>)</label>
                            <input type="text" class="msw-pf-input" id="msw-special-price" inputmode="decimal" autocomplete="off" placeholder="0.00" data-msw-field="special_price" data-msw-pf-money>
                            <p class="msw-pf-error" id="msw-error-special_price" hidden></p>
                        </div>
                        <div class="msw-pf-field msw-pf-grow-small">
                            <label class="msw-pf-label" for="msw-special-from">{{ trans('admin::seller-workspace.form.sale-from') }}</label>
                            <input type="date" class="msw-pf-input" id="msw-special-from" data-msw-field="special_price_from">
                            <p class="msw-pf-error" id="msw-error-special_price_from" hidden></p>
                        </div>
                        <div class="msw-pf-field msw-pf-grow-small">
                            <label class="msw-pf-label" for="msw-special-to">{{ trans('admin::seller-workspace.form.sale-to') }}</label>
                            <input type="date" class="msw-pf-input" id="msw-special-to" data-msw-field="special_price_to">
                            <p class="msw-pf-error" id="msw-error-special_price_to" hidden></p>
                        </div>
                    </div>
                    <p class="msw-pf-note">{{ trans('admin::seller-workspace.form.sale-note') }}</p>
                </div>
            </div>
        </section>

        <section class="msw-pf-card" id="msw-pf-description" aria-labelledby="msw-pf-description-title">
            <div class="msw-pf-head">
                <h2 id="msw-pf-description-title">{{ trans('admin::seller-workspace.form.description') }}</h2>
                <button type="button" class="msw-pf-button" id="msw-description-outline">{{ trans('admin::seller-workspace.form.outline') }}</button>
            </div>
            <div class="msw-pf-editor-wrap" data-msw-field="description">
                <div class="msw-pf-tools" role="toolbar" aria-label="{{ trans('admin::seller-workspace.form.tools') }}">
                    @foreach (['justifyLeft' => 'align-left', 'justifyCenter' => 'align-center', 'justifyRight' => 'align-right', 'insertUnorderedList' => 'list-bullet', 'insertOrderedList' => 'list-number'] as $command => $tool)
                        <button type="button" class="msw-pf-icon-button" data-msw-format="{{ $command }}" title="{{ trans('admin::seller-workspace.add.tool-'.$tool) }}" aria-label="{{ trans('admin::seller-workspace.add.tool-'.$tool) }}">@include('manpleasure-admin::seller-workspace.icon', ['name' => $tool])</button>
                    @endforeach
                    <button type="button" class="msw-pf-tool-text" id="msw-description-image">@include('manpleasure-admin::seller-workspace.icon', ['name' => 'image']) {{ trans('admin::seller-workspace.add.tool-image') }}</button>
                </div>
                <div class="msw-pf-editor" id="msw-description" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="msw-pf-description-title" aria-describedby="msw-description-progress msw-error-description" data-placeholder="{{ trans('admin::seller-workspace.form.description-placeholder') }}"></div>
            </div>
            <div class="msw-pf-progress">
                <span class="msw-pf-progress-bar" aria-hidden="true"><span id="msw-description-bar"></span></span>
                <span id="msw-description-progress" aria-live="polite"></span>
            </div>
            <p class="msw-pf-note" id="msw-description-message" aria-live="polite" hidden></p>
            <p class="msw-pf-error" id="msw-error-description" hidden></p>
            <button type="button" class="msw-pf-link" id="msw-short-toggle" aria-expanded="false" aria-controls="msw-short-row">{{ trans('admin::seller-workspace.form.short-toggle') }}</button>
            <div class="msw-pf-field" id="msw-short-row" hidden>
                <label class="msw-pf-label" for="msw-short">{{ trans('admin::seller-workspace.form.short') }} <small>{{ trans('admin::seller-workspace.form.optional') }}</small></label>
                <div class="msw-pf-count-wrap">
                    <textarea class="msw-pf-input" id="msw-short" rows="2" maxlength="255" placeholder="{{ trans('admin::seller-workspace.add.short-placeholder') }}" data-msw-field="short_description"></textarea>
                    <small class="msw-pf-count msw-pf-count-low" id="msw-short-count" aria-hidden="true">0/255</small>
                </div>
                <p class="msw-pf-error" id="msw-error-short_description" hidden></p>
            </div>
        </section>

        <section class="msw-pf-card" id="msw-pf-details" aria-labelledby="msw-pf-details-title">
            <div>
                <h2 id="msw-pf-details-title">{{ trans('admin::seller-workspace.form.details') }} <small>{{ trans('admin::seller-workspace.form.optional') }}</small></h2>
                <p class="msw-pf-note" id="msw-details-note"></p>
            </div>
            <div class="msw-pf-details" id="msw-spec"></div>
        </section>

        <section class="msw-pf-card" id="msw-pf-store" aria-labelledby="msw-pf-store-title">
            <h2 id="msw-pf-store-title">{{ trans('admin::seller-workspace.form.store') }}</h2>
            <div class="msw-pf-switches">
                <button type="button" class="msw-pf-switch" id="msw-status" role="switch" aria-checked="true"><span class="msw-pf-switch-track" aria-hidden="true"><span></span></span><span><b>{{ trans('admin::seller-workspace.form.visible') }}</b><small>{{ trans('admin::seller-workspace.form.visible-hint') }}</small></span></button>
                <button type="button" class="msw-pf-switch" id="msw-new" role="switch" aria-checked="false"><span class="msw-pf-switch-track" aria-hidden="true"><span></span></span><span><b>{{ trans('admin::seller-workspace.form.new') }}</b><small>{{ trans('admin::seller-workspace.form.new-hint') }}</small></span></button>
            </div>
            <div class="msw-pf-divided msw-pf-field" role="group" aria-labelledby="msw-tags-title">
                <div class="msw-pf-head">
                    <b class="msw-pf-label" id="msw-tags-title">{{ trans('admin::seller-workspace.form.tags') }}</b>
                    @if (bouncer()->hasPermission('catalog.product_tags'))
                        <a class="msw-pf-link" href="{{ route('admin.seller_workspace.tags') }}" target="_blank" rel="noopener">{{ trans('admin::seller-workspace.add.tags-manage') }}</a>
                    @endif
                </div>
                <p class="msw-pf-note">{{ trans('admin::seller-workspace.add.tags-help') }}</p>
                <div class="msw-pf-pills" id="msw-tags">
                    @forelse ($entry['tags'] as $tag)
                        <button type="button" class="msw-pf-pill" data-msw-tag="{{ $tag['id'] }}" aria-pressed="false">{{ $tag['name'] }}</button>
                    @empty
                        <p class="msw-pf-note">{{ trans('admin::seller-workspace.tags.empty') }}</p>
                    @endforelse
                </div>
                <p class="msw-pf-error" id="msw-error-tag_ids" hidden></p>
            </div>
        </section>
    </div>

    <aside class="msw-pf-side" id="msw-pf-side" aria-label="{{ trans('admin::seller-workspace.form.side') }}">
        <section class="msw-pf-card" aria-labelledby="msw-pf-checklist-title">
            <div class="msw-pf-head">
                <h2 id="msw-pf-checklist-title">{{ trans('admin::seller-workspace.form.checklist') }}</h2>
                <small class="msw-pf-note" id="msw-pf-checklist-count"></small>
            </div>
            <ul class="msw-pf-checklist" id="msw-pf-checklist"></ul>
        </section>
        <section class="msw-pf-card" aria-labelledby="msw-pf-preview-title">
            <h2 id="msw-pf-preview-title">{{ trans('admin::seller-workspace.form.preview') }}</h2>
            <div class="msw-pf-preview">
                <div class="msw-pf-preview-photo" id="msw-preview-photo"><span>{{ trans('admin::seller-workspace.form.preview-photo') }}</span></div>
                <div class="msw-pf-preview-badges" id="msw-preview-badges"></div>
                <p class="msw-pf-preview-name" id="msw-preview-name"></p>
                <p class="msw-pf-preview-price" id="msw-preview-price"></p>
                <p class="msw-pf-note" id="msw-preview-state"></p>
            </div>
        </section>
        @includeIf('manpleasure-admin::seller-workspace.product-form.studio-side')
    </aside>
</div>

<div class="msw-pf-bar" role="region" aria-label="{{ trans('admin::seller-workspace.form.bar') }}">
    <p class="msw-pf-bar-status" id="msw-pf-status" role="status" aria-live="polite"></p>
    <div class="msw-pf-bar-buttons">
        <button type="button" class="msw-button" id="msw-draft">{{ trans('admin::seller-workspace.add.draft') }}</button>
        @includeIf('manpleasure-admin::seller-workspace.product-form.studio-bar')
        <button type="button" class="msw-button msw-primary" id="msw-submit">{{ isset($editing) ? trans('admin::seller-workspace.form.save') : trans('admin::seller-workspace.form.publish') }}</button>
    </div>
</div>

<dialog class="msw-modal msw-pf-dialog" id="msw-pf-change" aria-labelledby="msw-pf-change-title">
    <h2 class="msw-modal-title" id="msw-pf-change-title">{{ trans('admin::seller-workspace.form.change-title') }}</h2>
    <div class="msw-modal-body"><p>{{ trans('admin::seller-workspace.form.change-body') }}</p></div>
    <div class="msw-modal-foot">
        <button type="button" class="msw-button msw-modal-cancel" data-msw-pf-change="keep">{{ trans('admin::seller-workspace.form.change-keep') }}</button>
        <button type="button" class="msw-button msw-primary" data-msw-pf-change="confirm">{{ trans('admin::seller-workspace.form.change-confirm') }}</button>
    </div>
</dialog>

<dialog class="msw-modal msw-pf-dialog" id="msw-pf-dates" aria-labelledby="msw-pf-dates-title">
    <h2 class="msw-modal-title" id="msw-pf-dates-title"></h2>
    <div class="msw-modal-body msw-pf-row">
        <div class="msw-pf-field msw-pf-grow-small">
            <label class="msw-pf-label" for="msw-pf-dates-from">{{ trans('admin::seller-workspace.form.sale-from') }}</label>
            <input type="date" class="msw-pf-input" id="msw-pf-dates-from">
        </div>
        <div class="msw-pf-field msw-pf-grow-small">
            <label class="msw-pf-label" for="msw-pf-dates-to">{{ trans('admin::seller-workspace.form.sale-to') }}</label>
            <input type="date" class="msw-pf-input" id="msw-pf-dates-to">
        </div>
    </div>
    <p class="msw-pf-note msw-pf-dialog-note" id="msw-pf-dates-note" aria-live="polite">{{ trans('admin::seller-workspace.form.sale-note') }}</p>
    <div class="msw-modal-foot">
        <button type="button" class="msw-button msw-modal-cancel" data-msw-pf-dates="cancel">{{ trans('admin::seller-workspace.editor.cancel') }}</button>
        <button type="button" class="msw-button msw-primary" data-msw-pf-dates="ok">{{ trans('admin::seller-workspace.editor.ok') }}</button>
    </div>
</dialog>

<script type="application/json" id="msw-entry">{!! json_encode([
    'categories' => $entry['categories'],
    'families' => $entry['families'],
    'productTypes' => $entry['productTypes'],
    'numeric' => $entry['numeric'],
    'currency' => app(\App\Support\ProductCurrency::class)->symbol(),
    'csrf' => csrf_token(),
    'product' => $editing ?? null,
    'copy' => isset($editing) ? null : ($copy ?? null),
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
        'failed' => trans('admin::product-entry.save-failed'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@include('manpleasure-admin::seller-workspace.product-form.script')
