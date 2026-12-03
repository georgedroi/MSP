@php
    $editorOutputSize = 1200;
@endphp

@pushOnce('styles')
    <style>
        .mp-editor-backdrop { position: fixed; inset: 0; z-index: 10010; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(0, 0, 0, .72); }
        .mp-editor { display: grid; gap: 14px; width: 100%; max-width: 520px; max-height: calc(100vh - 32px); overflow-y: auto; padding: 18px; border-radius: 12px; }
        .mp-editor-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .mp-editor-title { margin: 0; font-size: 17px; font-weight: 700; }
        .mp-editor-close { width: 36px; height: 36px; border-radius: 8px; font-size: 22px; line-height: 1; cursor: pointer; background: transparent; color: inherit; }
        .mp-editor-close:hover { background: rgba(127, 127, 127, .18); }
        .mp-editor-frame { position: relative; width: 100%; aspect-ratio: 1 / 1; overflow: hidden; border-radius: 10px; cursor: grab; touch-action: none; user-select: none; background: #fff; outline: 1px solid rgba(127, 127, 127, .35); }
        .mp-editor-frame:active { cursor: grabbing; }
        .mp-editor-frame:focus-visible { outline: 2px solid #f12b7f; outline-offset: 2px; }
        .mp-editor-frame canvas { display: block; width: 100%; height: 100%; }
        .mp-editor-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .mp-editor-tool { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-width: 40px; min-height: 40px; padding: 0 12px; border: 1px solid rgba(127, 127, 127, .45); border-radius: 8px; background: transparent; color: inherit; font-size: 13px; cursor: pointer; }
        .mp-editor-tool:hover, .mp-editor-tool:focus-visible { border-color: #f12b7f; }
        .mp-editor-tool svg { width: 18px; height: 18px; }
        .mp-editor-slider { display: grid; grid-template-columns: 84px minmax(0, 1fr) 40px; align-items: center; gap: 10px; font-size: 13px; }
        .mp-editor-slider input { width: 100%; accent-color: #f12b7f; }
        .mp-editor-slider output { text-align: end; font-variant-numeric: tabular-nums; opacity: .75; }
        .mp-editor-help { margin: 0; font-size: 12px; line-height: 1.5; opacity: .75; }
        .mp-editor-error { margin: 0; font-size: 13px; color: #f87171; }
        .mp-editor-foot { display: flex; justify-content: flex-end; gap: 10px; }
        .mp-image-edit-button { display: inline-flex; align-items: center; justify-content: center; background: transparent; color: inherit; }
        .msp-media-panel .group:has(> img) > div > div { flex-wrap: wrap; align-content: center; justify-content: center; gap: 2px; height: 100%; }
        .msp-media-panel .group:has(> img) .mp-image-edit-button { padding: 3px; }
        .msp-media-panel .group:has(> img) .mp-image-edit-button svg { width: 16px; height: 16px; }
    </style>
@endPushOnce

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-image-editor-template"
    >
        <Teleport to="body">
            <div
                v-if="isOpen"
                class="mp-editor-backdrop"
                @click.self="close"
                @keydown.esc="close"
            >
                <div
                    class="mp-editor bg-white text-gray-800 dark:bg-gray-900 dark:text-white"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="@js(trans('manpleasure.image-editor.title'))"
                >
                    <div class="mp-editor-head">
                        <p class="mp-editor-title">@lang('manpleasure.image-editor.title')</p>

                        <button
                            type="button"
                            class="mp-editor-close"
                            aria-label="@lang('manpleasure.image-editor.cancel')"
                            @click="close"
                        >&times;</button>
                    </div>

                    <p
                        v-if="error"
                        class="mp-editor-error"
                        role="alert"
                        v-text="error"
                    ></p>

                    <template v-if="ready">
                        <div
                            ref="frame"
                            class="mp-editor-frame"
                            tabindex="0"
                            :aria-label="@js(trans('manpleasure.image-editor.title'))"
                            @pointerdown="startDrag"
                            @pointermove="drag"
                            @pointerup="endDrag"
                            @pointercancel="endDrag"
                            @wheel.prevent="wheel"
                            @keydown="key"
                        >
                            <canvas
                                ref="canvas"
                                :width="previewSize"
                                :height="previewSize"
                            ></canvas>
                        </div>

                        <div class="mp-editor-row">
                            <button
                                type="button"
                                class="mp-editor-tool"
                                :title="@js(trans('manpleasure.image-editor.rotate-left'))"
                                :aria-label="@js(trans('manpleasure.image-editor.rotate-left'))"
                                @click="rotate(-90)"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 9V4M4 9h5M4.6 9A8 8 0 1 1 4 13"/></svg>
                            </button>

                            <button
                                type="button"
                                class="mp-editor-tool"
                                :title="@js(trans('manpleasure.image-editor.rotate-right'))"
                                :aria-label="@js(trans('manpleasure.image-editor.rotate-right'))"
                                @click="rotate(90)"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 9V4M20 9h-5M19.4 9A8 8 0 1 0 20 13"/></svg>
                            </button>

                            <button
                                type="button"
                                class="mp-editor-tool"
                                :title="@js(trans('manpleasure.image-editor.flip'))"
                                :aria-label="@js(trans('manpleasure.image-editor.flip'))"
                                :aria-pressed="flipped ? 'true' : 'false'"
                                @click="flip"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v18M9 6 3 18h6zM15 6l6 12h-6z"/></svg>
                            </button>

                            <button
                                type="button"
                                class="mp-editor-tool"
                                @click="fit"
                            >
                                @lang('manpleasure.image-editor.fit')
                            </button>

                            <button
                                type="button"
                                class="mp-editor-tool"
                                @click="fill"
                            >
                                @lang('manpleasure.image-editor.fill')
                            </button>

                            <button
                                type="button"
                                class="mp-editor-tool"
                                @click="reset"
                            >
                                @lang('manpleasure.image-editor.reset')
                            </button>
                        </div>

                        <label class="mp-editor-slider">
                            <span>@lang('manpleasure.image-editor.zoom')</span>

                            <input
                                type="range"
                                step="0.01"
                                :min="minZoom"
                                :max="maxZoom"
                                :value="zoom"
                                @input="setZoom(parseFloat($event.target.value))"
                            >

                            <output>@{{ Math.round(zoom * 100) }}%</output>
                        </label>

                        <label class="mp-editor-slider">
                            <span>@lang('manpleasure.image-editor.brightness')</span>

                            <input
                                type="range"
                                min="50"
                                max="150"
                                step="1"
                                v-model.number="brightness"
                                @input="draw"
                            >

                            <output>@{{ brightness }}%</output>
                        </label>

                        <label class="mp-editor-slider">
                            <span>@lang('manpleasure.image-editor.contrast')</span>

                            <input
                                type="range"
                                min="50"
                                max="150"
                                step="1"
                                v-model.number="contrast"
                                @input="draw"
                            >

                            <output>@{{ contrast }}%</output>
                        </label>

                        <p class="mp-editor-help">@lang('manpleasure.image-editor.help', ['size' => $editorOutputSize])</p>
                    </template>

                    <div class="mp-editor-foot">
                        <button
                            type="button"
                            class="secondary-button"
                            @click="close"
                        >
                            @lang('manpleasure.image-editor.cancel')
                        </button>

                        <button
                            type="button"
                            class="primary-button"
                            :disabled="! ready || isSaving"
                            @click="apply"
                        >
                            @lang('manpleasure.image-editor.apply')
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </script>

    <script type="module">
        app.component('v-image-editor', {
            template: '#v-image-editor-template',

            props: ['src', 'fileName'],

            emits: ['apply'],

            data() {
                return {
                    isOpen: false,

                    isSaving: false,

                    ready: false,

                    sourceWidth: 0,

                    sourceHeight: 0,

                    rotation: 0,

                    flipped: false,

                    zoom: 1,

                    centerX: 0,

                    centerY: 0,

                    brightness: 100,

                    contrast: 100,

                    dragging: null,

                    error: '',

                    size: {{ $editorOutputSize }},

                    previewSize: 600,
                };
            },

            computed: {
                cover() {
                    return this.ready ? Math.max(this.size / this.sourceWidth, this.size / this.sourceHeight) : 1;
                },

                minZoom() {
                    return this.ready ? Math.min(this.size / this.sourceWidth, this.size / this.sourceHeight) / this.cover : 1;
                },

                maxZoom() {
                    return Math.max(this.minZoom, 1) * 6;
                },

                scale() {
                    return this.cover * this.zoom;
                },
            },

            methods: {
                open() {
                    this.isOpen = true;

                    this.error = '';

                    this.source = null;

                    this.ready = false;

                    this.original = null;

                    const image = new Image();

                    image.onload = () => {
                        this.original = image;

                        this.reset();

                        this.$nextTick(() => this.$refs.frame?.focus());
                    };

                    image.onerror = () => {
                        this.error = @json(trans('manpleasure.image-editor.unreadable'));
                    };

                    image.src = this.sameOriginUrl(this.src);
                },

                close() {
                    this.isOpen = false;

                    this.source = null;

                    this.ready = false;

                    this.original = null;
                },

                sameOriginUrl(url) {
                    if (! url || url.startsWith('data:') || url.startsWith('blob:')) {
                        return url;
                    }

                    const parsed = new URL(url, window.location.href);

                    return parsed.pathname + parsed.search;
                },

                reset() {
                    this.rotation = 0;

                    this.flipped = false;

                    this.brightness = 100;

                    this.contrast = 100;

                    this.rebuild();

                    this.fit();
                },

                rebuild() {
                    const turned = this.rotation % 180 !== 0;

                    const canvas = document.createElement('canvas');

                    canvas.width = turned ? this.original.naturalHeight : this.original.naturalWidth;

                    canvas.height = turned ? this.original.naturalWidth : this.original.naturalHeight;

                    const context = canvas.getContext('2d');

                    context.translate(canvas.width / 2, canvas.height / 2);

                    context.rotate(this.rotation * Math.PI / 180);

                    context.scale(this.flipped ? -1 : 1, 1);

                    context.drawImage(this.original, -this.original.naturalWidth / 2, -this.original.naturalHeight / 2);

                    this.source = canvas;

                    this.sourceWidth = canvas.width;

                    this.sourceHeight = canvas.height;

                    this.ready = true;
                },

                rotate(degrees) {
                    this.rotation = (this.rotation + degrees + 360) % 360;

                    this.rebuild();

                    this.fit();
                },

                flip() {
                    this.flipped = ! this.flipped;

                    this.centerX = this.source.width - this.centerX;

                    this.rebuild();

                    this.draw();
                },

                fit() {
                    this.zoom = this.minZoom;

                    this.centerX = this.source.width / 2;

                    this.centerY = this.source.height / 2;

                    this.draw();
                },

                fill() {
                    this.zoom = 1;

                    this.clamp();

                    this.draw();
                },

                setZoom(value) {
                    this.zoom = Math.min(this.maxZoom, Math.max(this.minZoom, value));

                    this.clamp();

                    this.draw();
                },

                zoomBy(factor) {
                    this.setZoom(this.zoom * factor);
                },

                wheel(event) {
                    this.zoomBy(Math.exp(-event.deltaY * 0.0015));
                },

                key(event) {
                    const step = 20 / this.frameScale();

                    const moves = {
                        ArrowLeft: [step, 0],
                        ArrowRight: [-step, 0],
                        ArrowUp: [0, step],
                        ArrowDown: [0, -step],
                    };

                    if (moves[event.key]) {
                        event.preventDefault();

                        this.move(...moves[event.key]);
                    } else if (event.key === '+' || event.key === '=') {
                        event.preventDefault();

                        this.zoomBy(1.15);
                    } else if (event.key === '-') {
                        event.preventDefault();

                        this.zoomBy(1 / 1.15);
                    }
                },

                frameScale() {
                    return this.scale * (this.$refs.frame?.clientWidth || this.size) / this.size;
                },

                startDrag(event) {
                    this.dragging = { x: event.clientX, y: event.clientY };

                    event.currentTarget.setPointerCapture(event.pointerId);
                },

                drag(event) {
                    if (! this.dragging) {
                        return;
                    }

                    const ratio = this.frameScale();

                    this.move((event.clientX - this.dragging.x) / ratio, (event.clientY - this.dragging.y) / ratio);

                    this.dragging = { x: event.clientX, y: event.clientY };
                },

                endDrag() {
                    this.dragging = null;
                },

                move(deltaX, deltaY) {
                    this.centerX -= deltaX;

                    this.centerY -= deltaY;

                    this.clamp();

                    this.draw();
                },

                clamp() {
                    const half = this.size / 2 / this.scale;

                    this.centerX = this.source.width > half * 2
                        ? Math.min(this.source.width - half, Math.max(half, this.centerX))
                        : this.source.width / 2;

                    this.centerY = this.source.height > half * 2
                        ? Math.min(this.source.height - half, Math.max(half, this.centerY))
                        : this.source.height / 2;
                },

                paint(canvas) {
                    const ratio = canvas.width / this.size;

                    const context = canvas.getContext('2d');

                    context.fillStyle = '#ffffff';

                    context.fillRect(0, 0, canvas.width, canvas.height);

                    context.imageSmoothingEnabled = true;

                    context.imageSmoothingQuality = 'high';

                    context.filter = `brightness(${this.brightness}%) contrast(${this.contrast}%)`;

                    context.drawImage(
                        this.source,
                        (this.size / 2 - this.centerX * this.scale) * ratio,
                        (this.size / 2 - this.centerY * this.scale) * ratio,
                        this.source.width * this.scale * ratio,
                        this.source.height * this.scale * ratio
                    );

                    context.filter = 'none';
                },

                draw() {
                    this.$nextTick(() => {
                        if (this.$refs.canvas && this.source) {
                            this.paint(this.$refs.canvas);
                        }
                    });
                },

                apply() {
                    this.isSaving = true;

                    const canvas = document.createElement('canvas');

                    canvas.width = this.size;

                    canvas.height = this.size;

                    try {
                        this.paint(canvas);

                        canvas.toBlob(blob => {
                            this.isSaving = false;

                            if (! blob) {
                                this.error = @json(trans('manpleasure.image-editor.unreadable'));

                                return;
                            }

                            const name = (this.fileName || 'product-image').replace(/[^\w.-]+/g, '-') + '.jpg';

                            this.$emit('apply', new File([blob], name, { type: 'image/jpeg' }));

                            this.close();
                        }, 'image/jpeg', 0.92);
                    } catch (exception) {
                        this.isSaving = false;

                        this.error = @json(trans('manpleasure.image-editor.unreadable'));
                    }
                },
            },
        });
    </script>
@endPushOnce
