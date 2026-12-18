<script type="module">
    /**
     * Cash-register money entry for admin price boxes (v-cents): the digits typed
     * are cents, so 1990 shows 19.90. Runs in the capture phase, before v-model
     * and vee-validate read the value.
     */
    const centsNumber = (raw, deleting) => {
        const digits = String(raw ?? '').replace(/\D/g, '').replace(/^0+/, '').slice(0, 12);

        if (! digits) {
            return deleting || ! /\d/.test(String(raw ?? '')) ? '' : '0.00';
        }

        return (Number(digits) / 100).toFixed(2);
    };

    /**
     * Show a stored amount such as 19.9000 as 19.90.
     */
    const fixedMoney = (amount) => {
        const raw = String(amount ?? '').trim();

        return raw === '' || isNaN(Number(raw)) ? raw : Number(raw).toFixed(2);
    };

    /**
     * Rewrite a stored amount and let v-model and vee-validate see it.
     */
    const syncMoney = (el) => {
        const fixed = fixedMoney(el.value);

        if (fixed !== el.value) {
            el.value = fixed;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
    };

    app.directive('cents', {
        mounted(el) {
            el.inputMode = 'numeric';

            el.addEventListener('input', (event) => {
                const next = centsNumber(el.value, (event.inputType ?? '').startsWith('delete'));

                if (next !== el.value) {
                    el.value = next;
                }

                el.setSelectionRange(el.value.length, el.value.length);
            }, true);

            el.addEventListener('focus', () => syncMoney(el));

            setTimeout(() => syncMoney(el));
        },

        updated(el) {
            if (document.activeElement !== el) {
                syncMoney(el);
            }
        },
    });
</script>
