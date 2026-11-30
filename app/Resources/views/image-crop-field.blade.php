@pushOnce('styles')
    <style>
        .mp-crop { display: grid; gap: 12px; }
        .mp-crop-row { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        .mp-crop-current { width: 56px; height: 44px; object-fit: contain; border: 1px solid var(--lux-gold-line); border-radius: 6px; background: #0b0b0f; }
        .mp-crop-button { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 0 14px; border: 1px solid var(--lux-gold-line); border-radius: 6px; color: var(--lux-cream); background: transparent; font-size: 14px; cursor: pointer; }
        .mp-crop-button:hover, .mp-crop-button:focus-within { border-color: var(--lux-gold); color: var(--lux-gold-light); }
        .mp-crop-icon { width: 40px; padding: 0; font-size: 20px; line-height: 1; }
        .mp-crop-frame { position: relative; width: 100%; max-width: 360px; overflow: hidden; border: 1px solid var(--lux-gold); border-radius: 8px; cursor: grab; touch-action: none; user-select: none; background-color: #f4f4f5; background-image: linear-gradient(45deg, #d4d4d8 25%, transparent 25%), linear-gradient(-45deg, #d4d4d8 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #d4d4d8 75%), linear-gradient(-45deg, transparent 75%, #d4d4d8 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0; }
        .mp-crop-frame:active { cursor: grabbing; }
        .mp-crop-frame:focus-visible { outline: 2px solid var(--lux-gold-light); outline-offset: 2px; }
        .mp-crop-frame img { position: absolute; max-width: none; pointer-events: none; }
        .mp-crop-zoom { flex: 1 1 160px; max-width: 220px; accent-color: var(--lux-gold); }
        .mp-crop-help { margin: 0; font-size: 12px; line-height: 1.5; color: var(--lux-cream-soft); }
        .mp-crop-preview { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 8px; background: #0b0b0f; color: #d4d4d8; font-size: 12px; }
        .mp-crop-preview img { width: 56px; height: 44px; object-fit: contain; }
        .mp-crop-error { margin: 0; font-size: 12px; color: #f87171; }
    </style>
@endPushOnce

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-image-crop-template"
    >
        <div class="mp-crop">
            <input
                type="file"
                :name="name"
                ref="output"
                class="hidden"
                tabindex="-1"
                aria-hidden="true"
            >

            <div class="mp-crop-row">
                <img
                    v-if="currentSrc && ! source"
                    :src="currentSrc"
                    :alt="label"
                    class="mp-crop-current"
                >

                <label class="mp-crop-button">
                    <input
                        type="file"
                        accept="image/*"
                        class="sr-only"
                        :aria-label="label"
                        @change="pick"
                    >

                    @lang('payment::settings.crop-choose')
                </label>

                <button
                    v-if="source"
                    type="button"
                    class="mp-crop-button"
                    @click="cancel"
                >
                    @lang('payment::settings.crop-cancel')
                </button>
            </div>

            <p
                v-if="error"
                class="mp-crop-error"
                role="alert"
                v-text="error"
            ></p>

            <template v-if="source">
                <div
                    ref="frame"
                    class="mp-crop-frame"
                    tabindex="0"
                    :style="{ aspectRatio: size.width + ' / ' + size.height }"
                    :aria-label="label"
                    @pointerdown="startDrag"
                    @pointermove="drag"
                    @pointerup="endDrag"
                    @pointercancel="endDrag"
                    @wheel.prevent="wheel"
                    @keydown="key"
                >
                    <img
                        :src="source"
                        alt=""
                        draggable="false"
                        :style="imageStyle"
                    >
                </div>

                <div class="mp-crop-row">
                    <button
                        type="button"
                        class="mp-crop-button mp-crop-icon"
                        aria-label="@lang('payment::settings.crop-zoom-out')"
                        @click="zoomBy(1 / 1.15)"
                    >&minus;</button>

                    <input
                        type="range"
                        class="mp-crop-zoom"
                        aria-label="@lang('payment::settings.crop-zoom')"
                        :min="minZoom"
                        :max="maxZoom"
                        step="0.01"
                        :value="zoom"
                        @input="setZoom(parseFloat($event.target.value))"
                    >

                    <button
                        type="button"
                        class="mp-crop-button mp-crop-icon"
                        aria-label="@lang('payment::settings.crop-zoom-in')"
                        @click="zoomBy(1.15)"
                    >+</button>

                    <button
                        type="button"
                        class="mp-crop-button"
                        @click="fit"
                    >
                        @lang('payment::settings.crop-fit')
                    </button>
                </div>

                <p class="mp-crop-help">@lang('payment::settings.crop-help')</p>

                <div class="mp-crop-preview">
                    <img
                        v-if="preview"
                        :src="preview"
                        alt=""
                    >

                    <span>@lang('payment::settings.crop-preview')</span>
                </div>
            </template>
        </div>
    </script>

    <script type="module">
        app.component('v-image-crop', {
            template: '#v-image-crop-template',

            props: ['name', 'label', 'currentSrc', 'size'],

            data() {
                return {
                    source: '',

                    image: null,

                    zoom: 1,

                    centerX: 0,

                    centerY: 0,

                    dragging: null,

                    preview: '',

                    error: '',
                };
            },

            computed: {
                cover() {
                    return this.image ? Math.max(this.size.width / this.image.naturalWidth, this.size.height / this.image.naturalHeight) : 1;
                },

                minZoom() {
                    return this.image ? Math.min(this.size.width / this.image.naturalWidth, this.size.height / this.image.naturalHeight) / this.cover : 1;
                },

                maxZoom() {
                    return Math.max(this.minZoom, 1) * 6;
                },

                scale() {
                    return this.cover * this.zoom;
                },

                imageStyle() {
                    if (! this.image) {
                        return {};
                    }

                    const width = this.image.naturalWidth * this.scale;

                    const height = this.image.naturalHeight * this.scale;

                    return {
                        left: ((this.size.width / 2 - this.centerX * this.scale) / this.size.width * 100) + '%',
                        top: ((this.size.height / 2 - this.centerY * this.scale) / this.size.height * 100) + '%',
                        width: (width / this.size.width * 100) + '%',
                        height: (height / this.size.height * 100) + '%',
                    };
                },
            },

            beforeUnmount() {
                this.release();
            },

            methods: {
                pick(event) {
                    const file = event.target.files?.[0];

                    event.target.value = '';

                    if (! file) {
                        return;
                    }

                    this.release();

                    this.error = '';

                    const url = URL.createObjectURL(file);

                    const image = new Image();

                    image.onload = () => {
                        this.image = image;

                        this.source = url;

                        this.fit();
                    };

                    image.onerror = () => {
                        URL.revokeObjectURL(url);

                        this.error = @json(trans('payment::settings.crop-unreadable'));
                    };

                    image.src = url;
                },

                fit() {
                    this.zoom = this.minZoom;

                    this.centerX = this.image.naturalWidth / 2;

                    this.centerY = this.image.naturalHeight / 2;

                    this.render();
                },

                setZoom(value) {
                    this.zoom = Math.min(this.maxZoom, Math.max(this.minZoom, value));

                    this.clamp();

                    this.render();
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

                        this.render();
                    } else if (event.key === '+' || event.key === '=') {
                        event.preventDefault();

                        this.zoomBy(1.15);
                    } else if (event.key === '-') {
                        event.preventDefault();

                        this.zoomBy(1 / 1.15);
                    }
                },

                frameScale() {
                    return this.scale * (this.$refs.frame?.clientWidth || this.size.width) / this.size.width;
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
                    if (! this.dragging) {
                        return;
                    }

                    this.dragging = null;

                    this.render();
                },

                move(deltaX, deltaY) {
                    this.centerX -= deltaX;

                    this.centerY -= deltaY;

                    this.clamp();
                },

                clamp() {
                    const halfWidth = this.size.width / 2 / this.scale;

                    const halfHeight = this.size.height / 2 / this.scale;

                    this.centerX = this.image.naturalWidth > halfWidth * 2
                        ? Math.min(this.image.naturalWidth - halfWidth, Math.max(halfWidth, this.centerX))
                        : this.image.naturalWidth / 2;

                    this.centerY = this.image.naturalHeight > halfHeight * 2
                        ? Math.min(this.image.naturalHeight - halfHeight, Math.max(halfHeight, this.centerY))
                        : this.image.naturalHeight / 2;
                },

                render() {
                    const canvas = document.createElement('canvas');

                    canvas.width = this.size.width;

                    canvas.height = this.size.height;

                    const context = canvas.getContext('2d');

                    context.imageSmoothingEnabled = true;

                    context.imageSmoothingQuality = 'high';

                    context.drawImage(
                        this.image,
                        this.size.width / 2 - this.centerX * this.scale,
                        this.size.height / 2 - this.centerY * this.scale,
                        this.image.naturalWidth * this.scale,
                        this.image.naturalHeight * this.scale
                    );

                    this.preview = canvas.toDataURL('image/png');

                    const bytes = atob(this.preview.split(',')[1]);

                    const buffer = new Uint8Array(bytes.length);

                    for (let index = 0; index < bytes.length; index++) {
                        buffer[index] = bytes.charCodeAt(index);
                    }

                    this.setOutput(new File([buffer], 'logo.png', { type: 'image/png' }));
                },

                setOutput(file) {
                    const transfer = new DataTransfer();

                    if (file) {
                        transfer.items.add(file);
                    }

                    this.$refs.output.files = transfer.files;
                },

                cancel() {
                    this.release();

                    this.setOutput(null);
                },

                release() {
                    if (this.source) {
                        URL.revokeObjectURL(this.source);
                    }

                    this.source = '';

                    this.image = null;

                    this.preview = '';
                },
            },
        });
    </script>
@endPushOnce
