<style>
    .msp-pl-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; }
    .msp-pl-chips { display: flex; gap: 8px; overflow-x: auto; scrollbar-width: thin; }
    .msp-pl-chips a { display: inline-flex; flex: none; align-items: center; min-height: 40px; padding: 0 14px; border: 1px solid var(--msp-line); border-radius: 999px; background: #fff; color: var(--msp-soft-text); font-size: 13px; text-decoration: none; white-space: nowrap; }
    .msp-pl-chips a.is-on { border-color: var(--msp-black); background: var(--msp-black); color: var(--msp-ivory); font-weight: 600; }
    .msp-pl-chips a span { margin-left: 4px; font-weight: 700; }
    .msp-pl-table td small { display: block; }
    .msp-pl-cell { display: inline-flex; align-items: center; gap: 4px; }
    .msp-pl-unit { color: var(--msp-muted); font-size: 12px; }
    .msp-pl-cell input { width: 96px; min-height: 40px; padding: 0 10px; border: 1px solid var(--msp-line); border-radius: 8px; background: var(--msp-head); color: var(--msp-ink); font: inherit; font-weight: 600; text-align: right; }
    .msp-pl-c-stock .msp-pl-cell input { width: 72px; }
    .msp-pl-cell input:focus { border-color: var(--msp-gold); outline: 0; background: #fff; }
    .msp-pl-price { display: inline-flex; align-items: center; gap: 2px; }
    .msp-pl-price strong { color: var(--msp-ink); font-size: 15px; font-weight: 700; }
    .msp-pl-price strong.is-deal { color: var(--msp-wine); }
    .msp-pl-pen { display: inline-grid; place-items: center; width: 40px; height: 40px; padding: 0; border: 0; border-radius: 10px; background: none; color: var(--msp-muted); cursor: pointer; }
    .msp-pl-pen:hover { background: var(--msp-head); color: var(--msp-ink); }
    .msp-pl-pen:focus-visible { outline: 2px solid var(--msp-gold); outline-offset: 2px; }
    .msp-pl-pen svg { width: 16px; height: 16px; }
    .msp-pl-was { display: block; color: var(--msp-muted); font-size: 12px; }
    .msp-pl-table td small.msp-pl-deal.is-on { color: var(--msp-gold-text); font-weight: 600; }
    .msp-pl-stock { display: inline-flex; align-items: center; gap: 8px; }
    .msp-pl [hidden] { display: none; }
    .msp-pl-note { min-height: 14px; color: var(--msp-muted); }
    .msp-pl-note.is-ok { color: var(--msp-ok); }
    .msp-pl-note.is-bad { color: var(--msp-bad); }
    .msp-pl-switch { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0; border: 0; background: none; color: var(--msp-ink); font: inherit; font-size: 13px; cursor: pointer; }
    .msp-pl-switch span { position: relative; flex: none; width: 38px; height: 22px; border-radius: 999px; background: #d8d0c2; transition: background .15s; }
    .msp-pl-switch span::after { position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 999px; background: #fff; content: ""; transition: left .15s; }
    .msp-pl-switch[aria-checked="true"] span { background: var(--msp-ok); }
    .msp-pl-switch[aria-checked="true"] span::after { left: 19px; }
    .msp-pl-switch:focus-visible { outline: 2px solid var(--msp-gold); outline-offset: 2px; }
    @media (max-width: 760px) {
        .msp-pl-table tr { grid-template-columns: 1fr auto; }
        .msp-pl-table td.msp-pl-c-name { grid-column: 1 / -1; grid-row: 1; }
        .msp-pl-table td.msp-pl-c-price { grid-column: 1; grid-row: 2; }
        .msp-pl-table td.msp-pl-c-stock { grid-column: 2; grid-row: 2; }
        .msp-pl-table td.msp-pl-c-status { grid-column: 1; grid-row: 3; }
        .msp-pl-table td.msp-orders-action { grid-column: 2; grid-row: 3; }
        .msp-pl-table td small { display: block; margin: 2px 0 0; }
    }
</style>
