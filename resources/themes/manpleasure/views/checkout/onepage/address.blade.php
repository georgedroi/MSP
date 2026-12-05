{!! view_render_event('bagisto.shop.checkout.onepage.address.before') !!}

<template v-if="cart.is_guest">
    @include('shop::checkout.onepage.address.guest')
</template>

<template v-else>
    <section
        class="msp-co-card msp-co-customer"
        id="msp-address-card"
        aria-labelledby="msp-address-title"
    >
        <h2
            class="msp-co-card-title"
            id="msp-address-title"
        >
            @lang('manpleasure.checkout-page.shipping-address')
        </h2>

        @include('shop::checkout.onepage.address.customer')
    </section>
</template>

{!! view_render_event('bagisto.shop.checkout.onepage.address.after') !!}
