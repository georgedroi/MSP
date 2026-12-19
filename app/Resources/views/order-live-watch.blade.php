<span
    data-msp-live-version="{{ $liveVersion }}"
    v-pre
    hidden
></span>

@pushOnce('scripts', 'msp-order-live-watch')
    <script>
        (() => {
            const versionOf = (root) => root.querySelector('[data-msp-live-version]')?.dataset.mspLiveVersion ?? null;

            if (! window.fetch || ! window.DOMParser || versionOf(document) === null) {
                return;
            }

            const every = 15000;
            const quiet = 8000;
            const seen = versionOf(document);
            let touchedAt = 0;
            let edited = false;

            ['pointerdown', 'keydown', 'wheel', 'touchstart'].forEach((type) => {
                document.addEventListener(type, () => { touchedAt = Date.now(); }, { passive: true, capture: true });
            });

            ['input', 'change'].forEach((type) => {
                document.addEventListener(type, (event) => {
                    if (event.target.closest?.('form')) {
                        edited = true;
                    }
                }, { capture: true });
            });

            const busy = () => {
                const active = document.activeElement;

                return edited
                    || Date.now() - touchedAt < quiet
                    || (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName))
                    || [...document.querySelectorAll('input[type="file"]')].some((input) => input.files && input.files.length);
            };

            const check = async () => {
                if (document.hidden || busy()) {
                    return;
                }

                try {
                    const response = await fetch(window.location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'text/html' } });

                    if (! response.ok) {
                        return;
                    }

                    const fresh = versionOf(new DOMParser().parseFromString(await response.text(), 'text/html'));

                    if (fresh !== null && fresh !== seen && ! busy()) {
                        window.location.reload();
                    }
                } catch (error) {
                }
            };

            document.addEventListener('visibilitychange', () => {
                if (! document.hidden) {
                    check();
                }
            });

            window.setInterval(check, every);
        })();
    </script>
@endPushOnce
