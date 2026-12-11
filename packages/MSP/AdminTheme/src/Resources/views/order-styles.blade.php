@include('msp-admin-theme::orders-styles')

<style>
    .msp-op { display: flex; flex-direction: column; gap: 16px; max-width: 1240px; padding-bottom: 96px; color: var(--msp-ink); font-family: var(--msp-font); }
    .msp-op h1 { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0; font-size: 26px; font-weight: 700; }
    .msp-op h2 { margin: 0 0 8px; font-size: 16px; font-weight: 700; }
    .msp-op p { margin: 0 0 8px; }
    .msp-op-muted { color: var(--msp-muted); font-size: 13px; }
    .msp-op-spacer { flex: 1; }
    .msp-op-top, .msp-op-head, .msp-op-cardhead { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .msp-op-head { justify-content: space-between; }
    .msp-op-back { color: var(--msp-soft-text); font-size: 13px; text-decoration: none; }
    .msp-op-back:hover { color: var(--msp-ink); }
    .msp-op-arrow { display: grid; place-items: center; width: 44px; height: 44px; border: 1px solid var(--msp-line); border-radius: 10px; background: #fff; color: var(--msp-ink); font-size: 18px; text-decoration: none; }
    .msp-op-arrow[aria-disabled="true"] { opacity: .4; pointer-events: none; }
    .msp-op-progress { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; margin: 0; padding: 0; list-style: none; }
    .msp-op-progress li { display: flex; align-items: center; gap: 8px; padding: 10px; border-top: 3px solid var(--msp-line); color: var(--msp-muted); font-size: 13px; }
    .msp-op-progress li.is-done { border-top-color: var(--msp-ok); color: var(--msp-ink); }
    .msp-op-progress li.is-now { border-top-color: var(--msp-gold); color: var(--msp-ink); font-weight: 600; }
    .msp-op-mark { display: grid; flex: none; place-items: center; width: 24px; height: 24px; border-radius: 999px; background: var(--msp-tile); font-size: 12px; font-weight: 700; }
    .msp-op-progress li.is-done .msp-op-mark { background: var(--msp-ok-bg); color: var(--msp-ok); }
    .msp-op-progress li.is-now .msp-op-mark { background: var(--msp-gold); color: var(--msp-black); }
    .msp-op-flash { margin: 0; padding: 10px 14px; border-radius: 10px; font-size: 14px; }
    .msp-op-flash.is-ok { background: var(--msp-ok-bg); color: var(--msp-ok); }
    .msp-op-flash.is-bad { background: var(--msp-bad-bg); color: var(--msp-bad); }
    .msp-op-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; align-items: start; }
    .msp-op-main, .msp-op-side { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
    .msp-op-card { padding: 18px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; }
    .msp-op-next { border-color: var(--msp-gold); box-shadow: inset 4px 0 0 var(--msp-gold); }
    .msp-op-next h2 { font-size: 20px; }
    .msp-op-actions { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 10px; margin-top: 12px; }
    .msp-op-field, .msp-op-more form, .msp-op-status { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .msp-op-field label, .msp-op-more label, .msp-op-status label { width: 100%; color: var(--msp-soft-text); font-size: 13px; }
    .msp-op .msw-hidden { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .msp-op input:not([type="checkbox"]):not([type="file"]):not([type="hidden"]), .msp-op select, .msp-op textarea { flex: 1 1 200px; min-height: 44px; padding: 8px 12px; border: 1px solid var(--msp-line); border-radius: 10px; background: var(--msp-head); color: var(--msp-ink); font: inherit; }
    .msp-op textarea { width: 100%; }
    .msp-op-more summary { min-height: 44px; padding: 10px 0; color: var(--msp-gold-text); font-size: 14px; font-weight: 600; cursor: pointer; }
    .msp-op-more > a { display: block; padding: 8px 0; color: var(--msp-ink); }
    .msp-op-status { margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--msp-row-line); }
    .msp-op-pack { display: flex; flex-direction: column; gap: 8px; margin: 12px 0; padding: 0; list-style: none; }
    .msp-op-pack label { display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 10px 14px; border: 1px solid var(--msp-line); border-radius: 10px; cursor: pointer; }
    .msp-op-pack li.is-packed label { border-color: var(--msp-ok); background: var(--msp-ok-bg); }
    .msp-op-pack input { flex: none; width: 22px; height: 22px; accent-color: var(--msp-ok); }
    .msp-op-pack span:first-of-type { flex: 1; }
    .msp-op small { display: block; color: var(--msp-muted); font-size: 12px; }
    .msp-op-qty { font-weight: 700; }
    .msp-op-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin: 10px 0; }
    .msp-op-facts div { padding: 10px 12px; border-radius: 10px; background: var(--msp-head); }
    .msp-op-facts dt { color: var(--msp-muted); font-size: 12px; }
    .msp-op-facts dd { margin: 2px 0 0; font-weight: 600; }
    .msp-op-items { margin: 0; padding: 0; list-style: none; }
    .msp-op-items li, .msp-op-totals div { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; }
    .msp-op-items li { border-bottom: 1px solid var(--msp-row-line); }
    .msp-op-totals { margin: 8px 0 0; }
    .msp-op-totals dd { margin: 0; }
    .msp-op-totals .is-total { border-top: 1px solid var(--msp-line); font-size: 16px; font-weight: 700; }
    .msp-op-cardhead { justify-content: space-between; }
    .msp-op-link { min-height: 44px; padding: 0 4px; border: 0; background: none; color: var(--msp-gold-text); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    .msp-op-notes { margin: 10px 0 0; padding: 0; list-style: none; font-size: 13px; }
    .msp-op-notes li { padding: 6px 0; border-top: 1px solid var(--msp-row-line); }
    .msp-op-bar { position: fixed; right: 0; bottom: 0; left: 0; z-index: 4; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 12px 24px; background: var(--msp-black); color: var(--msp-ivory); }
    .msp-op-bar-hint { color: var(--msp-ivory); font-size: 13px; opacity: .8; }
    .msp-op-bar .msp-orders-btn { min-height: 44px; }
    .msp-op-bar .msp-orders-btn[disabled] { border-color: var(--msp-muted); background: var(--msp-muted); color: var(--msp-ivory); cursor: not-allowed; }
    @media (min-width: 1024px) {
        .msp-op-bar { right: 65px; left: 220px; }
        html.msw-collapsed .msp-op-bar { left: 55px; }
    }
    @media (max-width: 1000px) {
        .msp-op-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 760px) {
        .msp-op-progress { grid-template-columns: repeat(5, minmax(0, 1fr)); }
        .msp-op-progress li { flex-direction: column; padding: 8px 2px; font-size: 11px; text-align: center; }
        .msp-op-bar { padding: 10px 14px; }
        .msp-op-bar-hint { width: 100%; }
        .msp-op-bar .msp-orders-btn { flex: 1; }
    }
</style>
