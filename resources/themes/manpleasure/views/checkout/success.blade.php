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
    $exactAmount = in_array($method, \App\Repositories\TngPaymentAmountRepository::METHODS, true)
        ? app(\App\Repositories\TngPaymentAmountRepository::class)->forOrder($order->id)?->amount
        : null;
    $payText = 'RM'.($exactAmount ?? number_format((float) $order->base_grand_total, 2, '.', ''));
    $trackUrl = $customer && (int) $order->customer_id === (int) $customer->id
        ? route('shop.customers.account.orders.view', $order->id)
        : ($usesWorkflow ? \Illuminate\Support\Facades\URL::temporarySignedRoute('payment.orders.receipt.show', now()->addDays(30), ['id' => $order->id]) : null);
    $canSaveDetails = $order->is_guest && ! $customer && (int) session(\App\Services\CheckoutAccount::ORDER_SESSION_KEY) === (int) $order->id;
    $orderEvents = app(\App\Repositories\OrderEventRepository::class)->forOrder((int) $order->id);
    $liveStage = $usesWorkflow ? $stage : (string) $order->status;
    $liveVersion = $liveStage.':'.(int) $orderEvents->max('id');
    $liveFinal = in_array($liveStage, \Webkul\Shop\Http\Controllers\OnepageController::FINAL_STAGES, true);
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
        <div class="msp-co-title msp-co-title-end msp-co-title-tight">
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

                <section class="msp-co-hero msp-co-hero-compact" v-pre>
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

                        <div @class(['msp-co-paybox', 'has-qr' => (bool) $instructions['qr_image']])>
                            <div class="msp-co-pay-key">
                                @if ($exactAmount)
                                    @include('manpleasure-admin::tng-exact-amount', ['order' => $order])
                                @else
                                    <div class="msp-co-pay-due">
                                        <p class="msp-co-pay-label">@lang('manpleasure.checkout-page.amount-due')</p>

                                        <strong class="msp-co-pay-figure">{{ $money($order->grand_total) }}</strong>
                                    </div>
                                @endif

                                <div class="msp-co-pay-order">
                                    <p class="msp-co-pay-label">@lang('manpleasure.checkout-page.pay-order-label')</p>

                                    <strong class="msp-co-pay-order-no">#{{ $order->increment_id }}</strong>

                                    <p class="msp-co-pay-help">@lang('manpleasure.checkout-page.pay-order-help')</p>
                                </div>
                            </div>

                            @if ($instructions['qr_image'])
                                <div class="msp-co-pay-qr">
                                    <figure
                                        class="msp-co-qr-card"
                                        data-msp-qr
                                        data-caption="{{ trans('payment::app.tng-pay-exactly', ['amount' => $payText]) }}"
                                        data-order="{{ trans('payment::app.qr-order', ['order' => $order->increment_id]) }}"
                                        data-file="msp-order-{{ $order->increment_id }}-{{ str_replace('.', '-', $payText) }}.png"
                                        data-key="msp-qr-saved-{{ $order->id }}"
                                    >
                                        <img
                                            src="{{ $instructions['qr_image'] }}"
                                            alt="{{ trans($isTng ? 'payment::app.tngewallet-details' : 'payment::app.duitnowqr-details') }}"
                                            class="msp-co-qr"
                                            width="220"
                                            height="220"
                                        >

                                        <a
                                            class="msp-co-outline msp-co-qr-save"
                                            href="{{ $instructions['qr_image'] }}"
                                            download
                                            hidden
                                            data-msp-qr-save
                                        >
                                            @lang('payment::app.qr-save')
                                        </a>
                                    </figure>

                                    <p class="msp-co-muted">{{ trans($isTng ? 'payment::app.tngewallet-scan' : 'payment::app.duitnowqr-scan') }}</p>
                                </div>
                            @endif
                        </div>

                        @if (! empty($instructions['details']))
                            <details
                                class="msp-co-pay-more"
                                @unless ($instructions['qr_image']) open @endunless
                            >
                                <summary class="msp-co-pay-details-title">{{ $instructions['details']['title'] }}</summary>

                                <div class="msp-co-pay-details-text">
                                    @foreach (explode("\n", $instructions['details']['value']) as $line)
                                        <p>{{ $line }}</p>
                                    @endforeach
                                </div>
                            </details>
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

                    <div
                        class="msp-co-updates"
                        v-pre
                    >
                        <h3 class="msp-co-subtitle">@lang('manpleasure.order-events.title')</h3>

                        <ol class="msp-co-events">
                            <li class="msp-co-event">
                                <span>@lang('manpleasure.order-events.placed')</span>

                                <time datetime="{{ $order->created_at?->toIso8601String() }}">{{ core()->formatDate($order->created_at, 'd M Y, h:i:s A') }}</time>
                            </li>

                            @foreach ($orderEvents as $event)
                                <li class="msp-co-event">
                                    <span>{{ $event->label() }}</span>

                                    <time datetime="{{ $event->created_at?->toIso8601String() }}">{{ core()->formatDate($event->created_at, 'd M Y, h:i:s A') }}</time>
                                </li>
                            @endforeach
                        </ol>

                        @unless ($liveFinal)
                            <p
                                class="msp-co-muted msp-co-live"
                                data-msp-order-live
                                data-url="{{ route('shop.checkout.onepage.success.status') }}"
                                data-version="{{ $liveVersion }}"
                            >
                                @lang('manpleasure.order-events.live-note')
                            </p>
                        @endunless
                    </div>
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
                                </span>

                                <span class="msp-co-line-body">
                                    <span class="msp-co-line-name">{{ $item->name }}</span>

                                    @if ($variant)
                                        <span class="msp-co-line-variant">{{ $variant }}</span>
                                    @endif

                                    <span
                                        class="msp-co-line-qty"
                                        aria-label="{{ trans('manpleasure.checkout-page.quantity', ['qty' => (int) $item->qty_ordered]) }}"
                                    >{{ trans('manpleasure.checkout-page.quantity-times', ['qty' => (int) $item->qty_ordered]) }}</span>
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

    @unless ($liveFinal)
        @pushOnce('scripts', 'msp-order-live')
            <script>
                (() => {
                    const box = document.querySelector('[data-msp-order-live]');

                    if (! box || ! window.fetch) {
                        return;
                    }

                    const every = 15000;
                    let timer = null;

                    const busy = () => {
                        const active = document.activeElement;

                        if (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName)) {
                            return true;
                        }

                        return [...document.querySelectorAll('input[type="file"]')].some((input) => input.files && input.files.length)
                            || [...document.querySelectorAll('input[type="password"], textarea')].some((input) => input.value);
                    };

                    const check = async () => {
                        if (document.hidden) {
                            return;
                        }

                        try {
                            const response = await fetch(box.dataset.url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });

                            if (! response.ok) {
                                return;
                            }

                            const status = await response.json();

                            if (status.version !== box.dataset.version && ! busy()) {
                                window.clearInterval(timer);

                                window.location.reload();

                                return;
                            }

                            if (status.final) {
                                window.clearInterval(timer);
                            }
                        } catch (error) {
                        }
                    };

                    document.addEventListener('visibilitychange', () => {
                        if (! document.hidden) {
                            check();
                        }
                    });

                    timer = window.setInterval(check, every);
                })();
            </script>
        @endPushOnce
    @endunless

    @pushOnce('scripts', 'msp-pay-qr')
        <script>
            (() => {
                const crop = (image) => {
                    const canvas = document.createElement('canvas');

                    canvas.width = image.naturalWidth;
                    canvas.height = image.naturalHeight;

                    const context = canvas.getContext('2d', { willReadFrequently: true });

                    context.drawImage(image, 0, 0);

                    const { data, width, height } = context.getImageData(0, 0, canvas.width, canvas.height);
                    let left = width;
                    let top = height;
                    let right = -1;
                    let bottom = -1;

                    for (let y = 0; y < height; y++) {
                        for (let x = 0; x < width; x++) {
                            const i = (y * width + x) * 4;

                            if (data[i + 3] > 24 && (data[i] < 230 || data[i + 1] < 230 || data[i + 2] < 230)) {
                                left = Math.min(left, x);
                                right = Math.max(right, x);
                                top = Math.min(top, y);
                                bottom = Math.max(bottom, y);
                            }
                        }
                    }

                    if (right < 0) {
                        return null;
                    }

                    const pad = Math.max(6, Math.round(Math.max(right - left, bottom - top) * 0.03));
                    const x = Math.max(0, left - pad);
                    const y = Math.max(0, top - pad);
                    const out = document.createElement('canvas');

                    out.width = Math.min(width, right + pad + 1) - x;
                    out.height = Math.min(height, bottom + pad + 1) - y;

                    const outContext = out.getContext('2d');

                    outContext.fillStyle = '#fff';
                    outContext.fillRect(0, 0, out.width, out.height);
                    outContext.drawImage(canvas, x, y, out.width, out.height, 0, 0, out.width, out.height);

                    return out;
                };

                const withAmount = (qr, caption, order) => {
                    const width = 1080;
                    const margin = 60;
                    const inner = width - margin * 2;
                    const qrHeight = Math.round(qr.height * inner / qr.width);
                    const canvas = document.createElement('canvas');

                    canvas.width = width;
                    canvas.height = margin + qrHeight + 48 + 104 + 72 + margin;

                    const context = canvas.getContext('2d');

                    context.fillStyle = '#fff';
                    context.fillRect(0, 0, canvas.width, canvas.height);
                    context.imageSmoothingEnabled = false;
                    context.drawImage(qr, margin, margin, inner, qrHeight);
                    context.fillStyle = '#111';
                    context.textAlign = 'center';
                    context.textBaseline = 'top';

                    let size = 88;

                    do {
                        context.font = `800 ${size}px Inter, Arial, sans-serif`;
                        size -= 4;
                    } while (context.measureText(caption).width > inner && size > 24);

                    context.fillText(caption, width / 2, margin + qrHeight + 48);
                    context.fillStyle = '#555';
                    context.font = '600 48px Inter, Arial, sans-serif';
                    context.fillText(order, width / 2, margin + qrHeight + 48 + 104);

                    return canvas;
                };

                const prepare = async (card) => {
                    const shown = card.querySelector('img');
                    const save = card.querySelector('[data-msp-qr-save]');

                    if (! shown || ! save) {
                        return;
                    }

                    save.hidden = false;

                    try {
                        const image = new Image();

                        image.src = shown.currentSrc || shown.src;

                        await image.decode();
                        await document.fonts?.ready;

                        const qr = crop(image);

                        if (! qr) {
                            return;
                        }

                        shown.src = qr.toDataURL('image/png');
                        shown.width = qr.width;
                        shown.height = qr.height;
                        shown.classList.add('is-trimmed');

                        const blob = await new Promise((resolve) => withAmount(qr, card.dataset.caption, card.dataset.order).toBlob(resolve, 'image/png'));

                        if (! blob) {
                            return;
                        }

                        save.href = URL.createObjectURL(blob);
                        save.download = card.dataset.file;

                        const phone = window.matchMedia('(pointer: coarse)').matches && window.matchMedia('(max-width: 1024px)').matches;
                        let saved = false;

                        try {
                            saved = window.localStorage.getItem(card.dataset.key) === '1';
                        } catch (error) {
                            saved = false;
                        }

                        if (phone && ! saved) {
                            save.click();

                            try {
                                window.localStorage.setItem(card.dataset.key, '1');
                            } catch (error) {
                                saved = true;
                            }
                        }
                    } catch (error) {
                        save.hidden = false;
                    }
                };

                window.addEventListener('load', () => {
                    document.querySelectorAll('[data-msp-qr]').forEach((card) => prepare(card));
                });
            })();
        </script>
    @endPushOnce
</x-shop::layouts>
