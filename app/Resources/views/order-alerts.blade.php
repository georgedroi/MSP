<div
    class="msw-rail-alerts"
    data-msw-alerts
    data-url="{{ route('admin.seller_workspace.pulse') }}"
    data-orders-url="{{ route('admin.seller_workspace.orders') }}"
    data-login-url="{{ route('admin.session.create') }}"
    data-messages="{{ json_encode(trans('admin::seller-workspace.alerts')) }}"
    v-pre
    hidden
>
    <button type="button" aria-pressed="false" title="{{ trans('admin::seller-workspace.alerts.turn-on') }}" aria-label="{{ trans('admin::seller-workspace.alerts.turn-on') }}">
        <span data-msw-alerts-off>@include('manpleasure-admin::seller-workspace.icon', ['name' => 'bell-off'])</span>
        <span data-msw-alerts-on>@include('manpleasure-admin::seller-workspace.icon', ['name' => 'bell-ring'])</span>
    </button>
    <p class="msw-rail-alerts-note" role="status" hidden></p>
</div>
<script>
    (() => {
        const box = document.querySelector('[data-msw-alerts]');

        if (! box || ! window.isSecureContext || ! ('Notification' in window) || ! navigator.locks) {
            return;
        }

        const every = 15000;
        const storageKey = 'msp-order-alerts';
        const messages = JSON.parse(box.dataset.messages);
        const button = box.querySelector('button');
        const note = box.querySelector('p');
        let noteTimer = null;

        const read = () => {
            try {
                return JSON.parse(localStorage.getItem(storageKey)) || {};
            } catch (error) {
                return {};
            }
        };

        const write = (changes) => localStorage.setItem(storageKey, JSON.stringify({ ...read(), ...changes }));

        const isOn = () => read().on === true && Notification.permission === 'granted';

        const fill = (message, values = {}) => Object.entries(values).reduce((text, [name, value]) => text.replace(':' + name, () => value), message);

        const paint = () => {
            const on = isOn();
            const label = on ? messages['turn-off'] : messages['turn-on'];

            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            button.setAttribute('aria-label', label);
            button.title = label;
        };

        const say = (message) => {
            window.clearTimeout(noteTimer);
            note.textContent = message;
            note.hidden = false;
            noteTimer = window.setTimeout(() => { note.hidden = true; }, 9000);
        };

        const notify = (title, body, tag, url) => {
            const notification = new Notification(title, { body, tag, requireInteraction: true });

            notification.onclick = () => {
                notification.close();
                window.open(url, '_blank');
            };
        };

        const pulse = async (since) => {
            const url = new URL(box.dataset.url, window.location.href);

            if (Number.isInteger(since)) {
                url.searchParams.set('since', since);
            }

            const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });

            if (response.redirected) {
                return { signedOut: true };
            }

            if (! response.ok) {
                throw new Error(String(response.status));
            }

            return response.json();
        };

        const announce = (result) => {
            if (result.new_orders > result.arrivals.length) {
                notify(fill(messages['new-orders'], { count: result.new_orders }), messages['new-orders-body'], 'msp-orders-' + result.latest, box.dataset.ordersUrl);

                return;
            }

            [...result.arrivals].reverse().forEach((order) => {
                notify(fill(messages['new-order'], { number: order.number }), fill(messages['new-order-body'], { total: order.total }), 'msp-order-' + order.id, order.url);
            });
        };

        const checkOnce = async () => {
            const state = read();

            if (! isOn() || Date.now() - (state.checkedAt || 0) < every - 2000) {
                return;
            }

            write({ checkedAt: Date.now() });

            const result = await pulse(state.since);

            if (result.signedOut) {
                if (! state.signedOut) {
                    write({ signedOut: true });
                    notify(messages['paused'], messages['paused-body'], 'msp-order-alerts-paused', box.dataset.loginUrl);
                }

                return;
            }

            if (! isOn()) {
                return;
            }

            write({ signedOut: false, since: Math.max(result.latest, ...result.arrivals.map((order) => order.id)) });

            announce(result);
        };

        const check = () => navigator.locks.request(storageKey, { ifAvailable: true }, (lock) => lock ? checkOnce() : null).catch(() => {});

        const turnOn = async () => {
            if (await Notification.requestPermission() !== 'granted') {
                say(messages['blocked']);

                return;
            }

            try {
                const result = await pulse();

                if (result.signedOut) {
                    window.location.reload();

                    return;
                }

                notify(messages['enabled'], '', 'msp-order-alerts-on', box.dataset.ordersUrl);
                write({ on: true, since: result.latest, signedOut: false, checkedAt: Date.now() });
                say(messages['enabled']);
            } catch (error) {
                say(messages['failed']);
            }
        };

        button.addEventListener('click', async () => {
            if (isOn()) {
                write({ on: false });
                say(messages['disabled']);
            } else {
                await turnOn();
            }

            paint();
        });

        window.addEventListener('storage', paint);
        document.addEventListener('visibilitychange', () => { paint(); check(); });

        box.hidden = false;
        paint();
        check();
        window.setInterval(check, every);
    })();
</script>
