@component('admin::emails.layout')
    <div style="margin-bottom: 34px;">
        <span style="font-size: 22px;font-weight: 600;color: #121A26">
            @lang('admin::order-status.receipt-email.title')
        </span> <br>

        <p style="font-size: 16px;color: #5E5E5E;line-height: 24px;">
            @lang('admin::app.emails.dear', ['admin_name' => core()->getAdminEmailDetails()['name']]),
        </p>

        <p style="font-size: 16px;color: #5E5E5E;line-height: 24px;">
            @lang('admin::order-status.receipt-email.body', [
                'order' => $order->increment_id,
                'amount' => core()->formatBasePrice($order->base_grand_total),
            ])
        </p>
    </div>

    <p>
        <a
            href="{{ route('admin.sales.orders.view', $order->id) }}"
            style="display: inline-block;padding: 12px 22px;border-radius: 6px;background: #2969FF;color: #FFFFFF;font-size: 16px;font-weight: 600;text-decoration: none;"
        >
            @lang('admin::order-status.receipt-email.action')
        </a>
    </p>
@endcomponent
