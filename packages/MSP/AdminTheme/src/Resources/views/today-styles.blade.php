<style>
    .msp-today { display: flex; flex-direction: column; gap: 24px; max-width: 1180px; color: var(--msp-ink); font-family: var(--msp-font); }
    .msp-today-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; }
    .msp-today-date { margin: 0; color: var(--msp-muted); font-size: 13px; }
    .msp-today-title { margin: 2px 0 0; font-size: 28px; font-weight: 700; line-height: 1.2; letter-spacing: -.01em; }
    .msp-today-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    .msp-btn { display: inline-flex; align-items: center; min-height: 44px; padding: 0 16px; border: 1px solid var(--msp-line-2); border-radius: 10px; background: #fff; color: var(--msp-ink); font-weight: 600; text-decoration: none; }
    .msp-btn:hover { border-color: var(--msp-gold); }
    .msp-btn-dark { border-color: var(--msp-black); background: var(--msp-black); color: var(--msp-ivory); }
    .msp-btn-dark:hover { background: var(--msp-black-3); color: var(--msp-ivory); }
    .msp-today-section { display: flex; flex-direction: column; gap: 12px; }
    .msp-today-kicker { margin: 0; color: var(--msp-muted); font-size: 13px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; }
    .msp-today-tasks { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
    .msp-today-task { display: flex; flex-direction: column; gap: 8px; padding: 18px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; color: var(--msp-ink); text-decoration: none; }
    .msp-today-task.is-urgent { border-color: var(--msp-gold-line); box-shadow: inset 3px 0 0 var(--msp-gold); }
    .msp-today-task:hover { border-color: var(--msp-gold); }
    .msp-today-task-label { color: var(--msp-soft-text); font-size: 13px; font-weight: 500; }
    .msp-today-task-count { font-size: 30px; font-weight: 700; line-height: 1; }
    .msp-today-task-sub { color: var(--msp-muted); font-size: 12px; }
    .msp-today-task-ages { display: flex; flex-direction: column; gap: 0; color: var(--msp-muted); font-size: 12px; }
    .msp-today-task-ages > * { display: flex; align-items: center; justify-content: space-between; gap: 12px; font-weight: 600; }
    .msp-today-task-ages b { color: inherit; font-weight: 700; }
    .msp-today-task-ages [data-age="unpaid_just_in"] { color: #15803d; }
    .msp-today-task-ages [data-age="unpaid_still_thinking"] { color: #dc2626; }
    .msp-today-task-ages [data-age="unpaid_cold"] { color: #555555; }
    .msp-today-task-ages a { position: relative; z-index: 1; margin: 0 -6px; padding: 0 6px; line-height: 1.5; border-radius: 6px; text-decoration: none; }
    .msp-today-task-ages a:hover { background: var(--msp-tile); text-decoration: underline; }
    .msp-today-task-split { position: relative; }
    .msp-today-task-main { display: flex; flex-direction: column; gap: 8px; color: inherit; text-decoration: none; }
    .msp-today-task-main::after { content: ""; position: absolute; inset: 0; border-radius: var(--msp-radius); }
    .msp-today .msp-today-task-main:focus-visible { outline: none; }
    .msp-today-task-main:focus-visible::after { outline: 2px solid var(--msp-gold); outline-offset: 2px; }
    .msp-today-task-action { margin-top: 4px; color: var(--msp-gold-text); font-size: 13px; font-weight: 600; }
    .msp-today-row { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 16px; }
    .msp-today-card { min-width: 0; padding: 20px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; }
    .msp-today-sales { flex: 1 1 360px; }
    .msp-today-orders { flex: 1.4 1 420px; container-type: inline-size; }
    .msp-today-card-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
    .msp-today-card-head h2 { margin: 0; font-size: 16px; font-weight: 600; }
    .msp-today-ranges { display: flex; gap: 4px; padding: 3px; border-radius: 10px; background: var(--msp-tile); }
    .msp-today-ranges a { display: inline-flex; align-items: center; min-height: 40px; padding: 0 12px; border-radius: 8px; color: var(--msp-soft-text); font-size: 13px; text-decoration: none; }
    .msp-today-ranges a.is-on { background: var(--msp-black); color: var(--msp-ivory); font-weight: 600; }
    .msp-today-figures { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .msp-today-figures div { padding: 14px; border-radius: 10px; background: var(--msp-head); }
    .msp-today-figures p { margin: 0; color: var(--msp-muted); font-size: 12px; }
    .msp-today-figures strong { display: block; margin-top: 4px; font-size: 22px; font-weight: 700; overflow-wrap: anywhere; }
    .msp-today-note { margin: 14px 0 0; color: var(--msp-muted); font-size: 12px; }
    .msp-today-link { color: var(--msp-gold-text); font-size: 13px; font-weight: 600; text-decoration: none; }
    .msp-today-list { display: grid; grid-template-columns: auto minmax(0, 1fr) auto auto; column-gap: 14px; }
    .msp-today-order { display: grid; grid-template-columns: subgrid; grid-column: 1 / -1; align-items: center; row-gap: 4px; min-height: 52px; padding: 8px 0; border-top: 1px solid var(--msp-row-line); color: var(--msp-ink); text-decoration: none; }
    .msp-today-order:hover .msp-today-order-no { color: var(--msp-gold-text); }
    .msp-today-order-no { font-weight: 600; white-space: nowrap; }
    .msp-today-order-name { min-width: 0; overflow: hidden; color: var(--msp-soft-text); text-overflow: ellipsis; white-space: nowrap; }
    .msp-today-order-total { font-weight: 600; font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
    .msp-today-order .msp-today-pill { justify-self: end; text-align: right; }
    @container (max-width: 540px) {
        .msp-today-list { grid-template-columns: minmax(0, 1fr) auto; }
        .msp-today-order-total { order: 1; }
        .msp-today-order-name { order: 2; }
        .msp-today-order .msp-today-pill { order: 3; }
    }
    .msp-today-pill { padding: 3px 10px; border-radius: 999px; background: var(--msp-row-line); color: var(--msp-soft-text); font-size: 12px; font-weight: 600; }
    .msp-today-pill.is-gold { background: var(--msp-gold-bg); color: var(--msp-gold-text); }
    .msp-today-pill.is-wine { background: var(--msp-bad-bg); color: var(--msp-bad); }
    .msp-today-pill.is-ok { background: var(--msp-ok-bg); color: var(--msp-ok); }
    .msp-today-empty { margin: 0; padding: 12px 0; color: var(--msp-muted); }
    .msp-today-empty-row { grid-column: 1 / -1; }
    .msp-today a:focus-visible { outline: 2px solid var(--msp-gold); outline-offset: 2px; }
    @media (max-width: 640px) {
        .msp-today-title { font-size: 22px; }
        .msp-today-tasks { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .msp-today-task { padding: 14px; }
        .msp-today-card { padding: 16px; }
        .msp-today-sales, .msp-today-orders { flex-basis: 100%; }
    }
</style>
