@php
    $manualMethods = \App\Support\ManualPaymentPolicy::METHODS;
    $qrMethods = \App\Http\Requests\ManualPaymentConfigurationRequest::QR_METHODS;
    $methodHelp = ['duitnowqr_manual' => 'qr-help', 'banktransfer' => 'bank-help', 'tngewallet' => 'tng-help'];
    $paymentChildren = $activeConfiguration->getChildren()->keyBy(fn ($item) => $item->getKey());
    $registeredOrder = array_flip(array_keys((array) config('payment_methods', [])));
    $editableFields = ['active', 'sort', 'bank_name', 'account_name', 'account_number', 'title', 'description', 'instructions', 'qr_image'];
    $paymentMethods = [];

    foreach ($manualMethods as $method) {
        $child = $paymentChildren->get('sales.payment_methods.'.$method);
        $fields = $child->getFields()->keyBy(fn ($item) => $item->getName());
        $saved = fn (string $name) => system_config()->getConfigData($child->getKey().'.'.$name, $currentChannel->code, $currentLocale->code);
        $text = fn (string $name) => (string) (old($child->getKey().'.'.$name, $saved($name)) ?? '');
        $qrPath = $fields->has('qr_image') ? $saved('qr_image') : null;

        $paymentMethods[] = [
            'code' => $method,
            'name' => $child->getName(),
            'blurb' => trans('payment::settings.'.$methodHelp[$method]),
            'isQr' => in_array($method, $qrMethods, true),
            'hasBank' => $fields->has('bank_name'),
            'names' => collect($editableFields)->filter(fn ($name) => $fields->has($name))->mapWithKeys(fn ($name) => [$name => $fields->get($name)->getNameField()])->all(),
            'orig' => [
                'active' => (bool) (int) $text('active'),
                'sort' => $text('sort'),
                'bank_name' => $text('bank_name'),
                'account_name' => $text('account_name'),
                'account_number' => $text('account_number'),
                'title' => $text('title'),
                'description' => $text('description'),
                'instructions' => $text('instructions'),
            ],
            'exists' => collect(['sort', 'bank_name', 'account_name', 'account_number', 'title', 'description', 'instructions'])->mapWithKeys(fn ($name) => [$name => $fields->has($name) && $saved($name) !== null])->all(),
            'qrUrl' => is_string($qrPath) && $qrPath !== '' ? Storage::url($qrPath) : null,
            'qrHelp' => trans($method === 'tngewallet' ? 'payment::settings.tng-qr-upload-help' : 'payment::settings.qr-upload-help'),
            'rank' => $registeredOrder[$method] ?? PHP_INT_MAX,
        ];
    }

    usort($paymentMethods, fn ($a, $b) => [(int) $a['orig']['sort'], $a['rank']] <=> [(int) $b['orig']['sort'], $b['rank']]);
@endphp

@include('manpleasure-admin::payment-settings-styles')

<div class="mp-pm" data-payment-settings>
    <div hidden v-pre>
        @foreach ($manualMethods as $method)
            @php
                $child = $paymentChildren->get('sales.payment_methods.'.$method);
            @endphp

            @foreach ($child->getFields() as $field)
                @if (in_array($field->getName(), $editableFields, true))
                    <input type="hidden" name="keys[]" value="{{ json_encode($child) }}">
                @endif
            @endforeach
        @endforeach
    </div>

    <v-mp-payment-methods
        checkout-url="{{ route('shop.checkout.onepage.index') }}"
        scope="{{ trans('payment::settings.pm-scope', ['channel' => $currentChannel->name, 'locale' => $currentLocale->name]) }}"
    >
        @foreach ($manualMethods as $method)
            @php
                $child = $paymentChildren->get('sales.payment_methods.'.$method);
                $logoField = $child->getFields()->first(fn ($item) => $item->getName() === 'image');
            @endphp

            @if ($logoField)
                <template #logo-{{ $method }}>
                    @include('manpleasure-admin::payment-settings-field', ['field' => $logoField, 'method' => $method])
                </template>
            @endif
        @endforeach
    </v-mp-payment-methods>

    @foreach ($paymentChildren as $child)
        @unless (in_array($child->getKey(), array_map(fn ($method) => 'sales.payment_methods.'.$method, $manualMethods), true))
            @foreach ($child->getFields() as $field)
                @if ($field->getName() === 'active')
                    <input type="hidden" name="{{ $field->getNameField() }}" value="0">
                @endif
            @endforeach
        @endunless
    @endforeach
</div>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-mp-payment-methods-template"
    >
        <div class="mp-pm-page">
            <header class="mp-pm-header">
                <div>
                    <p class="mp-pm-crumb">@lang('payment::settings.pm-breadcrumb')</p>
                    <h1 class="mp-pm-h1">@lang('payment::settings.pm-heading')</h1>
                    <p class="mp-pm-sub">@lang('payment::settings.pm-subtitle')</p>
                    <p class="mp-pm-scope" v-text="scope"></p>
                </div>

                <div class="mp-pm-header-actions">
                    <span class="mp-pm-pill mp-pm-pill-ok" v-text="t.shownCount.replace(':count', enabledCount).replace(':total', methods.length)"></span>
                    <a class="mp-pm-ghost" :href="checkoutUrl" target="_blank" rel="noopener noreferrer">@lang('payment::settings.pm-view-checkout') <span aria-hidden="true">↗</span></a>
                </div>
            </header>

            <section v-if="attention.length" class="mp-pm-attention" aria-labelledby="mp-pm-attention-title" role="status">
                <h2 id="mp-pm-attention-title">@lang('payment::settings.pm-attention-title')</h2>
                <ul>
                    <li v-for="(message, index) in attention" :key="index" v-text="message"></li>
                </ul>
            </section>

            <div class="mp-pm-columns">
                <section class="mp-pm-list" aria-labelledby="mp-pm-order-title">
                    <h2 id="mp-pm-order-title" class="mp-pm-eyebrow">@lang('payment::settings.pm-order-title')</h2>

                    <div
                        v-for="(method, index) in ordered"
                        :key="method.code"
                        class="mp-pm-card"
                        :class="{ 'is-selected': method.code === selected, 'is-off': ! method.v.active }"
                        :data-payment-method-card="method.code"
                        @click="select(method.code)"
                    >
                        <div class="mp-pm-card-row">
                            <div class="mp-pm-move">
                                <button type="button" :aria-label="t.moveUp.replace(':method', method.name)" :disabled="index === 0" @click.stop="move(index, -1)">▲</button>
                                <button type="button" :aria-label="t.moveDown.replace(':method', method.name)" :disabled="index === ordered.length - 1" @click.stop="move(index, 1)">▼</button>
                            </div>

                            <button type="button" class="mp-pm-card-main" :aria-pressed="method.code === selected ? 'true' : 'false'" @click.stop="select(method.code)">
                                <span class="mp-pm-card-name" v-text="(index + 1) + '. ' + method.name"></span>
                                <span class="mp-pm-card-summary" v-text="summary(method)"></span>
                            </button>

                            <span class="mp-pm-switch" @click.stop>
                                <input type="hidden" :name="method.names.active" value="0">
                                <input
                                    type="checkbox"
                                    role="switch"
                                    value="1"
                                    :id="method.names.active"
                                    :name="method.names.active"
                                    :aria-label="t.showAt.replace(':method', method.name)"
                                    v-model="method.v.active"
                                >
                                <span class="mp-pm-switch-track" aria-hidden="true"></span>
                            </span>
                        </div>

                        <ul class="mp-pm-chips">
                            <li v-for="chip in chips(method)" :key="chip.label" :class="chip.ok ? 'mp-pm-chip-ok' : 'mp-pm-chip-bad'">
                                <span aria-hidden="true" v-text="chip.ok ? '✓' : '!'"></span>
                                <span v-text="chip.label"></span>
                            </li>
                        </ul>

                        <input type="hidden" :name="orderMoved || method.exists.sort ? method.names.sort : null" :value="sortValue(method, index)">
                    </div>

                    <p class="mp-pm-note">@lang('payment::settings.pm-order-help')</p>
                </section>

                <section class="mp-pm-editor" aria-labelledby="mp-pm-editor-title">
                    <div
                        v-for="method in methods"
                        :key="method.code"
                        v-show="method.code === selected"
                        :data-payment-method="method.code"
                    >
                        <div class="mp-pm-editor-head">
                            <div>
                                <h2 :id="method.code === selected ? 'mp-pm-editor-title' : null" v-text="method.name"></h2>
                                <p v-text="method.blurb"></p>
                            </div>

                            <span :class="method.v.active ? 'mp-pm-pill mp-pm-pill-ok' : 'mp-pm-pill'" v-text="method.v.active ? t.badgeShown : t.badgeHidden"></span>
                        </div>

                        <div class="mp-pm-tabs" role="tablist" :aria-label="method.name">
                            <button
                                v-for="tab in tabs"
                                :key="tab.key"
                                type="button"
                                role="tab"
                                :id="'mp-pm-tab-' + method.code + '-' + tab.key"
                                :aria-selected="tab.key === activeTab ? 'true' : 'false'"
                                :aria-controls="'mp-pm-panel-' + method.code + '-' + tab.key"
                                :tabindex="tab.key === activeTab ? 0 : -1"
                                @click="activeTab = tab.key"
                                @keydown.right.prevent="nextTab(1)"
                                @keydown.left.prevent="nextTab(-1)"
                                v-text="tab.label"
                            ></button>
                        </div>

                        <div
                            class="mp-pm-panel"
                            role="tabpanel"
                            :id="'mp-pm-panel-' + method.code + '-receive'"
                            :aria-labelledby="'mp-pm-tab-' + method.code + '-receive'"
                            v-show="activeTab === 'receive'"
                        >
                            <p class="mp-pm-muted">@lang('payment::settings.pm-receive-intro')</p>

                            <div v-if="method.isQr" class="mp-pm-qr" :data-payment-field="'qr_image'">
                                <div class="mp-pm-qr-preview">
                                    <img v-if="qrSrc(method)" :src="qrSrc(method)" :alt="t.qrCurrent">
                                    <span v-else v-text="t.qrNone"></span>
                                </div>

                                <div class="mp-pm-qr-body">
                                    <p class="mp-pm-label">@lang('payment::settings.qr-label')</p>
                                    <p class="mp-pm-hint" v-text="method.qrHelp"></p>

                                    <label class="sr-only" :for="'mp-pm-qr-' + method.code">@lang('payment::settings.qr-label')</label>
                                    <input
                                        type="file"
                                        class="sr-only"
                                        tabindex="-1"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                        :id="'mp-pm-qr-' + method.code"
                                        :name="method.names.qr_image"
                                        :ref="'qr-' + method.code"
                                        @change="chooseQr(method, $event)"
                                    >
                                    <input v-if="method.qrRemove" type="hidden" :name="method.names.qr_image + '[delete]'" value="1">

                                    <div class="mp-pm-qr-actions">
                                        <button type="button" class="mp-pm-ghost" @click="$refs['qr-' + method.code][0].click()" v-text="method.qrUrl || method.qrFile ? t.qrReplace : t.qrUpload"></button>
                                        <button v-if="method.qrUrl && ! method.qrRemove && ! method.qrFile" type="button" class="mp-pm-link-danger" @click="method.qrRemove = true">@lang('payment::settings.pm-qr-remove')</button>
                                        <button v-if="method.qrRemove || method.qrFile" type="button" class="mp-pm-link" @click="undoQr(method)">@lang('payment::settings.pm-qr-undo')</button>
                                    </div>

                                    <p v-if="method.qrRemove" class="mp-pm-hint mp-pm-changed" v-text="t.qrWillRemove"></p>
                                    <p v-if="method.qrFile" class="mp-pm-hint mp-pm-changed" v-text="t.qrNew.replace(':name', method.qrFile.name)"></p>
                                    <p v-if="method.qrError" class="mp-pm-hint mp-pm-error" role="alert" v-text="method.qrError"></p>
                                </div>
                            </div>

                            <div class="mp-pm-grid">
                                <div v-if="method.hasBank" class="mp-pm-field">
                                    <label :for="method.names.bank_name">@lang('payment::settings.pm-bank-name')</label>
                                    <input type="text" :id="method.names.bank_name" :name="submits(method, 'bank_name') ? method.names.bank_name : null" v-model="method.v.bank_name" :class="{ 'is-changed': changed(method, 'bank_name') }" maxlength="255">
                                    <p class="mp-pm-hint" :class="{ 'mp-pm-changed': changed(method, 'bank_name') }" v-text="changed(method, 'bank_name') ? t.changed : t.bankHint"></p>
                                </div>

                                <div class="mp-pm-field">
                                    <label :for="method.names.account_name">@lang('payment::settings.pm-holder')</label>
                                    <input type="text" :id="method.names.account_name" :name="submits(method, 'account_name') ? method.names.account_name : null" v-model="method.v.account_name" :class="{ 'is-changed': changed(method, 'account_name') }" maxlength="255">
                                    <p class="mp-pm-hint" :class="{ 'mp-pm-changed': changed(method, 'account_name') }" v-text="changed(method, 'account_name') ? t.changed : t.holderHint"></p>
                                </div>

                                <div class="mp-pm-field mp-pm-wide">
                                    <label :for="method.names.account_number" v-text="method.hasBank ? t.accountLabel : t.tngLabel"></label>
                                    <input type="text" inputmode="numeric" :id="method.names.account_number" :name="submits(method, 'account_number') ? method.names.account_number : null" v-model="method.v.account_number" :class="{ 'is-changed': changed(method, 'account_number'), 'is-warn': digitWarning(method) }" :aria-describedby="'mp-pm-acct-hint-' + method.code" maxlength="255">
                                    <p :id="'mp-pm-acct-hint-' + method.code" class="mp-pm-hint" :class="{ 'mp-pm-error': digitWarning(method), 'mp-pm-changed': ! digitWarning(method) && changed(method, 'account_number') }" v-text="digitWarning(method) || (changed(method, 'account_number') ? t.changed : t.accountHint)"></p>
                                </div>
                            </div>
                        </div>

                        <div
                            class="mp-pm-panel"
                            role="tabpanel"
                            :id="'mp-pm-panel-' + method.code + '-text'"
                            :aria-labelledby="'mp-pm-tab-' + method.code + '-text'"
                            v-show="activeTab === 'text'"
                        >
                            <div class="mp-pm-field">
                                <label :for="method.names.title">@lang('payment::settings.pm-title-label') <span class="mp-pm-required" aria-hidden="true">*</span></label>
                                <input type="text" :id="method.names.title" :name="submits(method, 'title') ? method.names.title : null" v-model="method.v.title" :class="{ 'is-changed': changed(method, 'title'), 'is-warn': method.titleError }" :aria-invalid="method.titleError ? 'true' : 'false'" aria-required="true">
                                <p class="mp-pm-hint" :class="{ 'mp-pm-error': method.titleError, 'mp-pm-changed': ! method.titleError && changed(method, 'title') }" v-text="method.titleError ? t.titleRequired : (changed(method, 'title') ? t.changed : t.titleHint)"></p>
                            </div>

                            <div class="mp-pm-field">
                                <label :for="method.names.description">@lang('payment::settings.pm-desc-label')</label>
                                <textarea rows="2" :id="method.names.description" :name="submits(method, 'description') ? method.names.description : null" v-model="method.v.description" :class="{ 'is-changed': changed(method, 'description') }"></textarea>
                                <p class="mp-pm-hint" :class="{ 'mp-pm-changed': changed(method, 'description') }" v-text="changed(method, 'description') ? t.changed : t.descHint"></p>
                            </div>

                            <div class="mp-pm-field">
                                <div class="mp-pm-instr-head">
                                    <label :for="'mp-pm-instr-' + method.code">@lang('payment::settings.pm-instr-label')</label>

                                    <div class="mp-pm-langs" role="group" :aria-label="t.language">
                                        <button
                                            v-for="lang in langs"
                                            :key="lang.key"
                                            type="button"
                                            :aria-pressed="lang.key === activeLang ? 'true' : 'false'"
                                            :class="{ 'is-empty': ! method.instr[lang.key].trim() }"
                                            @click="activeLang = lang.key"
                                        >
                                            <span v-text="lang.label"></span>
                                            <span v-if="! method.instr[lang.key].trim()" class="mp-pm-dot" aria-hidden="true"></span>
                                            <span v-if="! method.instr[lang.key].trim()" class="sr-only" v-text="t.langEmpty"></span>
                                        </button>
                                    </div>
                                </div>

                                <textarea
                                    rows="5"
                                    :id="'mp-pm-instr-' + method.code"
                                    :lang="activeLang === 'zh' ? 'zh' : (activeLang === 'bm' ? 'ms' : 'en')"
                                    :placeholder="t.instrPlaceholder"
                                    :class="{ 'is-changed': instrChanged(method, activeLang) }"
                                    :value="method.instr[activeLang]"
                                    @input="setInstr(method, $event.target.value)"
                                ></textarea>
                                <input type="hidden" :name="method.exists.instructions || instrTouched(method) ? method.names.instructions : null" :value="instructionsValue(method)">

                                <p v-if="! method.instrSplit" class="mp-pm-hint mp-pm-changed" v-text="t.instrUnsplit"></p>

                                <div class="mp-pm-instr-foot">
                                    <p class="mp-pm-hint" :class="{ 'mp-pm-changed': instrChanged(method, activeLang) }" v-text="instrChanged(method, activeLang) ? t.changed : t.instrHint"></p>
                                    <button v-if="method.code !== 'banktransfer' && bankTransfer" type="button" class="mp-pm-link" @click="copyFromBank(method)">@lang('payment::settings.pm-copy-bank')</button>
                                </div>
                            </div>

                            <div class="mp-pm-logo" @change="method.logoChanged = true">
                                <slot :name="'logo-' + method.code"></slot>
                            </div>
                        </div>

                        <div
                            class="mp-pm-panel"
                            role="tabpanel"
                            :id="'mp-pm-panel-' + method.code + '-preview'"
                            :aria-labelledby="'mp-pm-tab-' + method.code + '-preview'"
                            v-show="activeTab === 'preview'"
                        >
                            <p class="mp-pm-muted">@lang('payment::settings.pm-preview-intro')</p>

                            <div class="mp-pm-preview-list" role="radiogroup" :aria-label="t.previewList">
                                <p v-if="! enabledMethods.length" class="mp-pm-error" v-text="t.previewNone"></p>

                                <label v-for="item in enabledMethods" :key="item.code" class="mp-pm-preview-item" :class="{ 'is-selected': item.code === method.code }">
                                    <input type="radio" :name="'mp-pm-preview-' + method.code" :checked="item.code === method.code" disabled>
                                    <span>
                                        <span class="mp-pm-preview-title" v-text="item.v.title"></span>
                                        <span class="mp-pm-preview-desc" v-text="item.v.description"></span>
                                    </span>
                                </label>
                            </div>

                            <div class="mp-pm-after">
                                <p class="mp-pm-eyebrow" v-text="t.previewAfter.replace(':method', method.v.title || method.name)"></p>
                                <p v-text="payTo(method)"></p>
                                <p v-if="previewInstructions(method)" class="mp-pm-after-instr" v-text="previewInstructions(method)"></p>
                                <p v-else class="mp-pm-error" v-text="t.previewNoInstr"></p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="mp-config-footer mp-pm-bar">
                <span class="mp-pm-bar-status" :class="{ 'is-dirty': dirtyCount }" role="status" v-text="dirtyCount ? (dirtyCount === 1 ? t.unsavedOne : t.unsaved.replace(':count', dirtyCount)) : t.saved"></span>
                <button type="button" class="mp-pm-ghost" :disabled="! dirtyCount" @click="discard">@lang('payment::settings.pm-discard')</button>
                <button type="submit" class="primary-button mp-pm-save" @click="save($event)">@lang('payment::settings.pm-save')</button>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-mp-payment-methods', {
            template: '#v-mp-payment-methods-template',

            props: ['checkoutUrl', 'scope'],

            data() {
                const methods = @json($paymentMethods).map((method) => {
                    const split = this.splitInstructions(method.orig.instructions);

                    return {
                        ...method,
                        v: { ...method.orig },
                        instr: { ...split.parts },
                        origInstr: { ...split.parts },
                        instrSplit: split.ok,
                        qrFile: null,
                        qrRemove: false,
                        qrError: '',
                        logoChanged: false,
                        titleError: false,
                    };
                });

                return {
                    methods,
                    order: methods.map((method) => method.code),
                    orderMoved: false,
                    selected: methods[0]?.code,
                    activeTab: 'receive',
                    activeLang: 'en',
                    submitting: false,
                    t: @json(trans('payment::settings.pm-js')),
                    tabs: [
                        { key: 'receive', label: @json(trans('payment::settings.receiving-details')) },
                        { key: 'text', label: @json(trans('payment::settings.pm-tab-text')) },
                        { key: 'preview', label: @json(trans('payment::settings.pm-tab-preview')) },
                    ],
                    langs: [
                        { key: 'en', label: 'English' },
                        { key: 'bm', label: 'BM' },
                        { key: 'zh', label: '中文' },
                    ],
                };
            },

            computed: {
                ordered() {
                    return this.order.map((code) => this.methods.find((method) => method.code === code));
                },

                enabledMethods() {
                    return this.ordered.filter((method) => method.v.active);
                },

                enabledCount() {
                    return this.enabledMethods.length;
                },

                bankTransfer() {
                    return this.methods.find((method) => method.code === 'banktransfer');
                },

                dirtyCount() {
                    let count = this.orderMoved ? 1 : 0;

                    this.methods.forEach((method) => {
                        ['active', 'bank_name', 'account_name', 'account_number', 'title', 'description'].forEach((key) => {
                            if (this.changed(method, key)) {
                                count++;
                            }
                        });

                        ['en', 'bm', 'zh'].forEach((lang) => {
                            if (this.instrChanged(method, lang)) {
                                count++;
                            }
                        });

                        count += (method.qrFile || method.qrRemove ? 1 : 0) + (method.logoChanged ? 1 : 0);
                    });

                    return count;
                },

                attention() {
                    const messages = [];
                    const withNumbers = this.ordered.filter((method) => this.digits(method) > 0);

                    if (new Set(withNumbers.map((method) => this.digits(method))).size > 1) {
                        messages.push(this.t.attDigits.replace(':list', withNumbers.map((method) => this.t.digitsOf.replace(':method', method.name).replace(':count', this.digits(method))).join(', ')));
                    }

                    const bySort = {};

                    this.enabledMethods.forEach((method) => {
                        const sort = String(this.sortValue(method, this.order.indexOf(method.code))).trim();

                        (bySort[sort] = bySort[sort] || []).push(method.name);
                    });

                    Object.entries(bySort).filter(([, names]) => names.length > 1).forEach(([sort, names]) => {
                        messages.push(this.t.attSort.replace(':methods', names.join(', ')).replace(':sort', sort === '' ? '—' : sort));
                    });

                    this.enabledMethods.forEach((method) => {
                        if (! this.previewInstructions(method)) {
                            messages.push(this.t.attInstructions.replace(':method', method.name));
                        }

                        if (method.isQr && ! this.qrSrc(method)) {
                            messages.push(this.t.attQr.replace(':method', method.name));
                        }
                    });

                    return messages;
                },
            },

            mounted() {
                window.addEventListener('beforeunload', this.warnBeforeLeaving);
            },

            beforeUnmount() {
                window.removeEventListener('beforeunload', this.warnBeforeLeaving);
            },

            methods: {
                splitInstructions(text) {
                    const value = text || '';
                    const parts = value.split(/\r?\n[ \t]*\r?\n/);

                    if (value.trim() === '') {
                        return { ok: true, parts: { en: '', bm: '', zh: '' } };
                    }

                    if (parts.length === 3) {
                        return { ok: true, parts: { en: parts[0], bm: parts[1], zh: parts[2] } };
                    }

                    return { ok: false, parts: { en: value, bm: '', zh: '' } };
                },

                instrTouched(method) {
                    return ['en', 'bm', 'zh'].some((lang) => this.instrChanged(method, lang));
                },

                instrChanged(method, lang) {
                    return method.instr[lang] !== method.origInstr[lang];
                },

                instructionsValue(method) {
                    if (! this.instrTouched(method)) {
                        return method.orig.instructions;
                    }

                    return [method.instr.en, method.instr.bm, method.instr.zh].join('\n\n');
                },

                previewInstructions(method) {
                    return [method.instr.en, method.instr.bm, method.instr.zh].map((part) => part.trim()).filter(Boolean).join('\n\n');
                },

                setInstr(method, value) {
                    method.instr[this.activeLang] = value;
                },

                copyFromBank(method) {
                    method.instr = { ...this.bankTransfer.instr };
                },

                submits(method, key) {
                    return method.exists[key] || this.changed(method, key);
                },

                changed(method, key) {
                    return method.v[key] !== method.orig[key];
                },

                digits(method) {
                    return (method.v.account_number || '').replace(/\D/g, '').length;
                },

                digitWarning(method) {
                    const own = this.digits(method);
                    const others = [...new Set(this.methods.filter((other) => other.code !== method.code && this.digits(other) > 0).map((other) => this.digits(other)))];

                    if (! own || ! others.length || others.includes(own)) {
                        return '';
                    }

                    return this.t.digitsWarning.replace(':count', own).replace(':other', others.join(' / '));
                },

                sortValue(method, index) {
                    return this.orderMoved ? index + 1 : method.orig.sort;
                },

                summary(method) {
                    if (! method.v.active) {
                        return this.t.hidden;
                    }

                    return (method.isQr && this.qrSrc(method) ? this.t.qrShort + ' · ' : '') + (method.v.account_number || '—');
                },

                chips(method) {
                    const chips = [];

                    if (method.isQr) {
                        chips.push({ ok: !! this.qrSrc(method), label: this.qrSrc(method) ? this.t.chipQrOk : this.t.chipQrBad });
                    }

                    const details = method.v.account_name.trim() && method.v.account_number.trim() && (! method.hasBank || method.v.bank_name.trim());

                    chips.push({ ok: !! details, label: details ? this.t.chipDetailsOk : this.t.chipDetailsBad });

                    const filled = ['en', 'bm', 'zh'].filter((lang) => method.instr[lang].trim()).length;

                    chips.push({ ok: filled === 3, label: filled === 3 ? this.t.chipInstrOk : (filled ? this.t.chipInstrPart.replace(':count', filled) : this.t.chipInstrNone) });

                    return chips;
                },

                qrSrc(method) {
                    if (method.qrFile) {
                        return method.qrFile.url;
                    }

                    return method.qrRemove ? null : method.qrUrl;
                },

                chooseQr(method, event) {
                    const file = event.target.files[0];

                    method.qrError = '';

                    if (! file) {
                        return;
                    }

                    if (! ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
                        method.qrError = this.t.qrInvalid;
                        event.target.value = '';

                        return;
                    }

                    method.qrFile = { name: file.name, url: URL.createObjectURL(file) };
                    method.qrRemove = false;
                },

                undoQr(method) {
                    const input = this.$refs['qr-' + method.code]?.[0];

                    if (input) {
                        input.value = '';
                    }

                    method.qrFile = null;
                    method.qrRemove = false;
                    method.qrError = '';
                },

                payTo(method) {
                    return [this.t.payTo + ' ' + (method.v.account_name || '—'), method.hasBank ? method.v.bank_name : null, method.v.account_number || '—'].filter(Boolean).join(' · ') + (method.isQr && this.qrSrc(method) ? ' ' + this.t.orScan : '');
                },

                select(code) {
                    this.selected = code;
                },

                nextTab(step) {
                    const keys = this.tabs.map((tab) => tab.key);

                    this.activeTab = keys[(keys.indexOf(this.activeTab) + step + keys.length) % keys.length];

                    this.$nextTick(() => document.getElementById('mp-pm-tab-' + this.selected + '-' + this.activeTab)?.focus());
                },

                move(index, step) {
                    const target = index + step;

                    if (target < 0 || target >= this.order.length) {
                        return;
                    }

                    const order = [...this.order];

                    [order[index], order[target]] = [order[target], order[index]];

                    this.order = order;
                    this.orderMoved = true;
                },

                save(event) {
                    const missing = this.ordered.find((method) => method.v.active && ! method.v.title.trim());

                    this.methods.forEach((method) => method.titleError = method.v.active && ! method.v.title.trim());

                    if (missing) {
                        event.preventDefault();

                        this.selected = missing.code;
                        this.activeTab = 'text';

                        this.$nextTick(() => document.getElementById(missing.names.title)?.focus());

                        return;
                    }

                    this.submitting = true;
                },

                discard() {
                    this.submitting = true;

                    window.location.reload();
                },

                warnBeforeLeaving(event) {
                    if (this.submitting || ! this.dirtyCount) {
                        return;
                    }

                    event.preventDefault();
                    event.returnValue = '';
                },
            },
        });
    </script>
@endPushOnce
