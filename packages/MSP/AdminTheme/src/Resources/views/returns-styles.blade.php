<style>
    .msp-return { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr) 190px; gap: 16px; padding: 16px; }
    .msp-return > div { display: flex; flex-direction: column; gap: 4px; min-width: 0; overflow-wrap: anywhere; }
    .msp-return .msp-orders-pill { align-self: flex-start; white-space: normal; }
    .msp-return-actions { align-items: stretch; }
    .msp-return-actions .msp-orders-btn { box-sizing: border-box; width: 100%; min-height: 44px; }
    .msp-return-actions .msp-orders-more-menu .msp-orders-btn { background: var(--msp-black); color: #fff; text-align: center; }
    .msp-return-actions textarea { box-sizing: border-box; width: 100%; min-height: 80px; padding: 8px 10px; border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; color: var(--msp-ink); font: inherit; font-size: 14px; }
    .msp-return-check { display: flex; align-items: center; gap: 8px; min-height: 44px; font-size: 13px; }
    .msp-return-check input { width: 20px; height: 20px; accent-color: var(--msp-gold); }
    .msp-return-list .msp-orders-item { overflow: visible; }
    .msp-return-empty { padding: 32px 16px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; color: var(--msp-muted); text-align: center; }
    @media (max-width: 760px) {
        .msp-return { grid-template-columns: minmax(0, 1fr); }
        .msp-return-actions .msp-orders-more-menu { right: 0; left: 0; width: auto; }
    }
</style>
