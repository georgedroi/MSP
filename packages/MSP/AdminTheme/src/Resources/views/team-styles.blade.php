<style>
    .msp-tm { display: flex; flex-direction: column; gap: 16px; }
    .msp-tm-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; }
    .msp-tm-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .msp-tm-flash { margin: 0; padding: 10px 14px; border-radius: 8px; font-size: 13px; }
    .msp-tm-flash.is-ok { background: #e3f1e6; color: var(--msp-ok); }
    .msp-tm-flash.is-bad { background: #f6e3e6; color: var(--msp-bad); }
    .msp-tm-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; align-items: start; }
    .msp-rl-layout { display: grid; grid-template-columns: 240px minmax(0, 1fr); gap: 16px; align-items: start; }
    .msp-tm-card { display: flex; flex-direction: column; gap: 12px; min-width: 0; padding: 18px; border: 1px solid var(--msp-line); border-radius: 14px; background: #fff; }
    .msp-tm-card h2 { margin: 0; color: var(--msp-ink); font-size: 15px; }
    .msp-tm-hint { margin: 0; color: var(--msp-muted); font-size: 13px; }
    .msp-tm-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding-top: 12px; border-top: 1px solid var(--msp-line); }
    .msp-tm-row b { color: var(--msp-ink); font-size: 14px; }
    .msp-tm-edit { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .msp-tm-edit small { color: var(--msp-muted); font-size: 12px; }
    .msp-tm-edit small.is-error { color: var(--msp-bad); }
    .msp-tm select, .msp-tm input[type="text"], .msp-tm input[type="email"] { min-height: 44px; padding: 8px 12px; border: 1px solid var(--msp-line); border-radius: 10px; background: #fff; color: var(--msp-ink); font: inherit; font-size: 15px; }
    .msp-tm-active { display: inline-flex; align-items: center; gap: 6px; min-height: 44px; color: var(--msp-ink); font-size: 13px; }
    .msp-tm input[type="checkbox"], .msp-tm input[type="radio"] { width: 20px; height: 20px; accent-color: var(--msp-gold); }
    .msp-tm-link { min-height: 44px; padding: 0 4px; border: 0; background: none; color: var(--msp-soft-text); font: inherit; font-size: 13px; text-decoration: underline; cursor: pointer; }
    .msp-tm-static { display: flex; gap: 6px; margin: 0; }
    .msp-tm-field { display: flex; flex-direction: column; gap: 4px; color: var(--msp-soft-text); font-size: 13px; }
    .msp-tm-roles { display: flex; flex-direction: column; gap: 8px; margin: 0; padding: 0; border: 0; }
    .msp-tm-roles legend { margin-bottom: 6px; color: var(--msp-soft-text); font-size: 13px; }
    .msp-tm-roles label, .msp-rl-switch label { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border: 1px solid var(--msp-line); border-radius: 10px; cursor: pointer; }
    .msp-tm-roles b, .msp-rl-switch b { display: block; color: var(--msp-ink); font-size: 14px; }
    .msp-tm-roles small, .msp-rl-switch small { display: block; color: var(--msp-muted); font-size: 12px; line-height: 1.4; }
    .msp-rl-list { gap: 4px; padding: 8px; }
    .msp-rl-list a { display: block; padding: 10px 12px; border-radius: 10px; color: var(--msp-ink); text-decoration: none; }
    .msp-rl-list a.is-current { background: var(--msp-head); box-shadow: inset 3px 0 0 var(--msp-gold); }
    .msp-rl-list small { display: block; color: var(--msp-muted); font-size: 12px; }
    .msp-rl-switches { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .msp-rl-switch { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .msp-rl-switch fieldset { display: none; }
    .msp-rl-switch[data-state="on"] label { border-color: var(--msp-gold); background: #fbf6ea; }
    .msp-rl-switch em { display: block; margin-top: 4px; color: var(--msp-bad); font-size: 12px; font-style: normal; }
    .msp-rl-keys summary { color: var(--msp-muted); font-size: 12px; cursor: pointer; }
    .msp-rl-keys code { display: block; margin-top: 4px; color: var(--msp-soft-text); font-size: 11px; overflow-wrap: anywhere; }

    @media (max-width: 960px) {
        .msp-tm-layout, .msp-rl-layout { grid-template-columns: minmax(0, 1fr); }
    }

    @media (max-width: 640px) {
        .msp-rl-switches { grid-template-columns: minmax(0, 1fr); }
        .msp-tm-card { padding: 14px; }
    }
</style>
