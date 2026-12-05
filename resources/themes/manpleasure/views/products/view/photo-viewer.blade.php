@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-mp-photo-viewer-template"
    >
        <Teleport to="body">
            <div
                class="mp-viewer-backdrop"
                v-if="isOpen"
                @pointerdown="onBackdropDown"
                @click="onBackdropClick"
            >
                <div
                    class="mp-viewer"
                    role="dialog"
                    aria-modal="true"
                    aria-label="@lang('manpleasure.photo-viewer.title')"
                >
                    <div class="mp-viewer-bar">
                        <span
                            class="mp-viewer-count"
                            v-if="attachments.length > 1"
                        >
                            @{{ index + 1 }} / @{{ attachments.length }}
                        </span>

                        <div
                            class="mp-viewer-tools"
                            v-if="isImage"
                        >
                            <button
                                type="button"
                                class="mp-viewer-tool"
                                aria-label="@lang('manpleasure.photo-viewer.zoom-out')"
                                title="@lang('manpleasure.photo-viewer.zoom-out')"
                                :disabled="scale <= minScale"
                                @click="zoomBy(1 / step)"
                            >
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M8 11h6M20 20l-4-4"/></svg>
                            </button>

                            <span class="mp-viewer-level">@{{ Math.round(scale * 100) }}%</span>

                            <button
                                type="button"
                                class="mp-viewer-tool"
                                aria-label="@lang('manpleasure.photo-viewer.zoom-in')"
                                title="@lang('manpleasure.photo-viewer.zoom-in')"
                                :disabled="scale >= maxScale"
                                @click="zoomBy(step)"
                            >
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M8 11h6M11 8v6M20 20l-4-4"/></svg>
                            </button>

                            <button
                                type="button"
                                class="mp-viewer-tool mp-viewer-reset"
                                :disabled="scale <= minScale"
                                @click="reset"
                            >
                                @lang('manpleasure.photo-viewer.reset')
                            </button>
                        </div>

                        <button
                            type="button"
                            class="mp-viewer-close"
                            aria-label="@lang('manpleasure.photo-viewer.close')"
                            title="@lang('manpleasure.photo-viewer.close')"
                            @click="close"
                        >
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                        </button>
                    </div>

                    <div
                        class="mp-viewer-stage"
                        ref="stage"
                        @wheel.prevent="onWheel"
                    >
                        <span
                            class="mp-viewer-loading"
                            v-if="isImage && isLoading"
                            aria-hidden="true"
                        ></span>

                        <img
                            v-if="isImage"
                            ref="image"
                            class="mp-viewer-image"
                            :class="{ 'is-zoomed': scale > minScale, 'is-max': scale >= maxScale, 'is-dragging': isDragging }"
                            :src="current.url"
                            :alt="current.alt"
                            :style="{ transform: `translate(${offsetX}px, ${offsetY}px) scale(${scale})` }"
                            draggable="false"
                            @load="onImageLoad"
                            v-on:error="isLoading = false"
                            @pointerdown="onPointerDown"
                            @pointermove="onPointerMove"
                            @pointerup="onPointerUp"
                            @pointercancel="onPointerUp"
                        />

                        <video
                            v-else
                            class="mp-viewer-video"
                            controls
                            :key="current.url"
                        >
                            <source
                                :src="current.url"
                                type="video/mp4"
                            />
                        </video>

                        <template v-if="attachments.length > 1">
                            <button
                                type="button"
                                class="mp-viewer-nav is-prev"
                                aria-label="@lang('manpleasure.photo-viewer.previous')"
                                @click="go(-1)"
                            >
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
                            </button>

                            <button
                                type="button"
                                class="mp-viewer-nav is-next"
                                aria-label="@lang('manpleasure.photo-viewer.next')"
                                @click="go(1)"
                            >
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </template>
                    </div>

                    <p
                        class="mp-viewer-hint"
                        v-if="isImage"
                    >
                        @lang('manpleasure.photo-viewer.hint')
                    </p>
                </div>
            </div>
        </Teleport>
    </script>

    <script type="module">
        app.component('v-mp-photo-viewer', {
            template: '#v-mp-photo-viewer-template',

            props: {
                attachments: {
                    type: Array,

                    default: () => [],
                },
            },

            data() {
                return {
                    isOpen: false,

                    isLoading: false,

                    index: 0,

                    scale: 1,

                    minScale: 1,

                    maxScale: 5,

                    step: 1.6,

                    offsetX: 0,

                    offsetY: 0,

                    isDragging: false,

                    hasMoved: false,

                    pressedBackdrop: false,

                    pointers: {},

                    pinchDistance: 0,

                    naturalWidth: 0,

                    naturalHeight: 0,
                };
            },

            computed: {
                current() {
                    return this.attachments[this.index] ?? { url: '', type: 'image', alt: '' };
                },

                isImage() {
                    return this.current.type !== 'video';
                },
            },

            beforeUnmount() {
                this.unlock();
            },

            methods: {
                open(index = 0) {
                    if (! this.attachments.length) {
                        return;
                    }

                    this.index = Math.min(Math.max(index, 0), this.attachments.length - 1);

                    this.isLoading = this.isImage;

                    this.reset();

                    this.isOpen = true;

                    document.body.style.overflow = 'hidden';

                    document.addEventListener('keydown', this.onKeydown);
                },

                close() {
                    this.isOpen = false;

                    this.unlock();
                },

                unlock() {
                    document.body.style.overflow = '';

                    document.removeEventListener('keydown', this.onKeydown);
                },

                go(direction) {
                    const total = this.attachments.length;

                    this.index = (this.index + direction + total) % total;

                    this.isLoading = this.isImage;

                    this.reset();
                },

                reset() {
                    this.scale = this.minScale;

                    this.offsetX = 0;

                    this.offsetY = 0;

                    this.pointers = {};

                    this.isDragging = false;
                },

                onImageLoad(event) {
                    this.isLoading = false;

                    this.naturalWidth = event.target.naturalWidth;

                    this.naturalHeight = event.target.naturalHeight;
                },

                onBackdropDown(event) {
                    this.pressedBackdrop = event.target === event.currentTarget;
                },

                onBackdropClick(event) {
                    if (event.target === event.currentTarget && this.pressedBackdrop) {
                        this.close();
                    }

                    this.pressedBackdrop = false;
                },

                onKeydown(event) {
                    if (event.key === 'Escape') {
                        this.close();
                    } else if (event.key === 'ArrowLeft' && this.attachments.length > 1) {
                        this.go(-1);
                    } else if (event.key === 'ArrowRight' && this.attachments.length > 1) {
                        this.go(1);
                    } else if ((event.key === '+' || event.key === '=') && this.isImage) {
                        this.zoomBy(this.step);
                    } else if (event.key === '-' && this.isImage) {
                        this.zoomBy(1 / this.step);
                    }
                },

                stagePoint(clientX, clientY) {
                    const box = this.$refs.stage.getBoundingClientRect();

                    return {
                        x: clientX - (box.left + box.width / 2),
                        y: clientY - (box.top + box.height / 2),
                    };
                },

                fittedSize() {
                    const box = this.$refs.stage.getBoundingClientRect();

                    if (! this.naturalWidth || ! this.naturalHeight) {
                        return { width: box.width, height: box.height, stageWidth: box.width, stageHeight: box.height };
                    }

                    const ratio = Math.min(box.width / this.naturalWidth, box.height / this.naturalHeight);

                    return {
                        width: this.naturalWidth * ratio,
                        height: this.naturalHeight * ratio,
                        stageWidth: box.width,
                        stageHeight: box.height,
                    };
                },

                clamp() {
                    const size = this.fittedSize();

                    const limitX = Math.max(0, (size.width * this.scale - size.stageWidth) / 2);

                    const limitY = Math.max(0, (size.height * this.scale - size.stageHeight) / 2);

                    this.offsetX = Math.min(limitX, Math.max(-limitX, this.offsetX));

                    this.offsetY = Math.min(limitY, Math.max(-limitY, this.offsetY));
                },

                zoomTo(nextScale, point = { x: 0, y: 0 }) {
                    const target = Math.min(this.maxScale, Math.max(this.minScale, nextScale));

                    const ratio = target / this.scale;

                    this.offsetX = point.x - (point.x - this.offsetX) * ratio;

                    this.offsetY = point.y - (point.y - this.offsetY) * ratio;

                    this.scale = target;

                    this.clamp();
                },

                zoomBy(factor, point) {
                    this.zoomTo(this.scale * factor, point);
                },

                onWheel(event) {
                    if (! this.isImage) {
                        return;
                    }

                    this.zoomBy(Math.exp(-event.deltaY * 0.0015), this.stagePoint(event.clientX, event.clientY));
                },

                onPointerDown(event) {
                    event.currentTarget.setPointerCapture?.(event.pointerId);

                    this.pointers = { ...this.pointers, [event.pointerId]: { x: event.clientX, y: event.clientY } };

                    this.hasMoved = false;

                    this.isDragging = Object.keys(this.pointers).length === 1 && this.scale > this.minScale;

                    if (Object.keys(this.pointers).length === 2) {
                        const [first, second] = Object.values(this.pointers);

                        this.pinchDistance = Math.hypot(first.x - second.x, first.y - second.y);
                    }
                },

                onPointerMove(event) {
                    const previous = this.pointers[event.pointerId];

                    if (! previous) {
                        return;
                    }

                    this.pointers = { ...this.pointers, [event.pointerId]: { x: event.clientX, y: event.clientY } };

                    const active = Object.values(this.pointers);

                    if (active.length === 2) {
                        const distance = Math.hypot(active[0].x - active[1].x, active[0].y - active[1].y);

                        if (this.pinchDistance) {
                            this.zoomBy(distance / this.pinchDistance, this.stagePoint((active[0].x + active[1].x) / 2, (active[0].y + active[1].y) / 2));
                        }

                        this.pinchDistance = distance;

                        this.hasMoved = true;

                        return;
                    }

                    const deltaX = event.clientX - previous.x;

                    const deltaY = event.clientY - previous.y;

                    if (Math.abs(deltaX) + Math.abs(deltaY) > 2) {
                        this.hasMoved = true;
                    }

                    if (this.isDragging) {
                        this.offsetX += deltaX;

                        this.offsetY += deltaY;

                        this.clamp();
                    }
                },

                onPointerUp(event) {
                    const wasTap = ! this.hasMoved && Object.keys(this.pointers).length === 1;

                    const { [event.pointerId]: released, ...rest } = this.pointers;

                    this.pointers = rest;

                    this.isDragging = false;

                    this.pinchDistance = 0;

                    if (! wasTap || ! released) {
                        return;
                    }

                    if (this.scale >= this.maxScale) {
                        this.reset();

                        return;
                    }

                    this.zoomBy(2, this.stagePoint(event.clientX, event.clientY));
                },
            },
        });
    </script>
@endPushOnce
