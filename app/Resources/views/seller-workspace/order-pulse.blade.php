<div
    data-msw-pulse
    data-url="{{ route('admin.seller_workspace.pulse') }}"
    data-follow-up="{{ ((int) config('msp-admin-theme.badge_ttl', 60) + 5) * 1000 }}"
    @isset($pulseOrderId) data-order="{{ $pulseOrderId }}" @endisset
    hidden
></div>

@include('manpleasure-admin::seller-workspace.order-pulse-script')
