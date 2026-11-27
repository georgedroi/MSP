<x-admin::layouts>
    <x-slot:title>
        @lang('admin::app.catalog.categories.index.title')
    </x-slot>

    <div class="flex items-center justify-between gap-4 max-sm:flex-wrap">
        <h1 class="text-xl font-bold text-gray-800 dark:text-white">
            @lang('admin::app.catalog.categories.index.title')
        </h1>

        <div class="flex items-center gap-x-2.5">
            {!! view_render_event('bagisto.admin.catalog.categories.index.create-button.before') !!}

            @if (bouncer()->hasPermission('catalog.categories.create'))
                <a class="primary-button" href="{{ route('admin.catalog.categories.create') }}">
                    @lang('admin::app.catalog.categories.index.add-btn')
                </a>
            @endif

            {!! view_render_event('bagisto.admin.catalog.categories.index.create-button.after') !!}
        </div>
    </div>

    <nav class="mp-category-view-switch" aria-label="@lang('admin::category-tree.view-label')">
        <a href="{{ route('admin.catalog.categories.index') }}" @if ($view === 'tree') aria-current="page" @endif>
            @lang('admin::category-tree.tree-view')
        </a>
        <a href="{{ route('admin.catalog.categories.index', ['view' => 'list']) }}" @if ($view === 'list') aria-current="page" @endif>
            @lang('admin::category-tree.table-view')
        </a>
        @if (bouncer()->hasPermission('catalog.categories.edit'))
            <a href="{{ route('admin.catalog.categories.index', ['view' => 'text']) }}" @if ($view === 'text') aria-current="page" @endif>
                @lang('admin::category-tree.text-view')
            </a>
        @endif
        @if (bouncer()->hasPermission('catalog.categories.menu'))
            <a href="{{ route('admin.catalog.categories.menu.index') }}" @if ($view === 'menu') aria-current="page" @endif>
                @lang('manpleasure.menu-editor.tab')
            </a>
        @endif
    </nav>

    {!! view_render_event('bagisto.admin.catalog.categories.list.before') !!}

    @if ($view === 'list')
        <x-admin::datagrid :src="route('admin.catalog.categories.index')" />
    @elseif ($view === 'text')
        @include('admin::catalog.categories.outline')
    @elseif ($view === 'menu')
        @include('manpleasure-admin::navigation-menu.editor')
    @else
        @include('admin::catalog.categories.tree')
    @endif

    {!! view_render_event('bagisto.admin.catalog.categories.list.after') !!}

    @include('admin::catalog.categories.tree-styles')
</x-admin::layouts>
