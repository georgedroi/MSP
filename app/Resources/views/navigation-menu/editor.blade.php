@php
    $rows = $menuReview['rows'] ?? [];
    $menuErrors = $menuReview['errors'] ?? [];
@endphp

<section class="mp-category-outline" aria-labelledby="mp-navigation-menu-title">
    <h2 id="mp-navigation-menu-title">@lang('manpleasure.menu-editor.title')</h2>

    @if ($menuCustom !== null)
        <p class="mp-category-outline-status">
            @lang($menuCustom ? 'manpleasure.menu-editor.status-custom' : 'manpleasure.menu-editor.status-automatic')
        </p>
    @endif

    <ul class="mp-category-outline-help">
        <li>@lang('manpleasure.menu-editor.help-link')</li>
        <li>@lang('manpleasure.menu-editor.help-category')</li>
        <li>@lang('manpleasure.menu-editor.help-order', ['max' => \App\Support\NavigationMenu::MAX_ITEMS])</li>
        <li>@lang('manpleasure.menu-editor.help-hidden')</li>
        <li>@lang('manpleasure.menu-editor.help-empty')</li>
    </ul>

    <form method="POST" action="{{ route('admin.catalog.categories.menu.preview') }}">
        @csrf

        <label for="mp-navigation-menu-text">@lang('manpleasure.menu-editor.label')</label>

        <textarea
            id="mp-navigation-menu-text"
            name="menu"
            rows="{{ min(30, max(8, substr_count($menu, "\n") + 3)) }}"
            wrap="off"
            spellcheck="false"
            autocapitalize="off"
            autocomplete="off"
        >{{ $menu }}</textarea>

        @error('menu')
            <p class="mp-category-outline-error">{{ $message }}</p>
        @enderror

        <div class="mp-category-outline-actions">
            <button type="submit" class="secondary-button">@lang('manpleasure.menu-editor.preview')</button>

            <a href="{{ route('admin.catalog.categories.menu.index') }}">@lang('manpleasure.menu-editor.reset')</a>
        </div>
    </form>

    @if ($menuReview)
        <div class="mp-category-outline-result" role="status">
            @if ($menuErrors)
                <h3>@lang('manpleasure.menu-editor.errors')</h3>

                <ul class="mp-category-outline-errors">
                    @foreach ($menuErrors as [$code, $params])
                        <li>{{ trans('manpleasure.menu-editor.error-'.$code, $params) }}</li>
                    @endforeach
                </ul>
            @else
                @if ($menuReview['automatic'])
                    <p>@lang('manpleasure.menu-editor.will-be-automatic')</p>
                @else
                    <h3>@lang('manpleasure.menu-editor.will-show', ['count' => collect($rows)->reject(fn ($row) => $row['hidden'])->count()])</h3>

                    <ol class="mp-category-outline-rows">
                        @foreach ($rows as $row)
                            <li @if ($row['hidden']) data-hidden @endif>
                                @if ($row['type'] === 'link')
                                    {{ trans('manpleasure.menu-editor.row-link', ['label' => $row['label'], 'url' => $row['url']]) }}
                                @else
                                    {{ trans('manpleasure.menu-editor.row-category', ['label' => $row['label'] !== '' ? $row['label'] : $row['category'], 'category' => $row['category']]) }}
                                @endif

                                @if ($row['hidden'])
                                    ({{ trans('manpleasure.menu-editor.row-hidden') }})
                                @elseif (! empty($row['off']))
                                    <span class="mp-category-outline-note">{{ trans('manpleasure.menu-editor.row-off') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif

                <form method="POST" action="{{ route('admin.catalog.categories.menu.apply') }}">
                    @csrf

                    <input type="hidden" name="menu" value="{{ $menu }}">
                    <input type="hidden" name="revision" value="{{ $menuReview['revision'] }}">

                    <button type="submit" class="primary-button">@lang('manpleasure.menu-editor.apply')</button>
                </form>
            @endif
        </div>
    @endif
</section>

@include('admin::catalog.categories.outline-styles')
