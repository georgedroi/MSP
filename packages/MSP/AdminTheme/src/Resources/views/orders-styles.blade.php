<style>
    .msp-orders { display: flex; flex-direction: column; gap: 18px; max-width: 1240px; color: var(--msp-ink); font-family: var(--msp-font); }
    .msp-orders-title { margin: 0; font-size: 26px; font-weight: 700; line-height: 1.2; }
    .msp-orders-sub { margin: 4px 0 0; color: var(--msp-muted); font-size: 13px; }
    .msp-orders-tabs { display: flex; gap: 4px; overflow-x: auto; border-bottom: 1px solid var(--msp-line); scrollbar-width: thin; }
    .msp-orders-tabs a { display: inline-flex; flex: none; align-items: center; gap: 8px; min-height: 44px; padding: 0 14px; border-bottom: 2px solid transparent; color: var(--msp-soft-text); font-size: 14px; text-decoration: none; white-space: nowrap; }
    .msp-orders-tabs a:hover { color: var(--msp-ink); }
    .msp-orders-tabs a.is-on { border-bottom-color: var(--msp-gold); color: var(--msp-ink); font-weight: 600; }
    .msp-orders-count { display: grid; place-items: center; min-width: 22px; height: 22px; padding: 0 7px; border-radius: 999px; background: var(--msp-tile); color: var(--msp-soft-text); font-size: 12px; font-weight: 700; }
    .msp-orders-tabs a.is-on .msp-orders-count { background: var(--msp-gold); color: var(--msp-black); }
    .msp-orders-card { overflow: hidden; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; }
    .msp-orders-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--msp-line); }
    .msp-orders-filters select, .msp-orders-search { min-height: 44px; border: 1px solid var(--msp-line); border-radius: 10px; background: var(--msp-head); color: var(--msp-ink); font: inherit; }
    .msp-orders-filters select { padding: 0 12px; }
    .msp-orders-search { display: flex; flex: 1 1 260px; align-items: center; gap: 8px; padding: 0 12px; color: var(--msp-muted); }
    .msp-orders-search input { flex: 1; min-width: 0; height: 42px; border: 0; outline: 0; background: transparent; color: var(--msp-ink); font: inherit; }
    .msp-orders-search:focus-within, .msp-orders-filters select:focus { border-color: var(--msp-gold); outline: 0; }
    .msp-orders-reset { color: var(--msp-gold-text); font-size: 13px; font-weight: 600; }
    .msp-orders-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 0 14px; border: 1px solid var(--msp-black); border-radius: 10px; background: var(--msp-black); color: var(--msp-ivory); font: inherit; font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    .msp-orders-btn.is-light { border-color: var(--msp-line-2); background: #fff; color: var(--msp-ink); }
    .msp-orders-btn.is-gold { border-color: var(--msp-gold); background: var(--msp-gold); color: var(--msp-black); }
    .msp-orders-btn.is-ghost { border-color: transparent; background: transparent; color: var(--msp-ivory); }
    .msp-orders-btn:focus-visible, .msp-orders a:focus-visible, .msp-orders input:focus-visible { outline: 2px solid var(--msp-gold); outline-offset: 2px; }
    .msp-orders-bulkbar { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 10px 16px; background: var(--msp-black); color: var(--msp-ivory); }
    .msp-orders-bulkbar[hidden] { display: none; }
    .msp-orders-spacer { flex: 1; }
    .msp-orders-table-wrap { overflow-x: auto; }
    .msp-orders-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .msp-orders-table th { padding: 10px 12px; background: var(--msp-head); color: var(--msp-muted); font-size: 12px; font-weight: 600; text-align: left; white-space: nowrap; }
    .msp-orders-table td { padding: 12px; border-top: 1px solid var(--msp-row-line); vertical-align: middle; }
    .msp-orders-table td small { display: block; margin-top: 2px; color: var(--msp-muted); font-size: 12px; }
    .msp-orders-table tr.is-picked { background: var(--msp-gold-bg); }
    .msp-orders-check { width: 44px; }
    .msp-orders-check input { width: 20px; height: 20px; accent-color: var(--msp-gold); }
    .msp-orders-no { color: var(--msp-ink); font-weight: 600; text-decoration: none; }
    a.msp-orders-no:hover { color: var(--msp-gold-text); }
    .msp-orders-total { font-weight: 600; white-space: nowrap; }
    .msp-orders-action { text-align: right; }
    .msp-orders-pill { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--msp-row-line); color: var(--msp-soft-text); font-size: 12px; font-weight: 600; white-space: nowrap; }
    .msp-orders-pill.is-gold { background: var(--msp-gold-bg); color: var(--msp-gold-text); }
    .msp-orders-pill.is-wine { background: var(--msp-bad-bg); color: var(--msp-bad); }
    .msp-orders-pill.is-ok { background: var(--msp-ok-bg); color: var(--msp-ok); }
    .msp-orders-c-status .msp-orders-pill, .msp-op-head h1 .msp-orders-pill { background: #111; color: #fff; }
    .msp-orders-c-status .msp-orders-pill.is-gold, .msp-op-head h1 .msp-orders-pill.is-gold { color: #f2c94c; }
    .msp-orders-c-status .msp-orders-pill.is-wine, .msp-op-head h1 .msp-orders-pill.is-wine { color: #ff8f8f; }
    .msp-orders-c-status .msp-orders-pill.is-ok, .msp-op-head h1 .msp-orders-pill.is-ok { color: #6ee7a0; }
    .msp-orders-c-status .msp-orders-pill[data-unpaid-age], .msp-op-head h1 .msp-orders-pill[data-unpaid-age] { color: #ff2020; }
    .msp-orders-c-status .msp-orders-pill[data-stage="confirmed"], .msp-orders-c-status .msp-orders-pill[data-stage="packing"], .msp-orders-c-status .msp-orders-pill[data-stage="ready_to_ship"], .msp-op-head h1 .msp-orders-pill[data-stage="confirmed"], .msp-op-head h1 .msp-orders-pill[data-stage="packing"], .msp-op-head h1 .msp-orders-pill[data-stage="ready_to_ship"] { color: #39ff14; }
    .msp-orders-more-menu button[disabled] { color: var(--msp-muted); cursor: not-allowed; background: none; }
    .msp-orders-item:has(details[data-msp-more][open]) { position: relative; z-index: 5; overflow: visible; }
    .msp-orders-item:has(details[data-msp-more][open]) .msp-orders-item-head { border-radius: calc(var(--msp-radius) - 1px) calc(var(--msp-radius) - 1px) 0 0; }
    .msp-orders-more { position: relative; }
    .msp-orders-more > summary { list-style: none; cursor: pointer; }
    .msp-orders-more > summary::-webkit-details-marker { display: none; }
    .msp-orders-more > summary::after { content: "▾"; margin-left: 6px; font-size: 11px; }
    .msp-orders-more-menu { position: absolute; right: 0; top: calc(100% + 4px); z-index: 20; display: flex; flex-direction: column; min-width: 200px; padding: 6px; border: 1px solid var(--msp-line); border-radius: 10px; background: #fff; box-shadow: 0 8px 24px rgba(0, 0, 0, .12); }
    .msp-orders-more-menu a, .msp-orders-more-menu button { display: block; width: 100%; min-height: 40px; padding: 10px 12px; border: 0; border-radius: 6px; background: none; color: var(--msp-ink); font: inherit; font-size: 14px; text-align: left; text-decoration: none; cursor: pointer; }
    .msp-orders-more-menu a:hover, .msp-orders-more-menu button:hover { background: var(--msp-row-line); }
    .msp-refund-due { display: inline-block; align-self: flex-start; padding: 2px 8px; border-radius: 999px; background: var(--msp-bad); color: #fff; font-size: 12px; font-weight: 700; line-height: 18px; }
    .msp-orders-tabs .msp-refund-due { align-self: center; margin-left: 4px; }
    .msp-refund-done { overflow-wrap: anywhere; }
    .msp-refund-title { color: var(--msp-bad); }
    .msp-refund-menu { width: 270px; gap: 10px; padding: 14px; }
    .msp-refund-card { display: flex; flex-direction: column; gap: 10px; max-width: 360px; }
    .msp-refund-help { margin: 0; color: var(--msp-soft-text); font-size: 13px; line-height: 1.4; white-space: normal; }
    .msp-refund-field span { display: block; margin-bottom: 4px; }
    .msp-refund-field { display: block; color: var(--msp-soft-text); font-size: 12px; text-align: left; }
    .msp-refund-field input { box-sizing: border-box; width: 100%; height: 44px; padding: 0 10px; border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; color: var(--msp-ink); font: inherit; font-size: 14px; }
    .msp-orders-more-menu.msp-refund-menu [data-refund-save] { background: var(--msp-black); color: #fff; text-align: center; }
    .msp-orders-more-menu .is-danger { color: var(--msp-bad); }
    .msp-orders-empty { padding: 28px 12px; color: var(--msp-muted); text-align: center; }
    .msp-orders-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 16px; border-top: 1px solid var(--msp-line); color: var(--msp-muted); font-size: 13px; }
    .msp-orders-pages { display: flex; gap: 6px; }
    .msp-orders-pages a { display: grid; place-items: center; width: 44px; height: 44px; border: 1px solid var(--msp-line); border-radius: 10px; color: var(--msp-ink); font-size: 18px; text-decoration: none; }
    .msp-orders-pages a[aria-disabled="true"] { opacity: .4; pointer-events: none; }
    @media (max-width: 760px) {
        .msp-orders-table thead { display: none; }
        .msp-orders-table, .msp-orders-table tbody { display: block; }
        .msp-orders-table tr { display: grid; grid-template-columns: auto auto 1fr auto; align-items: center; gap: 4px 12px; padding: 14px 16px; border-top: 1px solid var(--msp-row-line); }
        .msp-orders-table td { padding: 0; border: 0; }
        .msp-orders-table td.msp-orders-check { grid-column: 1; grid-row: 1 / span 4; align-self: start; width: auto; }
        .msp-orders-table td.msp-orders-action { grid-column: 4; grid-row: 1 / span 4; }
        .msp-orders-table td.msp-orders-empty { grid-column: 1 / -1; }
        .msp-orders-table td small { display: inline; margin: 0 0 0 6px; }
        .msp-orders-filters > label:not(.msp-orders-search) { flex: 1 1 140px; }
        .msp-orders-filters select { width: 100%; }
    }
    .msp-orders-title-panel { display: flex; flex-direction: column; gap: 10px; }
    .msp-orders-crumbs { display: flex; align-items: center; gap: 8px; color: var(--msp-muted); font-size: 13px; }
    .msp-orders-crumbs a { color: var(--msp-muted); text-decoration: none; }
    .msp-orders-crumbs a:hover { color: var(--msp-gold-text); }
    .msp-orders-crumbs [aria-current] { color: var(--msp-ink); }
    .msp-orders-title-area { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; }
    .msp-orders-title-area .msp-orders-title { flex: 1 1 auto; }
    .msp-orders-action-area { display: flex; flex-wrap: wrap; align-items: stretch; gap: 8px; }
    .msp-orders-kpi { display: flex; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; }
    .msp-orders-kpi-box { display: flex; flex-direction: column; justify-content: center; gap: 2px; min-width: 96px; min-height: 52px; padding: 8px 14px; color: var(--msp-ink); text-decoration: none; }
    .msp-orders-kpi-box + .msp-orders-kpi-box { border-left: 1px solid var(--msp-line); }
    .msp-orders-kpi-box:hover .msp-orders-kpi-label { color: var(--msp-gold-text); }
    .msp-orders-kpi-label { color: var(--msp-muted); font-size: 12px; white-space: nowrap; }
    .msp-orders-kpi-value { font-size: 16px; font-weight: 700; }
    .msp-orders-kpi-value.is-bad { color: var(--msp-bad); }
    .msp-orders-kpi-value.is-warn { color: var(--msp-gold-text); }
    .msp-orders-kpi-note { align-items: center; max-width: 300px; padding: 8px 12px; color: var(--msp-muted); font-size: 12px; line-height: 1.4; }
    .msp-orders-notice { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border: 1px solid var(--msp-gold); border-radius: var(--msp-radius); background: var(--msp-gold-bg); font-size: 14px; }
    .msp-orders-notice[hidden] { display: none; }
    .msp-orders-notice > span:nth-child(2) { flex: 1; }
    .msp-orders-notice a { color: var(--msp-gold-text); font-weight: 700; }
    .msp-orders-notice-icon { display: grid; flex: none; place-items: center; width: 20px; height: 20px; border-radius: 50%; background: var(--msp-gold); color: var(--msp-black); font-size: 12px; font-weight: 700; }
    .msp-orders-notice-close { display: grid; place-items: center; width: 44px; height: 44px; margin: -10px -10px -10px 0; border: 0; background: transparent; color: var(--msp-muted); font-size: 20px; cursor: pointer; }
    .msp-orders-tabs { background: #fff; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); padding: 0 8px; }
    .msp-orders-tabs a { position: relative; }
    .msp-orders-tabs .msp-orders-count { background: var(--msp-bad); color: #fff; min-width: 18px; height: 18px; padding: 0 5px; font-size: 11px; }
    .msp-orders-tabs a.is-on .msp-orders-count { background: var(--msp-bad); color: #fff; }
    .msp-orders > .msp-orders-filters { flex-direction: column; flex-wrap: nowrap; align-items: stretch; gap: 14px; padding: 16px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; }
    .msp-orders-chip-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .msp-orders-chip-label { min-width: 120px; color: var(--msp-soft-text); font-size: 13px; }
    .msp-orders-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .msp-orders-chip { display: inline-flex; align-items: center; min-height: 36px; padding: 0 14px; border: 1px solid var(--msp-line-2); border-radius: 6px; background: #fff; color: var(--msp-ink); font-size: 13px; text-decoration: none; }
    .msp-orders-chip:hover { border-color: var(--msp-gold); }
    .msp-orders-chip.is-on { border-color: var(--msp-gold); background: var(--msp-gold-bg); color: var(--msp-gold-text); font-weight: 600; }
    .msp-orders-fields { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .msp-orders-field { position: relative; display: flex; flex: 0 1 220px; align-items: center; min-height: 48px; padding: 14px 12px 0; border: 1px solid var(--msp-line); border-radius: 8px; background: #fff; }
    .msp-orders-field:focus-within { border-color: var(--msp-gold); }
    .msp-orders-field-label { position: absolute; top: 5px; left: 12px; color: var(--msp-muted); font-size: 11px; }
    .msp-orders-fields .msp-orders-search { flex: 1 1 320px; min-height: 48px; padding: 14px 0 0 12px; border-color: var(--msp-line); background: #fff; }
    .msp-orders-field input, .msp-orders-field select { flex: 1; min-width: 0; min-height: 0; height: 32px; padding: 0; border: 0; border-radius: 0; outline: 0; background: transparent; color: var(--msp-ink); font: inherit; font-size: 14px; }
    .msp-orders-search-go { display: grid; place-items: center; align-self: stretch; width: 44px; margin-top: -14px; border: 0; border-left: 1px solid var(--msp-line); background: transparent; color: var(--msp-muted); cursor: pointer; }
    .msp-orders-list { display: flex; flex-direction: column; gap: 10px; }
    .msp-orders-toolbar { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 16px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; }
    .msp-orders-toolbar-head { display: flex; align-items: center; gap: 12px; color: var(--msp-soft-text); font-size: 13px; }
    .msp-orders-selected { color: var(--msp-gold-text); }
    .msp-orders-toolbar-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .msp-orders-toolbar .msp-orders-btn.is-ghost { color: var(--msp-soft-text); }
    .msp-orders-btn[disabled] { opacity: .45; cursor: not-allowed; }
    .msp-orders-header { display: flex; align-items: center; gap: 0; padding: 10px 16px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; color: var(--msp-muted); font-size: 12px; font-weight: 600; }
    .msp-orders-header .msp-orders-check { width: 36px; }
    .msp-orders-grid { display: grid; flex: 1; grid-template-columns: minmax(0, 1fr) 130px 170px 170px 150px; gap: 12px; }
    .msp-orders-body { display: flex; flex-direction: column; gap: 10px; }
    .msp-orders-item { overflow: hidden; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; font-size: 14px; }
    .msp-orders-item.is-picked { border-color: var(--msp-gold); box-shadow: 0 0 0 1px var(--msp-gold); }
    .msp-orders-item-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 16px; padding: 10px 16px; border-bottom: 1px solid var(--msp-row-line); background: var(--msp-head); }
    .msp-orders-item-head .msp-orders-check { width: 20px; }
    .msp-orders-item-left { display: flex; flex: 1 1 260px; flex-wrap: wrap; align-items: center; gap: 8px; }
    .msp-orders-item-right { display: flex; flex-wrap: wrap; gap: 4px 18px; font-size: 13px; }
    .msp-orders-avatar { display: grid; place-items: center; width: 26px; height: 26px; border-radius: 50%; background: var(--msp-black); color: var(--msp-ivory); font-size: 12px; font-weight: 700; }
    .msp-orders-customer { font-weight: 600; }
    a.msp-orders-customer { display: inline-flex; align-items: center; min-height: 32px; color: var(--msp-ink); text-decoration: underline; text-decoration-color: var(--msp-gold); text-underline-offset: 3px; }
    a.msp-orders-customer:hover { color: var(--msp-gold-text); }
    .msp-buyer-panel { position: fixed; z-index: 1000; inset: 0 0 0 auto; box-sizing: border-box; width: min(400px, 100vw); padding: 18px 16px; overflow-y: auto; border: 1px solid var(--msp-line); background: #fff; box-shadow: -8px 0 30px rgba(0, 0, 0, .18); color: var(--msp-ink); font-family: var(--msp-font); }
    .msp-buyer-panel[hidden] { display: none; }
    .msp-buyer-panel h2 { margin: 0; padding-right: 48px; font-size: 16px; font-weight: 700; line-height: 1.35; overflow-wrap: anywhere; outline: 0; }
    .msp-buyer-panel p { margin: 4px 0 14px; }
    .msp-buyer-close { position: absolute; top: 8px; right: 8px; width: 44px; height: 44px; border: 0; border-radius: 8px; background: transparent; color: var(--msp-ink); font-size: 22px; cursor: pointer; }
    .msp-buyer-close:hover { background: var(--msp-row-line); }
    .msp-buyer-list { display: flex; flex-direction: column; margin: 0 0 14px; padding: 0; list-style: none; }
    .msp-buyer-list li { display: flex; flex-direction: column; gap: 6px; padding: 12px 10px; border-top: 1px solid var(--msp-line); font-size: 13px; }
    .msp-buyer-list li.is-current { box-shadow: inset 3px 0 0 var(--msp-gold); background: var(--msp-gold-bg); }
    .msp-buyer-row { display: flex; flex-direction: row; align-items: center; justify-content: space-between; gap: 10px; }
    .msp-buyer-items { color: var(--msp-muted); overflow-wrap: anywhere; }
    @media (min-width: 1680px) {
        .msp-orders-split { display: flex; align-items: flex-start; gap: 18px; }
        .msp-orders-split > .msp-orders { flex: 0 1 1240px; min-width: 0; }
        .msp-buyer-panel { position: sticky; z-index: 1; top: 16px; inset-inline: auto; flex: 1 0 320px; width: auto; max-width: 400px; max-height: calc(100vh - 32px); border-radius: var(--msp-radius); box-shadow: none; }
    }
    .msp-orders-history { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid var(--msp-line); border-left: 3px solid var(--msp-gold); border-radius: var(--msp-radius); background: #fff; }
    .msp-orders-history > div { flex: 1 1 200px; min-width: 0; overflow-wrap: anywhere; }
    .msp-orders-history h2 { margin: 0; font-size: 16px; font-weight: 700; }
    .msp-orders-history p { margin: 2px 0 0; color: var(--msp-muted); font-size: 13px; }
    .msp-orders-muted { color: var(--msp-muted); font-size: 12px; }
    .msp-orders-contact { color: var(--msp-muted); font-size: 12px; line-height: 1.5; text-align: center; }
    .msp-orders-contact strong { font-size: 13px; white-space: nowrap; }
    .msp-orders-tag { padding: 1px 8px; border: 1px solid var(--msp-gold); border-radius: 4px; color: var(--msp-gold-text); font-size: 11px; font-weight: 600; }
    .msp-orders-item-body { padding: 14px 16px; }
    .msp-orders-item-body > div { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .msp-orders-c-product { gap: 12px !important; }
    .msp-orders-line { display: flex; align-items: flex-start; gap: 12px; }
    .msp-orders-thumb { display: block; flex: none; width: 60px; height: 60px; overflow: hidden; border: 1px solid var(--msp-row-line); border-radius: 6px; background: var(--msp-tile); }
    .msp-orders-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .msp-orders-line-text { display: flex; flex: 1; flex-direction: column; gap: 4px; min-width: 0; }
    .msp-orders-line-name { display: -webkit-box; overflow: hidden; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow-wrap: anywhere; }
    .msp-orders-line-price { display: flex; flex: none; flex-direction: column; align-items: flex-end; gap: 2px; min-width: 80px; white-space: nowrap; }
    .msp-orders-item-body .msp-orders-pill { align-self: flex-start; white-space: normal; }
    .msp-orders-awb { color: var(--msp-muted); font-size: 12px; }
    .msp-orders-awb.is-done { color: var(--msp-ok); font-size: 13px; font-weight: 700; overflow-wrap: anywhere; }
    .msp-orders-prints { display: flex; flex-direction: column; align-items: flex-start; }
    .msp-orders-prints > * { padding: 0; border: 0; background: none; color: var(--msp-gold-text); font: inherit; font-size: 13px; font-weight: 600; line-height: 20px; text-decoration: none; cursor: pointer; }
    .msp-orders-prints > *, .msp-orders-more-menu [data-more], .msp-orders-toolbar-actions .is-light { display: inline-flex; align-items: center; gap: 6px; }
    .msp-orders-prints > button[disabled] { color: var(--msp-muted); font-weight: 400; cursor: not-allowed; }
    .msp-orders-awb.is-done::before { content: "✓ "; }
    .msp-orders-item-body .msp-orders-action { align-items: stretch; text-align: left; }
    .msp-orders-item-body .msp-orders-action .msp-orders-btn { width: 100%; }
    .msp-orders-body .msp-orders-empty { margin: 0; padding: 32px 12px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; }
    .msp-orders > .msp-orders-foot { justify-content: flex-end; gap: 18px; border: 0; }
    .msp-orders > .msp-orders-foot .msp-orders-pages a { width: auto; min-width: 44px; padding: 0 10px; background: #fff; font-size: 14px; }
    .msp-orders > .msp-orders-foot .msp-orders-pages a.is-on { border-color: var(--msp-gold); color: var(--msp-gold-text); font-weight: 700; }
    @media (max-width: 1100px) {
        .msp-orders-grid { grid-template-columns: minmax(0, 1fr) 120px 150px 150px; }
        .msp-orders-header .msp-orders-grid > span:last-child { display: none; }
        .msp-orders-item-body .msp-orders-action { grid-column: 1 / -1; flex-direction: row !important; justify-content: flex-end; }
        .msp-orders-item-body .msp-orders-action .msp-orders-btn { width: auto; }
    }
    @media (max-width: 760px) {
        .msp-orders-header { display: none; }
        .msp-orders-grid { grid-template-columns: 1fr 1fr; }
        .msp-orders-c-product { grid-column: 1 / -1; }
        .msp-orders-item-right { width: 100%; }
        .msp-orders-chip-label { min-width: 0; width: 100%; }
        .msp-orders-chips { flex-wrap: nowrap; overflow-x: auto; width: 100%; padding-bottom: 2px; }
        .msp-orders-chip { flex: none; min-height: 44px; }
        .msp-orders-field { flex: 1 1 100%; }
        .msp-orders-action-area { flex: 1 1 100%; min-width: 0; }
        .msp-orders-kpi { width: 100%; }
        .msp-orders-kpi-box { flex: 1 1 0; min-width: 0; min-height: 56px; padding: 8px 10px; }
        .msp-orders-kpi-label { white-space: normal; }
        .msp-orders-kpi-note { max-width: none; }
        .msp-orders-item-body .msp-orders-action .msp-orders-btn { flex: 1; min-height: 44px; }
        .msp-orders-toolbar-actions { width: 100%; }
        .msp-orders-toolbar-actions .msp-orders-btn { flex: 1 1 auto; min-height: 44px; }
        .msp-orders-item-head .msp-orders-check input, .msp-orders-toolbar .msp-orders-check input { width: 24px; height: 24px; }
    }
    @media (max-width: 767px) {
        .msp-orders-more-menu.msp-refund-menu { right: auto; left: 0; }
    }
</style>
