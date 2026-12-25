@php $today = core()->formatDate(now(), 'Y-m-d') @endphp
<p class="msp-refund-help">{{ trans('admin::order-status.refund-help') }}</p>
<label class="msp-refund-field">
    <span>{{ trans('admin::order-status.refund-date') }}</span>
    <input type="date" name="payback_date" form="{{ $form }}" value="{{ $today }}" max="{{ $today }}" required>
</label>
<label class="msp-refund-field">
    <span>{{ trans('admin::order-status.refund-reference') }}</span>
    <input type="text" name="payback_reference" form="{{ $form }}" maxlength="100" required autocomplete="off">
</label>
<button type="submit" form="{{ $form }}" class="msp-orders-btn is-dark" data-refund-save>{{ trans('admin::order-status.refund-sent') }}</button>
