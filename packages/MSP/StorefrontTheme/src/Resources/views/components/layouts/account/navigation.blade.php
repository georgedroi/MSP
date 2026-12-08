<nav
    class="msp-account-nav"
    aria-label="@lang('msp-storefront::app.account.sections')"
>
    @foreach (menu()->getItems('customer') as $menuItem)
        @foreach ($menuItem->getChildren() as $subMenuItem)
            <a
                href="{{ $subMenuItem->getUrl() }}"
                @if ($subMenuItem->isActive()) aria-current="page" @endif
            >{{ $subMenuItem->getName() }}</a>
        @endforeach
    @endforeach

    <x-shop::form
        method="DELETE"
        :action="route('shop.customer.session.destroy')"
        class="msp-account-signout"
    >
        <button type="submit">@lang('msp-storefront::app.account.sign-out')</button>
    </x-shop::form>
</nav>
