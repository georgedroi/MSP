@php
    $top = trans('admin::category-tree.outline-top');
    $changes = $review['changes'] ?? [];
    $outlineErrors = $review['errors'] ?? [];
@endphp

<section class="mp-category-outline" aria-labelledby="mp-category-outline-title">
    <h2 id="mp-category-outline-title">@lang('admin::category-tree.outline-title')</h2>

    <ul class="mp-category-outline-help">
        <li>@lang('admin::category-tree.outline-help-line')</li>
        <li>@lang('admin::category-tree.outline-help-indent')</li>
        <li>@lang('admin::category-tree.outline-help-number')</li>
        <li>@lang('admin::category-tree.outline-help-hidden')</li>
    </ul>

    <form method="POST" action="{{ route('admin.catalog.categories.outline.preview', ['view' => 'text']) }}">
        @csrf

        <label for="mp-category-outline-text">@lang('admin::category-tree.outline-label')</label>

        <textarea
            id="mp-category-outline-text"
            name="outline"
            rows="{{ min(40, max(10, substr_count($outline, "\n") + 3)) }}"
            wrap="off"
            spellcheck="false"
            autocapitalize="off"
            autocomplete="off"
        >{{ $outline }}</textarea>

        @error('outline')
            <p class="mp-category-outline-error">{{ $message }}</p>
        @enderror

        <div class="mp-category-outline-actions">
            <button type="submit" class="secondary-button">@lang('admin::category-tree.outline-preview')</button>

            <a href="{{ route('admin.catalog.categories.index', ['view' => 'text']) }}">@lang('admin::category-tree.outline-reset')</a>
        </div>
    </form>

    @if ($review)
        <div class="mp-category-outline-result" role="status">
            @if ($outlineErrors)
                <h3>@lang('admin::category-tree.outline-errors')</h3>

                <ul class="mp-category-outline-errors">
                    @foreach ($outlineErrors as [$code, $params])
                        <li>{{ trans('admin::category-tree.outline-error-'.$code, $params) }}</li>
                    @endforeach
                </ul>
            @elseif (! $changes)
                <p>@lang('admin::category-tree.outline-no-changes')</p>
            @else
                <h3>@lang('admin::category-tree.outline-changes', ['count' => count($changes)])</h3>

                <ul class="mp-category-outline-changes">
                    @foreach ($changes as $change)
                        <li data-change="{{ $change['type'] }}">
                            @switch ($change['type'])
                                @case ('add')
                                    {{ $change['main'] ? trans('admin::category-tree.outline-add-main', ['name' => $change['name']]) : trans('admin::category-tree.outline-add', ['name' => $change['name'], 'parent' => $change['parent']]) }}
                                    @break
                                @case ('rename')
                                    {{ trans('admin::category-tree.outline-rename', ['old' => $change['old'], 'new' => $change['name']]) }}
                                    @break
                                @case ('move')
                                    {{ trans('admin::category-tree.outline-move', ['name' => $change['name'], 'from' => $change['from'] ?? $top, 'to' => $change['to'] ?? $top]) }}
                                    @break
                                @case ('order')
                                    {{ trans('admin::category-tree.outline-order', ['parent' => $change['parent'] ?? $top]) }}
                                    @break
                                @default
                                    {{ trans('admin::category-tree.outline-'.$change['type'], ['name' => $change['name']]) }}
                            @endswitch
                        </li>
                    @endforeach
                </ul>

                @if (collect($changes)->contains(fn ($change) => $change['type'] === 'add' && $change['main']))
                    <p class="mp-category-outline-note">@lang('admin::category-tree.outline-main-family')</p>
                @endif

                <form method="POST" action="{{ route('admin.catalog.categories.outline.apply', ['view' => 'text']) }}">
                    @csrf

                    <input type="hidden" name="outline" value="{{ $outline }}">
                    <input type="hidden" name="revision" value="{{ $review['revision'] }}">

                    <button type="submit" class="primary-button">@lang('admin::category-tree.outline-apply')</button>
                </form>
            @endif
        </div>
    @endif
</section>

@include('admin::catalog.categories.outline-styles')
