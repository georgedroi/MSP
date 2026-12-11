<style>
    .msp-pr-flash { margin: 0; padding: 10px 14px; border-radius: 8px; background: #e3f1e6; color: var(--msp-ok); font-size: 13px; }
    .msp-pr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 14px; }
    .msp-pr-card { display: flex; flex-direction: column; gap: 6px; padding: 16px; border: 1px solid var(--msp-line); border-radius: 12px; background: #fff; }
    .msp-pr-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .msp-pr-kind { color: var(--msp-muted); font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .msp-pr-state { padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    .msp-pr-state.is-live { background: #e3f1e6; color: #1e5631; }
    .msp-pr-state.is-scheduled { background: #fbf6ea; color: #7a5a1e; }
    .msp-pr-state.is-off, .msp-pr-state.is-ended { background: #2a2621; color: #cfc8bc; }
    .msp-pr-headline { margin: 4px 0 0; color: var(--msp-ink); font-size: 18px; font-weight: 700; line-height: 1.3; }
    .msp-pr-name { margin: 0; color: var(--msp-soft-text); font-size: 13px; }
    .msp-pr-code { align-self: flex-start; margin: 2px 0 0; padding: 4px 10px; border: 1px dashed var(--msp-line); border-radius: 6px; background: var(--msp-head); color: var(--msp-ink); font-family: ui-monospace, Consolas, monospace; font-size: 13px; letter-spacing: .04em; }
    .msp-pr-facts { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin: 6px 0 0; }
    .msp-pr-facts dt { color: var(--msp-muted); font-size: 11px; }
    .msp-pr-facts dd { margin: 2px 0 0; color: var(--msp-ink); font-size: 13px; }
    .msp-pr-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin-top: auto; padding-top: 10px; border-top: 1px solid var(--msp-line); }
    .msp-pr-links { display: flex; flex-wrap: wrap; gap: 8px; }
    .msp-pr-links a { display: inline-flex; align-items: center; min-height: 40px; padding: 0 14px; border: 1px solid var(--msp-line); border-radius: 8px; color: var(--msp-ink); font-size: 13px; font-weight: 600; text-decoration: none; }
    .msp-pr-links a.is-dark { border-color: var(--msp-black); background: var(--msp-black); color: var(--msp-ivory); }
    .msp-pr-empty { grid-column: 1 / -1; margin: 0; padding: 28px; border: 1px dashed var(--msp-line); border-radius: 12px; color: var(--msp-muted); text-align: center; }
    .msp-pr-sale { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px; border: 1px solid var(--msp-line); border-radius: 12px; background: var(--msp-head); }
    .msp-pr-sale h2 { margin: 0; color: var(--msp-ink); font-size: 15px; }
    .msp-pr-sale p { margin: 4px 0 0; color: var(--msp-soft-text); font-size: 13px; }
</style>
