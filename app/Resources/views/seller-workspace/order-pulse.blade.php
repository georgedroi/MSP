<div
    class="msw-pulse"
    data-msw-pulse
    data-url="{{ route('admin.seller_workspace.pulse') }}"
    data-orders-one="{{ trans_choice('admin::seller-workspace.pulse.new-orders', 1, ['count' => '%n']) }}"
    data-orders-many="{{ trans_choice('admin::seller-workspace.pulse.new-orders', 2, ['count' => '%n']) }}"
    data-verify-one="{{ trans_choice('admin::seller-workspace.pulse.to-verify', 1, ['count' => '%n']) }}"
    data-verify-many="{{ trans_choice('admin::seller-workspace.pulse.to-verify', 2, ['count' => '%n']) }}"
    role="status"
    aria-live="polite"
    hidden
>
    <span data-msw-pulse-text></span>
    <button type="button" data-msw-pulse-show>{{ trans('admin::seller-workspace.pulse.show') }}</button>
</div>

<style>
    .msw-pulse { position: fixed; z-index: 60; left: 50%; bottom: 20px; transform: translateX(-50%); display: flex; align-items: center; gap: 14px; max-width: calc(100vw - 32px); padding: 12px 14px 12px 18px; border-radius: 12px; background: var(--msp-gold, var(--msw-accent, #c5a253)); color: #17140f; font-size: 14px; font-weight: 600; box-shadow: 0 10px 30px rgba(0, 0, 0, .35); }
    .msw-pulse[hidden] { display: none; }
    .msw-pulse button { min-height: 40px; padding: 0 16px; border: 1px solid rgba(0, 0, 0, .35); border-radius: 8px; background: #17140f; color: #f5efe2; font: inherit; cursor: pointer; }
</style>

<script>
    (() => {
        const box = document.querySelector('[data-msw-pulse]');

        if (! box || ! window.fetch) {
            return;
        }

        const text = box.querySelector('[data-msw-pulse-text]');
        const title = document.title;
        const every = 30000;
        let since = null;
        let seen = null;

        const say = (count, one, many) => (count === 1 ? one : many).replace('%n', count);

        const show = (orders, verify) => {
            const parts = [];

            if (orders > 0) {
                parts.push(say(orders, box.dataset.ordersOne, box.dataset.ordersMany));
            }

            if (verify > 0) {
                parts.push(say(verify, box.dataset.verifyOne, box.dataset.verifyMany));
            }

            text.textContent = parts.join(' · ');
            box.hidden = parts.length === 0;
            document.title = parts.length ? '(' + (orders + verify) + ') ' + title : title;
        };

        const check = async () => {
            if (document.hidden) {
                return;
            }

            try {
                const url = new URL(box.dataset.url, window.location.href);

                if (since !== null) {
                    url.searchParams.set('since', since);
                }

                const response = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });

                if (! response.ok) {
                    return;
                }

                const pulse = await response.json();

                if (since === null) {
                    since = pulse.latest;
                    seen = new Set(pulse.to_verify);

                    return;
                }

                show(pulse.new_orders, pulse.to_verify.filter((id) => ! seen.has(id)).length);
            } catch (error) {
            }
        };

        box.querySelector('[data-msw-pulse-show]').addEventListener('click', () => window.location.reload());

        document.addEventListener('visibilitychange', check);

        check();

        window.setInterval(check, every);
    })();
</script>
