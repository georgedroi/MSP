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
        .msp-orders-c-order, .msp-orders-c-customer, .msp-orders-c-status { grid-column: 2 / 4; }
        .msp-orders-c-order { grid-row: 1; }
        .msp-orders-c-customer { grid-row: 2; }
        .msp-orders-c-total { grid-column: 2; grid-row: 3; }
        .msp-orders-c-payment { grid-column: 3; grid-row: 3; color: var(--msp-muted); font-size: 13px; }
        .msp-orders-c-status { grid-row: 4; }
        .msp-orders-table td.msp-orders-action { grid-column: 4; grid-row: 1 / span 4; }
        .msp-orders-table td.msp-orders-empty { grid-column: 1 / -1; }
        .msp-orders-table td small { display: inline; margin: 0 0 0 6px; }
        .msp-orders-filters > label:not(.msp-orders-search) { flex: 1 1 140px; }
        .msp-orders-filters select { width: 100%; }
    }
</style>
