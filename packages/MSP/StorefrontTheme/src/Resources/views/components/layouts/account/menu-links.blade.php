@foreach (menu()->getItems('customer') as $menuItem)
    @foreach ($menuItem->getChildren() as $subMenuItem)
        <a
            href="{{ $subMenuItem->getUrl() }}"
            @if ($subMenuItem->isActive()) aria-current="page" @endif
        >{{ $subMenuItem->getName() }}</a>
    @endforeach
@endforeach

<form
    method="POST"
    action="{{ route('shop.customer.session.destroy') }}"
    @isset($formClass) class="{{ $formClass }}" @endisset
>
    @csrf
    @method('DELETE')

    <button type="submit">@lang('msp-storefront::app.account.sign-out')</button>
</form>
