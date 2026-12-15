@php
    $method = $order->payment?->method;
    $instructions = \Webkul\Payment\Payment::getInstructions($method);
    $isQrPayment = in_array($method, ['duitnowqr_manual', 'tngewallet'], true);
    $isTng = $method === 'tngewallet';
    $usesWorkflow = \App\Support\OrderWorkflow::supports($order);
    $stage = $usesWorkflow ? \App\Support\OrderWorkflow::current($order) : null;
    $awaitingPayment = $usesWorkflow
        ? in_array($stage, ['awaiting_payment', 'payment_clarification'], true)
        : ! \App\Support\WhatsAppMessage::paymentReceived($order);
    $paid = $usesWorkflow ? \App\Support\OrderWorkflow::paymentVerified($order) : ! $awaitingPayment;
    $steps = \App\Support\OrderTracker::steps($order);
    $address = $order->shipping_address ?: $order->billing_address;
    $customer = auth()->guard('customer')->user();
    $methodLabel = trans('manpleasure.checkout-payment.labels.'.$method) !== 'manpleasure.checkout-payment.labels.'.$method
        ? trans('manpleasure.checkout-payment.labels.'.$method)
        : ($order->payment?->method_title ?: $method);
    $money = fn ($value) => 'RM'.number_format((float) $value, 2);
    $trackUrl = $customer && (int) $order->customer_id === (int) $customer->id
        ? route('shop.customers.account.orders.view', $order->id)
        : ($usesWorkflow ? \Illuminate\Support\Facades\URL::temporarySignedRoute('payment.orders.receipt.show', now()->addDays(30), ['id' => $order->id]) : null);
    $canSaveDetails = $order->is_guest && ! $customer && (int) session(\App\Services\CheckoutAccount::ORDER_SESSION_KEY) === (int) $order->id;
    $stateName = $address ? (app(\Webkul\Core\Repositories\CountryStateRepository::class)->findOneWhere(['country_code' => $address->country, 'code' => $address->state])?->default_name ?? $address->state) : null;
@endphp

<x-shop::layouts
    :has-header="true"
    :has-feature="false"
    :has-footer="true"
    :has-side-menu="false"
    checkout="help"
>
    <x-slot:title>
        @lang('shop::app.checkout.success.thanks')
    </x-slot>

    <div class="msp-co">
        <div class="msp-co-title msp-co-title-end">
            <nav aria-label="@lang('manpleasure.checkout-page.steps')">
                <ol class="msp-co-steps">
                    @foreach (['step-cart', 'step-details', 'step-payment'] as $label)
                        <li class="is-done">
                            <span class="msp-co-step">
                                <span class="msp-co-dot" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
                                </span>

                                <span>@lang('manpleasure.checkout-page.'.$label)</span>

                                <span class="sr-only">@lang('manpleasure.checkout-page.step-done')</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </nav>
        </div>

        <div class="msp-co-cols">
            <div class="msp-co-main">
                {{ view_render_event('bagisto.shop.checkout.success.image.before', ['order' => $order]) }}

                <section class="msp-co-hero" v-pre>
                    <span class="msp-co-ring" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
                    </span>

                    <p @class(['msp-co-hero-eyebrow', 'is-pending' => ! $paid])>
                        {{ $paid ? trans('manpleasure.checkout-page.payment-successful') : trans('manpleasure.checkout-page.awaiting-payment') }}
                    </p>

                    <h1 class="msp-co-hero-title">
                        {{ trans('manpleasure.checkout-page.order-word') }}
                        <span>{{ $paid ? trans('manpleasure.checkout-page.confirmed-word') : trans('manpleasure.checkout-page.placed-word') }}</span>
                    </h1>

                    <p class="msp-co-hero-text">
                        @if (! empty($order->checkout_message))
                            {!! nl2br(e($order->checkout_message)) !!}
                        @else
                            {{ trans('manpleasure.checkout-page.thanks', ['order' => $order->increment_id, 'email' => $order->customer_email]) }}
                        @endif
                    </p>
                </section>

                {{ view_render_event('bagisto.shop.checkout.success.image.after', ['order' => $order]) }}

                @if ($awaitingPayment && (! empty($instructions['details']) || $instructions['qr_image']))
                    <section
                        class="msp-co-card msp-co-howto"
                        aria-labelledby="msp-howto-title"
                        v-pre
                    >
                        <h2
                            class="msp-co-card-title"
                            id="msp-howto-title"
                        >
                            @lang('payment::app.how-to-pay')
                        </h2>

                        @if ($usesWorkflow)
                            <p class="msp-co-stage" role="status">{{ trans('admin::order-status.current-order-stage') }}: {{ trans('admin::order-status.'.$stage) }}</p>
                        @endif

                        @if ($isTng)
                            @include('manpleasure-admin::tng-exact-amount', ['order' => $order])
                        @endif

                        @if (! empty($instructions['details']))
                            <p class="msp-co-pay-details-title">{{ $instructions['details']['title'] }}</p>

                            <div class="msp-co-pay-details-text">
                                @foreach (explode("\n", $instructions['details']['value']) as $line)
                                    <p>{{ $line }}</p>
                                @endforeach
                            </div>
                        @endif

                        @if ($instructions['qr_image'])
                            <img
                                src="{{ $instructions['qr_image'] }}"
                                alt="{{ trans($isTng ? 'payment::app.tngewallet-details' : 'payment::app.duitnowqr-details') }}"
                                class="msp-co-qr"
                                width="220"
                                height="220"
                            >

                            <p class="msp-co-muted">{{ trans($isTng ? 'payment::app.tngewallet-scan' : 'payment::app.duitnowqr-scan') }}</p>
                        @endif

                        <p class="msp-co-muted">@lang('payment::app.payment-reference-note', ['order' => $order->increment_id])</p>

                        @include('manpleasure-admin::whatsapp-proof')
                    </section>
                @elseif ($usesWorkflow)
                    <p class="msp-co-stage" role="status">{{ trans('admin::order-status.current-order-stage') }}: {{ trans('admin::order-status.'.$stage) }}</p>
                @endif

                <section
                    class="msp-co-card"
                    aria-labelledby="msp-progress-title"
                >
                    <h2
                        class="msp-co-card-title"
                        id="msp-progress-title"
                    >
                        @lang('manpleasure.checkout-page.progress')
                    </h2>

                    <ol class="msp-co-tracker">
                        @foreach ($steps as $step)
                            <li
                                @class(['msp-co-track', 'is-'.$step['state']])
                                @if ($step['state'] === 'current') aria-current="step" @endif
                            >
                                <span class="msp-co-track-dot" aria-hidden="true">
                                    @if ($step['state'] === 'done')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
                                    @endif
                                </span>

                                <span class="msp-co-track-label">@lang('manpleasure.checkout-page.step-'.$step['key'])</span>

                                <span class="msp-co-track-sub">
                                    @switch($step['key'])
                                        @case('placed')
                                            {{ core()->formatDate($order->created_at, 'd M Y, h:i A') }}
                                            @break
                                        @case('packed')
                                            @lang('manpleasure.checkout-page.packed-help')
                                            @break
                                        @case('shipped')
                                            @lang('manpleasure.checkout-page.shipped-help')
                                            @break
                                        @default
                                            @lang('manpleasure.checkout-page.delivered-help')
                                    @endswitch
                                </span>

                                @if ($step['state'] === 'done')
                                    <span class="sr-only">@lang('manpleasure.checkout-page.step-done')</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>

                <div class="msp-co-info" v-pre>
                    @if ($address)
                        <section
                            class="msp-co-card"
                            aria-labelledby="msp-shipto-title"
                        >
                            <h2
                                class="msp-co-card-title"
                                id="msp-shipto-title"
                            >
                                @lang('manpleasure.checkout-page.shipping-to')
                            </h2>

                            <address class="msp-co-address">
                                <strong>{{ trim($address->first_name.' '.$address->last_name) }}</strong>
                                @foreach (array_filter(explode(PHP_EOL, (string) $address->address)) as $line)
                                    <span>{{ $line }}</span>
                                @endforeach
                                <span>{{ trim($address->postcode.' '.$address->city) }}, {{ $stateName }}</span>
                                <span>{{ $address->phone }}</span>
                            </address>
                        </section>
                    @endif

                    <section
                        class="msp-co-card"
                        aria-labelledby="msp-paid-title"
                    >
                        <h2
                            class="msp-co-card-title"
                            id="msp-paid-title"
                        >
                            @lang('manpleasure.checkout-page.payment')
                        </h2>

                        <dl class="msp-co-facts">
                            <div>
                                <dt>@lang('manpleasure.checkout-page.payment-method')</dt>

                                <dd>{{ $methodLabel }}</dd>
                            </div>

                            <div>
                                <dt>{{ $paid ? trans('manpleasure.checkout-page.amount-paid') : trans('manpleasure.checkout-page.amount-due') }}</dt>

                                <dd>{{ $money($order->grand_total) }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>

                <section class="msp-co-card msp-co-discreet">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" /><path d="m3 8 9 5 9-5M12 13v8" /></svg>

                    <p>@lang('manpleasure.checkout-page.discreet')</p>
                </section>

                @if ($canSaveDetails)
                    <v-msp-save-details></v-msp-save-details>
                @endif

                <div class="msp-co-final">
                    @if ($trackUrl)
                        <a
                            href="{{ $trackUrl }}"
                            class="msp-co-primary"
                        >
                            @lang('manpleasure.checkout-page.track-order')
                        </a>
                    @endif

                    <a
                        href="{{ route('shop.search.index') }}"
                        class="msp-co-outline"
                    >
                        @lang('manpleasure.checkout-page.continue-shopping')
                    </a>
                </div>

                {!! view_render_event('bagisto.shop.checkout.success.continue-shopping.before', ['order' => $order]) !!}

                {{ view_render_event('bagisto.shop.checkout.success.continue-shopping.after', ['order' => $order]) }}
            </div>

            <aside class="msp-co-side" v-pre>
                <section
                    class="msp-co-summary"
                    aria-labelledby="msp-order-title"
                >
                    <div class="msp-co-summary-head">
                        <h2
                            class="msp-co-summary-title"
                            id="msp-order-title"
                        >
                            @lang('manpleasure.checkout-page.order-number', ['order' => $order->increment_id])
                        </h2>
                    </div>

                    <ul class="msp-co-lines">
                        @foreach ($order->items as $item)
                            @php
                                $image = $item->product ? product_image()->getProductBaseImage($item->product) : null;
                                $variant = collect($item->additional['attributes'] ?? [])->pluck('option_label')->filter()->implode(' · ');
                            @endphp

                            <li class="msp-co-line">
                                <span class="msp-co-thumb">
                                    <img
                                        src="{{ $image['small_image_url'] ?? bagisto_asset('images/small-product-placeholder.webp') }}"
                                        alt=""
                                        width="52"
                                        height="52"
                                        loading="lazy"
                                    >

                                    <span
                                        class="msp-co-qty"
                                        aria-label="{{ trans('manpleasure.checkout-page.quantity', ['qty' => (int) $item->qty_ordered]) }}"
                                    >{{ (int) $item->qty_ordered }}</span>
                                </span>

                                <span class="msp-co-line-body">
                                    <span class="msp-co-line-name">{{ $item->name }}</span>

                                    @if ($variant)
                                        <span class="msp-co-line-variant">{{ $variant }}</span>
                                    @endif
                                </span>

                                <span class="msp-co-line-total">{{ $money($item->total) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <dl class="msp-co-totals">
                        <div class="msp-co-row">
                            <dt>@lang('manpleasure.checkout-page.subtotal')</dt>

                            <dd>{{ $money($order->sub_total) }}</dd>
                        </div>

                        @if ($order->shipping_method)
                            <div class="msp-co-row">
                                <dt>@lang('manpleasure.checkout-page.shipping')</dt>

                                <dd @class(['msp-co-free' => (float) $order->shipping_amount <= 0])>{{ (float) $order->shipping_amount > 0 ? $money($order->shipping_amount) : trans('manpleasure.checkout-page.free') }}</dd>
                            </div>
                        @endif

                        @if ((float) $order->discount_amount > 0)
                            <div class="msp-co-row msp-co-discount">
                                <dt>@lang('manpleasure.checkout-page.discount')</dt>

                                <dd>−{{ $money($order->discount_amount) }}</dd>
                            </div>
                        @endif

                        @if ((float) $order->tax_amount > 0)
                            <div class="msp-co-row">
                                <dt>@lang('manpleasure.checkout-page.tax')</dt>

                                <dd>{{ $money($order->tax_amount) }}</dd>
                            </div>
                        @endif

                        <div class="msp-co-row msp-co-total">
                            <dt>{{ $paid ? trans('manpleasure.checkout-page.total-paid') : trans('manpleasure.checkout-page.total-due') }}</dt>

                            <dd>{{ $money($order->grand_total) }}</dd>
                        </div>
                    </dl>
                </section>
            </aside>
        </div>
    </div>

    @if ($canSaveDetails)
        @pushOnce('scripts')
            <script
                type="text/x-template"
                id="v-msp-save-details-template"
            >
                <section
                    class="msp-co-card msp-co-done"
                    role="status"
                    v-if="message"
                >
                    <p v-text="message"></p>
                </section>

                <section
                    class="msp-co-card"
                    aria-labelledby="msp-save-title"
                    v-else
                >
                    <h2
                        class="msp-co-card-title"
                        id="msp-save-title"
                    >
                        @lang('manpleasure.checkout-page.save-details')
                    </h2>

                    <p class="msp-co-muted">@lang('manpleasure.checkout-page.save-help')</p>

                    <form
                        class="msp-co-save"
                        novalidate
                        @submit.prevent="save"
                    >
                        <div class="msp-co-field">
                            <label
                                class="msp-co-label"
                                for="msp-save-password"
                            >
                                @lang('manpleasure.checkout-page.password')
                            </label>

                            <input
                                type="password"
                                id="msp-save-password"
                                class="msp-co-input"
                                :class="{ 'is-invalid': error }"
                                autocomplete="new-password"
                                minlength="{{ \App\Services\CheckoutAccount::MIN_PASSWORD }}"
                                required
                                v-model="password"
                                :aria-invalid="error ? 'true' : 'false'"
                                aria-describedby="msp-save-error"
                            >

                            <p
                                class="msp-co-error"
                                id="msp-save-error"
                                v-if="error"
                                v-text="error"
                            ></p>
                        </div>

                        <button
                            type="submit"
                            class="msp-co-outline msp-co-outline-blue"
                            :disabled="saving"
                        >
                            @lang('manpleasure.checkout-page.create-account')
                        </button>
                    </form>
                </section>
            </script>

            <script type="module">
                app.component('v-msp-save-details', {
                    template: '#v-msp-save-details-template',

                    data() {
                        return {
                            password: '',

                            error: '',

                            message: '',

                            saving: false,
                        };
                    },

                    methods: {
                        save() {
                            this.saving = true;

                            this.error = '';

                            this.$axios.post("{{ route('shop.checkout.onepage.success.account') }}", { password: this.password })
                                .then(response => {
                                    this.message = response.data.message;
                                })
                                .catch(error => {
                                    this.error = error.response?.data?.errors?.password?.[0] || error.response?.data?.message || '';
                                })
                                .finally(() => {
                                    this.saving = false;
                                });
                        },
                    },
                });
            </script>
        @endPushOnce
    @endif
</x-shop::layouts>
