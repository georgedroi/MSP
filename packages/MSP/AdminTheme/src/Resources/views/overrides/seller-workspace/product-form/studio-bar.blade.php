@unless (isset($editing))
    <button type="button" class="msw-button" data-msw-save-next="{{ route('admin.seller_workspace.add_product') }}">{{ trans('msp-admin-theme::app.product-form.add-another') }}</button>
@endunless
