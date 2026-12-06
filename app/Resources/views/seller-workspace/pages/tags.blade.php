@include('manpleasure-admin::seller-workspace.heading')

<p class="msw-note msw-tag-intro">{{ trans('admin::seller-workspace.tags.intro') }}</p>

@if (session('tag-status'))
    <p class="msw-tag-flash" role="status">{{ session('tag-status') }}</p>
@endif

@if (session('tag-error'))
    <p class="msw-tag-flash is-error" role="alert">{{ session('tag-error') }}</p>
@endif

<section class="msw-card">
    <h2>{{ trans('admin::seller-workspace.tags.add-title') }}</h2>
    <form class="msw-tag-form" method="post" action="{{ route('admin.seller_workspace.tags.store') }}">
        @csrf
        <label class="msw-tag-name">
            <span class="msw-hidden">{{ trans('admin::seller-workspace.tags.name') }}</span>
            <input type="text" name="name" maxlength="60" required value="{{ $errors->tagCreate->any() ? old('name') : '' }}" placeholder="{{ trans('admin::seller-workspace.tags.name-placeholder') }}" @if ($errors->tagCreate->has('name')) aria-invalid="true" @endif>
        </label>
        <button type="submit" class="msw-button msw-primary">{{ trans('admin::seller-workspace.tags.add') }}</button>
    </form>
    @if ($errors->tagCreate->has('name'))
        <p class="msw-tag-error" role="alert">{{ $errors->tagCreate->first('name') }}</p>
    @endif
</section>

<section class="msw-card">
    <h2>{{ trans('admin::seller-workspace.tags.list-title') }}</h2>
    <div class="msw-table msw-tag-table"><table>
        <thead><tr>
            <th>{{ trans('admin::seller-workspace.tags.name') }}</th>
            <th>{{ trans('admin::seller-workspace.tags.picks') }}</th>
            <th>{{ trans('admin::seller-workspace.tags.products') }}</th>
            <th>{{ trans('admin::seller-workspace.columns.action') }}</th>
        </tr></thead>
        <tbody>
            @forelse ($tags as $tag)
                @php($bag = $errors->getBag('tagUpdate'.$tag->id))
                <tr>
                    <td data-label="{{ trans('admin::seller-workspace.tags.name') }}">
                        <form class="msw-tag-form" method="post" action="{{ route('admin.seller_workspace.tags.update', $tag->id) }}">
                            @csrf
                            @method('PUT')
                            <label class="msw-tag-name">
                                <span class="msw-hidden">{{ trans('admin::seller-workspace.tags.rename-label', ['name' => $tag->name]) }}</span>
                                <input type="text" name="name" maxlength="60" required value="{{ $bag->any() ? old('name') : $tag->name }}" @if ($bag->has('name')) aria-invalid="true" @endif>
                            </label>
                            <button type="submit" class="msw-button">{{ trans('admin::seller-workspace.tags.rename') }}</button>
                        </form>
                        @if ($bag->has('name'))
                            <p class="msw-tag-error" role="alert">{{ $bag->first('name') }}</p>
                        @endif
                    </td>
                    <td data-label="{{ trans('admin::seller-workspace.tags.picks') }}">
                        @if ($tag->code)
                            <span class="msw-pill">{{ trans(\App\Repositories\ProductTagRepository::PAGE_TITLES[$tag->code] ?? 'admin::seller-workspace.tags.admin-only') }}</span>
                        @else
                            <small>{{ trans('admin::seller-workspace.tags.admin-only') }}</small>
                        @endif
                    </td>
                    <td data-label="{{ trans('admin::seller-workspace.tags.products') }}">{{ number_format($tag->products_count) }}</td>
                    <td data-label="{{ trans('admin::seller-workspace.columns.action') }}">
                        @if ($tag->code)
                            <small>{{ trans('admin::seller-workspace.tags.built-in') }}</small>
                        @else
                            <details class="msw-tag-delete">
                                <summary class="msw-batch-link">{{ trans('admin::seller-workspace.tags.delete') }}</summary>
                                <form method="post" action="{{ route('admin.seller_workspace.tags.delete', $tag->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <small>{{ trans('admin::seller-workspace.tags.delete-confirm', ['count' => number_format($tag->products_count)]) }}</small>
                                    <button type="submit" class="msw-button msw-tag-danger">{{ trans('admin::seller-workspace.tags.delete-yes') }}</button>
                                </form>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="msw-empty">{{ trans('admin::seller-workspace.tags.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div>
</section>
