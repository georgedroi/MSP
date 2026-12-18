<script>
    (function () {
        const entry = JSON.parse(document.getElementById('msw-entry').textContent);
        const text = entry.text.form;
        const byId = (id) => document.getElementById(id);
        const MAX_PHOTOS = 9;
        const MAX_BYTES = 5242880;
        const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
        const RECENT_KEY = 'msw-recent-categories';
        const icons = {
            close: @json(view('manpleasure-admin::seller-workspace.icon', ['name' => 'close'])->render()),
            trash: @json(view('manpleasure-admin::seller-workspace.icon', ['name' => 'trash'])->render()),
        };
        const mains = entry.categories.map((main) => ({
            id: main.id,
            name: main.name,
            family: main.family,
            children: main.children.map((sub) => ({ id: sub.id, name: sub.name, type: sub.type, family: main.family, mainId: main.id, path: sub.id === main.id ? main.name : main.name + ' > ' + sub.name })),
        }));
        const subcategories = mains.flatMap((main) => main.children);
        const state = { photos: [], photoMessage: '', main: null, category: null, query: '', extra: [], extraOpen: false, values: {}, errors: {}, tried: false, busy: false, dirty: false, pendingCategory: null, multi: false, saleOn: false, skuTouched: false, variations: [], rows: {}, uid: 0, dragging: null, datesRow: null, visible: true, isNew: false, featured: false, tags: [], shortOpen: false, descriptionRange: null, serverErrors: {}, barMessage: '', leaving: false };
        const CHECKS = ['photo', 'name', 'category', 'price', 'versions', 'weight', 'description', 'sale', 'details', 'store'];
        const REQUIRED = ['photo', 'name', 'category', 'price', 'weight'];
        const MAX_VALUES = 20;
        const MONEY = /^\d+(\.\d{1,2})?$/;
        const SKU = /^[\p{L}\p{M}\p{N}]+(?:-[\p{L}\p{M}\p{N}]+)*$/u;

        function say(template, values) {
            return Object.entries(values).reduce((out, [key, value]) => out.split(':' + key).join(value), template);
        }

        function el(tag, props = {}, children = []) {
            const node = document.createElement(tag);

            Object.entries(props).forEach(([key, value]) => {
                if (value === null || value === undefined || value === false) {
                    return;
                }

                if (key === 'text') {
                    node.textContent = value;
                } else if (key === 'html') {
                    node.innerHTML = value;
                } else if (key === 'class') {
                    node.className = value;
                } else if (key.startsWith('on')) {
                    node.addEventListener(key.slice(2).toLowerCase(), value);
                } else {
                    node.setAttribute(key, value === true ? '' : value);
                }
            });
            node.append(...children);

            return node;
        }

        function pill(label, pressed, onPick, className = 'msw-pf-pill') {
            return el('button', { type: 'button', class: className, 'aria-pressed': String(pressed), text: label, onClick: onPick });
        }

        function familyOf(category) {
            return category ? entry.families[category.family] ?? null : null;
        }

        function money(value) {
            return entry.currency + ' ' + Number(value).toFixed(2);
        }

        function cleanNumber(value, decimals) {
            const [whole, ...rest] = value.replace(/[^0-9.]/g, '').split('.');

            return rest.length && decimals ? whole + '.' + rest.join('').slice(0, decimals) : whole;
        }

        function centsNumber(raw, deleting) {
            const digits = raw.replace(/\D/g, '').replace(/^0+/, '').slice(0, 12);

            if (! digits) {
                return deleting || ! /\d/.test(raw) ? '' : '0.00';
            }

            return (Number(digits) / 100).toFixed(2);
        }

        function fixedMoney(amount) {
            const raw = String(amount ?? '').trim();

            return raw === '' || isNaN(Number(raw)) ? raw : Number(raw).toFixed(2);
        }

        function bindMoney(input) {
            input.inputMode = 'numeric';
            input.value = fixedMoney(input.value);

            input.addEventListener('input', (event) => {
                const next = centsNumber(input.value, (event.inputType ?? '').startsWith('delete'));

                if (next !== input.value) {
                    input.value = next;
                }

                input.setSelectionRange(input.value.length, input.value.length);
            }, true);

            input.addEventListener('focus', () => {
                input.value = fixedMoney(input.value);
            });
        }

        function bindNumber(input, decimals) {
            if (decimals === 2) {
                bindMoney(input);

                return;
            }

            input.addEventListener('input', () => {
                const clean = cleanNumber(input.value, decimals);

                if (clean !== input.value) {
                    input.value = clean;
                }
            });
        }

        function value(id) {
            return byId(id).value.trim();
        }

        function changed() {
            state.dirty = true;
            state.barMessage = '';
            state.errors = { ...(state.tried ? clientErrors() : {}), ...state.serverErrors };
            refresh();
        }

        function addPhotos(files) {
            const valid = files.filter((file) => IMAGE_TYPES.includes(file.type) && file.size <= MAX_BYTES);
            const room = Math.max(0, MAX_PHOTOS - state.photos.length);

            state.photoMessage = valid.length < files.length ? text['photos-skipped'] : (valid.length > room ? text['photos-limit'] : '');
            valid.slice(0, room).forEach((file) => state.photos.push({ file, url: URL.createObjectURL(file) }));
            renderPhotos();
            changed();
        }

        function removePhoto(index) {
            const [photo] = state.photos.splice(index, 1);

            if (photo.file) {
                URL.revokeObjectURL(photo.url);
            }

            state.photoMessage = '';
            renderPhotos();
            changed();
            (document.querySelector('#msw-pf-photo-list .msw-pf-icon-button') ?? byId('msw-images-input')).focus();
        }

        function makeMain(index) {
            state.photos.unshift(...state.photos.splice(index, 1));
            renderPhotos();
            changed();
            document.querySelector('#msw-pf-photo-list .msw-pf-icon-button')?.focus();
        }

        function renderPhotos() {
            const list = byId('msw-pf-photo-list');

            list.textContent = '';
            state.photos.forEach((photo, index) => {
                const number = index + 1;
                const lead = index === 0
                    ? el('b', { text: text['photo-main'] })
                    : el('button', { type: 'button', class: 'msw-pf-link', text: text['photo-make-main'], 'aria-label': say(text['photo-make-main-label'], { number }), onClick: () => makeMain(index) });
                const remove = el('button', { type: 'button', class: 'msw-pf-icon-button', html: icons.close, 'aria-label': say(text['photo-remove'], { number }), onClick: () => removePhoto(index) });

                list.appendChild(el('li', { class: 'msw-pf-photo' + (index === 0 ? ' is-main' : '') }, [
                    el('img', { class: 'msw-pf-photo-img', src: photo.url, alt: say(text['photo-alt'], { number }) }),
                    el('div', { class: 'msw-pf-photo-tools' }, [lead, remove]),
                ]));
            });
            byId('msw-images-add').hidden = state.photos.length >= MAX_PHOTOS;
        }

        function readRecent() {
            try {
                return JSON.parse(localStorage.getItem(RECENT_KEY)) || [];
            } catch (error) {
                return [];
            }
        }

        function rememberCategory(id) {
            try {
                localStorage.setItem(RECENT_KEY, JSON.stringify([id, ...readRecent().filter((item) => item !== id)].slice(0, 3)));
            } catch (error) {
                return;
            }
        }

        function filledDetails() {
            return Object.values(state.values).some((value) => value !== '' && value !== null && value !== undefined);
        }

        function pickSub(sub) {
            if (state.category && state.category.family !== sub.family && filledDetails()) {
                state.pendingCategory = sub;
                byId('msw-pf-change').showModal();

                return;
            }

            applyCategory(sub);
        }

        function applyCategory(sub) {
            const familyChanged = state.category?.family !== sub.family;

            state.category = sub;
            state.main = sub.mainId;
            state.query = '';
            byId('msw-category').value = '';
            state.extra = state.extra.filter((id) => id !== sub.id);

            if (familyChanged) {
                state.values = {};
            }

            rememberCategory(sub.id);
            renderCategories();
            renderExtra();
            afterCategory(familyChanged);
            changed();
        }

        function afterCategory() {
            renderFields();

            if (! state.skuTouched && ! value('msw-sku')) {
                createSku();
            }
        }

        async function createSku() {
            if (! state.category) {
                state.errors = { ...state.errors, sku: text.error['sku-category'] };
                refresh();

                return;
            }

            const button = byId('msw-sku-create');

            button.disabled = true;

            try {
                const response = await fetch(entry.urls.sku + '?category_id=' + state.category.id, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                const data = response.ok ? await response.json() : {};

                if (! data.sku) {
                    throw new Error(text.error['sku-failed']);
                }

                byId('msw-sku').value = data.sku;
                delete state.errors.sku;
            } catch (error) {
                state.errors = { ...state.errors, sku: text.error['sku-failed'] };
            }

            button.disabled = false;
            changed();
        }

        function hasCost() {
            return Boolean(familyOf(state.category)?.has_cost) && ! state.multi;
        }

        function sellingPrice() {
            const price = Number(value('msw-price')) || 0;
            const sale = Number(value('msw-special-price')) || 0;

            return state.saleOn && sale > 0 && sale < price ? sale : price;
        }

        function renderPrice() {
            const cost = Number(value('msw-cost'));
            const sell = sellingPrice();
            const weight = value('msw-weight');

            byId('msw-pf-single').hidden = state.multi;
            byId('msw-pf-versions').hidden = ! state.multi;
            document.querySelectorAll('[data-msw-mode]').forEach((button) => button.setAttribute('aria-pressed', String((button.dataset.mswMode === 'multi') === state.multi)));
            byId('msw-cost-field').hidden = ! hasCost();
            byId('msw-pf-sale').hidden = state.multi;
            byId('msw-pf-sale-fields').hidden = ! state.saleOn;
            byId('msw-sale-toggle').setAttribute('aria-checked', String(state.saleOn));
            ['msw-sku-label', 'msw-sku-note'].forEach((id) => {
                byId(id).textContent = byId(id).dataset[state.multi ? 'mswMultiText' : 'mswSingleText'];
            });
            byId('msw-sku-count').textContent = byId('msw-sku').value.length + '/200';
            byId('msw-cost-note').textContent = cost > 0 && sell > 0
                ? (sell >= cost ? say(text.profit, { amount: money(sell - cost), percent: Math.round((1 - cost / sell) * 100) }) : say(text.loss, { amount: money(cost - sell) }))
                : text['cost-note'];
            document.querySelectorAll('[data-msw-weight]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.mswWeight === weight)));
        }

        function priceErrors() {
            const errors = {};
            const price = value('msw-price');
            const sku = value('msw-sku');
            const weight = value('msw-weight');
            const cost = value('msw-cost');
            const sale = value('msw-special-price');
            const from = byId('msw-special-from').value;
            const to = byId('msw-special-to').value;

            if (! state.multi) {
                if (! MONEY.test(price) || Number(price) <= 0) {
                    errors.price = text.error.price;
                }

                if (! /^\d+$/.test(value('msw-stock'))) {
                    errors.stock = text.error.stock;
                }

                if (hasCost() && cost !== '' && ! MONEY.test(cost)) {
                    errors.cost = text.error.cost;
                }

                if (state.saleOn && (! MONEY.test(sale) || Number(sale) <= 0 || (errors.price === undefined && Number(sale) >= Number(price)))) {
                    errors.special_price = text.error['sale-price'];
                }

                if (state.saleOn && from && to && to < from) {
                    errors.special_price_to = text.error['sale-dates'];
                }
            }

            if (! sku) {
                errors.sku = text.error.sku;
            } else if (! SKU.test(sku) || sku.length > 200) {
                errors.sku = text.error['sku-format'];
            }

            if (! /^\d*(\.\d{1,4})?$/.test(weight) || weight === '' || Number(weight) < 0.001 || Number(weight) > 300) {
                errors.weight = text.error.weight;
            }

            return errors;
        }

        function nextUid() {
            state.uid += 1;

            return state.uid;
        }

        function newVariation(name = '') {
            return { uid: nextUid(), name, options: [], draft: '', hint: '', notesOpen: false };
        }

        function newOption(label, note = '', image = null) {
            return { uid: nextUid(), label, note, image, file: null };
        }

        function hasEdgeSpace(text) {
            return text !== text.trim();
        }

        function slug(label) {
            return label.normalize('NFKD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
        }

        function activeVariations() {
            return state.variations.filter((variation) => variation.name.trim() !== '' || variation.options.length > 0);
        }

        function rowKey(one, two) {
            return one.uid + '-' + (two ? two.uid : 0);
        }

        function rowFor(key) {
            state.rows[key] = state.rows[key] ?? { price: '', special_price: '', special_price_from: '', special_price_to: '', stock: '', sku: '' };

            return state.rows[key];
        }

        function combinations() {
            const [first, second] = activeVariations();

            if (! first || ! first.options.length) {
                return [];
            }

            return first.options.flatMap((one, a) => (second && second.options.length
                ? second.options.map((two, b) => ({ one, two, positions: [a, b], label: one.label + ' / ' + two.label }))
                : [{ one, two: null, positions: [a], label: one.label }]));
        }

        function autoSku(combo, row) {
            const own = row.sku.trim();
            const suffix = [combo.one, combo.two].filter(Boolean).map((option, index) => slug(option.label) || 'option-' + combo.positions[index]).join('-');

            if (own !== '' && ! own.endsWith('-')) {
                return own;
            }

            return (own === '' ? value('msw-sku') + '-' : own) + suffix;
        }

        function keepFocus(render) {
            const key = document.activeElement?.dataset?.mswFocus;

            render();

            if (key) {
                document.querySelector('[data-msw-focus="' + key + '"]')?.focus();
            }
        }

        function renderVariations() {
            keepFocus(() => {
                const holder = byId('msw-variations');

                holder.textContent = '';
                state.variations.forEach((variation, index) => holder.appendChild(optionBox(variation, index)));
                byId('msw-var-add').hidden = state.variations.length >= 2;
                renderVersionTable();
            });
            afterVariations();
        }

        function afterVariations() {
            const shown = [...byId('msw-spec').querySelectorAll('[data-field]')].map((node) => node.dataset.field).join();

            if (shown !== visibleFields().map((field) => field.code).join()) {
                renderFields();
            }
        }

        function commitValue(variation) {
            const label = variation.draft;

            if (label.trim() === '') {
                return;
            }

            if (hasEdgeSpace(label)) {
                variation.hint = text.error.spaces;
            } else if (variation.options.some((option) => option.label.toLowerCase() === label.toLowerCase())) {
                variation.hint = say(text['option-duplicate'], { value: label });
            } else if (variation.options.length >= MAX_VALUES) {
                variation.hint = text['option-full'];
            } else {
                variation.options.push(newOption(label));
                variation.draft = '';
                variation.hint = '';
            }

            renderVariations();
            changed();
        }

        function moveValue(variation, from, to) {
            if (to < 0 || to >= variation.options.length || from === to) {
                return;
            }

            variation.options.splice(to, 0, ...variation.options.splice(from, 1));
            renderVariations();
            changed();
        }

        function valueChip(variation, index, option, position) {
            const key = index >= 0 ? 'variations.' + index + '.options.' + position + '.label' : null;
            const chip = el('li', { class: 'msw-pf-value', draggable: 'true', 'data-msw-key': key });
            const move = el('button', { type: 'button', class: 'msw-pf-value-move', text: option.label, 'aria-label': say(text['option-move'], { value: option.label }), 'data-msw-focus': 'move-' + option.uid });
            const remove = el('button', { type: 'button', class: 'msw-pf-value-remove', html: icons.close, 'aria-label': say(text['option-value-remove'], { value: option.label }), 'data-msw-focus': 'remove-' + option.uid });

            if (state.variations[0] === variation) {
                chip.appendChild(option.image
                    ? el('button', { type: 'button', class: 'msw-pf-value-pic', style: 'background-image: url("' + option.image + '")', 'aria-label': say(text['option-picture-remove'], { value: option.label }), 'data-msw-focus': 'pic-' + option.uid, onClick: () => {
                        if (option.file) {
                            URL.revokeObjectURL(option.image);
                        }

                        option.image = null;
                        option.file = null;
                        renderVariations();
                        changed();
                    } })
                    : el('label', { class: 'msw-pf-value-pic is-empty', title: say(text['option-picture'], { value: option.label }) }, [
                        el('span', { 'aria-hidden': 'true', text: '+' }),
                        el('input', { type: 'file', accept: IMAGE_TYPES.join(','), 'aria-label': say(text['option-picture'], { value: option.label }), 'data-msw-focus': 'pic-' + option.uid, onChange: (event) => {
                            const file = event.target.files[0];

                            if (file && IMAGE_TYPES.includes(file.type) && file.size <= MAX_BYTES) {
                                option.file = file;
                                option.image = URL.createObjectURL(file);
                                variation.hint = '';
                            } else if (file) {
                                variation.hint = text['photos-skipped'];
                            }

                            renderVariations();
                            changed();
                        } }),
                    ]));
            }

            move.addEventListener('keydown', (event) => {
                const step = event.key === 'ArrowRight' ? 1 : (event.key === 'ArrowLeft' ? -1 : 0);

                if (step) {
                    event.preventDefault();
                    moveValue(variation, position, position + step);
                }
            });
            remove.addEventListener('click', () => {
                variation.options.splice(position, 1);
                renderVariations();
                changed();
                (document.querySelector('[data-variation="' + variation.uid + '"] .msw-pf-value-move') ?? document.querySelector('[data-msw-focus="draft-' + variation.uid + '"]'))?.focus();
            });
            chip.addEventListener('dragstart', (event) => {
                state.dragging = { variation: variation.uid, from: position };
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', option.label);
            });
            chip.addEventListener('dragover', (event) => {
                if (state.dragging?.variation === variation.uid) {
                    event.preventDefault();
                }
            });
            chip.addEventListener('drop', (event) => {
                event.preventDefault();

                if (state.dragging?.variation === variation.uid) {
                    moveValue(variation, state.dragging.from, position);
                }

                state.dragging = null;
            });
            chip.append(move, remove);

            return chip;
        }

        function optionBox(variation, index) {
            const number = index + 1;
            const active = activeVariations().indexOf(variation);
            const title = variation.name.trim() || say(text['option-number'], { number });
            const nameKey = active >= 0 ? 'variations.' + active + '.name' : 'variations.new.name';
            const name = el('input', { type: 'text', class: 'msw-pf-input msw-pf-option-name', id: 'msw-var-name-' + variation.uid, maxlength: '40', autocomplete: 'off', placeholder: text['option-name-placeholder'], 'data-msw-key': nameKey, 'data-msw-focus': 'name-' + variation.uid, 'aria-describedby': 'msw-var-name-error-' + variation.uid });
            const draft = el('input', { type: 'text', class: 'msw-pf-input msw-pf-value-input', maxlength: '60', autocomplete: 'off', placeholder: text['option-value-placeholder'], 'aria-label': text['option-value'] + ': ' + title, 'data-msw-focus': 'draft-' + variation.uid, 'aria-describedby': 'msw-var-hint-' + variation.uid });
            const list = el('ul', { class: 'msw-pf-values', 'aria-label': say(text['option-values'], { name: title }) });
            const notes = el('div', { class: 'msw-pf-notes', hidden: ! variation.notesOpen });

            name.value = variation.name;
            name.addEventListener('input', () => {
                variation.name = name.value;
                changed();
                renderVersionTable();
                afterVariations();
            });
            draft.value = variation.draft;
            draft.addEventListener('input', () => {
                variation.draft = draft.value;
                variation.hint = hasEdgeSpace(draft.value) ? text.error.spaces : '';
                byId('msw-var-hint-' + variation.uid).textContent = variation.hint;
            });
            draft.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ',') {
                    event.preventDefault();
                    commitValue(variation);
                }
            });
            draft.addEventListener('change', () => setTimeout(() => {
                if (! hasEdgeSpace(variation.draft)) {
                    commitValue(variation);
                }
            }));
            variation.options.forEach((option, position) => list.appendChild(valueChip(variation, active, option, position)));
            variation.options.forEach((option) => {
                const input = el('input', { type: 'text', class: 'msw-pf-input', id: 'msw-var-note-' + option.uid, maxlength: '120', autocomplete: 'off', placeholder: text['option-notes'], 'data-msw-focus': 'note-' + option.uid });

                input.value = option.note;
                input.addEventListener('input', () => {
                    option.note = input.value;
                    changed();
                });
                notes.appendChild(el('div', { class: 'msw-pf-note-row' }, [el('label', { for: input.id, text: say(text['option-note'], { value: option.label }) }), input]));
            });

            return el('div', { class: 'msw-pf-option', 'data-variation': variation.uid, role: 'group', 'aria-label': title }, [
                el('div', { class: 'msw-pf-option-head' }, [
                    el('label', { class: 'msw-pf-label', for: name.id, text: say(text['option-name'], { number }) }),
                    el('div', { class: 'msw-pf-inline msw-pf-wrap' }, [
                        name,
                        el('button', { type: 'button', class: 'msw-pf-link msw-pf-muted-link', text: text['option-remove'], 'aria-label': text['option-remove'] + ': ' + title, 'data-msw-focus': 'drop-' + variation.uid, onClick: () => {
                            state.variations.splice(index, 1);

                            if (! state.variations.length) {
                                state.multi = false;
                            }

                            renderVariations();
                            changed();
                            (state.multi ? byId('msw-var-add') : document.querySelector('[data-msw-mode="multi"]')).focus();
                        } }),
                    ]),
                    el('p', { class: 'msw-pf-error', id: 'msw-var-name-error-' + variation.uid, 'data-msw-error-key': nameKey, hidden: true }),
                ]),
                list,
                el('div', { class: 'msw-pf-inline msw-pf-wrap' }, [draft]),
                el('p', { class: 'msw-pf-error', id: 'msw-var-hint-' + variation.uid, 'aria-live': 'polite', text: variation.hint }),
                el('p', { class: 'msw-pf-error', 'data-msw-error-key': active >= 0 ? 'variations.' + active + '.options' : 'variations.new.options', hidden: true }),
                index === 0 ? el('p', { class: 'msw-pf-note', text: text['option-picture-note'] }) : '',
                variation.options.length ? el('button', { type: 'button', class: 'msw-pf-link', 'aria-expanded': String(variation.notesOpen), 'data-msw-focus': 'notes-' + variation.uid, text: variation.notesOpen ? text['option-notes-hide'] : text['option-notes'], onClick: () => {
                    variation.notesOpen = ! variation.notesOpen;
                    renderVariations();
                } }) : '',
                notes,
            ]);
        }

        function cellInput(row, field, rowIndex, label, decimals, placeholder) {
            const input = el('input', { type: 'text', class: 'msw-pf-input', autocomplete: 'off', inputmode: decimals === null ? null : (decimals ? 'decimal' : 'numeric'), maxlength: field === 'sku' ? '200' : null, placeholder, 'aria-label': label, 'data-msw-key': 'variation_rows.' + rowIndex + '.' + field, 'data-msw-focus': 'row-' + rowIndex + '-' + field });

            input.value = row[field];

            if (decimals !== null) {
                bindNumber(input, decimals);
            }

            input.addEventListener('input', () => {
                row[field] = input.value;
                changed();
            });

            return input;
        }

        function dayFirst(date) {
            return date ? date.split('-').reverse().join('/') : '…';
        }

        function renderVersionTable() {
            keepFocus(() => {
                const combos = combinations();
                const table = byId('msw-var-table');
                const titles = [text.version, text.price + ' (' + entry.currency + ')', text['sale-price'] + ' (' + entry.currency + ')', text.stock, text.sku];
                const body = el('tbody');

                byId('msw-var-list').hidden = combos.length === 0;
                byId('msw-var-all-title').textContent = say(text['all-title'], { count: combos.length });
                table.querySelectorAll('thead, tbody').forEach((node) => node.remove());
                combos.forEach((combo, rowIndex) => {
                    const row = rowFor(rowKey(combo.one, combo.two));
                    const dated = row.special_price_from || row.special_price_to;
                    const dates = el('button', { type: 'button', class: 'msw-pf-link msw-pf-dates', 'data-msw-key': 'variation_rows.' + rowIndex + '.special_price_to', 'data-msw-focus': 'row-' + rowIndex + '-dates', 'aria-label': say(text['row-dates'], { version: combo.label }), text: dated ? dayFirst(row.special_price_from) + ' – ' + dayFirst(row.special_price_to) : text['row-dates-none'], onClick: () => openDates(row, combo.label) });

                    body.appendChild(el('tr', {}, [
                        el('th', { scope: 'row', text: combo.label }),
                        el('td', {}, [cellInput(row, 'price', rowIndex, say(text['row-price'], { version: combo.label }), 2, '0.00')]),
                        el('td', {}, [cellInput(row, 'special_price', rowIndex, say(text['row-sale'], { version: combo.label }), 2, text['sale-none']), dates]),
                        el('td', {}, [cellInput(row, 'stock', rowIndex, say(text['row-stock'], { version: combo.label }), 0, '0')]),
                        el('td', {}, [cellInput(row, 'sku', rowIndex, say(text['row-sku'], { version: combo.label }), null, value('msw-sku') ? autoSku(combo, { sku: '' }) : text['sku-placeholder'])]),
                    ]));
                });
                table.append(el('thead', {}, [el('tr', {}, titles.map((title) => el('th', { scope: 'col', text: title })))]), body);
            });
        }

        function openDates(row, label) {
            state.datesRow = row;
            byId('msw-pf-dates-title').textContent = say(text['dates-title'], { version: label });
            byId('msw-pf-dates-from').value = row.special_price_from;
            byId('msw-pf-dates-to').value = row.special_price_to;
            byId('msw-pf-dates-note').textContent = text['sale-note'];
            byId('msw-pf-dates-note').classList.remove('is-bad');
            byId('msw-pf-dates').showModal();
        }

        function fillAll() {
            const price = value('msw-var-all-price');
            const stock = value('msw-var-all-stock');
            const combos = combinations();

            if (price === '' && stock === '') {
                byId('msw-var-all-note').textContent = text['all-empty'];

                return;
            }

            combos.forEach((combo) => {
                const row = rowFor(rowKey(combo.one, combo.two));

                row.price = price !== '' ? price : row.price;
                row.stock = stock !== '' ? stock : row.stock;
            });
            byId('msw-var-all-note').textContent = say(text['all-applied'], { count: combos.length });
            renderVersionTable();
            changed();
        }

        async function makeSkus() {
            if (! value('msw-sku')) {
                await createSku();
            }

            if (! value('msw-sku')) {
                return;
            }

            combinations().forEach((combo) => {
                const row = rowFor(rowKey(combo.one, combo.two));

                if (row.sku.trim() === '') {
                    row.sku = autoSku(combo, row);
                }
            });
            byId('msw-var-all-note').textContent = text['skus-made'];
            renderVersionTable();
            changed();
        }

        function variationErrors() {
            const errors = {};
            const active = activeVariations();
            const names = [];
            const combos = combinations();
            const skus = [value('msw-sku')];

            if (! active.some((variation) => variation.name.trim() && variation.options.length)) {
                errors.variations = text.error.options;
            }

            active.forEach((variation, index) => {
                const name = variation.name.trim().toLowerCase();

                if (name === '') {
                    errors['variations.' + index + '.name'] = text.error['option-name'];
                } else if (hasEdgeSpace(variation.name)) {
                    errors['variations.' + index + '.name'] = text.error.spaces;
                } else if (names.includes(name)) {
                    errors['variations.' + index + '.name'] = text.error['option-same-name'];
                }

                if (! variation.options.length) {
                    errors['variations.' + index + '.options'] = text.error.options;
                }

                names.push(name);
            });

            combos.forEach((combo, index) => {
                const row = rowFor(rowKey(combo.one, combo.two));
                const key = 'variation_rows.' + index + '.';
                const sku = autoSku(combo, row);

                if (! MONEY.test(row.price) || Number(row.price) <= 0) {
                    errors[key + 'price'] = text.error.price;
                }

                if (! /^\d+$/.test(row.stock)) {
                    errors[key + 'stock'] = text.error.stock;
                }

                if (row.special_price !== '' && (! MONEY.test(row.special_price) || Number(row.special_price) <= 0 || Number(row.special_price) >= Number(row.price))) {
                    errors[key + 'special_price'] = text.error['sale-price'];
                }

                if (row.special_price_from && row.special_price_to && row.special_price_to < row.special_price_from) {
                    errors[key + 'special_price_to'] = text.error['sale-dates'];
                }

                if (! SKU.test(sku) || sku.length > 200 || skus.includes(sku)) {
                    errors[key + 'sku'] = text.error['row-sku'];
                }

                skus.push(sku);
            });

            if (Object.keys(errors).some((key) => key.startsWith('variation_rows.'))) {
                errors.variation_rows = text.error.rows;
            }

            return errors;
        }

        function setMode(multi) {
            state.multi = multi;

            if (multi && ! state.variations.length) {
                state.variations.push(newVariation());
            }

            renderVariations();
            changed();

            if (multi) {
                document.querySelector('#msw-variations .msw-pf-option-name')?.focus();
            }
        }

        function descriptionText() {
            return byId('msw-description').innerText.replace(/\s+/g, ' ').trim();
        }

        function descriptionMessage(message) {
            byId('msw-description-message').textContent = message;
            byId('msw-description-message').hidden = message === '';
        }

        function rememberDescriptionPlace() {
            const selection = window.getSelection();

            if (selection.rangeCount && byId('msw-description').contains(selection.getRangeAt(0).commonAncestorContainer)) {
                state.descriptionRange = selection.getRangeAt(0).cloneRange();
            }
        }

        function placeDescriptionImage(url) {
            const editor = byId('msw-description');
            const block = el('div', {}, [el('img', { src: url, alt: value('msw-name'), style: 'max-width: 100%; height: auto' })]);
            const range = state.descriptionRange && editor.contains(state.descriptionRange.commonAncestorContainer) ? state.descriptionRange : null;

            if (range) {
                range.deleteContents();
                range.insertNode(block);
            } else {
                editor.appendChild(block);
            }

            state.descriptionRange = document.createRange();
            state.descriptionRange.setStartAfter(block);
            state.descriptionRange.collapse(true);
        }

        async function uploadDescriptionImages(files) {
            if (! files.length) {
                return;
            }

            if (! files.every((file) => IMAGE_TYPES.includes(file.type) && file.size <= MAX_BYTES)) {
                descriptionMessage(entry.text.add['bad-image']);

                return;
            }

            byId('msw-description-image').disabled = true;
            descriptionMessage(entry.text.add['image-uploading']);

            try {
                for (const file of files) {
                    const data = new FormData();

                    data.append('image', file);

                    const response = await fetch(entry.urls.descriptionImage, { method: 'POST', body: data, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': entry.csrf }, credentials: 'same-origin' });
                    const body = await response.json().catch(() => ({}));

                    if (! response.ok || ! body.url) {
                        throw new Error(Object.values(body.errors ?? {}).flat()[0] ?? body.message ?? entry.text.add['image-failed']);
                    }

                    placeDescriptionImage(body.url);
                }

                descriptionMessage('');
            } catch (error) {
                descriptionMessage(error.message || entry.text.add['image-failed']);
            }

            byId('msw-description-image').disabled = false;
            changed();
        }

        function safeHtml(html) {
            const parsed = new DOMParser().parseFromString(html, 'text/html');

            parsed.querySelectorAll('script, style, iframe, object, embed, link, meta, form').forEach((node) => node.remove());
            parsed.body.querySelectorAll('*').forEach((node) => [...node.attributes].forEach((attribute) => {
                if (/^on/i.test(attribute.name) || /^\s*javascript:/i.test(attribute.value)) {
                    node.removeAttribute(attribute.name);
                }
            }));

            return parsed.body.innerHTML;
        }

        function addOutline() {
            const editor = byId('msw-description');
            const lines = ['outline-what', 'outline-how', 'outline-box'].map((key) => el('p', {}, [el('b', { text: text[key] }), ' ']));

            editor.append(...lines);
            editor.focus();

            const range = document.createRange();

            range.selectNodeContents(lines[0]);
            range.collapse(false);
            window.getSelection().removeAllRanges();
            window.getSelection().addRange(range);
            changed();
        }

        function renderDescription() {
            const length = descriptionText().length;
            const editor = byId('msw-description');

            editor.classList.toggle('is-empty', length === 0 && ! editor.querySelector('img'));
            const written = length > 0 || Boolean(editor.querySelector('img'));

            byId('msw-description-bar').style.width = written ? '100%' : '0%';
            byId('msw-description-bar').classList.toggle('is-done', written);
            byId('msw-description-progress').textContent = written ? text['description-enough'] : text['description-more'];
            byId('msw-short-row').hidden = ! state.shortOpen;
            byId('msw-short-toggle').setAttribute('aria-expanded', String(state.shortOpen));
            byId('msw-short-count').textContent = byId('msw-short').value.length + '/255';
        }

        function visibleFields() {
            const names = state.multi ? activeVariations().map((variation) => variation.name.trim().toLowerCase()) : [];

            return (familyOf(state.category)?.fields ?? []).filter((field) => ! names.includes(field.label.toLowerCase()));
        }

        function fieldControl(field, labelId) {
            const current = state.values[field.code] ?? '';
            const put = (next) => {
                state.values[field.code] = next;
                renderFields();
                changed();
            };

            if (field.type === 'select' || field.type === 'boolean') {
                const options = field.type === 'boolean' ? [{ value: '1', label: text.yes }, { value: '0', label: text.no }] : field.options;

                return el('div', { class: 'msw-pf-pills', role: 'group', 'aria-labelledby': labelId, 'data-field': field.code, 'data-msw-key': field.code }, options.map((option) => {
                    const chosen = String(current) === String(option.value);

                    return el('button', { type: 'button', class: 'msw-pf-pill', 'aria-pressed': String(chosen), text: option.label, 'data-msw-focus': 'field-' + field.code + '-' + option.value, onClick: () => put(chosen ? '' : String(option.value)) });
                }));
            }

            const numeric = entry.numeric.includes(field.code);
            const input = el(field.type === 'textarea' ? 'textarea' : 'input', {
                type: field.type === 'textarea' ? null : (field.type === 'date' ? 'date' : 'text'),
                class: 'msw-pf-input' + (field.type === 'date' || numeric ? ' msw-pf-short-input' : ''),
                rows: field.type === 'textarea' ? '2' : null,
                inputmode: numeric ? 'decimal' : null,
                autocomplete: 'off',
                'aria-labelledby': labelId,
                'data-field': field.code,
                'data-msw-key': field.code,
                'data-msw-focus': 'field-' + field.code,
            });

            input.value = current;

            if (numeric) {
                bindNumber(input, 4);
            }

            input.addEventListener('input', () => {
                state.values[field.code] = input.value;
                renderFieldNote();
                changed();
            });

            return input;
        }

        function renderFieldNote() {
            const fields = visibleFields();
            const filled = fields.filter((field) => (state.values[field.code] ?? '') !== '').length;

            byId('msw-details-note').textContent = ! state.category
                ? text['details-none']
                : (fields.length ? say(text['details-count'], { filled, total: fields.length }) : text['details-empty']);
        }

        function renderFields() {
            keepFocus(() => {
                const holder = byId('msw-spec');

                holder.textContent = '';
                visibleFields().forEach((field) => {
                    const labelId = 'msw-field-label-' + field.code;

                    holder.appendChild(el('div', { class: 'msw-pf-detail' }, [
                        el('div', { class: 'msw-pf-detail-label', id: labelId, text: field.label }),
                        el('div', { class: 'msw-pf-detail-control' }, [fieldControl(field, labelId), el('p', { class: 'msw-pf-error', 'data-msw-error-key': field.code, hidden: true })]),
                    ]));
                });
            });
            renderFieldNote();
        }

        function detailErrors() {
            const errors = {};
            const short = value('msw-short');

            if (short.length > 255) {
                errors.short_description = text.error.short;
            }

            visibleFields().filter((field) => entry.numeric.includes(field.code)).forEach((field) => {
                const current = String(state.values[field.code] ?? '').trim();

                if (current !== '' && ! /^\d+(\.\d+)?$/.test(current)) {
                    errors[field.code] = text.error['detail-number'];
                }
            });

            return errors;
        }

        function renderStore() {
            byId('msw-status').setAttribute('aria-checked', String(state.visible));
            byId('msw-new').setAttribute('aria-checked', String(state.isNew));
            document.querySelectorAll('[data-msw-tag]').forEach((button) => button.setAttribute('aria-pressed', String(state.tags.includes(Number(button.dataset.mswTag)))));
        }

        function renderCategories() {
            const query = state.query.trim().toLowerCase();
            const grid = byId('msw-pf-mains');
            const subs = byId('msw-pf-subs');
            const label = byId('msw-pf-sublabel');
            let items = [];

            grid.hidden = query !== '';
            grid.textContent = '';
            mains.forEach((main) => grid.appendChild(pill(main.name, state.main === main.id, () => {
                state.main = main.id;
                renderCategories();
            }, 'msw-pf-cat')));

            if (query) {
                items = subcategories.filter((sub) => sub.path.toLowerCase().includes(query));
                label.textContent = items.length ? text['category-matches'] : text['category-none'];
            } else if (state.main === null) {
                items = readRecent().map((id) => subcategories.find((sub) => sub.id === id)).filter(Boolean);
                label.textContent = items.length ? text['category-recent'] : text['category-pick-main'];
            } else {
                items = mains.find((main) => main.id === state.main)?.children ?? [];
                label.textContent = text['category-which'];
            }

            subs.textContent = '';
            items.forEach((sub) => subs.appendChild(pill(query || state.main === null ? sub.path : sub.name, state.category?.id === sub.id, () => pickSub(sub))));
        }

        function renderExtra() {
            const holder = byId('msw-pf-extra-groups');
            const toggle = (id) => {
                state.extra = state.extra.includes(id) ? state.extra.filter((other) => other !== id) : [...state.extra, id].slice(0, 20);
                renderExtra();
                changed();
            };

            holder.textContent = '';
            mains.forEach((main) => {
                const group = el('div', { class: 'msw-pf-extra-group', role: 'group', 'aria-label': main.name }, [el('b', { text: main.name, 'aria-hidden': 'true' })]);

                group.appendChild(pill(say(text['extra-all'], { name: main.name }), state.extra.includes(main.id), () => toggle(main.id)));
                main.children.filter((sub) => sub.id !== state.category?.id && sub.id !== main.id).forEach((sub) => group.appendChild(pill(sub.name, state.extra.includes(sub.id), () => toggle(sub.id))));
                holder.appendChild(group);
            });

            byId('msw-extra-category').hidden = ! state.extraOpen;
            byId('msw-extra-toggle').setAttribute('aria-expanded', String(state.extraOpen));
            byId('msw-extra-toggle').textContent = state.extra.length ? say(text['extra-count'], { count: state.extra.length }) : text['extra-show'];
        }

        function clientErrors() {
            const errors = {};

            if (! state.photos.length) {
                errors.images = text.error.photos;
            } else if (state.photos.length > MAX_PHOTOS) {
                errors.images = text.error['photos-max'];
            }

            if (! byId('msw-name').value.trim()) {
                errors.name = text.error.name;
            }

            if (! state.category) {
                errors.category_id = text.error.category;
            }

            return { ...errors, ...priceErrors(), ...(state.multi ? variationErrors() : {}), ...detailErrors() };
        }

        function renderErrors() {
            document.querySelectorAll('.msw-pf-error[id^="msw-error-"]').forEach((node) => {
                const message = state.errors[node.id.slice('msw-error-'.length)] ?? '';

                node.textContent = message;
                node.hidden = message === '';
            });
            document.querySelectorAll('[data-msw-field]').forEach((node) => {
                const key = node.dataset.mswField;
                const bad = Boolean(state.errors[key]);
                const target = node.matches('input, textarea, select, [contenteditable]') ? node : node.querySelector('input');

                node.classList.toggle('is-bad', bad);
                target?.setAttribute('aria-invalid', String(bad));

                if (target && byId('msw-error-' + key)) {
                    target.setAttribute('aria-describedby', 'msw-error-' + key);
                }
            });

            document.querySelectorAll('[data-msw-key]').forEach((node) => {
                const message = state.errors[node.dataset.mswKey] ?? '';

                node.classList.toggle('is-bad', message !== '');
                node.setAttribute('aria-invalid', String(message !== ''));

                if (message) {
                    node.title = message;
                } else {
                    node.removeAttribute('title');
                }
            });
            document.querySelectorAll('[data-msw-error-key]').forEach((node) => {
                const message = state.errors[node.dataset.mswErrorKey] ?? '';

                node.textContent = message;
                node.hidden = message === '';
            });

            const note = byId('msw-images-note');
            const photoProblem = state.photoMessage || state.errors.images || '';

            note.textContent = photoProblem || note.dataset.mswNote;
            note.classList.toggle('is-bad', photoProblem !== '');
        }

        function refresh() {
            byId('msw-name-count').textContent = byId('msw-name').value.length + '/255';
            renderPrice();
            renderDescription();
            renderStore();
            renderErrors();
            renderSide();
        }

        function checkFor(key) {
            if (key === 'images') {
                return 'photo';
            }

            if (key === 'name' || key === 'url_key') {
                return 'name';
            }

            if (['category_id', 'extra_category_ids', 'mp_product_type'].includes(key)) {
                return 'category';
            }

            if (key.startsWith('special_price')) {
                return 'sale';
            }

            if (/^variation/.test(key) || (state.multi && key === 'sku')) {
                return 'versions';
            }

            if (['price', 'stock', 'sku', 'cost'].includes(key)) {
                return 'price';
            }

            if (key === 'weight') {
                return 'weight';
            }

            if (key === 'description' || key === 'short_description') {
                return 'description';
            }

            return key === 'tag_ids' ? 'store' : 'details';
        }

        function targetFor(key) {
            if (key === 'images') {
                return byId('msw-images-input');
            }

            if (key === 'category_id') {
                return document.querySelector('#msw-pf-subs [aria-pressed]') ?? document.querySelector('#msw-pf-mains button');
            }

            if (key === 'description') {
                return byId('msw-description');
            }

            const node = document.querySelector('[data-msw-key="' + key + '"]') ?? document.querySelector('[data-msw-field="' + key + '"]') ?? byId('msw-error-' + key) ?? document.querySelector('[data-msw-error-key="' + key + '"]');

            if (! node || node.matches('input, textarea, button, [contenteditable]')) {
                return node;
            }

            return node.querySelector('input, textarea, button, [contenteditable]') ?? node.closest('.msw-pf-field, .msw-pf-option, .msw-pf-card')?.querySelector('input, textarea, button');
        }

        function orderedKeys(errors) {
            return Object.keys(errors)
                .map((key) => ({ key, node: targetFor(key) }))
                .sort((a, b) => {
                    if (! a.node || ! b.node) {
                        return a.node ? -1 : (b.node ? 1 : 0);
                    }

                    return a.node.compareDocumentPosition(b.node) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
                });
        }

        function focusKey(key) {
            const node = targetFor(key);

            if (! node) {
                return;
            }

            (node.closest('.msw-pf-field, .msw-pf-option, .msw-pf-detail, .msw-pf-card') ?? node).scrollIntoView({ block: 'center', behavior: 'smooth' });
            node.focus({ preventScroll: true });
        }

        function checks() {
            const errors = { ...clientErrors(), ...state.serverErrors };
            const shown = CHECKS.filter((check) => (check === 'price' ? ! state.multi : (check === 'versions' ? state.multi : true)));

            return shown
                .map((check) => ({ check, keys: orderedKeys(errors).map((item) => item.key).filter((key) => checkFor(key) === check) }))
                .filter((item) => REQUIRED.includes(item.check) || item.check === 'versions' || item.keys.length);
        }

        function salePrice() {
            const rows = combinations().map((combo) => rowFor(rowKey(combo.one, combo.two)));
            const valid = (price, sale) => MONEY.test(sale) && Number(sale) > 0 && Number(sale) < Number(price);

            if (! state.multi) {
                const onSale = state.saleOn && valid(value('msw-price'), value('msw-special-price'));

                return { price: Number(value('msw-price')) || 0, shown: onSale ? Number(value('msw-special-price')) : (Number(value('msw-price')) || 0), onSale, from: false };
            }

            const priced = rows.filter((row) => Number(row.price) > 0);
            const shown = priced.map((row) => (valid(row.price, row.special_price) ? Number(row.special_price) : Number(row.price)));
            const prices = [...new Set(priced.map((row) => Number(row.price)))];

            return { price: prices.length === 1 ? prices[0] : 0, shown: shown.length ? Math.min(...shown) : 0, onSale: priced.some((row) => valid(row.price, row.special_price)), from: new Set(shown).size > 1 };
        }

        function renderPreview() {
            const photo = byId('msw-preview-photo');
            const main = state.photos[0];
            const { price, shown, onSale, from } = salePrice();
            const amount = from ? say(text['preview-from'], { price: money(shown) }) : money(shown);

            photo.style.backgroundImage = main ? 'url("' + main.url + '")' : '';
            photo.classList.toggle('has-photo', Boolean(main));
            byId('msw-preview-badges').replaceChildren(...[onSale ? el('span', { class: 'is-sale', text: text['preview-sale'] }) : '', state.isNew ? el('span', { text: text['preview-new'] }) : ''].filter(Boolean));
            byId('msw-preview-name').textContent = value('msw-name') || text['preview-name'];
            byId('msw-preview-name').classList.toggle('is-empty', ! value('msw-name'));
            byId('msw-preview-price').replaceChildren(el('b', { text: amount }), onSale && ! from && price > shown ? el('s', { text: money(price) }) : '');
            byId('msw-preview-state').textContent = state.visible ? text['preview-visible'] : text['preview-hidden'];
        }

        function renderSide() {
            const items = checks();
            const missing = items.filter((item) => item.keys.length);
            const done = items.length - missing.length;
            const list = byId('msw-pf-checklist');

            list.replaceChildren(...items.map((item) => el('li', { class: item.keys.length ? '' : 'is-done' }, [
                el('button', { type: 'button', class: 'msw-pf-check', 'aria-label': text['check-' + item.check] + ': ' + (item.keys.length ? text['check-todo'] : text['check-done']), onClick:() => focusKey(item.keys[0] ?? ({ photo: 'images', name: 'name', category: 'category_id', price: 'price', versions: 'variations', weight: 'weight', description: 'description' })[item.check]) }, [
                    el('span', { class: 'msw-pf-check-mark', 'aria-hidden': 'true', text: item.keys.length ? '' : '✓' }),
                    el('span', { text: text['check-' + item.check] }),
                ]),
            ])));
            byId('msw-pf-checklist-count').textContent = say(text['checklist-count'], { done, total: items.length });
            renderPreview();

            const names = missing.map((item) => text['check-' + item.check]).join(', ');
            const status = byId('msw-pf-status');

            status.textContent = state.busy ? text.saving : (state.barMessage || (missing.length ? say(state.tried ? text.still : text.todo, { items: names }) : text.ready));
            status.classList.toggle('is-bad', ! state.busy && (state.barMessage !== '' || (state.tried && missing.length > 0)));
            byId('msw-draft').disabled = state.busy;
            byId('msw-submit').disabled = state.busy;
        }

        function serverKey(key) {
            const dates = key.match(/^(variation_rows\.\d+)\.special_price_(from|to)$/);

            if (dates) {
                return dates[1] + '.special_price_to';
            }

            if (/^images(\.|$)/.test(key)) {
                return 'images';
            }

            if (/^variation_images|^variation_data/.test(key)) {
                return 'variations';
            }

            if (key === 'url_key') {
                return 'name';
            }

            if (key === 'mp_product_type') {
                return 'category_id';
            }

            return key.replace(/^(extra_category_ids|tag_ids)\..*$/, '$1');
        }

        function variationPayload() {
            const variations = activeVariations().map((variation) => ({
                name: variation.name,
                options: variation.options.map((option) => ({ label: option.label, note: option.note, keep_image: Boolean(option.image && ! option.file) })),
            }));
            const rows = combinations().map((combo) => {
                const row = rowFor(rowKey(combo.one, combo.two));

                return { options: combo.positions, price: row.price, special_price: row.special_price, special_price_from: row.special_price ? row.special_price_from : '', special_price_to: row.special_price ? row.special_price_to : '', stock: row.stock, sku: row.sku.trim() };
            });

            return { variations, rows };
        }

        function buildPayload(draft, status, urlKey) {
            const data = new FormData();
            const add = (key, given) => {
                if (given !== undefined && given !== null && given !== '') {
                    data.append(key, given);
                }
            };
            const description = descriptionText();
            const unchanged = entry.product && state.category?.id === entry.product.category_id && entry.product.mp_product_type;
            const type = unchanged ? { value: entry.product.mp_product_type } : (entry.productTypes.find((item) => item.label === state.category?.type) ?? entry.productTypes[0]);

            add('category_id', state.category?.id);

            if (state.extra.length) {
                state.extra.forEach((id) => data.append('extra_category_ids[]', id));
            } else {
                data.append('extra_category_ids', '');
            }

            add('mp_product_type', type?.value);
            add('name', value('msw-name'));
            add('sku', value('msw-sku'));
            add('url_key', urlKey);

            if (state.multi) {
                data.append('variation_data', JSON.stringify(variationPayload()));
                (activeVariations()[0]?.options ?? []).forEach((option, position) => {
                    if (option.file) {
                        data.append('variation_images[' + position + ']', option.file);
                    }
                });
            } else {
                add('price', value('msw-price'));
                add('stock', value('msw-stock'));
                add('cost', hasCost() ? value('msw-cost') : '');

                if (state.saleOn) {
                    add('special_price', value('msw-special-price'));
                    add('special_price_from', value('msw-special-from'));
                    add('special_price_to', value('msw-special-to'));
                }
            }

            add('weight', value('msw-weight'));
            add('short_description', value('msw-short') || description.slice(0, 255));
            add('description', description ? byId('msw-description').innerHTML : '');
            add('status', status);

            if (draft) {
                add('draft', 1);
            }

            if (state.isNew) {
                add('new', 1);
            }

            if (entry.product) {
                data.append('featured', state.featured ? 1 : 0);
                data.append('_method', 'PUT');
            }

            if (state.tags.length) {
                state.tags.forEach((id) => data.append('tag_ids[]', id));
            } else {
                data.append('tag_ids', '');
            }

            visibleFields().forEach((field) => add(field.code, String(state.values[field.code] ?? '').trim()));
            state.photos.forEach((photo, index) => data.append('images[files][' + (photo.id ?? 'image_' + index) + ']', photo.file ?? ''));

            return data;
        }

        function send(draft, status, urlKey) {
            return fetch(entry.urls.store, { method: 'POST', body: buildPayload(draft, status, urlKey), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': entry.csrf }, credentials: 'same-origin' });
        }

        function showProblems(errors) {
            const first = orderedKeys(errors).find((item) => item.node);

            state.errors = errors;
            refresh();

            if (first) {
                focusKey(first.key);
            }
        }

        async function save(draft, next = null) {
            if (state.busy) {
                return;
            }

            const status = draft ? 0 : (state.visible ? 1 : 0);

            state.tried = true;
            state.serverErrors = {};
            state.barMessage = '';

            const problems = clientErrors();

            if (Object.keys(problems).length) {
                showProblems(problems);

                return;
            }

            state.busy = true;
            state.errors = {};
            refresh();

            const baseKey = entry.product?.url_key || slug(value('msw-name')) || slug(value('msw-sku'));

            try {
                let response = await send(draft, status, baseKey);
                let body = await response.json().catch(() => ({}));

                if (response.status === 422 && body.errors?.url_key) {
                    response = await send(draft, status, slug(baseKey + '-' + value('msw-sku')));
                    body = await response.json().catch(() => ({}));
                }

                if (response.ok) {
                    state.leaving = true;
                    window.location.assign(next ?? entry.urls.done[draft ? 'draft' : status]);

                    return;
                }

                const mapped = {};

                Object.entries(body.errors ?? {}).forEach(([key, messages]) => {
                    const target = serverKey(key);

                    mapped[target] = mapped[target] ?? [].concat(messages)[0];
                });

                if (Object.keys(mapped).some((key) => key.startsWith('variation_rows.')) && ! mapped.variation_rows) {
                    mapped.variation_rows = text.error.rows;
                }

                state.serverErrors = mapped;
                state.barMessage = Object.values(mapped)[0] ?? body.message ?? entry.text.failed;
                state.busy = false;
                showProblems(mapped);
            } catch (error) {
                state.busy = false;
                state.barMessage = entry.text.failed;
                refresh();
            }
        }

        function loadProduct(product) {
            const category = subcategories.find((sub) => sub.id === product.category_id);

            state.photos = product.images.map((image) => ({ id: image.id, url: image.url }));
            state.extra = (product.extra_category_ids ?? []).filter((id) => mains.some((main) => main.id === id || main.children.some((sub) => sub.id === id)));
            byId('msw-name').value = product.name;

            if (category) {
                state.category = category;
                state.main = category.mainId;
            }

            state.values = { ...product.values };
            state.skuTouched = true;
            state.saleOn = product.special_price !== '';
            byId('msw-price').value = fixedMoney(product.price);
            byId('msw-stock').value = product.stock;
            byId('msw-sku').value = product.sku;
            byId('msw-weight').value = product.weight;
            byId('msw-cost').value = fixedMoney(product.cost);
            byId('msw-special-price').value = fixedMoney(product.special_price);
            byId('msw-special-from').value = product.special_price_from;
            byId('msw-special-to').value = product.special_price_to;
            byId('msw-description').innerHTML = safeHtml(product.description);
            byId('msw-short').value = product.short_description;
            state.shortOpen = product.short_description !== '';
            state.visible = Boolean(product.status);
            state.isNew = Boolean(product.new);
            state.featured = Boolean(product.featured);
            state.tags = (product.tag_ids ?? []).map(Number);

            if (product.variation_data) {
                state.multi = true;
                state.variations = product.variation_data.variations.map((saved) => {
                    const variation = newVariation(saved.name);

                    variation.options = saved.options.map((option) => newOption(option.label, option.note ?? '', option.image ?? null));

                    return variation;
                });
                product.variation_data.rows.forEach((row) => {
                    const one = state.variations[0]?.options[row.options[0]];
                    const two = state.variations[1]?.options[row.options[1]];

                    if (one) {
                        state.rows[rowKey(one, two)] = { price: fixedMoney(row.price), special_price: fixedMoney(row.special_price ?? ''), special_price_from: row.special_price_from ?? '', special_price_to: row.special_price_to ?? '', stock: String(row.stock), sku: row.sku ?? '' };
                    }
                });
            }
        }

        byId('msw-images-input').addEventListener('change', (event) => {
            addPhotos(Array.from(event.target.files));
            event.target.value = '';
        });
        ['dragenter', 'dragover'].forEach((name) => byId('msw-images-add').addEventListener(name, (event) => {
            event.preventDefault();
            byId('msw-images-add').classList.add('is-over');
        }));
        byId('msw-images-add').addEventListener('dragleave', () => byId('msw-images-add').classList.remove('is-over'));
        byId('msw-images-add').addEventListener('drop', (event) => {
            event.preventDefault();
            byId('msw-images-add').classList.remove('is-over');
            addPhotos(Array.from(event.dataTransfer.files));
        });
        byId('msw-name').addEventListener('input', changed);
        document.querySelectorAll('[data-msw-currency]').forEach((node) => {
            node.textContent = entry.currency;
        });
        document.querySelectorAll('[data-msw-pf-money]').forEach((input) => bindNumber(input, 2));
        document.querySelectorAll('[data-msw-pf-integer]').forEach((input) => bindNumber(input, 0));
        bindNumber(byId('msw-weight'), 4);
        ['msw-price', 'msw-stock', 'msw-weight', 'msw-cost', 'msw-special-price', 'msw-special-from', 'msw-special-to'].forEach((id) => byId(id).addEventListener('input', changed));
        byId('msw-sku').addEventListener('input', () => {
            state.skuTouched = true;
            changed();
        });
        byId('msw-sku-create').addEventListener('click', () => {
            state.skuTouched = true;
            createSku();
        });
        document.querySelectorAll('[data-msw-weight]').forEach((button) => button.addEventListener('click', () => {
            byId('msw-weight').value = button.dataset.mswWeight;
            changed();
        }));
        document.querySelectorAll('[data-msw-mode]').forEach((button) => button.addEventListener('click', () => setMode(button.dataset.mswMode === 'multi')));
        byId('msw-var-add').addEventListener('click', () => {
            state.variations.push(newVariation());
            renderVariations();
            changed();
            document.querySelector('[data-msw-focus="name-' + state.variations[state.variations.length - 1].uid + '"]')?.focus();
        });
        byId('msw-var-apply').addEventListener('click', fillAll);
        byId('msw-var-skus').addEventListener('click', makeSkus);
        byId('msw-sku').addEventListener('change', renderVersionTable);
        byId('msw-pf-dates').querySelectorAll('[data-msw-pf-dates]').forEach((button) => button.addEventListener('click', () => {
            const from = byId('msw-pf-dates-from').value;
            const to = byId('msw-pf-dates-to').value;

            if (button.dataset.mswPfDates === 'ok') {
                if (from && to && to < from) {
                    byId('msw-pf-dates-note').textContent = text.error['sale-dates'];
                    byId('msw-pf-dates-note').classList.add('is-bad');

                    return;
                }

                state.datesRow.special_price_from = from;
                state.datesRow.special_price_to = to;
                changed();
            }

            byId('msw-pf-dates').close();
        }));
        byId('msw-pf-dates').addEventListener('close', () => {
            const row = state.datesRow;
            const index = combinations().findIndex((combo) => rowFor(rowKey(combo.one, combo.two)) === row);

            state.datesRow = null;
            renderVersionTable();
            document.querySelector('[data-msw-focus="row-' + index + '-dates"]')?.focus();
        });
        const descriptionPicker = el('input', { type: 'file', accept: IMAGE_TYPES.join(','), multiple: true, hidden: true, tabindex: '-1', 'aria-hidden': 'true', onChange: (event) => {
            uploadDescriptionImages(Array.from(event.target.files));
            event.target.value = '';
        } });

        document.body.appendChild(descriptionPicker);
        document.querySelectorAll('[data-msw-format]').forEach((button) => button.addEventListener('click', () => {
            byId('msw-description').focus();
            document.execCommand(button.dataset.mswFormat);
            changed();
        }));
        byId('msw-description-outline').addEventListener('click', addOutline);
        byId('msw-description').addEventListener('input', changed);
        ['keyup', 'mouseup', 'input'].forEach((name) => byId('msw-description').addEventListener(name, rememberDescriptionPlace));
        byId('msw-description-image').addEventListener('mousedown', (event) => event.preventDefault());
        byId('msw-description-image').addEventListener('click', () => {
            rememberDescriptionPlace();
            descriptionPicker.click();
        });
        byId('msw-description').addEventListener('paste', (event) => {
            const files = Array.from(event.clipboardData.files);

            event.preventDefault();

            if (files.length) {
                rememberDescriptionPlace();
                uploadDescriptionImages(files);

                return;
            }

            document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        });
        byId('msw-description').addEventListener('dragover', (event) => event.preventDefault());
        byId('msw-description').addEventListener('drop', (event) => {
            const files = Array.from(event.dataTransfer.files);
            const point = document.caretRangeFromPoint ? document.caretRangeFromPoint(event.clientX, event.clientY) : null;

            event.preventDefault();

            if (point && byId('msw-description').contains(point.commonAncestorContainer)) {
                state.descriptionRange = point;
            }

            if (files.length) {
                uploadDescriptionImages(files);

                return;
            }

            byId('msw-description').focus();
            document.execCommand('insertText', false, event.dataTransfer.getData('text/plain'));
        });
        byId('msw-short-toggle').addEventListener('click', () => {
            state.shortOpen = ! state.shortOpen;
            refresh();

            if (state.shortOpen) {
                byId('msw-short').focus();
            }
        });
        byId('msw-short').addEventListener('input', changed);
        byId('msw-status').addEventListener('click', () => {
            state.visible = ! state.visible;
            changed();
        });
        byId('msw-new').addEventListener('click', () => {
            state.isNew = ! state.isNew;
            changed();
        });
        document.querySelectorAll('[data-msw-tag]').forEach((button) => button.addEventListener('click', () => {
            const id = Number(button.dataset.mswTag);

            state.tags = state.tags.includes(id) ? state.tags.filter((other) => other !== id) : [...state.tags, id];
            changed();
        }));
        byId('msw-sale-toggle').addEventListener('click', () => {
            state.saleOn = ! state.saleOn;
            changed();

            if (state.saleOn) {
                byId('msw-special-price').focus();
            }
        });
        byId('msw-category').addEventListener('input', (event) => {
            state.query = event.target.value;
            renderCategories();
        });
        byId('msw-extra-toggle').addEventListener('click', () => {
            state.extraOpen = ! state.extraOpen;
            renderExtra();
        });
        byId('msw-pf-change').querySelectorAll('[data-msw-pf-change]').forEach((button) => button.addEventListener('click', () => {
            const sub = state.pendingCategory;

            state.pendingCategory = null;
            byId('msw-pf-change').close();

            if (button.dataset.mswPfChange === 'confirm' && sub) {
                applyCategory(sub);
            }
        }));
        byId('msw-pf-change').addEventListener('close', () => {
            state.pendingCategory = null;
        });

        if (entry.product || entry.copy) {
            loadProduct(entry.product ?? entry.copy);
        }

        renderPhotos();
        renderCategories();
        renderExtra();
        ['input', 'change', 'click'].forEach((name) => document.querySelector('.msw-pf').addEventListener(name, (event) => {
            const node = event.target;
            const keys = [node.closest('[data-msw-key]')?.dataset.mswKey, node.closest('[data-msw-field]')?.dataset.mswField];

            if (node.closest('#msw-images-add, #msw-pf-photo-list')) {
                keys.push('images');
            }

            if (node.closest('#msw-pf-mains, #msw-pf-subs, #msw-pf-extra-groups')) {
                keys.push('category_id', 'extra_category_ids');
            }

            if (node.closest('.msw-pf-editor-wrap')) {
                keys.push('description');
            }

            if (node.closest('#msw-pf-sale')) {
                keys.push('special_price', 'special_price_from', 'special_price_to');
            }

            if (node.closest('#msw-tags')) {
                keys.push('tag_ids');
            }

            keys.filter(Boolean).forEach((key) => delete state.serverErrors[key]);
        }, true));
        byId('msw-draft').addEventListener('click', () => save(true));
        byId('msw-submit').addEventListener('click', () => save(false));
        document.querySelectorAll('[data-msw-save-next]').forEach((button) => button.addEventListener('click', () => save(false, button.dataset.mswSaveNext)));
        window.addEventListener('beforeunload', (event) => {
            if (state.dirty && ! state.leaving) {
                event.preventDefault();
                event.returnValue = '';
            }
        });

        renderVariations();
        renderFields();
        refresh();
        state.dirty = false;
    })();
</script>
