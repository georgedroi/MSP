<style>
    .msp-cu-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; align-items: start; }
    .msp-cu-c-who { display: flex; align-items: center; gap: 10px; }
    .msp-cu-c-who a { color: inherit; text-decoration: none; }
    .msp-cu-c-who small { display: block; color: var(--msp-muted); overflow-wrap: anywhere; }
    .msp-cu-avatar { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 999px; background: var(--msp-black); color: var(--msp-gold); font-weight: 700; }
    .msp-cu-c-num { font-variant-numeric: tabular-nums; }
    .msp-cu-group { display: inline-block; padding: 2px 10px; border-radius: 999px; background: var(--msp-head); color: var(--msp-soft-text); font-size: 12px; }
    .msp-cu-blocked { display: inline-block; margin-left: 6px; padding: 2px 10px; border-radius: 999px; background: #f6e3e6; color: var(--msp-bad); font-size: 12px; }
    .msp-cu-reviews { display: flex; flex-direction: column; gap: 10px; padding: 16px; }
    .msp-cu-reviews h2 { margin: 0; color: var(--msp-ink); font-size: 15px; }
    .msp-cu-review { padding: 12px 0 0; border-top: 1px solid var(--msp-line); }
    .msp-cu-review p { margin: 0; }
    .msp-cu-review-head { color: var(--msp-ink); font-size: 13px; }
    .msp-cu-review-title { margin-top: 6px !important; color: var(--msp-ink); font-size: 13px; font-weight: 600; }
    .msp-cu-review-text { margin-top: 4px !important; color: var(--msp-soft-text); font-size: 13px; line-height: 1.5; overflow-wrap: anywhere; }
    .msp-cu-review-by { margin-top: 4px !important; color: var(--msp-muted); font-size: 12px; }
    .msp-cu-review-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .msp-cu-review-actions small { display: block; color: var(--msp-muted); font-size: 12px; }
    .msp-cu-review-actions small.is-error { color: var(--msp-bad); }
    .msp-cu-none { margin: 0; color: var(--msp-muted); font-size: 13px; }
    @media (max-width: 1100px) { .msp-cu-layout { grid-template-columns: 1fr; } }
    @media (max-width: 760px) {
        .msp-cu-table thead { display: none; }
        .msp-cu-table, .msp-cu-table tbody, .msp-cu-table tr, .msp-cu-table td { display: block; }
        .msp-cu-table tr { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 12px; padding: 12px 16px; border-bottom: 1px solid var(--msp-line); }
        .msp-cu-table td { padding: 0 !important; border: 0 !important; }
        .msp-cu-table td.msp-cu-c-who { display: flex; grid-column: 1 / -1; }
        .msp-cu-table td[data-label]::before { display: block; color: var(--msp-muted); content: attr(data-label); font-size: 11px; }
    }
</style>
