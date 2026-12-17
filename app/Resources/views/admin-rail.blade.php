<aside class="msw-rail" aria-label="{{ trans('admin::seller-workspace.menu.tools') }}">
    <a href="{{ route('admin.notification.index') }}" title="{{ trans('admin::seller-workspace.menu.notifications') }}" aria-label="{{ trans('admin::seller-workspace.menu.notifications') }}">
        @include('manpleasure-admin::seller-workspace.icon', ['name' => 'bell'])
    </a>
    <a href="{{ route('shop.home.index') }}" title="{{ trans('admin::seller-workspace.menu.storefront') }}" aria-label="{{ trans('admin::seller-workspace.menu.storefront') }}">
        @include('manpleasure-admin::seller-workspace.icon', ['name' => 'store'])
    </a>
    <a class="msw-rail-whatsapp" href="https://web.whatsapp.com/" target="_blank" rel="noopener noreferrer" title="{{ trans('admin::seller-workspace.menu.whatsapp') }}" aria-label="{{ trans('admin::seller-workspace.menu.whatsapp') }}">
        @include('manpleasure-admin::seller-workspace.icon', ['name' => 'whatsapp'])
    </a>
    @php($railLanguage = \App\Http\Middleware\SetAdminLanguage::current() === 'en' ? 'zh_CN' : 'en')
    <form class="msw-rail-lang" method="post" action="{{ route('admin.language.update') }}">
        @csrf
        <button type="submit" name="language" value="{{ $railLanguage }}" lang="{{ str_replace('_', '-', $railLanguage) }}" title="{{ trans('msp-admin-theme::app.menu.language') }}" aria-label="{{ trans('msp-admin-theme::app.menu.language') }}: {{ trans('msp-admin-theme::app.menu.languages.'.$railLanguage) }}">{{ trans('msp-admin-theme::app.menu.rail-languages.'.$railLanguage) }}</button>
    </form>
    <a href="{{ route('admin.account.edit') }}" title="{{ trans('admin::seller-workspace.side.account') }}" aria-label="{{ trans('admin::seller-workspace.side.account') }}">
        @include('manpleasure-admin::seller-workspace.icon', ['name' => 'user'])
    </a>
    <form method="post" action="{{ route('admin.session.destroy') }}">
        @csrf
        @method('DELETE')
        <button type="submit" title="{{ trans('admin::seller-workspace.menu.logout') }}" aria-label="{{ trans('admin::seller-workspace.menu.logout') }}">
            @include('manpleasure-admin::seller-workspace.icon', ['name' => 'logout'])
        </button>
    </form>
</aside>
