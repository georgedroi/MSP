@if ($payBy = \App\Support\UnpaidOrderStatus::payBy($order))
    <p data-pay-by="{{ $payBy->toIso8601String() }}" style="margin: 12px 0; font-size: 15px; line-height: 1.5; font-weight: 700;">
        {{ trans('manpleasure.pay-by', ['deadline' => $payBy->locale(app()->getLocale())->isoFormat('h:mm A, ddd D MMM')]) }}
    </p>
@endif
