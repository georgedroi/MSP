<div
    class="box-shadow rounded bg-white p-4 dark:bg-gray-900"
    style="margin-bottom: 8px;"
>
    <p class="text-base font-semibold text-gray-600 dark:text-gray-300">
        @lang('manpleasure.order-events.title')
    </p>

    <ol class="mt-2 grid gap-2">
        <li class="grid gap-0.5 border-l-2 border-gray-200 pl-3 dark:border-gray-700">
            <span class="text-sm font-medium text-gray-800 dark:text-gray-100">@lang('manpleasure.order-events.placed')</span>

            <time
                class="text-xs text-gray-500 dark:text-gray-400"
                datetime="{{ $order->created_at?->toIso8601String() }}"
            >
                {{ core()->formatDate($order->created_at, 'd M Y, h:i:s A') }}
            </time>
        </li>

        @foreach ($events as $event)
            <li class="grid gap-0.5 border-l-2 border-gray-200 pl-3 dark:border-gray-700">
                <span class="text-sm font-medium text-gray-800 dark:text-gray-100">{{ $event->label() }}</span>

                <time
                    class="text-xs text-gray-500 dark:text-gray-400"
                    datetime="{{ $event->created_at?->toIso8601String() }}"
                >
                    {{ core()->formatDate($event->created_at, 'd M Y, h:i:s A') }}
                </time>
            </li>
        @endforeach
    </ol>
</div>
