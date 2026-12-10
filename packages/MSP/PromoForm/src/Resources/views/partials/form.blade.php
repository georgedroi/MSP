@php
    $mspState = \MSP\PromoForm\Support\FormState::make($mspRule);

    $mspPicked = \MSP\PromoForm\Support\FormState::template($mspRule) ?? (request()->query('template') === null && ! $mspRule ? 'blank' : null);

    $mspCurrency = core()->getBaseCurrency()?->symbol ?: core()->getBaseCurrencyCode();

    $mspGroups = app('Webkul\Customer\Repositories\CustomerGroupRepository')->all()
        ->map(fn ($g) => ['id' => (int) $g->id, 'name' => $g->name])->values();

    $mspChannels = core()->getAllChannels()
        ->map(fn ($c) => ['id' => (int) $c->id, 'name' => core()->getChannelName($c)])->values();

    $mspConfig = [
        'mode' => $mspRule ? 'edit' : 'create',
        'ruleId' => $mspRule?->id,
        'currency' => $mspCurrency,
        'groups' => $mspGroups,
        'channels' => $mspChannels,
        'checkUrl' => route('msp.promo_form.check_code'),
        'state' => $mspState,
        't' => trans('msp-promo-form::app'),
    ];

    $mspClassicUrl = $mspRule
        ? route('admin.marketing.promotions.cart_rules.edit', [$mspRule->id, 'classic' => 1])
        : route('admin.marketing.promotions.cart_rules.create', ['classic' => 1]);
@endphp

@include('msp-promo-form::partials.styles')

{!! view_render_event('bagisto.admin.marketing.promotions.cart_rules.'.($mspRule ? 'edit' : 'create').'.before') !!}

<x-admin::form
    :action="$mspRule
        ? route('admin.marketing.promotions.cart_rules.update', $mspRule->id)
        : route('admin.marketing.promotions.cart_rules.store')"
    :method="$mspRule ? 'PUT' : 'POST'"
>
    <v-msp-promo-form>
        <div class="mspf-loading">@lang('msp-promo-form::app.loading')</div>
    </v-msp-promo-form>
</x-admin::form>

{!! view_render_event('bagisto.admin.marketing.promotions.cart_rules.'.($mspRule ? 'edit' : 'create').'.after') !!}

@pushOnce('scripts')
    <script type="text/x-template" id="v-msp-promo-form-template">
        <div class="mspf" @keydown.enter="preventEnter">
            <div class="mspf-head">
                <div>
                    <h1>@{{ cfg.mode === 'edit' ? t.head.edit : t.head.create }}</h1>
                    <p class="mspf-head-sub">@{{ tr(t.head.sub, { mode: couponMode === 'code' ? t.head['mode-code'] : t.head['mode-auto'] }) }}</p>
                </div>

                <div class="mspf-head-actions">
                    <a href="{{ $mspClassicUrl }}" class="mspf-link">@lang('msp-promo-form::app.head.classic')</a>
                    <a href="{{ route('admin.marketing.promotions.cart_rules.index') }}" class="mspf-btn-text">@lang('msp-promo-form::app.head.back')</a>
                    <button type="button" class="mspf-btn mspf-btn-primary" @click="save" :disabled="saving">
                        @{{ saveLabel }}
                    </button>
                </div>
            </div>

            @unless ($mspRule)
                <nav class="mspf-templates" aria-label="@lang('msp-promo-form::app.templates.label')">
                    <p>@lang('msp-promo-form::app.templates.label')</p>
                    <div>
                        @foreach (array_merge(array_keys(\MSP\PromoForm\Support\FormState::TEMPLATES), ['blank']) as $mspTemplate)
                            <a href="{{ route('admin.marketing.promotions.cart_rules.create', $mspTemplate === 'blank' ? [] : ['template' => $mspTemplate]) }}" @class(['is-on' => ($mspPicked ?? null) === $mspTemplate]) data-template="{{ $mspTemplate }}">
                                <b>@lang('msp-promo-form::app.templates.'.$mspTemplate.'.title')</b>
                                <small>@lang('msp-promo-form::app.templates.'.$mspTemplate.'.sub')</small>
                            </a>
                        @endforeach
                    </div>
                </nav>
            @endunless

            <div class="mspf-alert" v-if="showErrors && errorList.length" ref="alert">
                <strong>@{{ errorList.length === 1 ? t.alert.one : t.alert.many }}</strong>
                <ul>
                    <li v-for="e in errorList" :key="e.key">
                        <a href="#" @click.prevent="focusField(e.key)">@{{ e.msg }}</a>
                    </li>
                </ul>
            </div>

            <div class="mspf-grid">
                <div class="mspf-main">
                    <section class="mspf-card" id="mspf-offer">
                        <header class="mspf-card-head">
                            <span class="mspf-step">1</span>
                            <div>
                                <h2>@lang('msp-promo-form::app.offer.title')</h2>
                                <p>@lang('msp-promo-form::app.offer.sub')</p>
                            </div>
                        </header>

                        <div class="mspf-tiles">
                            <button
                                type="button"
                                v-for="o in offers"
                                :key="o.key"
                                class="mspf-tile"
                                :class="{ 'is-on': offer === o.key }"
                                @click="setOffer(o.key)"
                            >
                                <span class="mspf-tile-check" v-if="offer === o.key">&#10003;</span>
                                <span class="mspf-tile-icon">@{{ o.icon }}</span>
                                <span class="mspf-tile-title">@{{ o.title }}</span>
                                <span class="mspf-tile-sub">@{{ o.sub }}</span>
                            </button>
                        </div>

                        <div class="mspf-row" v-if="offer === 'percent' || offer === 'order_fixed' || offer === 'item_fixed'">
                            <div class="mspf-field mspf-w-sm" :class="{ 'has-error': err('amount') }">
                                <label for="mspf-amount">
                                    @{{ offer === 'percent' ? t.offer.discount : (offer === 'order_fixed' ? t.offer['amount-order'] : t.offer['amount-item']) }}
                                </label>
                                <div class="mspf-affix">
                                    <span v-if="offer !== 'percent'" class="mspf-prefix">@{{ cfg.currency }}</span>
                                    <input id="mspf-amount" ref="amount" type="text" inputmode="decimal" v-model.trim="amount" :placeholder="offer === 'percent' ? '10' : '20'">
                                    <span v-if="offer === 'percent'" class="mspf-suffix">%</span>
                                </div>
                                <p class="mspf-error" v-if="err('amount')">@{{ err('amount') }}</p>
                            </div>

                            <div class="mspf-quick" v-if="offer === 'percent'">
                                <span>@lang('msp-promo-form::app.offer.quick-pick')</span>
                                <button type="button" v-for="v in [5, 10, 15, 20, 30, 50]" :key="v" class="mspf-chip" :class="{ 'is-on': amount == v }" @click="amount = String(v)">@{{ v }}%</button>
                            </div>
                        </div>

                        <div class="mspf-row" v-if="offer === 'bxgy'">
                            <div class="mspf-field mspf-w-xs" :class="{ 'has-error': err('buyQty') }">
                                <label for="mspf-buy">@lang('msp-promo-form::app.offer.buys')</label>
                                <div class="mspf-affix">
                                    <input id="mspf-buy" ref="buyQty" type="text" inputmode="numeric" v-model.trim="buyQty" placeholder="2">
                                    <span class="mspf-suffix">@lang('msp-promo-form::app.offer.pcs')</span>
                                </div>
                            </div>
                            <div class="mspf-field mspf-w-xs" :class="{ 'has-error': err('amount') }">
                                <label for="mspf-get">@lang('msp-promo-form::app.offer.gets-free')</label>
                                <div class="mspf-affix">
                                    <input id="mspf-get" type="text" inputmode="numeric" v-model.trim="amount" placeholder="1">
                                    <span class="mspf-suffix">@lang('msp-promo-form::app.offer.pcs')</span>
                                </div>
                            </div>
                            <p class="mspf-hint mspf-grow">@lang('msp-promo-form::app.offer.bxgy-hint')</p>
                            <p class="mspf-error mspf-full" v-if="err('buyQty') || err('amount')">@{{ err('buyQty') || err('amount') }}</p>
                        </div>

                        <label class="mspf-check" v-if="offer !== 'free_shipping'">
                            <input type="checkbox" v-model="freeShipping">
                            <span>@lang('msp-promo-form::app.offer.also-free-shipping')</span>
                        </label>
                    </section>

                    <section class="mspf-card" id="mspf-coupon">
                        <header class="mspf-card-head">
                            <span class="mspf-step">2</span>
                            <div>
                                <h2>@lang('msp-promo-form::app.coupon.title')</h2>
                            </div>
                        </header>

                        <div class="mspf-seg">
                            <button type="button" :class="{ 'is-on': couponMode === 'code' }" @click="couponMode = 'code'">
                                <strong>@lang('msp-promo-form::app.coupon.with-code')</strong>
                                <span>@lang('msp-promo-form::app.coupon.with-code-sub')</span>
                            </button>
                            <button type="button" :class="{ 'is-on': couponMode === 'auto' }" @click="couponMode = 'auto'">
                                <strong>@lang('msp-promo-form::app.coupon.auto')</strong>
                                <span>@lang('msp-promo-form::app.coupon.auto-sub')</span>
                            </button>
                        </div>

                        <div v-if="couponMode === 'code'" class="mspf-field" :class="{ 'has-error': err('code') }">
                            <label for="mspf-code">@lang('msp-promo-form::app.coupon.code')</label>
                            <div class="mspf-code-row">
                                <input
                                    id="mspf-code"
                                    ref="code"
                                    class="mspf-code"
                                    type="text"
                                    name="coupon_code"
                                    v-model="code"
                                    @input="onCodeInput"
                                    maxlength="40"
                                    autocomplete="off"
                                    spellcheck="false"
                                    placeholder="SAVE10"
                                >
                                <button type="button" class="mspf-btn" @click="generateCode">@lang('msp-promo-form::app.coupon.generate')</button>
                            </div>
                            <div class="mspf-code-meta">
                                <span v-if="codeCheck === 'checking'" class="mspf-muted">@lang('msp-promo-form::app.coupon.checking')</span>
                                <span v-else-if="codeCheck === 'ok'" class="mspf-ok">&#10003; @lang('msp-promo-form::app.coupon.available')</span>
                                <span v-else-if="codeCheck === 'taken'" class="mspf-bad">@{{ tr(t.coupon.taken, { name: codeUsedBy || t.coupon.another }) }}</span>
                                <span v-if="suggestions.length && ! code" class="mspf-suggest">
                                    @lang('msp-promo-form::app.coupon.try')
                                    <button type="button" class="mspf-chip" v-for="s in suggestions" :key="s" @click="useCode(s)">@{{ s }}</button>
                                </span>
                            </div>
                            <p class="mspf-error" v-if="err('code')">@{{ err('code') }}</p>
                        </div>

                        <div class="mspf-row">
                            <div class="mspf-field mspf-w-sm" v-if="couponMode === 'code'" :class="{ 'has-error': err('usesPerCoupon') }">
                                <label for="mspf-uses">@lang('msp-promo-form::app.coupon.total-uses')</label>
                                <input id="mspf-uses" type="text" inputmode="numeric" name="uses_per_coupon" v-model.trim="usesPerCoupon" placeholder="@lang('msp-promo-form::app.coupon.unlimited')">
                                <p class="mspf-hint">@lang('msp-promo-form::app.coupon.total-uses-hint')</p>
                                <p class="mspf-error" v-if="err('usesPerCoupon')">@{{ err('usesPerCoupon') }}</p>
                            </div>
                            <div class="mspf-field mspf-w-sm" :class="{ 'has-error': err('usagePerCustomer') }">
                                <label for="mspf-percust">@lang('msp-promo-form::app.coupon.per-customer')</label>
                                <input id="mspf-percust" type="text" inputmode="numeric" name="usage_per_customer" v-model.trim="usagePerCustomer" placeholder="@lang('msp-promo-form::app.coupon.unlimited')">
                                <p class="mspf-hint">@lang('msp-promo-form::app.coupon.per-customer-hint')</p>
                                <p class="mspf-error" v-if="err('usagePerCustomer')">@{{ err('usagePerCustomer') }}</p>
                            </div>
                            <div class="mspf-quick mspf-self-start" v-if="usagePerCustomer === ''">
                                <button type="button" class="mspf-chip" @click="usagePerCustomer = '1'">@lang('msp-promo-form::app.coupon.once')</button>
                            </div>
                        </div>
                    </section>

                    <section class="mspf-card" id="mspf-rules">
                        <header class="mspf-card-head">
                            <span class="mspf-step">3</span>
                            <div>
                                <h2>@lang('msp-promo-form::app.rules.title') <em>@lang('msp-promo-form::app.rules.optional')</em></h2>
                                <p>@lang('msp-promo-form::app.rules.sub')</p>
                            </div>
                        </header>

                        <div class="mspf-row">
                            <div class="mspf-field mspf-w-sm" :class="{ 'has-error': err('minSpend') }">
                                <label for="mspf-minspend">@lang('msp-promo-form::app.rules.min-spend')</label>
                                <div class="mspf-affix">
                                    <span class="mspf-prefix">@{{ cfg.currency }}</span>
                                    <input id="mspf-minspend" type="text" inputmode="decimal" v-model.trim="minSpend" placeholder="@lang('msp-promo-form::app.rules.no-minimum')">
                                </div>
                                <p class="mspf-hint">@lang('msp-promo-form::app.rules.min-spend-hint')</p>
                                <p class="mspf-error" v-if="err('minSpend')">@{{ err('minSpend') }}</p>
                            </div>
                            <div class="mspf-field mspf-w-sm" :class="{ 'has-error': err('minQty') }">
                                <label for="mspf-minqty">@lang('msp-promo-form::app.rules.min-qty')</label>
                                <input id="mspf-minqty" type="text" inputmode="numeric" v-model.trim="minQty" placeholder="@lang('msp-promo-form::app.rules.no-minimum')">
                                <p class="mspf-error" v-if="err('minQty')">@{{ err('minQty') }}</p>
                            </div>
                        </div>

                        <div class="mspf-adv" v-if="advanced.length">
                            <div class="mspf-adv-head">
                                <strong>@lang('msp-promo-form::app.rules.more')</strong>
                                <label class="mspf-inline">
                                    @lang('msp-promo-form::app.rules.apply-when')
                                    <select v-model="conditionType">
                                        <option :value="1">@lang('msp-promo-form::app.rules.all')</option>
                                        <option :value="2">@lang('msp-promo-form::app.rules.any')</option>
                                    </select>
                                </label>
                            </div>

                            <v-msp-condition-item
                                v-for="(condition, i) in advanced"
                                :key="condition._k"
                                :condition="condition"
                                :index="simpleConditions.length + i"
                                @onRemoveCondition="removeCondition($event)"
                            ></v-msp-condition-item>
                        </div>

                        <div class="mspf-quick">
                            <button type="button" class="mspf-chip mspf-chip-add" @click="addCondition('product|category_ids')">@lang('msp-promo-form::app.rules.add-category')</button>
                            <button type="button" class="mspf-chip mspf-chip-add" @click="addCondition('product|sku')">@lang('msp-promo-form::app.rules.add-sku')</button>
                            <button type="button" class="mspf-chip mspf-chip-add" @click="addCondition('')">@lang('msp-promo-form::app.rules.add-other')</button>
                        </div>
                    </section>

                    <section class="mspf-card" id="mspf-when">
                        <header class="mspf-card-head">
                            <span class="mspf-step">4</span>
                            <div>
                                <h2>@lang('msp-promo-form::app.when.title')</h2>
                            </div>
                        </header>

                        <div class="mspf-row">
                            <div class="mspf-field mspf-w-md">
                                <label for="mspf-start">@lang('msp-promo-form::app.when.starts')</label>
                                <input id="mspf-start" type="datetime-local" v-model="startsFrom">
                                <div class="mspf-quick">
                                    <button type="button" class="mspf-chip" :class="{ 'is-on': ! startsFrom }" @click="startsFrom = ''">@lang('msp-promo-form::app.when.right-away')</button>
                                    <button type="button" class="mspf-chip" @click="startsFrom = atDay(1, 0, 0)">@lang('msp-promo-form::app.when.tomorrow')</button>
                                </div>
                            </div>

                            <div class="mspf-field mspf-w-md" :class="{ 'has-error': err('endsTill') }">
                                <label for="mspf-end">@lang('msp-promo-form::app.when.ends')</label>
                                <input id="mspf-end" type="datetime-local" v-model="endsTill">
                                <div class="mspf-quick">
                                    <button type="button" class="mspf-chip" :class="{ 'is-on': ! endsTill }" @click="endsTill = ''">@lang('msp-promo-form::app.when.no-end')</button>
                                    <button type="button" class="mspf-chip" @click="endIn(7)">@lang('msp-promo-form::app.when.days', ['count' => 7])</button>
                                    <button type="button" class="mspf-chip" @click="endIn(30)">@lang('msp-promo-form::app.when.days', ['count' => 30])</button>
                                    <button type="button" class="mspf-chip" @click="endOfMonth">@lang('msp-promo-form::app.when.end-of-month')</button>
                                </div>
                                <p class="mspf-error" v-if="err('endsTill')">@{{ err('endsTill') }}</p>
                            </div>
                        </div>
                    </section>

                    <section class="mspf-card" id="mspf-who">
                        <header class="mspf-card-head">
                            <span class="mspf-step">5</span>
                            <div>
                                <h2>@lang('msp-promo-form::app.who.title')</h2>
                            </div>
                        </header>

                        <div class="mspf-field" :class="{ 'has-error': err('groups') }">
                            <label>@lang('msp-promo-form::app.who.groups')</label>
                            <div class="mspf-pills">
                                <button type="button" class="mspf-pill" :class="{ 'is-on': allGroups }" @click="toggleAllGroups">@lang('msp-promo-form::app.who.everyone')</button>
                                <label class="mspf-pill" v-for="g in cfg.groups" :key="g.id" :class="{ 'is-on': groups.includes(g.id) }">
                                    <input type="checkbox" name="customer_groups[]" :value="g.id" v-model="groups">
                                    @{{ g.name }}
                                </label>
                            </div>
                            <p class="mspf-hint">@lang('msp-promo-form::app.who.guest-hint')</p>
                            <p class="mspf-error" v-if="err('groups')">@{{ err('groups') }}</p>
                        </div>

                        <div class="mspf-field" v-if="cfg.channels.length > 1" :class="{ 'has-error': err('channels') }">
                            <label>@lang('msp-promo-form::app.who.channels')</label>
                            <div class="mspf-pills">
                                <label class="mspf-pill" v-for="c in cfg.channels" :key="c.id" :class="{ 'is-on': channels.includes(c.id) }">
                                    <input type="checkbox" name="channels[]" :value="c.id" v-model="channels">
                                    @{{ c.name }}
                                </label>
                            </div>
                            <p class="mspf-error" v-if="err('channels')">@{{ err('channels') }}</p>
                        </div>
                        <template v-else>
                            <input type="hidden" name="channels[]" v-for="c in cfg.channels" :key="c.id" :value="c.id">
                        </template>
                    </section>

                    <section class="mspf-card mspf-more" :class="{ 'is-open': moreOpen }">
                        <button type="button" class="mspf-more-toggle" @click="moreOpen = ! moreOpen">
                            <span>@lang('msp-promo-form::app.more.title')</span>
                            <span class="mspf-muted">@lang('msp-promo-form::app.more.sub')</span>
                            <span class="mspf-caret">@{{ moreOpen ? '−' : '+' }}</span>
                        </button>

                        <div v-show="moreOpen" class="mspf-more-body">
                            <div class="mspf-row">
                                <div class="mspf-field mspf-w-sm">
                                    <label for="mspf-prio">@lang('msp-promo-form::app.more.priority')</label>
                                    <input id="mspf-prio" type="text" inputmode="numeric" name="sort_order" v-model.trim="sortOrder" placeholder="0">
                                    <p class="mspf-hint">@lang('msp-promo-form::app.more.priority-hint')</p>
                                </div>
                                <div class="mspf-field mspf-w-sm" v-if="offer === 'percent' || offer === 'item_fixed'">
                                    <label for="mspf-maxqty">@lang('msp-promo-form::app.more.max-qty')</label>
                                    <input id="mspf-maxqty" type="text" inputmode="numeric" v-model.trim="discountQty" placeholder="@lang('msp-promo-form::app.more.no-limit')">
                                </div>
                            </div>

                            <label class="mspf-check">
                                <input type="checkbox" v-model="endOtherRules">
                                <span>@lang('msp-promo-form::app.more.end-other') <small>@lang('msp-promo-form::app.more.end-other-hint')</small></span>
                            </label>

                            <label class="mspf-check" v-if="offer !== 'free_shipping' && offer !== 'bxgy'">
                                <input type="checkbox" v-model="applyToShipping">
                                <span>@lang('msp-promo-form::app.more.apply-shipping')</span>
                            </label>

                            <div class="mspf-field">
                                <label for="mspf-desc">@lang('msp-promo-form::app.more.note')</label>
                                <textarea id="mspf-desc" name="description" rows="2" v-model="description" placeholder="@lang('msp-promo-form::app.more.note-placeholder')"></textarea>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="mspf-side">
                    <div class="mspf-sticky">
                        <p class="mspf-preview-label">@lang('msp-promo-form::app.summary.label')</p>
                        <div class="mspf-ticket" :class="{ 'is-off': ! status }">
                            <div class="mspf-ticket-top">
                                <span class="mspf-badge" :class="'is-' + liveState.key">@{{ liveState.label }}</span>
                                <span class="mspf-ticket-kind">@{{ couponMode === 'code' ? t.summary.coupon : t.summary.automatic }}</span>
                            </div>
                            <div class="mspf-ticket-headline">@{{ headline }}</div>
                            <div class="mspf-ticket-code" v-if="couponMode === 'code'">@{{ code || t.summary['your-code'] }}</div>
                            <ul class="mspf-ticket-lines">
                                <li v-for="(line, i) in summaryLines" :key="i">@{{ line }}</li>
                            </ul>
                        </div>

                        <div class="mspf-card mspf-side-card">
                            <p class="mspf-side-title">@lang('msp-promo-form::app.summary.settings')</p>
                            <div class="mspf-field" :class="{ 'has-error': err('name') }">
                                <label for="mspf-name">@lang('msp-promo-form::app.summary.name')</label>
                                <input id="mspf-name" ref="name" type="text" name="name" v-model="name" @input="nameTouched = true" placeholder="@lang('msp-promo-form::app.summary.name-placeholder')">
                                <p class="mspf-hint">@lang('msp-promo-form::app.summary.name-hint')</p>
                                <p class="mspf-error" v-if="err('name')">@{{ err('name') }}</p>
                            </div>

                            <label class="mspf-switch">
                                <input type="checkbox" name="status" value="1" v-model="status">
                                <span class="mspf-switch-ui"></span>
                                <span>@{{ status ? t.summary.active : t.summary.off }}</span>
                            </label>

                            <button type="button" class="mspf-btn mspf-btn-primary mspf-btn-block" @click="save" :disabled="saving">
                                @{{ saveLabel }}
                            </button>
                        </div>
                    </div>
                </aside>
            </div>

            <input type="hidden" name="msp_offer" :value="offer">
            <input type="hidden" name="msp_name_touched" :value="nameTouched ? 1 : 0">
            <input type="hidden" name="coupon_type" :value="couponMode === 'code' ? 1 : 0">
            <input type="hidden" name="use_auto_generation" value="0" v-if="couponMode === 'code'">
            <input type="hidden" name="action_type" :value="actionType">
            <input type="hidden" name="discount_amount" :value="discountAmountOut">
            <input type="hidden" name="discount_step" :value="offer === 'bxgy' ? (buyQty || 0) : 0">
            <input type="hidden" name="discount_quantity" :value="discountQty || 0">
            <input type="hidden" name="free_shipping" :value="(offer === 'free_shipping' || freeShipping) ? 1 : 0">
            <input type="hidden" name="apply_to_shipping" :value="(applyToShipping && offer !== 'free_shipping' && offer !== 'bxgy') ? 1 : 0">
            <input type="hidden" name="end_other_rules" :value="endOtherRules ? 1 : 0">
            <input type="hidden" name="condition_type" :value="advanced.length ? conditionType : 1">
            <input type="hidden" name="starts_from" :value="toServer(startsFrom)">
            <input type="hidden" name="ends_till" :value="toServer(endsTill)">
            <template v-for="(c, i) in simpleConditions" :key="'s' + i">
                <input type="hidden" :name="'conditions[' + i + '][attribute]'" :value="c.attribute">
                <input type="hidden" :name="'conditions[' + i + '][operator]'" :value="c.operator">
                <input type="hidden" :name="'conditions[' + i + '][attribute_type]'" :value="c.attribute_type">
                <input type="hidden" :name="'conditions[' + i + '][value]'" :value="c.value">
            </template>
        </div>
    </script>

    <script type="module">
        app.component('v-msp-promo-form', {
            template: '#v-msp-promo-form-template',

            data() {
                const cfg = @json($mspConfig);
                const s = cfg.state;
                const t = cfg.t;
                const money = v => cfg.currency + v;
                let k = 0;

                return {
                    cfg,
                    t,
                    offers: [
                        { key: 'percent', icon: '%', title: t.offer.percent, sub: t.offer['percent-sub'] },
                        { key: 'order_fixed', icon: cfg.currency, title: t.offer['order-fixed'], sub: t.offer['order-fixed-sub'].split(':amount').join(money(20)) },
                        { key: 'free_shipping', icon: '⛟', title: t.offer['free-shipping'], sub: t.offer['free-shipping-sub'] },
                        { key: 'bxgy', icon: '1+1', title: t.offer.bxgy, sub: t.offer['bxgy-sub'] },
                        { key: 'item_fixed', icon: t.offer['per-piece'].split(':currency').join(cfg.currency), title: t.offer['item-fixed'], sub: t.offer['item-fixed-sub'].split(':amount').join(money(5)) },
                    ],

                    name: s.name,
                    nameTouched: s.nameTouched,
                    description: s.description,
                    offer: s.offer,
                    amount: s.amount,
                    buyQty: s.buyQty,
                    freeShipping: s.freeShipping,
                    applyToShipping: s.applyToShipping,
                    endOtherRules: s.endOtherRules,
                    discountQty: s.discountQty,
                    sortOrder: s.sortOrder,
                    couponMode: s.couponMode,
                    code: s.code,
                    originalCode: s.code,
                    usesPerCoupon: s.usesPerCoupon,
                    usagePerCustomer: s.usagePerCustomer,
                    minSpend: s.minSpend,
                    minQty: s.minQty,
                    conditionType: s.conditionType,
                    advanced: s.advanced.map(c => ({ ...c, _k: ++k })),
                    keySeq: k,
                    startsFrom: s.startsFrom,
                    endsTill: s.endsTill,
                    groups: s.groups,
                    channels: s.channels,
                    status: s.status,

                    moreOpen: !! (s.sortOrder || s.endOtherRules || s.applyToShipping || s.discountQty || s.description),
                    codeCheck: '',
                    codeUsedBy: '',
                    codeTimer: null,
                    showErrors: false,
                    saving: false,
                };
            },

            computed: {
                saveLabel() {
                    if (this.saving) return this.t.head.saving;

                    return this.cfg.mode === 'edit' ? this.t.head['save-edit'] : this.t.head['save-create'];
                },

                actionType() {
                    return {
                        percent: 'by_percent',
                        order_fixed: 'cart_fixed',
                        item_fixed: 'by_fixed',
                        bxgy: 'buy_x_get_y',
                        free_shipping: 'by_percent',
                    }[this.offer];
                },

                discountAmountOut() {
                    if (this.offer === 'free_shipping') {
                        return 0;
                    }

                    return this.amount === '' ? 0 : this.amount;
                },

                simpleConditions() {
                    const list = [];

                    if (this.minSpend !== '') {
                        list.push({ attribute: 'cart|base_sub_total', operator: '>=', attribute_type: 'price', value: this.minSpend });
                    }

                    if (this.minQty !== '') {
                        list.push({ attribute: 'cart|items_qty', operator: '>=', attribute_type: 'integer', value: this.minQty });
                    }

                    return list;
                },

                allGroups() {
                    return this.cfg.groups.every(g => this.groups.includes(g.id));
                },

                headline() {
                    const t = this.t.summary;
                    const n = this.amount || '…';

                    let text = {
                        percent: this.tr(t['headline-percent'], { n }),
                        order_fixed: this.tr(t['headline-order'], { amount: this.money(n) }),
                        item_fixed: this.tr(t['headline-item'], { amount: this.money(n) }),
                        bxgy: this.tr(t['headline-bxgy'], { buy: this.buyQty || '…', get: n }),
                        free_shipping: t['headline-free-shipping'],
                    }[this.offer];

                    if (this.freeShipping && this.offer !== 'free_shipping') {
                        text = this.tr(t['plus-free-shipping'], { text });
                    }

                    return text;
                },

                summaryLines() {
                    const t = this.t.summary;
                    const lines = [];

                    if (this.minSpend !== '') {
                        lines.push(this.tr(t['min-spend'], { amount: this.money(this.minSpend) }));
                    }

                    if (this.minQty !== '') {
                        lines.push(this.minQty == 1 ? t['min-qty-one'] : this.tr(t['min-qty-many'], { count: this.minQty }));
                    }

                    if (this.advanced.length) {
                        lines.push(this.advanced.length === 1 ? t['conditions-one'] : this.tr(t['conditions-many'], { count: this.advanced.length }));
                    }

                    lines.push(this.scheduleText);

                    const limits = [];

                    if (this.couponMode === 'code' && this.usesPerCoupon !== '') {
                        limits.push(this.tr(t['uses-total'], { count: this.usesPerCoupon }));
                    }

                    if (this.usagePerCustomer !== '') {
                        limits.push(this.usagePerCustomer == 1 ? t['once-per-customer'] : this.tr(t['per-customer'], { count: this.usagePerCustomer }));
                    }

                    lines.push(limits.length ? this.capitalise(limits.join(', ')) : t['no-limit']);

                    lines.push(this.allGroups ? t.everyone : (this.groups.length
                        ? this.tr(t.for, { groups: this.cfg.groups.filter(g => this.groups.includes(g.id)).map(g => g.name).join(', ') })
                        : t['no-group']));

                    return lines;
                },

                scheduleText() {
                    const t = this.t.summary;
                    const s = this.startsFrom ? this.fmtDate(this.startsFrom) : null;
                    const e = this.endsTill ? this.fmtDate(this.endsTill) : null;

                    if (s && e) return this.tr(t.between, { start: s, end: e });
                    if (e) return this.tr(t.until, { date: e });
                    if (s) return this.tr(t.from, { date: s });

                    return t.now;
                },

                liveState() {
                    const t = this.t.summary;
                    const now = new Date();

                    if (! this.status) return { key: 'off', label: t['state-off'] };
                    if (this.endsTill && new Date(this.endsTill) < now) return { key: 'ended', label: t['state-ended'] };
                    if (this.startsFrom && new Date(this.startsFrom) > now) return { key: 'scheduled', label: t['state-scheduled'] };

                    return { key: 'live', label: t['state-live'] };
                },

                autoName() {
                    const base = this.couponMode === 'code' && this.code ? this.code + ' - ' : '';

                    return this.amount || this.offer === 'free_shipping' ? base + this.headline : '';
                },

                suggestions() {
                    const n = parseInt(this.amount, 10);

                    switch (this.offer) {
                        case 'percent': return n ? ['SAVE' + n, 'MSP' + n, 'VIP' + n] : [];
                        case 'order_fixed': return n ? ['RM' + n + 'OFF', 'TAKE' + n] : [];
                        case 'item_fixed': return n ? ['EACH' + n] : [];
                        case 'free_shipping': return ['FREESHIP', 'SHIPFREE'];
                        case 'bxgy': return n && parseInt(this.buyQty, 10) ? ['B' + this.buyQty + 'G' + n] : [];
                    }

                    return [];
                },

                errors() {
                    const t = this.t.errors;
                    const e = {};
                    const num = v => v !== '' && /^\d+(\.\d+)?$/.test(String(v));
                    const int = v => /^\d+$/.test(String(v));

                    if (! String(this.name).trim()) e.name = t.name;

                    if (this.offer === 'percent') {
                        if (! num(this.amount) || +this.amount <= 0 || +this.amount > 100) e.amount = t.percent;
                    } else if (this.offer === 'order_fixed' || this.offer === 'item_fixed') {
                        if (! num(this.amount) || +this.amount <= 0) e.amount = t.amount;
                    } else if (this.offer === 'bxgy') {
                        if (! int(this.buyQty) || +this.buyQty < 1) e.buyQty = t['buy-qty'];
                        else if (! int(this.amount) || +this.amount < 1) e.amount = t['get-qty'];
                        else if (+this.amount > +this.buyQty) e.amount = t['get-more'];
                    }

                    if (this.couponMode === 'code') {
                        if (! this.code) e.code = t['code-empty'];
                        else if (! /^[A-Z0-9_-]{3,40}$/.test(this.code)) e.code = t['code-format'];
                        else if (this.codeCheck === 'taken') e.code = t['code-taken'];

                        if (this.usesPerCoupon !== '' && ! int(this.usesPerCoupon)) e.usesPerCoupon = t['whole-or-blank'];
                    }

                    if (this.usagePerCustomer !== '' && ! int(this.usagePerCustomer)) e.usagePerCustomer = t['whole-or-blank'];
                    if (this.minSpend !== '' && ! num(this.minSpend)) e.minSpend = t['min-spend'];
                    if (this.minQty !== '' && ! int(this.minQty)) e.minQty = t['min-qty'];

                    if (this.startsFrom && this.endsTill && this.endsTill < this.startsFrom) e.endsTill = t.ends;

                    if (! this.groups.length) e.groups = t.groups;
                    if (! this.channels.length) e.channels = t.channels;

                    return e;
                },

                errorList() {
                    return Object.entries(this.errors).map(([key, msg]) => ({ key, msg }));
                },
            },

            watch: {
                autoName: {
                    immediate: true,
                    handler(v) {
                        if (! this.nameTouched) {
                            this.name = v;
                        }
                    },
                },

                couponMode(v) {
                    if (v === 'code' && this.code) {
                        this.checkCode();
                    }
                },
            },

            mounted() {
                if (this.code && this.couponMode === 'code') {
                    this.checkCode();
                }

                if (this.cfg.mode === 'create') {
                    this.$nextTick(() => this.$refs.amount?.focus());
                }
            },

            methods: {
                tr(text, params = {}) {
                    return Object.keys(params).reduce((out, key) => out.split(':' + key).join(params[key]), text);
                },

                err(key) {
                    return this.showErrors ? this.errors[key] : null;
                },

                setOffer(key) {
                    if (key === this.offer) return;

                    this.offer = key;

                    if (key === 'free_shipping') {
                        this.amount = '';
                        this.freeShipping = false;
                    }

                    if (key === 'bxgy' && ! this.amount) {
                        this.buyQty = this.buyQty || '1';
                        this.amount = '1';
                    }

                    this.$nextTick(() => (this.$refs.buyQty || this.$refs.amount)?.focus());
                },

                money(v) {
                    return this.cfg.currency + v;
                },

                capitalise(s) {
                    return s.charAt(0).toUpperCase() + s.slice(1);
                },

                fmtDate(v) {
                    const d = new Date(v);

                    if (isNaN(d)) return v;

                    const opts = { day: 'numeric', month: 'short' };

                    if (d.getFullYear() !== new Date().getFullYear()) opts.year = 'numeric';

                    let text = d.toLocaleDateString('en-GB', opts);

                    if (d.getHours() || d.getMinutes()) {
                        text += ', ' + d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
                    }

                    return text;
                },

                pad(n) {
                    return String(n).padStart(2, '0');
                },

                toLocal(d) {
                    return d.getFullYear() + '-' + this.pad(d.getMonth() + 1) + '-' + this.pad(d.getDate())
                        + 'T' + this.pad(d.getHours()) + ':' + this.pad(d.getMinutes());
                },

                toServer(v) {
                    return v ? v.replace('T', ' ') + (v.length === 16 ? ':00' : '') : '';
                },

                atDay(offsetDays, h, m) {
                    const d = new Date();
                    d.setDate(d.getDate() + offsetDays);
                    d.setHours(h, m, 0, 0);

                    return this.toLocal(d);
                },

                endIn(days) {
                    const d = this.startsFrom ? new Date(this.startsFrom) : new Date();
                    d.setDate(d.getDate() + days);
                    d.setHours(23, 59, 0, 0);

                    this.endsTill = this.toLocal(d);
                },

                endOfMonth() {
                    const d = this.startsFrom ? new Date(this.startsFrom) : new Date();
                    const last = new Date(d.getFullYear(), d.getMonth() + 1, 0, 23, 59);

                    this.endsTill = this.toLocal(last);
                },

                toggleAllGroups() {
                    this.groups = this.allGroups ? [] : this.cfg.groups.map(g => g.id);
                },

                onCodeInput() {
                    const clean = this.code.toUpperCase().replace(/\s+/g, '');

                    if (clean !== this.code) this.code = clean;

                    this.checkCode();
                },

                useCode(code) {
                    this.code = code;
                    this.checkCode();
                },

                generateCode() {
                    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                    let tail = '';

                    for (let i = 0; i < 5; i++) {
                        tail += chars[Math.floor(Math.random() * chars.length)];
                    }

                    const head = this.suggestions[0] || 'MSP';

                    this.code = head + '-' + tail;
                    this.checkCode();
                },

                checkCode() {
                    clearTimeout(this.codeTimer);

                    this.codeUsedBy = '';

                    if (! this.code || ! /^[A-Z0-9_-]{3,40}$/.test(this.code)) {
                        this.codeCheck = '';

                        return;
                    }

                    this.codeCheck = 'checking';

                    const code = this.code;

                    this.codeTimer = setTimeout(() => {
                        this.$axios.get(this.cfg.checkUrl, { params: { code, rule: this.cfg.ruleId || '' } })
                            .then(({ data }) => {
                                if (code !== this.code) return;

                                this.codeCheck = data.available ? 'ok' : 'taken';
                                this.codeUsedBy = data.used_by || '';
                            })
                            .catch(() => {
                                this.codeCheck = '';
                            });
                    }, 350);
                },

                addCondition(attribute) {
                    this.advanced.push({
                        attribute,
                        operator: attribute === 'product|category_ids' ? '{}' : '==',
                        value: attribute === 'product|category_ids' ? [] : '',
                        _k: ++this.keySeq,
                    });
                },

                removeCondition(condition) {
                    const i = this.advanced.indexOf(condition);

                    if (i > -1) this.advanced.splice(i, 1);
                },

                preventEnter(e) {
                    if (e.target.tagName === 'INPUT') e.preventDefault();
                },

                fieldElement(key) {
                    const map = {
                        name: 'mspf-name', amount: 'mspf-amount', buyQty: 'mspf-buy', code: 'mspf-code',
                        usesPerCoupon: 'mspf-uses', usagePerCustomer: 'mspf-percust', minSpend: 'mspf-minspend',
                        minQty: 'mspf-minqty', endsTill: 'mspf-end', groups: 'mspf-who', channels: 'mspf-who',
                    };

                    if (key === 'amount' && this.offer === 'bxgy') return document.getElementById('mspf-get');

                    return document.getElementById(map[key]);
                },

                focusField(key) {
                    const el = this.fieldElement(key);

                    if (! el) return;

                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    if (el.focus) setTimeout(() => el.focus({ preventScroll: true }), 300);
                },

                save() {
                    this.showErrors = true;

                    if (this.errorList.length) {
                        this.focusField(this.errorList[0].key);

                        return;
                    }

                    this.saving = true;

                    const form = this.$el.closest('form');

                    this.$nextTick(() => {
                        form.requestSubmit ? form.requestSubmit() : form.submit();

                        setTimeout(() => { this.saving = false; }, 4000);
                    });
                },
            },
        });
    </script>
@endPushOnce

@include('msp-promo-form::partials.condition-item')
