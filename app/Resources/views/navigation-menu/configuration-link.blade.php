@if (bouncer()->hasPermission('catalog.categories.menu'))
    <div class="mb-4 grid gap-1">
        <p class="text-sm font-medium text-gray-800 dark:text-white">@lang('manpleasure.menu-editor.title')</p>

        <p class="text-sm text-gray-600 dark:text-gray-300">@lang('manpleasure.menu-editor.configuration-info')</p>

        <a
            href="{{ route('admin.catalog.categories.menu.index') }}"
            class="w-max py-2 text-sm text-blue-600 hover:underline"
        >@lang('manpleasure.menu-editor.open')</a>
    </div>
@endif
