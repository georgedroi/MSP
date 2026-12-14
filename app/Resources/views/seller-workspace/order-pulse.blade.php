<div
    data-msw-pulse
    data-url="{{ route('admin.seller_workspace.pulse') }}"
    data-follow-up="{{ ((int) config('msp-admin-theme.badge_ttl', 60) + 5) * 1000 }}"
    hidden
></div>

<script>
    (() => {
        const pulseBox = document.querySelector('[data-msw-pulse]');

        if (! pulseBox || ! window.fetch || ! window.DOMParser) {
            return;
        }

        const every = 30000;
        const followUp = parseInt(pulseBox.dataset.followUp, 10) || 65000;
        let primed = false;
        let since = null;
        let seen = null;
        let followUpTimer = null;

        const verifyKey = (ids) => [...ids].sort((a, b) => a - b).join(',');

        const refresh = async () => {
            try {
                const response = await fetch(window.location.href, { credentials: 'same-origin', headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });

                if (! response.ok) {
                    return;
                }

                const fresh = new DOMParser().parseFromString(await response.text(), 'text/html');

                fresh.querySelectorAll('[data-msw-live]').forEach((block) => {
                    const current = document.querySelector('[data-msw-live="' + block.dataset.mswLive + '"]');

                    if (! current || current.contains(document.activeElement)) {
                        return;
                    }

                    current.replaceWith(document.importNode(block, true));
                });
            } catch (error) {
            }
        };

        const check = async () => {
            if (document.hidden) {
                return;
            }

            try {
                const url = new URL(pulseBox.dataset.url, window.location.href);

                if (since !== null && since !== undefined) {
                    url.searchParams.set('since', since);
                }

                const response = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });

                if (! response.ok) {
                    return;
                }

                const pulse = await response.json();
                const key = verifyKey(pulse.to_verify);

                if (! primed) {
                    primed = true;
                    since = pulse.latest;
                    seen = key;

                    return;
                }

                if (pulse.new_orders > 0 || key !== seen || (since == null && pulse.latest != null)) {
                    since = pulse.latest;
                    seen = key;

                    await refresh();

                    window.clearTimeout(followUpTimer);
                    followUpTimer = window.setTimeout(refresh, followUp);
                }
            } catch (error) {
            }
        };

        document.addEventListener('visibilitychange', check);

        check();

        window.setInterval(check, every);
    })();
</script>
