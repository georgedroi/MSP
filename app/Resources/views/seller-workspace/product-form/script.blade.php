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
            children: main.children.map((sub) => ({ id: sub.id, name: sub.name, type: sub.type, family: main.family, mainId: main.id, path: main.name + ' > ' + sub.name })),
        }));
        const subcategories = mains.flatMap((main) => main.children);
        const state = { photos: [], photoMessage: '', main: null, category: null, query: '', extra: [], extraOpen: false, values: {}, errors: {}, tried: false, busy: false, dirty: false, pendingCategory: null };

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

        function changed() {
            state.dirty = true;

            if (state.tried) {
                state.errors = clientErrors();
            }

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
            return null;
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
                main.children.filter((sub) => sub.id !== state.category?.id).forEach((sub) => group.appendChild(pill(sub.name, state.extra.includes(sub.id), () => toggle(sub.id))));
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

            return errors;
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

            const note = byId('msw-images-note');
            const photoProblem = state.photoMessage || state.errors.images || '';

            note.textContent = photoProblem || note.dataset.mswNote;
            note.classList.toggle('is-bad', photoProblem !== '');
        }

        function refresh() {
            byId('msw-name-count').textContent = byId('msw-name').value.length + '/255';
            renderErrors();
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

        if (entry.product) {
            loadProduct(entry.product);
        }

        renderPhotos();
        renderCategories();
        renderExtra();
        refresh();
    })();
</script>
