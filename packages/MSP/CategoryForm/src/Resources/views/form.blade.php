@php
    $f = fn ($key) => $isEdit ? $localeCode.'['.$key.']' : $key;

    $text = trans('msp-category-form::app.form');

    $friendly = $text['fields'];

    $serverErrors = [];

    foreach ($errors->getMessages() as $key => $messages) {
        $base = preg_replace('/^'.preg_quote($localeCode, '/').'\./', '', $key);
        $base = explode('.', $base)[0];
        $serverErrors[$base] = $serverErrors[$base] ?? $messages[0];
    }
@endphp

<x-admin::layouts>
    <x-slot:title>
        {{ $isEdit ? $text['title-edit'] : $text['title-new'] }}
    </x-slot>

    @pushOnce('styles')
        @include('msp-category-form::styles')
    @endPushOnce

    <x-admin::form
        :action="$isEdit ? route('admin.catalog.categories.update', $category->id) : route('admin.catalog.categories.store')"
        :method="$isEdit ? 'PUT' : 'POST'"
        enctype="multipart/form-data"
    >
        <input type="hidden" name="locale" value="{{ $isEdit ? $localeCode : 'all' }}">

        <v-msp-category-form
            :state='@json($state)'
            :server-errors='@json((object) $serverErrors)'
        >
            <div class="mspc-loading">{{ $text['loading'] }}</div>
        </v-msp-category-form>
    </x-admin::form>

    @pushOnce('scripts')
        <script type="text/x-template" id="v-msp-category-form-template">
            <div class="mspc">
                <div class="mspc-head">
                    <div>
                        <h1>@{{ s.isEdit ? t['title-edit'] : t['title-new'] }}</h1>
                        <p class="mspc-crumb">
                            <span v-for="(p, i) in pathNames" :key="i">
                                <span v-if="i" class="mspc-crumb-sep">›</span>@{{ p }}
                            </span>
                        </p>
                    </div>

                    <div class="mspc-head-actions">
                        @if ($isEdit)
                            <a class="mspc-link" href="{{ route('admin.catalog.categories.create', ['parent' => $category->id]) }}">{{ $text['add-sub'] }}</a>
                        @endif
                        <a class="mspc-link" href="?{{ http_build_query(array_merge(request()->query(), ['classic' => 1])) }}">{{ $text['use-classic'] }}</a>
                        <a class="mspc-btn-text" href="{{ route('admin.catalog.categories.index') }}">{{ $text['back'] }}</a>
                        <button type="button" class="mspc-btn mspc-btn-dark" @click="save">@{{ s.isEdit ? t['save-edit'] : t['save-new'] }}</button>
                    </div>
                </div>

                <div v-if="serverList.length" class="mspc-alert" ref="alert">
                    <strong>{{ $text['not-saved'] }}</strong>
                    <ul>
                        <li v-for="e in serverList" :key="e.key">
                            <a href="#" @click.prevent="jump(e.key)">@{{ e.label }}</a> — @{{ e.message }}
                        </li>
                    </ul>
                </div>

                <div class="mspc-grid">
                    <div class="mspc-main">

                        <section class="mspc-card" id="mspc-where">
                            <header class="mspc-card-head">
                                <span class="mspc-step">1</span>
                                <div>
                                    <h2>{{ $text['where-title'] }}</h2>
                                    <p>{{ $text['where-text'] }}</p>
                                </div>
                            </header>

                            <div class="mspc-tiles mspc-tiles-2">
                                <button type="button" class="mspc-tile" :class="{ 'is-on': kind === 'main' }" @click="setKind('main')">
                                    <span class="mspc-tile-title">{{ $text['main-title'] }}</span>
                                    <span class="mspc-tile-sub">{{ $text['main-text'] }}</span>
                                </button>
                                <button type="button" class="mspc-tile" :class="{ 'is-on': kind === 'sub' }" @click="setKind('sub')" :disabled="!pickable.length">
                                    <span class="mspc-tile-title">{{ $text['sub-title'] }}</span>
                                    <span class="mspc-tile-sub">{{ $text['sub-text'] }}</span>
                                </button>
                            </div>

                            <div v-if="kind === 'sub'" class="mspc-picker">
                                <input class="mspc-input" type="search" v-model="q" placeholder="{{ $text['find'] }}" aria-label="{{ $text['find'] }}">

                                <div class="mspc-tree" role="radiogroup" aria-label="{{ $text['put-inside'] }}">
                                    <button
                                        v-for="c in shownPickable"
                                        :key="c.id"
                                        type="button"
                                        role="radio"
                                        :aria-checked="parentId === c.id"
                                        class="mspc-row"
                                        :class="{ 'is-on': parentId === c.id }"
                                        :style="{ paddingLeft: (12 + (q ? 0 : (c.depth - 1) * 22)) + 'px' }"
                                        @click="parentId = c.id"
                                    >
                                        <span class="mspc-radio"></span>
                                        <span class="mspc-row-name">@{{ c.name }}</span>
                                        <span v-if="q" class="mspc-row-path">@{{ pathOf(c.id).slice(0, -1).join(' › ') }}</span>
                                        <span v-if="c.depth === 1" class="mspc-tag">{{ $text['tag-main'] }}</span>
                                        <span v-if="!c.visible" class="mspc-tag mspc-tag-muted">{{ $text['tag-hidden'] }}</span>
                                    </button>

                                    <p v-if="!shownPickable.length" class="mspc-empty">@{{ say(t['no-match'], { query: q }) }}</p>
                                </div>

                                <p v-if="fieldError('parent_id')" class="mspc-error">@{{ fieldError('parent_id') }}</p>
                            </div>

                            <div v-if="orphans.length" class="mspc-note">
                                <strong>@{{ orphans.length === 1 ? t['orphans-one'] : say(t['orphans-many'], { count: orphans.length }) }}</strong>
                                <span v-for="(o, i) in orphans" :key="o.id"><a :href="editUrl(o.id)">@{{ o.name }}</a><span v-if="i < orphans.length - 1">, </span></span>.
                                @{{ t['orphans-fix'] }}
                            </div>

                            <input type="hidden" name="parent_id" :value="parentId">
                        </section>

                        <section class="mspc-card" id="mspc-name">
                            <header class="mspc-card-head">
                                <span class="mspc-step">2</span>
                                <div>
                                    <h2>{{ $text['name-title'] }}</h2>
                                    <p v-if="s.isEdit">{!! trans('msp-category-form::app.form.editing', ['language' => '<strong>'.e($locale?->name).'</strong>']) !!}
                                        @if (count(core()->getAllLocales()) > 1)
                                            {{ $text['other-language'] }}
                                            @foreach (core()->getAllLocales() as $l)
                                                @if ($l->code !== $localeCode)
                                                    <a class="mspc-link" href="?{{ http_build_query(array_merge(request()->query(), ['locale' => $l->code])) }}" v-pre>{{ $l->name }}</a>
                                                @endif
                                            @endforeach
                                        @endif
                                    </p>
                                    <p v-else>{{ $text['name-text'] }}</p>
                                </div>
                            </header>

                            <label class="mspc-label" for="mspc-name-input">{{ $text['name-label'] }}</label>
                            <input
                                id="mspc-name-input"
                                class="mspc-input mspc-input-lg"
                                :class="{ 'has-error': fieldError('name') }"
                                type="text"
                                name="{{ $f('name') }}"
                                v-model="name"
                                @input="onName"
                                placeholder="{{ $text['name-placeholder'] }}"
                                maxlength="200"
                            >
                            <p v-if="fieldError('name')" class="mspc-error">@{{ fieldError('name') }}</p>

                            <label class="mspc-label" for="mspc-slug-input">{{ $text['slug-label'] }}</label>
                            <div class="mspc-affix" :class="{ 'has-error': slugState === 'bad' || fieldError('slug') }">
                                <span class="mspc-prefix">@{{ s.shopUrl }}/</span>
                                <input
                                    id="mspc-slug-input"
                                    type="text"
                                    name="{{ $f('slug') }}"
                                    v-model="slug"
                                    @input="onSlug"
                                    @blur="slug = slugify(slug); checkSlug()"
                                    placeholder="{{ $text['slug-placeholder'] }}"
                                    maxlength="255"
                                >
                            </div>
                            <p class="mspc-help">
                                <span v-if="slugState === 'ok'" class="mspc-ok">{{ $text['slug-ok'] }}</span>
                                <span v-else-if="slugState === 'checking'" class="mspc-muted">{{ $text['slug-checking'] }}</span>
                                <template v-else-if="slugState === 'bad'">
                                    <span class="mspc-bad">@{{ slugMessage }}</span>
                                    <button v-if="slugSuggestion" type="button" class="mspc-chip mspc-chip-add" @click="useSuggestion">@{{ say(t['slug-use'], { slug: slugSuggestion }) }}</button>
                                </template>
                                <span v-else class="mspc-muted">{{ $text['slug-help'] }}</span>
                            </p>
                            <p v-if="fieldError('slug') && slugState !== 'bad'" class="mspc-error">@{{ fieldError('slug') }}</p>
                        </section>

                        <section class="mspc-card" id="mspc-page">
                            <header class="mspc-card-head">
                                <span class="mspc-step">3</span>
                                <div>
                                    <h2>{{ $text['page-title'] }}</h2>
                                    <p>{{ $text['page-text'] }}</p>
                                </div>
                            </header>

                            <div class="mspc-tiles mspc-tiles-3">
                                <label v-for="m in modes" :key="m.value" class="mspc-tile" :class="{ 'is-on': displayMode === m.value }">
                                    <input type="radio" name="display_mode" :value="m.value" v-model="displayMode" class="mspc-sr">
                                    <span class="mspc-tile-title">@{{ m.title }}</span>
                                    <span class="mspc-tile-sub">@{{ m.sub }}</span>
                                </label>
                            </div>

                            <div v-show="needsDescription" class="mspc-desc" id="mspc-description">
                                <label class="mspc-label">{{ $text['intro-label'] }} <span class="mspc-muted">{{ $text['intro-required'] }}</span></label>
                                <x-admin::form.control-group class="mb-0!">
                                    <x-admin::form.control-group.control
                                        type="textarea"
                                        id="description"
                                        class="description"
                                        :name="$f('description')"
                                        ::rules="{ required: needsDescription }"
                                        :value="$description"
                                        :label="$text['intro-label']"
                                        :tinymce="true"
                                    />
                                    <x-admin::form.control-group.error :control-name="$f('description')" />
                                </x-admin::form.control-group>
                                <p v-if="fieldError('description')" class="mspc-error">@{{ fieldError('description') }}</p>
                            </div>
                        </section>

                        <section class="mspc-card" id="mspc-filters">
                            <header class="mspc-card-head">
                                <span class="mspc-step">4</span>
                                <div>
                                    <h2>{{ $text['filters-title'] }}</h2>
                                    <p>{{ $text['filters-text'] }}</p>
                                </div>
                            </header>

                            <div class="mspc-chips" v-if="s.filters.length">
                                <button
                                    v-for="a in s.filters"
                                    :key="a.id"
                                    type="button"
                                    class="mspc-chip"
                                    :class="{ 'is-on': filters.includes(a.id) }"
                                    :aria-pressed="filters.includes(a.id)"
                                    @click="toggleFilter(a.id)"
                                >@{{ a.label }}</button>
                            </div>
                            <p v-else class="mspc-error">{{ $text['no-filters'] }}</p>
                            <p v-if="filterHint" class="mspc-help mspc-muted">@{{ filterHint }}</p>
                            <p v-if="fieldError('attributes')" class="mspc-error">@{{ fieldError('attributes') }}</p>

                            <input v-for="id in filters" :key="'f' + id" type="hidden" name="attributes[]" :value="id">
                        </section>

                        <section class="mspc-card mspc-fold" :class="{ 'is-open': open.images }" id="mspc-images">
                            <button type="button" class="mspc-fold-head" @click="open.images = !open.images" :aria-expanded="open.images">
                                <span class="mspc-step mspc-step-soft">5</span>
                                <span><h2>{{ $text['images-title'] }}</h2><p>{{ $text['images-text'] }}</p></span>
                                <span class="mspc-chev">⌄</span>
                            </button>

                            <div v-show="open.images" class="mspc-images">
                                <div>
                                    <p class="mspc-label">{{ $text['thumbnail'] }} <span class="mspc-muted">{{ $text['thumbnail-size'] }}</span></p>
                                    <x-admin::media.images
                                        name="logo_path"
                                        accepted-types=".bmp,.jpeg,.jpg,.png,.webp"
                                        meta-name="logo_meta"
                                        enable-seo="true"
                                        :uploaded-images="($isEdit && $category->logo_path) ? [[
                                            'id' => 'logo_path',
                                            'url' => $category->logo_url,
                                            'alt_text' => $category->logo_meta['alt_text'] ?? null,
                                            'file_name' => $category->logo_meta['file_name'] ?? null,
                                        ]] : []"
                                    />
                                </div>
                                <div>
                                    <p class="mspc-label">{{ $text['banner'] }} <span class="mspc-muted">{{ $text['banner-size'] }}</span></p>
                                    <x-admin::media.images
                                        name="banner_path"
                                        accepted-types=".bmp,.jpeg,.jpg,.png,.webp"
                                        meta-name="banner_meta"
                                        enable-seo="true"
                                        width="220px"
                                        :uploaded-images="($isEdit && $category->banner_path) ? [[
                                            'id' => 'banner_path',
                                            'url' => $category->banner_url,
                                            'alt_text' => $category->banner_meta['alt_text'] ?? null,
                                            'file_name' => $category->banner_meta['file_name'] ?? null,
                                        ]] : []"
                                    />
                                </div>
                            </div>
                        </section>

                        <section class="mspc-card mspc-fold" :class="{ 'is-open': open.seo }" id="mspc-seo">
                            <button type="button" class="mspc-fold-head" @click="open.seo = !open.seo" :aria-expanded="open.seo">
                                <span class="mspc-step mspc-step-soft">6</span>
                                <span><h2>{{ $text['seo-title'] }}</h2><p>{{ $text['seo-text'] }}</p></span>
                                <span class="mspc-chev">⌄</span>
                            </button>

                            <div v-show="open.seo">
                                <div class="mspc-serp">
                                    <div class="mspc-serp-url">@{{ s.shopUrl }} › @{{ slug || t['seo-address'] }}</div>
                                    <div class="mspc-serp-title">@{{ metaTitle || name || t['name-label'] }}</div>
                                    <div class="mspc-serp-desc">@{{ metaDescription || say(t['seo-description'], { name: name || t['seo-this-category'] }) }}</div>
                                </div>

                                <label class="mspc-label">{{ $text['meta-title'] }}</label>
                                <input class="mspc-input" type="text" name="{{ $f('meta_title') }}" v-model="metaTitle" :placeholder="name || t['name-label']">

                                <label class="mspc-label">{{ $text['meta-description'] }}</label>
                                <textarea class="mspc-input" rows="3" name="{{ $f('meta_description') }}" v-model="metaDescription" placeholder="{{ $text['meta-description-placeholder'] }}"></textarea>

                                <label class="mspc-label">{{ $text['meta-keywords'] }}</label>
                                <input class="mspc-input" type="text" name="{{ $f('meta_keywords') }}" v-model="metaKeywords" placeholder="{{ $text['meta-keywords-placeholder'] }}">
                            </div>
                        </section>
                    </div>

                    <aside class="mspc-side">
                        <div class="mspc-summary">
                            <p class="mspc-summary-title">{{ $text['summary'] }}</p>
                            <dl>
                                <dt>{{ $text['summary-place'] }}</dt>
                                <dd>@{{ pathNames.join(' › ') }}</dd>
                                <dt>{{ $text['summary-address'] }}</dt>
                                <dd class="mspc-break">/@{{ slug || '…' }}</dd>
                                <dt>{{ $text['summary-page'] }}</dt>
                                <dd>@{{ modeTitle }}</dd>
                                <dt>{{ $text['summary-filters'] }}</dt>
                                <dd>@{{ filterNames || t['summary-none'] }}</dd>
                                <dt>{{ $text['summary-menu'] }}</dt>
                                <dd>@{{ status ? t['yes'] : t['no-hidden'] }}</dd>
                            </dl>
                        </div>

                        <div class="mspc-card mspc-settings">
                            <div class="mspc-switch-row">
                                <div>
                                    <p class="mspc-label mspc-label-flat">{{ $text['show-in-menu'] }}</p>
                                    <p class="mspc-help mspc-muted">{{ $text['show-help'] }}</p>
                                </div>
                                <label class="mspc-switch">
                                    <input type="checkbox" name="status" value="1" v-model="status">
                                    <span></span>
                                </label>
                            </div>

                            <label class="mspc-label" for="mspc-pos">{{ $text['order'] }}</label>
                            <div class="mspc-order">
                                <button type="button" class="mspc-btn mspc-btn-sq" @click="position = Math.max(0, (+position || 0) - 1)" aria-label="{{ $text['move-up'] }}">−</button>
                                <input id="mspc-pos" class="mspc-input mspc-input-num" :class="{ 'has-error': fieldError('position') }" type="number" min="0" name="position" v-model="position">
                                <button type="button" class="mspc-btn mspc-btn-sq" @click="position = (+position || 0) + 1" aria-label="{{ $text['move-down'] }}">+</button>
                            </div>
                            <p class="mspc-help mspc-muted">@{{ orderHint }}</p>
                            <p v-if="fieldError('position')" class="mspc-error">@{{ fieldError('position') }}</p>

                            <ul class="mspc-check">
                                <li v-for="c in checklist" :key="c.label" :class="{ 'is-done': c.done }">
                                    <span class="mspc-tick">@{{ c.done ? '✓' : '' }}</span>
                                    <a href="#" @click.prevent="jump(c.target)">@{{ c.label }}</a>
                                </li>
                            </ul>

                            <button type="button" class="mspc-btn mspc-btn-dark mspc-btn-block" @click="save">@{{ s.isEdit ? t['save-edit'] : t['save-new'] }}</button>
                        </div>
                    </aside>
                </div>
            </div>
        </script>

        <script type="module">
            const mspCategoryText = @json($text);

            app.component('v-msp-category-form', {
                template: '#v-msp-category-form-template',

                props: ['state', 'serverErrors'],

                data() {
                    const s = this.state;
                    const v = s.values;
                    const shopRoot = s.shopRootId;

                    return {
                        s,
                        t: mspCategoryText,
                        kind: (!v.parent_id || v.parent_id === shopRoot) ? 'main' : 'sub',
                        parentId: v.parent_id || shopRoot,
                        name: v.name,
                        slug: v.slug,
                        slugTouched: !!v.slug,
                        slugState: '',
                        slugMessage: '',
                        slugSuggestion: '',
                        slugTimer: null,
                        displayMode: v.display_mode,
                        filters: v.attributes.filter(id => s.filters.some(a => a.id === id)),
                        filterHint: '',
                        status: v.status,
                        position: v.position,
                        metaTitle: v.meta_title,
                        metaKeywords: v.meta_keywords,
                        metaDescription: v.meta_description,
                        q: '',
                        errs: Object.assign({}, this.serverErrors || {}),
                        open: { images: false, seo: !!(v.meta_title || v.meta_description || v.meta_keywords) },
                        modes: [
                            { value: 'products_only', title: mspCategoryText['mode-products-title'], sub: mspCategoryText['mode-products-text'] },
                            { value: 'products_and_description', title: mspCategoryText['mode-both-title'], sub: mspCategoryText['mode-both-text'] },
                            { value: 'description_only', title: mspCategoryText['mode-text-title'], sub: mspCategoryText['mode-text-text'] },
                        ],
                    };
                },

                computed: {
                    byId() {
                        const m = {};
                        this.s.categories.forEach(c => m[c.id] = c);
                        return m;
                    },

                    pickable() {
                        return this.s.categories.filter(c => !c.blocked && c.depth >= 1 && this.inShop(c.id));
                    },

                    shownPickable() {
                        const q = this.q.trim().toLowerCase();
                        return q ? this.pickable.filter(c => c.name.toLowerCase().includes(q)) : this.pickable;
                    },

                    orphans() {
                        return this.s.categories.filter(c => c.parent === null && c.id !== this.s.shopRootId && c.id !== this.s.id);
                    },

                    pathNames() {
                        const path = this.kind === 'main' ? [] : this.pathOf(this.parentId);
                        return [this.t['path-shop'], ...path, this.name || (this.s.isEdit ? this.t['path-this'] : this.t['path-new'])];
                    },

                    needsDescription() {
                        return this.displayMode !== 'products_only';
                    },

                    modeTitle() {
                        return (this.modes.find(m => m.value === this.displayMode) || {}).title;
                    },

                    filterNames() {
                        return this.s.filters.filter(a => this.filters.includes(a.id)).map(a => a.label).join(', ');
                    },

                    siblings() {
                        const pid = this.kind === 'main' ? this.s.shopRootId : this.parentId;
                        return this.s.categories.filter(c => c.parent === pid && c.id !== this.s.id);
                    },

                    orderHint() {
                        const sib = this.siblings;
                        if (!sib.length) return this.t['order-first'];
                        const list = sib.map(c => c.name + ' (' + c.position + ')').join(', ');
                        return this.say(this.t['order-hint'], { list });
                    },

                    checklist() {
                        return [
                            { label: this.t['check-place'], done: this.kind === 'main' || !!this.parentId, target: 'parent_id' },
                            { label: this.t['check-name'], done: !!this.name.trim(), target: 'name' },
                            { label: this.t['check-slug'], done: !!this.slug && this.slugState !== 'bad', target: 'slug' },
                            { label: this.needsDescription ? this.t['check-intro'] : this.t['check-page'], done: !this.needsDescription || this.hasDescription(), target: 'description' },
                            { label: this.t['check-filter'], done: this.filters.length > 0, target: 'attributes' },
                        ];
                    },

                    serverList() {
                        const labels = @json($friendly);
                        return Object.keys(this.errs)
                            .filter(k => this.errs[k])
                            .map(k => ({ key: k, label: labels[k] || k, message: this.errs[k] }));
                    },
                },

                watch: {
                    parentId() { this.defaultPosition(true); this.slugTouched || this.autoSlug(); },
                    kind() { this.defaultPosition(true); },
                    filters(v) { if (v.length) this.errs.attributes = ''; },
                    displayMode() { this.errs.description = ''; },
                },

                mounted() {
                    this.defaultPosition(false);
                    if (this.slug) this.checkSlug();
                    if (this.serverList.length) this.$nextTick(() => this.$refs.alert && this.$refs.alert.scrollIntoView({ block: 'start' }));
                },

                methods: {
                    say(text, values) {
                        return Object.keys(values).reduce((out, key) => out.split(':' + key).join(values[key]), text);
                    },

                    inShop(id) {
                        let c = this.byId[id], guard = 0;
                        while (c && guard++ < 50) {
                            if (c.id === this.s.shopRootId) return true;
                            c = this.byId[c.parent];
                        }
                        return false;
                    },

                    pathOf(id) {
                        const out = [];
                        let c = this.byId[id], guard = 0;
                        while (c && c.id !== this.s.shopRootId && guard++ < 50) {
                            out.unshift(c.name);
                            c = this.byId[c.parent];
                        }
                        return out;
                    },

                    editUrl(id) {
                        return "{{ route('admin.catalog.categories.edit', '__ID__') }}".replace('__ID__', id);
                    },

                    setKind(k) {
                        this.kind = k;
                        if (k === 'main') {
                            this.parentId = this.s.shopRootId;
                        } else if (this.parentId === this.s.shopRootId || !this.parentId) {
                            this.parentId = null;
                        }
                        this.errs.parent_id = '';
                    },

                    defaultPosition(force) {
                        if (this.s.isEdit) return;
                        if (!force && this.position !== null && this.position !== '') return;
                        const max = this.siblings.reduce((m, c) => Math.max(m, c.position), 0);
                        this.position = this.siblings.length ? max + 1 : 1;
                    },

                    slugify(t) {
                        return (t || '').toString().toLowerCase()
                            .normalize('NFKD').replace(/[̀-ͯ]/g, '')
                            .replace(/&/g, ' and ')
                            .replace(/[^a-z0-9]+/g, '-')
                            .replace(/^-+|-+$/g, '')
                            .slice(0, 200);
                    },

                    onName() {
                        this.errs.name = '';
                        if (!this.slugTouched) this.autoSlug();
                    },

                    onSlug() {
                        this.slugTouched = true;
                        this.errs.slug = '';
                        this.queueCheck();
                    },

                    autoSlug() {
                        let base = this.slugify(this.name);
                        if (base && this.isTaken(base) && this.kind === 'sub' && this.byId[this.parentId]) {
                            base = this.slugify(this.byId[this.parentId].slug + '-' + base);
                        }
                        this.slug = base;
                        this.queueCheck();
                    },

                    isTaken(slug) {
                        return this.s.usedSlugs.some(u => u.slug === slug);
                    },

                    suggestFor(slug) {
                        const parent = this.kind === 'sub' && this.byId[this.parentId];
                        const tries = [];
                        if (parent && parent.slug) tries.push(this.slugify(parent.slug + '-' + slug));
                        for (let i = 2; i < 50; i++) tries.push(slug + '-' + i);
                        return tries.find(t => !this.isTaken(t)) || '';
                    },

                    queueCheck() {
                        clearTimeout(this.slugTimer);
                        if (!this.slug) { this.slugState = ''; return; }
                        const local = this.s.usedSlugs.find(u => u.slug === this.slug);
                        if (local) {
                            this.slugState = 'bad';
                            this.slugMessage = this.say(this.t['slug-used'], { name: local.name });
                            this.slugSuggestion = this.suggestFor(this.slug);
                            return;
                        }
                        this.slugState = 'checking';
                        this.slugTimer = setTimeout(() => this.checkSlug(), 350);
                    },

                    checkSlug() {
                        if (!this.slug) { this.slugState = ''; return; }
                        const local = this.s.usedSlugs.find(u => u.slug === this.slug);
                        if (local) { this.queueCheck(); return; }
                        const want = this.slug;
                        this.$axios.get(this.s.checkUrl, { params: { check_slug: want } })
                            .then(r => {
                                if (want !== this.slug) return;
                                this.slugState = r.data.ok ? 'ok' : 'bad';
                                this.slugMessage = r.data.message || '';
                                this.slugSuggestion = r.data.ok ? '' : this.suggestFor(want);
                            })
                            .catch(() => { this.slugState = ''; });
                    },

                    useSuggestion() {
                        this.slug = this.slugSuggestion;
                        this.slugTouched = true;
                        this.errs.slug = '';
                        this.queueCheck();
                    },

                    toggleFilter(id) {
                        const i = this.filters.indexOf(id);
                        if (i === -1) {
                            this.filters.push(id);
                            this.filterHint = '';
                        } else if (this.filters.length === 1) {
                            this.filterHint = this.t['filter-keep'];
                        } else {
                            this.filters.splice(i, 1);
                        }
                    },

                    hasDescription() {
                        const ed = window.tinymce && window.tinymce.get('description');
                        const html = ed ? ed.getContent() : (document.getElementById('description') || {}).value;
                        return !!(html || '').replace(/<[^>]*>|&nbsp;|\s/g, '');
                    },

                    fieldError(key) {
                        return this.errs[key] || '';
                    },

                    jump(key) {
                        const map = { parent_id: 'mspc-where', name: 'mspc-name', slug: 'mspc-name', description: 'mspc-page', display_mode: 'mspc-page', attributes: 'mspc-filters', position: 'mspc-pos', logo_path: 'mspc-images', banner_path: 'mspc-images' };
                        if (key === 'logo_path' || key === 'banner_path') this.open.images = true;
                        const el = document.getElementById(map[key] || key);
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    },

                    save() {
                        const editor = window.tinymce && window.tinymce.get('description');
                        if (editor) { editor.save(); editor.fire('keyup'); }

                        this.slug = this.slugify(this.slug);
                        if (!this.position && this.position !== 0) this.defaultPosition(true);

                        const e = {};
                        if (this.kind === 'sub' && !this.parentId) e.parent_id = this.t['error-parent'];
                        if (!this.name.trim()) e.name = this.t['error-name'];
                        if (!this.slug) e.slug = this.t['error-slug'];
                        else if (this.slugState === 'bad') e.slug = this.slugMessage || this.t['error-slug-bad'];
                        if (this.needsDescription && !this.hasDescription()) e.description = this.t['error-intro'];
                        if (!this.filters.length) e.attributes = this.t['error-filter'];
                        if (this.position === '' || isNaN(+this.position)) e.position = this.t['error-position'];

                        this.errs = e;

                        const first = Object.keys(e)[0];
                        if (first) {
                            this.jump(first);
                            return;
                        }

                        this.$nextTick(() => {
                            const form = this.$el.closest('form');
                            form.requestSubmit ? form.requestSubmit() : form.submit();
                        });
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
