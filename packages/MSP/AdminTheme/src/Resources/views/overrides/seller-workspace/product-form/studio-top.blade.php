<style>
    .msp-pfx { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin: 0 0 16px; padding: 14px 16px; border: 1px solid var(--msp-line); border-radius: 12px; background: #fff; }
    .msp-pfx form { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .msp-pfx label { color: var(--msp-soft-text); font-size: 13px; font-weight: 600; }
    .msp-pfx select { min-width: 0; max-width: 100%; min-height: 44px; padding: 0 12px; border: 1px solid var(--msp-line); border-radius: 8px; background: var(--msp-head); color: var(--msp-ink); font: inherit; }
    .msp-pfx-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .msp-pfx-actions a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 14px; border: 1px solid var(--msp-line); border-radius: 8px; color: var(--msp-ink); font-size: 13px; font-weight: 600; text-decoration: none; }
    .msp-pfx-note { margin: 0; color: var(--msp-muted); font-size: 12px; }
    .msp-pfx-note.is-on { color: var(--msp-ok); }
    @media (max-width: 640px) {
        .msp-pfx form, .msp-pfx select { width: 100%; }
        .msw-pf-bar-buttons { flex-wrap: wrap; }
        .msw-pf-bar-buttons .msw-button { flex: 1 1 auto; }
    }
</style>

@if (isset($editing))
    <div class="msp-pfx" data-msp-form-extras="edit">
        <p class="msp-pfx-note">{{ $studioForm['savedAt'] ? trans('msp-admin-theme::app.product-form.last-saved', ['date' => $studioForm['savedAt']]) : '' }}</p>
        <div class="msp-pfx-actions">
            @if ($studioForm['storeUrl'])
                <a href="{{ $studioForm['storeUrl'] }}" target="_blank" rel="noopener">{{ trans('msp-admin-theme::app.product-form.view-store') }}</a>
            @endif
            @if (bouncer()->hasPermission('catalog.product_entry'))
                <a href="{{ $studioForm['duplicateUrl'] }}" data-msp-duplicate>{{ trans('msp-admin-theme::app.product-form.duplicate') }}</a>
            @endif
        </div>
    </div>
@else
    <div class="msp-pfx" data-msp-form-extras="add">
        <form method="GET" action="{{ route('admin.seller_workspace.add_product') }}">
            <label for="msp-pfx-copy">{{ trans('msp-admin-theme::app.product-form.start-from') }}</label>
            <select id="msp-pfx-copy" name="copy">
                <option value="">{{ trans('msp-admin-theme::app.product-form.blank') }}</option>
                @foreach ($studioForm['choices'] as $choice)
                    <option value="{{ $choice['id'] }}" @selected($studioForm['copiedId'] === $choice['id'])>{{ trans('msp-admin-theme::app.product-form.copy-option', ['product' => $choice['label']]) }}</option>
                @endforeach
            </select>
            <button type="submit" class="msw-button">{{ trans('msp-admin-theme::app.product-form.start') }}</button>
        </form>
        @if ($studioForm['copiedName'])
            <p class="msp-pfx-note is-on" role="status">{{ trans('msp-admin-theme::app.product-form.copied', ['name' => $studioForm['copiedName']]) }}</p>
        @else
            <p class="msp-pfx-note">{{ trans('msp-admin-theme::app.product-form.copy-hint') }}</p>
        @endif
    </div>
@endif
