@include('shop::products.view.photo-viewer')

<v-product-gallery ref="gallery">
    <x-shop::shimmer.products.gallery />
</v-product-gallery>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-product-gallery-template"
    >
        <div class="mp-product-gallery">
            
            @include('shop::products.view.gallery.desktop')

            @include('shop::products.view.gallery.mobile')

            <v-mp-photo-viewer
                ref="viewer"
                :attachments="attachments"
            ></v-mp-photo-viewer>
        </div>
    </script>

    <script type="module">
        app.component('v-product-gallery', {
            template: '#v-product-gallery-template',

            data() {
                return {
                    isMediaLoading: true,

                    placeholderUrl: @js(product_image()->getPlaceholderUrl('large')),

                    media: {
                        images: @json(product_image()->getGalleryImages($product)),

                        videos: @json(product_video()->getVideos($product)),
                    },

                    baseFile: {
                        type: '',

                        path: '',

                        alt: "{{ $product->name }}"
                    },

                    activeIndex: 0,

                    containerOffset: 110,
                };
            },

            watch: {
                'media.images': {
                    deep: true,

                    handler(newImages, oldImages) {
                        let selectedImage = this.items[this.activeIndex];

                        if (JSON.stringify(newImages) !== JSON.stringify(oldImages) && selectedImage?.type !== 'videos' && selectedImage?.large_image_url) {
                            this.baseFile.path = selectedImage.large_image_url;

                            this.baseFile.alt = selectedImage.alt;
                        }
                    },
                },
            },
        
            mounted() {
                const first = this.items[0];

                if (! first) {
                    return;
                }

                this.show(first);
            },

            computed: {
                items() {
                    return [...this.media.videos, ...this.media.images];
                },

                hasThumbnails() {
                    return this.items.length > 1;
                },

                lengthOfMedia() {
                    return this.items.length > 5;
                },

                attachments() {
                    return this.items.map(media => ({
                        url: media.type === 'videos' ? media.video_url : media.original_image_url,

                        type: media.type === 'videos' ? 'video' : 'image',

                        alt: media.alt ?? "{{ $product->name }}",
                    }));
                },
            },

            methods: {
                isActiveMedia(index) {
                    return index === this.activeIndex;
                },
                
                openViewer(index, event) {
                    if (event?.target?.closest?.('video')) {
                        return;
                    }

                    this.$refs.viewer?.open(index);
                },

                onMediaLoad() {
                    this.isMediaLoading = false;
                },

                onMediaError(event) {
                    this.isMediaLoading = false;

                    if (event?.target && event.target.src !== this.placeholderUrl) {
                        event.target.src = this.placeholderUrl;
                    }
                },

                show(media) {
                    if (media.type == 'videos') {
                        this.baseFile.type = 'video';

                        this.baseFile.path = media.video_url;

                        this.onMediaLoad();

                        return;
                    }

                    if (this.baseFile.type !== 'image' || this.baseFile.path !== media.large_image_url) {
                        this.isMediaLoading = true;
                    }

                    this.baseFile.type = 'image';

                    this.baseFile.path = media.large_image_url;

                    this.baseFile.alt = media.alt;
                },

                preview(media, index) {
                    if (index === this.activeIndex) {
                        return;
                    }

                    this.show(media);

                    this.activeIndex = index;
                },

                change(media, index) {
                    if (index > this.activeIndex) {
                        this.swipeDown();
                    } else if (index < this.activeIndex) {
                        this.swipeTop();
                    }

                    this.preview(media, index);
                },

                swipeTop() {
                    const container = this.$refs.swiperContainer;

                    container.scrollTop -= this.containerOffset;
                },

                swipeDown() {
                    const container = this.$refs.swiperContainer;

                    container.scrollTop += this.containerOffset;
                },
            },
        });
    </script>
@endpushOnce
