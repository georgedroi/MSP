<style>
    /*
     | Colours come from the live MSP admin theme (--msp-*). The values after the
     | comma are the current theme values, used only if the theme stylesheet is missing.
     */
    .mspc {
        --c-ink: var(--msp-ink, #1a1816);
        --c-black: var(--msp-black, #0e0d0c);
        --c-black-3: var(--msp-black-3, #2a2621);
        --c-ivory: var(--msp-ivory, #f2ece2);
        --c-soft-text: var(--msp-soft-text, #4a443b);
        --c-muted: var(--msp-muted, #6b645a);
        --c-side-text: var(--msp-side-text, #cfc8bc);
        --c-side-muted: var(--msp-side-muted, #a39b8e);
        --c-line: var(--msp-line, #e7e1d6);
        --c-line-2: var(--msp-line-2, #d8d0c2);
        --c-row: var(--msp-row-line, #efeae1);
        --c-head: var(--msp-head, #faf8f4);
        --c-tile: var(--msp-tile, #f7f4ef);
        --c-card: #ffffff;
        --c-gold: var(--msp-gold, #c9a24b);
        --c-gold-text: var(--msp-gold-text, #7a5a1e);
        --c-gold-bg: var(--msp-gold-bg, #fbf6ea);
        --c-gold-line: var(--msp-gold-line, #ead9ae);
        --c-bad: var(--msp-bad, #7d1e2c);
        --c-bad-bg: var(--msp-bad-bg, #f6e0e3);
        --c-ok: var(--msp-ok, #1e5631);
        --c-ok-bg: var(--msp-ok-bg, #e3f1e6);
        --c-radius: var(--msp-radius, 12px);
        font-family: var(--msp-font, Inter, system-ui, -apple-system, "Segoe UI", sans-serif);
        color: var(--c-ink);
        font-size: 14px;
        line-height: 1.45;
        padding-top: 4px;
    }

    .dark .mspc {
        --c-ink: #f2ece2;
        --c-soft-text: #cfc8bc;
        --c-muted: #a39b8e;
        --c-line: #2a2621;
        --c-line-2: #3a352f;
        --c-row: #24211d;
        --c-head: #171513;
        --c-tile: #1f1d1a;
        --c-card: #12110f;
        --c-gold-bg: #2a2419;
        --c-gold-line: #5a4a2a;
        --c-gold-text: #e0c27d;
        --c-bad-bg: #3a1a20;
        --c-ok-bg: #16301f;
    }

    .mspc-loading { padding: 40px; color: #6b645a; }
    .mspc *, .mspc *::before, .mspc *::after { box-sizing: border-box; }
    .mspc h1, .mspc h2, .mspc p { margin: 0; }
    .mspc-sr { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }

    /* Header */
    .mspc-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
    .mspc-head h1 { font-size: 20px; font-weight: 700; letter-spacing: -.01em; }
    .mspc-crumb { margin-top: 4px; font-size: 13px; color: var(--c-muted); }
    .mspc-crumb > span:last-child { color: var(--c-gold-text); font-weight: 600; }
    .mspc-crumb-sep { margin: 0 6px; color: var(--c-line-2); }
    .mspc-head-actions { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
    .mspc-link { font-size: 12px; color: var(--c-muted); text-decoration: underline; text-underline-offset: 3px; }
    .mspc-link:hover { color: var(--c-gold-text); }
    .mspc-btn-text { font-weight: 500; color: var(--c-soft-text); }
    .mspc-btn-text:hover { color: var(--c-ink); }

    /* Buttons */
    .mspc-btn { display: inline-flex; align-items: center; justify-content: center; height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid var(--c-line-2); background: var(--c-card); color: var(--c-ink); font-weight: 600; font-size: 14px; cursor: pointer; transition: background .15s, border-color .15s; }
    .mspc-btn:hover { border-color: var(--c-gold); }
    .mspc-btn-dark { background: var(--c-black); border-color: var(--c-black); color: var(--c-ivory); }
    .mspc-btn-dark:hover { background: var(--c-black-3); border-color: var(--c-gold); }
    .mspc-btn-block { width: 100%; height: 44px; margin-top: 16px; }
    .mspc-btn-sq { width: 40px; padding: 0; font-size: 18px; }

    /* Alert */
    .mspc-alert { background: var(--c-bad-bg); border: 1px solid var(--c-bad); color: var(--c-bad); border-radius: var(--c-radius); padding: 14px 18px; margin-bottom: 16px; }
    .mspc-alert ul { margin: 6px 0 0; padding-left: 18px; }
    .mspc-alert a { color: inherit; font-weight: 600; text-decoration: underline; }

    /* Layout */
    .mspc-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; align-items: start; }
    .mspc-main { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
    .overflow-x-hidden:has(.mspc-grid) { overflow-x: clip; }
    .mspc-side { display: flex; flex-direction: column; gap: 16px; position: sticky; top: 76px; max-height: calc(100vh - 172px); overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; }
    @media (max-width: 1100px) { .mspc-grid { grid-template-columns: 1fr; } .mspc-side { position: static; max-height: none; overflow: visible; } }

    /* Cards */
    .mspc-card { background: var(--c-card); border: 1px solid var(--c-line); border-radius: var(--c-radius); padding: 22px 24px; }
    .mspc-card-head, .mspc-fold-head { display: flex; gap: 14px; align-items: flex-start; margin-bottom: 18px; }
    .mspc-card-head h2, .mspc-fold-head h2 { font-size: 16px; font-weight: 600; }
    .mspc-card-head p, .mspc-fold-head p { font-size: 13px; color: var(--c-muted); margin-top: 2px; }
    .mspc-step { flex: none; display: grid; place-items: center; width: 28px; height: 28px; border-radius: 50%; background: var(--c-black); color: var(--c-gold); font-weight: 700; font-size: 13px; }
    .mspc-step-soft { background: var(--c-tile); color: var(--c-muted); border: 1px solid var(--c-line); }
    .mspc-fold-head { width: 100%; text-align: left; background: none; border: 0; padding: 0; margin: 0; cursor: pointer; color: inherit; font: inherit; }
    .mspc-fold-head > span:nth-child(2) { flex: 1; }
    .mspc-fold.is-open .mspc-fold-head { margin-bottom: 18px; }
    .mspc-chev { font-size: 18px; color: var(--c-muted); transition: transform .15s; }
    .mspc-fold.is-open .mspc-chev { transform: rotate(180deg); }

    /* Inputs */
    .mspc-label { display: block; font-size: 13px; font-weight: 600; color: var(--c-soft-text); margin: 16px 0 6px; }
    .mspc-label:first-of-type { margin-top: 0; }
    .mspc-label-flat { margin: 0 !important; }
    .mspc-input { display: block; width: 100%; min-height: 42px; padding: 9px 12px; border: 1px solid var(--c-line-2); border-radius: 10px; background: var(--c-card); color: var(--c-ink); font: inherit; outline: none; transition: border-color .15s, box-shadow .15s; }
    .mspc-input:focus, .mspc-affix:focus-within { border-color: var(--c-gold); box-shadow: 0 0 0 3px rgba(201, 162, 75, .18); }
    .mspc-input-lg { font-size: 16px; min-height: 46px; }
    .mspc-input-num { width: 90px; text-align: center; }
    .mspc-input.has-error, .mspc-affix.has-error { border-color: var(--c-bad); }
    .mspc input::placeholder, .mspc textarea::placeholder { color: var(--c-side-muted); }
    .mspc-affix { display: flex; border: 1px solid var(--c-line-2); border-radius: 10px; overflow: hidden; background: var(--c-card); }
    .mspc-affix input { flex: 1; min-width: 0; border: 0; outline: none; padding: 9px 12px; font: inherit; background: transparent; color: var(--c-ink); }
    .mspc-prefix { display: grid; place-items: center; padding: 0 12px; background: var(--c-tile); color: var(--c-muted); border-right: 1px solid var(--c-line); font-size: 13px; white-space: nowrap; max-width: 55%; overflow: hidden; text-overflow: ellipsis; }
    .mspc-help { margin-top: 6px !important; font-size: 12px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .mspc-muted { color: var(--c-muted); font-weight: 400; }
    .mspc-ok { color: var(--c-ok); background: var(--c-ok-bg); font-weight: 600; padding: 1px 8px; border-radius: 999px; }
    .mspc-bad { color: var(--c-bad); background: var(--c-bad-bg); font-weight: 600; padding: 1px 8px; border-radius: 999px; }
    .mspc-error { margin-top: 6px !important; font-size: 13px; color: var(--c-bad); font-weight: 500; }

    /* Tiles */
    .mspc-tiles { display: grid; gap: 10px; }
    .mspc-tiles-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mspc-tiles-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 700px) { .mspc-tiles-2, .mspc-tiles-3 { grid-template-columns: 1fr; } }
    .mspc-tile { position: relative; display: flex; flex-direction: column; gap: 2px; text-align: left; padding: 14px 16px 14px 18px; border: 1px solid var(--c-line-2); border-radius: 10px; background: var(--c-card); cursor: pointer; color: inherit; font: inherit; transition: border-color .15s, background .15s; overflow: hidden; }
    .mspc-tile:hover { border-color: var(--c-gold-line); background: var(--c-tile); }
    .mspc-tile.is-on { border-color: var(--c-gold); background: var(--c-gold-bg); }
    .mspc-tile.is-on::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--c-gold); }
    .mspc-tile:disabled { opacity: .5; cursor: not-allowed; }
    .mspc-tile-title { font-weight: 600; font-size: 14px; }
    .mspc-tile-sub { font-size: 12px; color: var(--c-muted); }

    /* Parent picker */
    .mspc-picker { margin-top: 14px; }
    .mspc-tree { margin-top: 8px; max-height: 320px; overflow: auto; border: 1px solid var(--c-line); border-radius: 10px; }
    .mspc-row { display: flex; align-items: center; gap: 10px; width: 100%; min-height: 42px; padding: 8px 12px; border: 0; border-bottom: 1px solid var(--c-row); background: var(--c-card); text-align: left; cursor: pointer; color: inherit; font: inherit; }
    .mspc-row:last-child { border-bottom: 0; }
    .mspc-row:hover { background: var(--c-tile); }
    .mspc-row.is-on { background: var(--c-gold-bg); }
    .mspc-radio { flex: none; width: 16px; height: 16px; border-radius: 50%; border: 1.5px solid var(--c-line-2); }
    .mspc-row.is-on .mspc-radio { border: 5px solid var(--c-gold); }
    .mspc-row-name { font-weight: 500; }
    .mspc-row-path { font-size: 12px; color: var(--c-muted); }
    .mspc-tag { margin-left: auto; font-size: 11px; font-weight: 600; padding: 1px 8px; border-radius: 999px; background: var(--c-tile); border: 1px solid var(--c-line); color: var(--c-muted); }
    .mspc-tag + .mspc-tag { margin-left: 4px; }
    .mspc-tag-muted { background: var(--c-bad-bg); border-color: transparent; color: var(--c-bad); }
    .mspc-empty { padding: 14px; color: var(--c-muted); }
    .mspc-note { margin-top: 14px; padding: 10px 14px; border-radius: 10px; background: var(--c-gold-bg); border: 1px solid var(--c-gold-line); font-size: 13px; color: var(--c-soft-text); }
    .mspc-note a { color: var(--c-gold-text); font-weight: 600; text-decoration: underline; }

    /* Description */
    .mspc-desc { margin-top: 18px; }

    /* Chips */
    .mspc-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .mspc-chip { min-height: 38px; padding: 0 16px; border-radius: 999px; border: 1px solid var(--c-line-2); background: var(--c-card); color: var(--c-ink); font: inherit; font-weight: 500; cursor: pointer; transition: all .15s; }
    .mspc-chip:hover { border-color: var(--c-gold); color: var(--c-gold-text); }
    .mspc-chip.is-on { background: var(--c-black); border-color: var(--c-black); color: var(--c-ivory); }
    .mspc-chip.is-on::before { content: "✓ "; color: var(--c-gold); }
    .dark .mspc-chip.is-on { background: var(--c-gold); border-color: var(--c-gold); color: #0e0d0c; }
    .mspc-chip-add { min-height: 26px; padding: 0 10px; font-size: 12px; border-style: dashed; color: var(--c-gold-text); font-weight: 600; }

    /* Images */
    .mspc-images { display: grid; grid-template-columns: 2fr 3fr; gap: 20px; }
    @media (max-width: 700px) { .mspc-images { grid-template-columns: 1fr; } }

    /* Search preview */
    .mspc-serp { padding: 14px 16px; border: 1px solid var(--c-line); border-radius: 10px; background: var(--c-head); margin-bottom: 6px; }
    .mspc-serp-url { font-size: 12px; color: var(--c-muted); }
    .mspc-serp-title { font-size: 17px; color: #1a0dab; margin: 2px 0; }
    .dark .mspc-serp-title { color: #8ab4f8; }
    .mspc-serp-desc { font-size: 13px; color: var(--c-soft-text); }

    /* Side */
    .mspc-summary { background: var(--c-black); color: var(--c-side-text); border-radius: var(--c-radius); padding: 18px 20px; }
    .mspc-summary-title { color: var(--c-gold); font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; margin-bottom: 10px !important; }
    .mspc-summary dl { margin: 0; display: grid; grid-template-columns: 100px 1fr; gap: 8px 10px; font-size: 13px; }
    .mspc-summary dt { color: var(--c-side-muted); }
    .mspc-summary dd { margin: 0; color: var(--c-ivory); font-weight: 500; }
    .mspc-break { word-break: break-all; }

    .mspc-switch-row { display: flex; justify-content: space-between; gap: 12px; align-items: center; padding-bottom: 14px; margin-bottom: 14px; border-bottom: 1px solid var(--c-row); }
    .mspc-switch { position: relative; flex: none; width: 44px; height: 24px; }
    .mspc-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
    .mspc-switch span { position: absolute; inset: 0; border-radius: 999px; background: var(--c-line-2); cursor: pointer; transition: background .15s; }
    .mspc-switch span::after { content: ""; position: absolute; left: 3px; top: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: transform .15s; }
    .mspc-switch input:checked + span { background: var(--c-gold); }
    .mspc-switch input:checked + span::after { transform: translateX(20px); }
    .mspc-switch input:focus-visible + span { box-shadow: 0 0 0 3px rgba(201, 162, 75, .3); }

    .mspc-order { display: flex; gap: 6px; align-items: center; }

    .mspc-check { list-style: none; padding: 14px 0 0; margin: 14px 0 0; border-top: 1px solid var(--c-row); display: grid; gap: 6px; font-size: 13px; }
    .mspc-check li { display: flex; align-items: center; gap: 8px; color: var(--c-muted); }
    .mspc-check a { color: inherit; }
    .mspc-check li.is-done { color: var(--c-ink); }
    .mspc-tick { display: grid; place-items: center; width: 18px; height: 18px; border-radius: 50%; border: 1.5px solid var(--c-line-2); font-size: 11px; font-weight: 700; }
    .mspc-check li.is-done .mspc-tick { background: var(--c-ok); border-color: var(--c-ok); color: #fff; }
</style>
