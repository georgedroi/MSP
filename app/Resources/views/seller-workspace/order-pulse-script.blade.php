<script>
    (() => {
        const pulseBox = document.querySelector('[data-msw-pulse]');

        if (! pulseBox || ! window.fetch || ! window.DOMParser) {
            return;
        }

        const every = 15000;
        const quiet = 8000;
        const followUp = parseInt(pulseBox.dataset.followUp, 10) || 65000;
        const order = pulseBox.dataset.order || null;
        const always = pulseBox.dataset.always === '1';
        let primed = false;
        let since = null;
        let seen = null;
        let followUpTimer = null;
        let touchedAt = 0;
        let edited = false;

        ['pointerdown', 'keydown', 'wheel', 'touchstart'].forEach((type) => {
            document.addEventListener(type, () => { touchedAt = Date.now(); }, { passive: true, capture: true });
        });

        ['input', 'change'].forEach((type) => {
            document.addEventListener(type, (event) => {
                if ((event.target.form || event.target.closest?.('form, [data-msp-bulk]')) && ! event.target.closest?.('.msp-orders-filters')) {
                    edited = true;
                }
            }, { capture: true });
        });

        const pulseKey = (pulse) => order
            ? String(pulse.order_event || 0)
            : [...pulse.to_verify].sort((a, b) => a - b).join(',') + '|' + (pulse.latest_event || 0);

        const busy = () => {
            const active = document.activeElement;

            return edited
                || Date.now() - touchedAt < quiet
                || (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName))
                || !! document.querySelector('input[type="checkbox"]:checked[data-msp-select], input[type="checkbox"]:checked[data-msp-select-row], details[open], dialog[open], [role="dialog"]:not([hidden])');
        };

        const refresh = async () => {
            try {
                const response = await fetch(window.location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });

                if (! response.ok) {
                    return;
                }

                const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');

                fresh.querySelectorAll('[data-msw-live]').forEach((block) => {
                    const current = document.querySelector('[data-msw-live="' + block.dataset.mswLive + '"]');

                    if (! current || current.contains(document.activeElement) || current.querySelector('input[type="checkbox"]:checked')) {
                        return;
                    }

                    current.replaceWith(document.importNode(block, true));
                });
            } catch (error) {
            }
        };

        const update = async () => {
            if (document.querySelector('[data-msw-live]')) {
                await refresh();

                window.clearTimeout(followUpTimer);
                followUpTimer = window.setTimeout(refresh, followUp);

                return true;
            }

            if (busy()) {
                return false;
            }

            window.location.reload();

            return true;
        };

        const check = async () => {
            if (document.hidden) {
                return;
            }

            if (always) {
                await update();

                return;
            }

            try {
                const url = new URL(pulseBox.dataset.url, window.location.href);

                if (since !== null && since !== undefined) {
                    url.searchParams.set('since', since);
                }

                if (order) {
                    url.searchParams.set('order', order);
                }

                const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });

                if (! response.ok) {
                    return;
                }

                const pulse = await response.json();
                const key = pulseKey(pulse);

                if (! primed) {
                    primed = true;
                    since = pulse.latest;
                    seen = key;

                    return;
                }

                const changed = key !== seen || (! order && (pulse.new_orders > 0 || (since == null && pulse.latest != null)));

                if (changed && await update()) {
                    since = pulse.latest;
                    seen = key;
                }
            } catch (error) {
            }
        };

        document.addEventListener('visibilitychange', check);

        check();

        window.setInterval(check, every);
    })();
</script>
