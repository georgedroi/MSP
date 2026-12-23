@php
    $phone = \App\Support\WhatsAppMessage::format(\App\Support\WhatsAppMessage::phoneFor($order));
@endphp

<div class="box-shadow rounded bg-white p-4 dark:bg-gray-900" style="margin-bottom: 8px;">
    <p class="text-base font-semibold text-gray-600 dark:text-gray-300">
        @lang('admin::whatsapp.title')
    </p>

    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400" data-customer-whatsapp>{{ $phone ?? trans('admin::whatsapp.no-phone') }}</p>
</div>
