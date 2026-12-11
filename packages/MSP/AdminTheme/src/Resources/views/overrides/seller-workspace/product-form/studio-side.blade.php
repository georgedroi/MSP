<section class="msw-pf-card" aria-labelledby="msp-gp-title" data-msp-google data-slug="{{ $editing['url_key'] ?? '' }}" data-placeholder="{{ trans('msp-admin-theme::app.product-form.google-name') }}">
    <h2 id="msp-gp-title">{{ trans('msp-admin-theme::app.product-form.google') }}</h2>
    <p class="msw-pf-note">{{ trans('msp-admin-theme::app.product-form.google-hint') }}</p>
    <div class="msp-gp">
        <p class="msp-gp-url">{{ parse_url(config('app.url'), PHP_URL_HOST) }} › <span data-msp-google-slug></span></p>
        <p class="msp-gp-name" data-msp-google-name></p>
        <p class="msp-gp-text" data-msp-google-text></p>
    </div>
</section>
<style>
    .msp-gp { margin-top: 10px; padding: 12px; border: 1px solid var(--msp-line); border-radius: 8px; background: #fff; overflow-wrap: anywhere; }
    .msp-gp p { margin: 0; }
    .msp-gp-url { color: #4d5156; font-size: 12px; }
    .msp-gp-name { margin-top: 4px !important; color: #1a0dab; font-size: 17px; line-height: 1.3; }
    .msp-gp-text { margin-top: 4px !important; color: #4d5156; font-size: 13px; line-height: 1.45; }
</style>
<script>
    (function () {
        const card = document.querySelector('[data-msp-google]');
        const read = (id) => document.getElementById(id);
        const slug = (text) => text.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

        function draw() {
            const name = (read('msw-name')?.value ?? '').trim();
            const text = ((read('msw-short')?.value ?? '').trim() || (read('msw-description')?.innerText ?? '').trim()).replace(/\s+/g, ' ');

            card.querySelector('[data-msp-google-name]').textContent = name || card.dataset.placeholder;
            card.querySelector('[data-msp-google-slug]').textContent = card.dataset.slug || slug(name) || '…';
            card.querySelector('[data-msp-google-text]').textContent = text.length > 155 ? text.slice(0, 154) + '…' : text;
        }

        document.addEventListener('input', draw);
        window.addEventListener('load', draw);
        draw();
    })();
</script>
