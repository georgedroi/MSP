<style>
    .msp-pq-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; }
    .msp-pq-back { color: var(--msp-soft-text); font-size: 13px; text-decoration: none; }
    .msp-pq-count { margin: 0; color: var(--msp-soft-text); font-size: 13px; }
    .msp-pq-count b { color: var(--msp-ink); font-size: 22px; }
    .msp-pq-flash { margin: 0; padding: 10px 14px; border-radius: 8px; font-size: 13px; }
    .msp-pq-flash.is-ok { background: #e3f1e6; color: var(--msp-ok); }
    .msp-pq-flash.is-bad { background: #f6e3e6; color: var(--msp-bad); }
    .msp-pq-layout { display: grid; grid-template-columns: 300px minmax(0, 1fr); gap: 16px; align-items: start; }
    .msp-pq-list { display: flex; flex-direction: column; max-height: 70vh; overflow-y: auto; }
    .msp-pq-list a { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 56px; padding: 10px 14px; border-bottom: 1px solid var(--msp-line); color: var(--msp-ink); text-decoration: none; }
    .msp-pq-list a.is-on { background: #fbf6ea; box-shadow: inset 3px 0 0 var(--msp-gold); }
    .msp-pq-list small { display: block; color: var(--msp-muted); font-size: 12px; }
    .msp-pq-amount { font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .msp-pq-current { display: flex; flex-direction: column; gap: 16px; padding: 20px; }
    .msp-pq-look { padding: 16px; border-radius: 10px; background: var(--msp-black); color: var(--msp-ivory); }
    .msp-pq-look span { display: block; color: var(--msp-gold); font-size: 12px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; }
    .msp-pq-look strong { display: block; margin-top: 4px; font-size: 32px; font-variant-numeric: tabular-nums; }
    .msp-pq-look small { color: #cfc8bc; font-size: 12px; }
    .msp-pq-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; }
    .msp-pq-facts dt { color: var(--msp-muted); font-size: 12px; }
    .msp-pq-facts dd { margin: 2px 0 0; color: var(--msp-ink); font-size: 14px; overflow-wrap: anywhere; }
    .msp-pq-facts a { color: inherit; font-weight: 700; }
    .msp-pq-slip h2 { margin: 0 0 8px; color: var(--msp-ink); font-size: 14px; }
    .msp-pq-slip img { display: block; max-width: 100%; max-height: 420px; border: 1px solid var(--msp-line); border-radius: 8px; }
    .msp-pq-note { margin: 6px 0 0; color: var(--msp-muted); font-size: 13px; }
    .msp-pq-actions { display: flex; flex-direction: column; align-items: stretch; gap: 10px; }
    .msp-pq-actions form button, .msp-pq-actions > form .msp-orders-btn { width: 100%; justify-content: center; }
    .msp-pq-problem summary { display: flex; align-items: center; justify-content: center; min-height: 44px; border: 1px solid var(--msp-line); border-radius: 8px; color: var(--msp-bad); cursor: pointer; font-size: 14px; font-weight: 600; list-style: none; }
    .msp-pq-problem summary::-webkit-details-marker { display: none; }
    .msp-pq-problem > div { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .msp-pq-done { padding: 40px 20px; text-align: center; }
    .msp-pq-done h2 { margin: 0; color: var(--msp-ok); font-size: 18px; }
    .msp-pq-done p { margin: 6px 0 0; color: var(--msp-soft-text); }
    @media (max-width: 900px) { .msp-pq-layout { grid-template-columns: 1fr; } .msp-pq-list { max-height: 240px; } }
</style>
