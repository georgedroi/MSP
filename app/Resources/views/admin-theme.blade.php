<style>
    @font-face { font-family: "Inter"; font-style: normal; font-weight: 100 900; font-display: swap; src: url("{{ asset('themes/shop/manpleasure/fonts/inter-latin.woff2') }}") format("woff2"); }

    :root {
        --msp-ink: #1a1816;
        --msp-black: #0e0d0c;
        --msp-black-2: #171513;
        --msp-black-3: #2a2621;
        --msp-black-hover: #1f1d1a;
        --msp-gold: #c9a24b;
        --msp-gold-hover: #b88f38;
        --msp-gold-text: #7a5a1e;
        --msp-gold-bg: #fbf6ea;
        --msp-gold-line: #ead9ae;
        --msp-wine: #6b1e2a;
        --msp-wine-bg: #f9eef0;
        --msp-wine-line: #e6c7cd;
        --msp-ivory: #f2ece2;
        --msp-ground: #f5f2ec;
        --msp-tile: #f7f4ef;
        --msp-head: #faf8f4;
        --msp-line: #e7e1d6;
        --msp-line-2: #d8d0c2;
        --msp-row-line: #efeae1;
        --msp-muted: #6b645a;
        --msp-soft-text: #4a443b;
        --msp-side-text: #cfc8bc;
        --msp-side-muted: #a39b8e;
        --msp-ok: #1e5631;
        --msp-ok-bg: #e3f1e6;
        --msp-bad: #7d1e2c;
        --msp-bad-bg: #f6e0e3;
        --msp-radius: 12px;
        --msp-font: Inter, system-ui, -apple-system, "Segoe UI", sans-serif;
        --msw-accent: #7a5a1e;
        --msw-accent-rgb: 122 90 30;
        --msw-accent-soft: #fbf6ea;
        --mp-cobalt: #7a5a1e;
        --mp-cobalt-deep: #5e4415;
        --mp-cobalt-wash: #fbf6ea;
        --mp-cobalt-line: #ead9ae;
        --mp-tint: #faf8f4;
        color-scheme: light;
    }

    body, .msw-menu, .msw-main, .mp-admin-shell, .mp-admin-header { font-family: var(--msp-font); }
    body, .mp-admin-shell .mp-admin-content, body:has(> .msw) { background: var(--msp-ground); color: var(--msp-ink); }
    .mp-admin-shell .mp-admin-content { scrollbar-color: var(--msp-line-2) transparent; }
    .mp-admin-header [data-mp-theme-toggle], .mp-admin-header span.icon-dark, .mp-admin-header span.icon-light { display: none; }

    .mp-admin-header, .mp-config-footer { border-color: var(--msp-line); background: #fff; box-shadow: 0 1px 0 rgba(14, 13, 12, .02); color: var(--msp-ink); }
    .mp-environment { border-color: var(--msp-line); color: var(--msp-muted); }
    .mp-header-page, .msp-eyebrow { color: var(--msp-muted); }
    .mp-admin-header [data-action="nav-search"] { border-color: var(--msp-line-2); border-radius: 10px; background: #fff; color: var(--msp-ink); }
    .mp-admin-header .bg-blue-400 { background: var(--msp-black); color: var(--msp-ivory); }
    .mp-admin-header input:focus, .mp-admin-shell a:focus-visible, .mp-admin-shell button:focus-visible, .msw a:focus-visible, .msw button:focus-visible { outline-color: var(--msp-gold); }

    .msw-menu, .msw-menu-list, .msw-menu-foot { background: var(--msp-black); box-shadow: none; color: var(--msp-side-text); }
    .msw-menu-list, .msw-menu-foot { border-color: var(--msp-black-3); scrollbar-color: var(--msp-black-3) transparent; }
    .msw-logo, .msw-logo strong { color: var(--msp-ivory); }
    .msw-menu-search { color: var(--msp-side-muted); }
    .msw-menu-search input { border-color: var(--msp-black-3); background: var(--msp-black-2); color: var(--msp-ivory); }
    .msw-menu-search input::placeholder { color: var(--msp-side-muted); }
    .msw-menu-search input:focus { border-color: var(--msp-gold); }
    .msw-menu summary { margin: 2px 8px; padding-inline-start: 9px; border-radius: 8px; color: var(--msp-side-text); }
    .msw-menu summary:hover { background: var(--msp-black-hover); color: var(--msp-ivory); }
    .msw-menu details:has(a.is-active) > summary { background: var(--msp-black-3); box-shadow: inset 3px 0 0 var(--msp-gold); color: var(--msp-ivory); }
    .msw-menu-links { margin: 0 8px; border-radius: 8px; background: var(--msp-black-2); }
    .msw-menu-list a { color: var(--msp-side-muted); }
    .msw-menu-list a:hover { background: transparent; color: var(--msp-ivory); }
    .msw-menu-list a.is-active { background: transparent; color: var(--msp-gold); font-weight: 600; }
    .msw-menu summary:focus-visible, .msw-menu-list a:focus-visible, .msw-menu-search-shortcut:focus-visible { outline-color: var(--msp-gold); }
    .msw-menu-toggle { background: var(--msp-black-3); color: var(--msp-ivory); box-shadow: 0 0 0 1px var(--msp-black), 0 2px 12px rgba(0, 0, 0, .3); }
    .msw-menu-foot { color: var(--msp-side-text); }
    @media (min-width: 1024px) {
        html.msw-collapsed .msw-menu summary { margin-inline: 5px; padding: 0; }
        html.msw-collapsed .msw-menu-links { margin: 0; }
        html.msw-collapsed .msw-menu-search-shortcut { color: var(--msp-side-text); }
        html.msw-collapsed .msw-menu details.is-fly > summary, html.msw-collapsed .msw-menu details:has(a.is-active) > summary { background: var(--msp-black-3); color: var(--msp-ivory); }
        html.msw-collapsed .msw-menu details.is-fly .msw-menu-links { background: var(--msp-black-2); box-shadow: 0 0 0 1px var(--msp-black-3), 4px 2px 16px rgba(0, 0, 0, .3); }
    }

    .msw-rail { background: #fff; box-shadow: -1px 0 0 var(--msp-line); }
    .msw-rail a, .msw-rail button { border: 1px solid var(--msp-line); background: #fff; color: var(--msp-ink); }
    .msw-rail a:hover, .msw-rail button:hover { border-color: var(--msp-gold); color: var(--msp-gold-text); }
    .msw-rail a.msw-rail-whatsapp { border-color: #bfe6cf; background: #e7f8ee; color: #0e6b5e; }
    .msw-rail form button { border-color: transparent; color: var(--msp-muted); }

    .mp-admin-content .box-shadow, .msp-panel, .msp-todo-panel, .msp-order-card, .msp-media-panel { border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; box-shadow: 0 1px 2px rgba(14, 13, 12, .04); color: var(--msp-ink); }
    .msp-todo-panel { background: #fff; }
    .mp-admin-content .text-gray-800, .mp-admin-content .text-gray-900 { color: var(--msp-ink); }
    .mp-admin-content .text-gray-600 { color: var(--msp-muted); }
    .mp-admin-content .text-xl.font-bold, .msp-page-header h1 { color: var(--msp-ink); font-weight: 700; letter-spacing: -.01em; }
    .mp-admin-content .border-gray-200, .mp-admin-content .border-gray-300 { border-color: var(--msp-line); }
    .mp-admin-content .bg-gray-50, .mp-admin-content .hover\:bg-gray-50:hover { background-color: var(--msp-head); }
    .mp-admin-content .bg-gray-100 { background-color: var(--msp-tile); }

    .primary-button, .mp-admin-content .primary-button, .msw-primary, .msw-button.msw-primary, [data-msw-page="fees"] .msw-primary { border: 1px solid var(--msp-black); border-radius: 10px; background: var(--msp-black); box-shadow: none; color: var(--msp-ivory); }
    .primary-button:hover, .mp-admin-content .primary-button:hover, .msw-primary:hover:not(:disabled), .msw-button.msw-primary:hover:not(:disabled) { border-color: var(--msp-black-3); background: var(--msp-black-3); color: var(--msp-ivory); opacity: 1; }
    .secondary-button, .msw-button { border: 1px solid var(--msp-line-2); border-radius: 10px; background: #fff; box-shadow: none; color: var(--msp-ink); }
    .secondary-button:hover, .msw-button:hover:not(:disabled) { border-color: var(--msp-gold); background: #fff; color: var(--msp-gold-text); }
    .mp-admin-content .text-blue-600, .mp-admin-content .hover\:text-blue-600:hover, .mp-admin-content .text-blue-500, .mp-admin-content .text-sky-600 { color: var(--msp-gold-text); }
    .mp-admin-content .border-blue-600 { border-color: var(--msp-gold); }
    .mp-admin-content .bg-blue-600 { background-color: var(--msp-black); }
    .peer:checked ~ .peer-checked\:bg-blue-600 { background-color: var(--msp-gold); }
    .peer:checked ~ .peer-checked\:text-blue-600 { color: var(--msp-ink); }
    .mp-admin-content input:focus, .mp-admin-content select:focus, .mp-admin-content textarea:focus { border-color: var(--msp-gold); box-shadow: 0 0 0 3px rgba(201, 162, 75, .22); }

    .mp-admin-content :is(.label-pending, .label-pending_payment, .label-processing, .label-completed, .label-active, .label-closed, .label-canceled, .label-fraud, .label-info) { padding: 2px 10px; border-radius: 999px; font-size: 12px; }
    .mp-admin-content :is(.label-pending, .label-pending_payment) { background: #fbefd5; color: #7a4e00; }
    .mp-admin-content .label-processing { background: #e3ecf7; color: #1f4a7a; }
    .mp-admin-content :is(.label-completed, .label-active) { background: var(--msp-ok-bg); color: var(--msp-ok); }
    .mp-admin-content .label-closed { background: #efeae1; color: var(--msp-soft-text); }
    .mp-admin-content :is(.label-canceled, .label-fraud) { background: var(--msp-bad-bg); color: var(--msp-bad); }
    .mp-admin-content .label-info { background: #f4f1ec; color: #5e574d; }

    .msp-kpi, .msp-task-group, .msp-status-tabs, .msp-order-list-head { border-color: var(--msp-line); background: #fff; color: var(--msp-ink); }
    .msp-kpi-icon, .msp-order-card__avatar { background: var(--msp-gold-bg); color: var(--msp-gold-text); }
    .msp-status-tabs a.is-active { background: var(--msp-black); color: var(--msp-ivory); }
    .msp-grid-head, .msp-recent-orders th { background: var(--msp-head); color: var(--msp-muted); }

    .msw { --msw-edge: var(--msp-line); --msw-shine: none; --msw-raise: 0 1px 2px rgba(14, 13, 12, .04); --msw-raise-sm: none; --msw-raise-hover: 0 2px 8px rgba(14, 13, 12, .08); }
    body:has(> .msw) { scrollbar-color: var(--msp-line-2) transparent; }
    .msw-main-hero { background: none; }
    .msw h1, .msw-h1-strong, .msw-hero-title, .msw-title, .msw-set-title { color: var(--msp-ink) !important; font-family: var(--msp-font); font-weight: 700 !important; letter-spacing: -.01em; text-shadow: none; }
    .msw-crumb { color: var(--msp-muted); }
    .msw-crumb strong { color: var(--msp-ink); }

    .msw-card, .msw-order-head, .msw-order-row, .msw-table, [data-msw-page="fees"] .msw-card, .msw-modal { border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; box-shadow: 0 1px 2px rgba(14, 13, 12, .04); color: var(--msp-ink); }
    .msw-card .msw-table { border: 0; box-shadow: none; }
    .msw-top .msw-profile { border-color: var(--msp-line); background: #fff; }
    .msw-card h2, .msw-add-card h2, .msw-modal-title, .msw-date > b, .msw-calendar-head strong { color: var(--msp-ink); }
    .msw-blue, .msw-more > button, .msw-batch-link, .msw-add-more, .msw-clock, .msw-copy.is-copied, .msw-table td a { color: var(--msp-gold-text); }

    .msw-tile, .msw-tile-big, .msw-task, .msw-set, .msw-subtabs a, .msw-outline { border: 1px solid var(--msp-line); border-radius: 10px; background: var(--msp-tile); box-shadow: none; color: var(--msp-ink); }
    .msw-tile span, .msw-tile-big span, .msw-outline span, .msw-set b, .msw-tile strong, .msw-outline strong, .msw-task b, .msw-task b .msw-icon { color: var(--msp-ink); }
    .msw-tile-big strong { color: var(--msp-ink); }
    .msw-tile .msw-change, .msw-task small, .msw-set small { color: var(--msp-muted); }
    .msw-task > .msw-icon { color: var(--msp-gold-text); }
    a.msw-tile:hover, a.msw-task:hover, .msw-outline:hover, .msw-subtabs a:hover { border-color: var(--msp-gold); }
    .msw-tile[data-field$=".range-sales"] { border-color: var(--msp-gold-line); background: var(--msp-gold-bg); }
    .msw-tile[data-field$=".range-sales"] .msw-change { color: var(--msp-gold-text); }
    a.msw-tile.is-active, .msw-subtabs a.is-active, .msw-outline.is-active { outline-color: var(--msp-gold); border-color: var(--msp-gold); background: var(--msp-gold-bg); color: var(--msp-gold-text); }
    .msw-change.is-up { color: #2e6b3f; }
    .msw-change.is-down, .msw-rank-row strong.is-down { color: var(--msp-bad); }

    .msw-task-groups h3 { color: var(--msp-ink); }
    .msw-task-line { color: var(--msp-soft-text); }
    .msw-task-line b { min-width: 28px; justify-content: center; padding: 0 6px; border: 1px solid var(--msp-line); border-radius: 8px; background: var(--msp-tile); font-size: 12px; color: var(--msp-ink); }
    .msw-task-line:hover { color: var(--msp-gold-text); }
    @media (min-width: 1024px) {
        .msw-task-groups > div + div { padding-inline-start: 24px; border-inline-start: 1px solid var(--msp-line); }
    }

    .msw-tabs a { color: var(--msp-muted); }
    .msw-tabs a.is-active { color: var(--msp-ink); }
    .msw-tabs a.is-active::after { background: var(--msp-gold); box-shadow: none; }
    .msw-tabs sup { background: var(--msp-gold); color: var(--msp-black); }
    .msw-tabs-sm { border-color: var(--msp-line); }
    .msw-chip { border: 1px solid var(--msp-line-2); background: #fff; box-shadow: none; color: var(--msp-ink); }
    .msw-chip.is-active { border-color: var(--msp-black); background: var(--msp-black); color: var(--msp-ivory); }

    .msw-field, [data-msw-page="fees"] .msw-field, .msw-money, .msw-alert-input, .msw-stock-table input, .msw-batch-date, .msw-date-select > button, .msw-date-range > button, .msw-add-input, .msw-add-textarea, .msw-var-fields, .msw-tag-name input { border-color: var(--msp-line-2); border-radius: 8px; background: #fff; box-shadow: none; color: var(--msp-ink); }
    .msw-field > span { background: var(--msp-head); color: var(--msp-muted); }
    .msw-field input, .msw-field select, .msw-money input, .msw-add-input input, .msw-add-input select, .msw-var-fields input { color: var(--msp-ink); color-scheme: light; }
    .msw-money:focus-within, .msw-add-input:focus-within, .msw-stock-table input:focus, .msw-date-range > button:focus-visible, .msw-date-range > button.is-active, .msw-tag-name input:focus, .msw-field:focus-within { border-color: var(--msp-gold); outline: none; box-shadow: 0 0 0 3px rgba(201, 162, 75, .22); }
    .msw-money span, .msw-add-input small, .msw-add-input > span, .msw-date-select > button .is-empty, .msw-date-range > button span.is-empty, .msw-date-range > button i, .msw-tag-name input::placeholder { color: var(--msp-muted); }
    .msw-tag-name input[aria-invalid] { border-color: var(--msp-bad); }
    .msw-tag-flash { border: 1px solid #c4e2cc; background: var(--msp-ok-bg); color: var(--msp-ok); }
    .msw-tag-flash.is-error { border-color: var(--msp-wine-line); background: var(--msp-bad-bg); color: var(--msp-bad); }
    .msw-tag-error { color: var(--msp-bad); }
    .msw-button.msw-tag-danger { border-color: var(--msp-wine-line); background: var(--msp-wine-bg); color: var(--msp-wine); }
    .msw-add-tag:has(input:checked) { border-color: var(--msp-gold); background: var(--msp-gold-bg); color: var(--msp-gold-text); }
    .msw-add-tag input, .msw input[type="checkbox"] { accent-color: var(--msp-black); }

    .msw-table th, .msw-table-soft th, [data-msw-page="fees"] .msw-table th, .msw-modal-table > thead > tr > th, .msw-stock-table th, .msw-add-table th, .msw-var-table th { border-color: var(--msp-line); background: var(--msp-head); box-shadow: none; color: var(--msp-muted); font-weight: 600; }
    .msw-table td, .msw-var-table td { border-color: var(--msp-row-line); }
    .msw-table tbody tr:hover { background: var(--msp-head); }
    .msw-table small, .msw-order-row small, .msw-rank-row small, .msw-bar small, .msw-alert-hint, .msw-add-note, .msw-product-info, .msw-was, .msw-copy, .msw-return small { color: var(--msp-muted); }
    .msw-pill, .msw-tag { border: 1px solid var(--msp-line); background: var(--msp-tile); color: var(--msp-soft-text); }
    .msw-note { border: 1px solid var(--msp-gold-line); background: var(--msp-gold-bg); box-shadow: none; color: var(--msp-soft-text); }
    .msw-pager a { border-color: var(--msp-line-2); color: var(--msp-ink); }
    .msw-pager strong { background: var(--msp-black); color: var(--msp-ivory); }
    .msw-empty { color: var(--msp-muted); }

    .msw-bar i { background: var(--msp-gold); box-shadow: none; }
    .msw-bars, .msw-rank-row { border-color: var(--msp-line); }
    .msw-rank-row > strong { color: var(--msp-ink); }
    .msw-switch.is-on, .msw-switch-field input:checked + .msw-switch { background: var(--msp-black); }
    .msw-preorder { background: var(--msp-gold-bg); color: var(--msp-gold-text); }
    .msw-set > span, .msw-avatar { border: 1px solid var(--msp-gold-line); background: var(--msp-gold-bg); color: var(--msp-gold-text); }
    .msw-profile-tools a { background: var(--msp-tile); color: var(--msp-ink); }
    .msw-more-menu, .msw-date, .msw-date-options, .msw-calendar, .msw-add-list { border: 1px solid var(--msp-line); background: #fff; box-shadow: 0 16px 40px -12px rgba(14, 13, 12, .25); color: var(--msp-ink); }
    .msw-calendar-grid button.is-range { background: var(--msp-gold-bg); }
    .msw-calendar-grid button.is-picked { background: var(--msp-black); color: var(--msp-ivory); }
    .msw-modal::backdrop { background: rgba(14, 13, 12, .55); }
    .msw-add-bar i { background: var(--msp-gold); }

    .msw-top .msp-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .msw-top .msp-tile { padding: 14px; }
    .msw-top .msp-tile__count { font-size: 24px; }
    .msp-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-top: 14px; }
    .msp-tile { display: flex; flex-direction: column; gap: 6px; min-height: 44px; padding: 16px; border: 1px solid var(--msp-line); border-radius: 10px; background: var(--msp-tile); color: var(--msp-ink); text-decoration: none; transition: border-color .15s, transform .15s; }
    .msp-tile:hover { border-color: var(--msp-gold); transform: translateY(-1px); }
    .msp-tile:focus-visible { outline: 3px solid rgba(201, 162, 75, .5); outline-offset: 2px; }
    .msp-tile__count { font-size: 28px; font-weight: 700; line-height: 1; }
    .msp-tile__label { font-size: 14px; font-weight: 600; }
    .msp-tile__action { font-size: 13px; color: #5e574d; }
    .msp-tile--gold { border-color: var(--msp-gold-line); background: var(--msp-gold-bg); }
    .msp-tile--gold .msp-tile__action { color: var(--msp-gold-text); }
    .msp-tile--wine { border-color: var(--msp-wine-line); background: var(--msp-wine-bg); }
    .msp-tile--wine .msp-tile__action { color: var(--msp-wine); }
    .msp-tile--clear { background: #fff; }
    .msp-tile--clear .msp-tile__count { color: #2e6b3f; }

    .msp-ship-toolbar { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
    .msp-ship-toolbar .msw-button { min-height: 44px; padding-inline: 18px; font-weight: 600; }
    .msp-ship-gold { border-color: var(--msp-gold); background: var(--msp-gold); color: var(--msp-black); }
    .msp-ship-gold:hover:not(:disabled) { border-color: var(--msp-gold-hover); background: var(--msp-gold-hover); color: var(--msp-black); }
    .msp-ship-table table { min-width: 760px; }
    .msp-ship-table td { vertical-align: middle; }
    .msp-ship-table .msp-ship-check { width: 40px; }
    .msp-ship-table input[type="checkbox"] { width: 20px; height: 20px; }
    .msp-awb { width: 100%; min-width: 160px; height: 44px; padding: 0 10px; border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; color: var(--msp-ink); font: inherit; font-size: 14px; text-transform: uppercase; }
    .msp-awb::placeholder { color: var(--msp-muted); text-transform: none; }
    .msp-awb:focus { border-color: var(--msp-gold); outline: none; box-shadow: 0 0 0 3px rgba(201, 162, 75, .22); }
    .msp-ep-connect { align-items: flex-end; }
    .msp-ep-credit { margin: 8px 0 0; color: var(--msp-muted); font-size: 13px; }
    .msp-ep-credit strong { color: var(--msp-ink); font-size: 15px; }
    .msp-parcels .msw-card-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
    .msp-parcels-refresh .msw-button { min-height: 40px; }
    .msp-parcel-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin: 12px 0 4px; }
    .msp-parcel-tabs a { display: inline-flex; align-items: center; min-height: 40px; padding: 0 14px; border: 1px solid var(--msp-line-2); border-radius: 999px; color: var(--msp-ink); font-size: 13px; font-weight: 600; text-decoration: none; }
    .msp-parcel-tabs a[aria-current="page"] { border-color: var(--msp-black); background: var(--msp-black); color: #fff; }
    .msp-parcel-anchor { display: block; scroll-margin-top: 80px; }
    .msp-parcel-cancel { align-items: flex-end; }
    .msp-parcel-cancel .msp-ep-field { flex: 1 1 280px; }
    .msp-parcel-cancel .msp-awb { width: 100%; text-transform: none; }
    .msp-parcel-cancel-button { border-color: var(--msp-wine-line); color: var(--msp-bad); }
    .msp-parcel-status { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--msp-row-line); font-size: 12px; font-weight: 600; white-space: nowrap; }
    .msp-parcel-status.is-5 { background: var(--msp-ok-bg); color: var(--msp-ok); }
    .msp-parcel-status.is-0, .msp-parcel-status.is-6 { background: var(--msp-bad-bg); color: var(--msp-bad); }
    .msp-parcel-track { margin-top: 6px; font-size: 12px; }
    .msp-parcel-track summary { cursor: pointer; color: var(--msp-ink); }
    .msp-parcel-track ol { margin: 6px 0 0; padding-inline-start: 18px; }
    .msp-parcel-track li { margin-bottom: 4px; }
    .msp-parcel-track li small, .msp-parcel-track summary small { display: block; color: var(--msp-muted); }
    .msp-parcel-kind { color: var(--msp-gold-text) !important; font-weight: 600; }
    .msp-parcel-menu { display: grid; gap: 6px; width: max-content; min-width: 150px; }
    .msp-parcel-menu .msw-button { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 40px; }
    .msp-parcel-menu .msw-more > button { width: 100%; min-height: 40px; margin: 0; padding: 0 14px; justify-content: center; gap: 6px; border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; color: var(--msp-ink); font-size: 13px; }
    .msp-parcel-menu svg { width: 18px; height: 18px; flex: none; }
    .msp-parcel-menu .msw-more-menu { width: 230px; max-width: calc(100vw - 16px); }
    .msw .msp-parcel-menu .msw-more-menu a, .msp-parcel-menu .msw-more-menu span { display: flex; align-items: center; gap: 10px; min-height: 40px; padding: 0 16px; color: var(--msp-ink); font-size: 14px; }
    .msp-parcel-menu .msw-more-menu span { color: var(--msp-muted); opacity: .6; cursor: not-allowed; }
    .msp-parcel-facts { display: grid; gap: 10px; margin: 0 0 12px; }
    .msp-parcel-facts dt { color: var(--msp-muted); font-size: 12px; font-weight: 600; }
    .msp-parcel-facts dd { margin: 2px 0 0; overflow-wrap: anywhere; }
    .msp-parcel-facts small { display: block; color: var(--msp-muted); font-size: 13px; }
    .msp-parcel-action form { display: grid; gap: 12px; max-width: 560px; margin-top: 12px; }
    .msp-plain { text-transform: none; }
    .msp-parcel-text { height: auto; padding: 10px; }
    .msp-parcel-map { display: inline-flex; align-items: center; min-height: 32px; margin-top: -8px; color: var(--msp-gold-text); font-size: 13px; text-decoration: underline; }
    .msp-parcel-price, .msp-parcel-vehicles label { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 48px; margin: 0; padding: 0 14px; border: 1px solid var(--msp-line-2); border-radius: 8px; }
    .msp-parcel-vehicles { display: grid; gap: 8px; margin: 0; padding: 0; border: 0; }
    .msp-parcel-vehicles legend { margin-bottom: 6px; color: var(--msp-muted); font-size: 12px; font-weight: 600; }
    .msp-parcel-vehicles label { cursor: pointer; }
    .msp-parcel-vehicles label:has(input:checked) { border-color: var(--msp-gold); background: var(--msp-gold-bg); }
    .msp-parcel-vehicles label span { flex: 1; }
    .msp-parcel-check { display: flex; align-items: flex-start; gap: 10px; }
    .msp-parcel-check input { width: 20px; height: 20px; flex: none; }
    .msp-parcel-report { max-width: 560px; margin: 12px 0 0; padding: 14px; border: 1px solid var(--msp-line); border-radius: 8px; background: var(--msp-head); font: inherit; white-space: pre-wrap; overflow-wrap: anywhere; }
    .msp-parcel-pager { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
    .msp-parcel-pager .msw-button { min-height: 44px; }
    .msp-ep-field { display: grid; gap: 4px; color: var(--msp-muted); font-size: 12px; font-weight: 600; }
    .msp-ep-select { min-width: 200px; height: 44px; padding: 0 10px; border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; color: var(--msp-ink); font: inherit; font-size: 14px; }
    .msp-ep-select:focus { border-color: var(--msp-gold); outline: none; box-shadow: 0 0 0 3px rgba(201, 162, 75, .22); }
    .msp-tng-amount { display: block; font-size: 18px; font-variant-numeric: tabular-nums; letter-spacing: .01em; }
    .msp-tng-reported td { background: #f2f8f3; }
    .msp-tng-reported .msp-ship-paid { margin-top: 6px; white-space: normal; }
    .msp-tng-text { display: block; max-width: 360px; margin-top: 4px; overflow-wrap: anywhere; }
    .msp-tng-notes { display: grid; gap: 10px; margin: 12px 0 0; padding: 0; list-style: none; }
    .msp-tng-notes li { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 12px; border: 1px solid var(--msp-line-2); border-radius: 10px; }
    .msp-tng-note-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .msp-tng-note-actions .msw-button { min-height: 44px; }
    .msp-tng-key { display: grid; gap: 4px; margin: 12px 0; padding: 12px; border: 1px dashed var(--msp-gold); border-radius: 10px; }
    .msp-tng-key dt { color: var(--msp-muted); font-size: 12px; font-weight: 600; }
    .msp-tng-key code { overflow-wrap: anywhere; user-select: all; }
    .msp-ship-paid { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--msp-ok-bg); color: var(--msp-ok); font-size: 12px; font-weight: 600; white-space: nowrap; }
    .msp-ship-count { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 28px; padding: 0 8px; border-radius: 999px; background: var(--msp-gold); color: var(--msp-black); font-size: 13px; font-weight: 700; }
    .msp-ship-flash { margin: 12px 0 0; padding: 10px 14px; border: 1px solid #c4e2cc; border-radius: 10px; background: var(--msp-ok-bg); color: var(--msp-ok); }
    .msp-ship-flash.is-warning { border-color: #ecd8a4; background: #fbefd5; color: #7a4e00; }
    .msp-ship-flash.is-error { border-color: var(--msp-wine-line); background: var(--msp-bad-bg); color: var(--msp-bad); }
    .msp-ship-flash ul { margin: 6px 0 0; padding-inline-start: 18px; }

    @media (max-width: 639px) {
        .msp-ship-table table, .msp-ship-table tbody, .msp-ship-table tr, .msp-ship-table td { display: block; width: 100%; min-width: 0; }
        .msp-ship-table thead { display: none; }
        .msp-ship-table tr { position: relative; padding: 12px 0; border-top: 1px solid var(--msp-row-line); }
        .msp-ship-table td { padding: 4px 0; border: 0; }
        .msp-ship-table td[data-label]::before { content: attr(data-label); display: block; margin-bottom: 2px; color: var(--msp-muted); font-size: 12px; font-weight: 600; }
        .msp-ship-table td.msp-ship-check { position: absolute; top: 12px; right: 0; width: 44px; padding: 0; text-align: right; }
        .msp-ship-table tbody tr:hover { background: transparent; }
        .msp-ship-toolbar .msw-button { flex: 1 1 100%; justify-content: center; }
        .msp-ep-field, .msp-ep-select { width: 100%; }
    }

    @media (max-width: 1023px) {
        .msw-menu, .msw-rail { box-shadow: none; }
        .msw-rail { border-top: 1px solid var(--msp-line); }
        .msw-menu-list a.is-active { margin-inline: 0; padding-inline: 12px; }
        .msw-menu-links { margin: 0; background: transparent; }
        .msw-stock-table thead tr { background: var(--msp-head); }
    }
</style>
