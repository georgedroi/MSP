<style>
    .msp-ce { display: flex; flex-direction: column; gap: 16px; }
    .msp-ce-back, .msp-ce-link { color: var(--msp-soft-text); font-size: 13px; text-decoration: none; }
    .msp-ce-link { display: inline-block; margin-top: 4px; color: var(--msp-ink); text-decoration: underline; }
    .msp-ce-head { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
    .msp-ce-head h1 { margin: 0; color: var(--msp-ink); font-size: 24px; }
    .msp-ce-head p { margin: 2px 0 0; color: var(--msp-muted); font-size: 13px; }
    .msp-ce-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 16px; align-items: start; }
    .msp-ce-main, .msp-ce-side { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
    .msp-ce-card { display: flex; flex-direction: column; gap: 12px; padding: 18px; border: 1px solid var(--msp-line); border-radius: 14px; background: #fff; }
    .msp-ce-card h2 { margin: 0; color: var(--msp-ink); font-size: 15px; }
    .msp-ce-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .msp-ce-grid label { display: flex; flex-direction: column; gap: 4px; color: var(--msp-soft-text); font-size: 13px; }
    .msp-ce-grid small { color: var(--msp-muted); font-size: 12px; }
    .msp-ce input[type="text"], .msp-ce input[type="email"], .msp-ce input[type="tel"], .msp-ce select, .msp-ce textarea { width: 100%; min-height: 44px; padding: 8px 12px; border: 1px solid var(--msp-line); border-radius: 10px; background: #fff; color: var(--msp-ink); font: inherit; font-size: 15px; }
    .msp-ce textarea { min-height: 80px; resize: vertical; }
    .msp-ce input:invalid:not(:placeholder-shown):not(:focus) { border-color: var(--msp-bad); }
    .msp-ce-switch { display: flex; align-items: flex-start; gap: 10px; padding: 12px; border-radius: 10px; background: var(--msp-head); cursor: pointer; }
    .msp-ce-switch input { width: 20px; height: 20px; margin-top: 2px; accent-color: var(--msp-gold); }
    .msp-ce-switch b { display: block; color: var(--msp-ink); font-size: 14px; }
    .msp-ce-switch small { color: var(--msp-muted); font-size: 12px; }
    .msp-ce-save { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 10px; }
    .msp-ce-save small { color: var(--msp-muted); font-size: 12px; }
    .msp-ce-save small.is-error { color: var(--msp-bad); }
    .msp-ce-address { padding-top: 10px; border-top: 1px solid var(--msp-line); }
    .msp-ce-address p { margin: 0 0 2px; color: var(--msp-soft-text); font-size: 13px; overflow-wrap: anywhere; }
    .msp-ce-address b { color: var(--msp-ink); }
    .msp-ce-empty { margin: 0; color: var(--msp-muted); font-size: 13px; }
    .msp-ce-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin: 0; }
    .msp-ce-stats dt { color: var(--msp-muted); font-size: 12px; }
    .msp-ce-stats dd { margin: 2px 0 0; color: var(--msp-ink); font-size: 16px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .msp-ce-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .msp-ce-note { padding-top: 10px; border-top: 1px solid var(--msp-line); }
    .msp-ce-note p { margin: 0; color: var(--msp-ink); font-size: 13px; white-space: pre-line; overflow-wrap: anywhere; }
    .msp-ce-note small { color: var(--msp-muted); font-size: 12px; }

    @media (max-width: 960px) {
        .msp-ce-layout { grid-template-columns: minmax(0, 1fr); }
    }

    @media (max-width: 640px) {
        .msp-ce-grid { grid-template-columns: minmax(0, 1fr); }
        .msp-ce-card { padding: 14px; }
    }
</style>
