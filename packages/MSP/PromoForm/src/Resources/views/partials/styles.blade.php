@pushOnce('styles')
<style>
    .mspf {
        --mspf-ink: var(--msp-ink, #1a1816);
        --mspf-black: var(--msp-black, #0e0d0c);
        --mspf-black-2: var(--msp-black-2, #171513);
        --mspf-black-3: var(--msp-black-3, #2a2621);
        --mspf-black-hover: var(--msp-black-hover, #1f1d1a);
        --mspf-ivory: var(--msp-ivory, #f2ece2);
        --mspf-text: var(--msp-ink, #1a1816);
        --mspf-soft-text: var(--msp-soft-text, #4a443b);
        --mspf-muted: var(--msp-muted, #6b645a);
        --mspf-side-text: var(--msp-side-text, #cfc8bc);
        --mspf-side-muted: var(--msp-side-muted, #a39b8e);
        --mspf-line: var(--msp-line, #e7e1d6);
        --mspf-line-strong: var(--msp-line-2, #d8d0c2);
        --mspf-row-line: var(--msp-row-line, #efeae1);
        --mspf-page: var(--msp-ground, #f5f2ec);
        --mspf-soft: var(--msp-head, #faf8f4);
        --mspf-tile: var(--msp-tile, #f7f4ef);
        --mspf-card: #ffffff;
        --mspf-gold: var(--msp-gold, #c9a24b);
        --mspf-gold-hover: var(--msp-gold-hover, #b88f38);
        --mspf-gold-text: var(--msp-gold-text, #7a5a1e);
        --mspf-gold-soft: var(--msp-gold-bg, #fbf6ea);
        --mspf-gold-line: var(--msp-gold-line, #ead9ae);
        --mspf-gold-light: var(--msp-gold, #c9a24b);
        --mspf-red: var(--msp-bad, #7d1e2c);
        --mspf-red-bg: var(--msp-bad-bg, #f6e0e3);
        --mspf-wine-line: var(--msp-wine-line, #e6c7cd);
        --mspf-green: var(--msp-ok, #1e5631);
        --mspf-green-bg: var(--msp-ok-bg, #e3f1e6);
        --mspf-radius: var(--msp-radius, 12px);
        font-family: var(--msp-font, Inter, system-ui, -apple-system, "Segoe UI", sans-serif);
        color: var(--mspf-text);
        font-size: 14px;
        line-height: 1.45;
        padding-top: 4px;
    }

    .dark .mspf {
        --mspf-ink: #f2ece2;
        --mspf-text: #e8e2d8;
        --mspf-soft-text: #cfc8bc;
        --mspf-muted: #a39b8e;
        --mspf-line: #2a2621;
        --mspf-line-strong: #3a352f;
        --mspf-soft: #171513;
        --mspf-tile: #1f1d1a;
        --mspf-card: #12110f;
        --mspf-gold-soft: #2a2419;
        --mspf-gold-line: #5a4a2a;
        --mspf-gold-text: #e0c27d;
    }

    .mspf-loading { padding: 40px; color: #7e8387; }

    .mspf-head { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
    .mspf-head h1 { font-size: 20px; font-weight: 700; color: var(--mspf-ink); margin: 0; letter-spacing: -.01em; }
    .mspf-head-sub { margin: 2px 0 0; font-size: 12px; color: var(--mspf-muted); }
    .mspf-head-actions { display: flex; align-items: center; gap: 18px; }
    .mspf-templates { margin-bottom: 16px; }
    .mspf-templates p { margin: 0 0 8px; font-size: 12px; font-weight: 600; color: var(--mspf-muted); }
    .mspf-templates div { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 2px; }
    .mspf-templates a { display: flex; flex: none; flex-direction: column; gap: 2px; min-width: 150px; padding: 10px 14px; border: 1px solid var(--mspf-line); border-radius: 10px; background: #fff; color: var(--mspf-ink); text-decoration: none; }
    .mspf-templates a.is-on { border-color: var(--mspf-ink); box-shadow: inset 0 0 0 1px var(--mspf-ink); }
    .mspf-templates b { font-size: 13px; }
    .mspf-templates small { font-size: 11px; color: var(--mspf-muted); }
    .mspf-link { font-size: 12px; color: var(--mspf-muted); text-decoration: underline; text-underline-offset: 3px; }
    .mspf-link:hover { color: var(--mspf-ink); }
    .mspf-btn-text { font-size: 14px; font-weight: 600; color: var(--mspf-soft-text); text-decoration: none; }
    .mspf-btn-text:hover { color: var(--mspf-ink); }

    .mspf-btn { display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 16px; border-radius: 10px; border: 1px solid var(--mspf-line-strong); background: var(--mspf-card); color: var(--mspf-ink); font-weight: 600; font-size: 14px; cursor: pointer; white-space: nowrap; transition: background .15s, border-color .15s, color .15s; }
    .mspf-btn:hover { border-color: var(--mspf-ink); }
    .mspf-btn-primary { background: var(--mspf-black); color: var(--mspf-ivory); border-color: var(--mspf-black); }
    .mspf-btn-primary:hover { background: var(--mspf-black-hover); border-color: var(--mspf-black-hover); box-shadow: inset 0 -2px 0 var(--mspf-gold); }
    .dark .mspf-btn-primary { background: var(--mspf-gold); border-color: var(--mspf-gold); color: #0e0d0c; }
    .mspf-btn[disabled] { opacity: .6; cursor: wait; }
    .mspf-btn-block { width: 100%; height: 42px; margin-top: 16px; }

    .mspf-alert { border: 1px solid var(--mspf-wine-line); box-shadow: inset 3px 0 0 var(--mspf-red); background: var(--mspf-red-bg); color: var(--mspf-red); border-radius: var(--mspf-radius); padding: 12px 16px; margin-bottom: 16px; font-size: 13px; }
    .dark .mspf-alert { background: #241513; border-color: #4a2621; color: #eeb4aa; }
    .mspf-alert ul { margin: 6px 0 0 18px; list-style: disc; }
    .mspf-alert a { color: inherit; text-decoration: underline; }

    .mspf-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 12px; align-items: start; }
    .mspf-main { display: flex; flex-direction: column; gap: 12px; min-width: 0; }
    .mspf-sticky { position: sticky; top: 72px; display: flex; flex-direction: column; gap: 12px; }
    @media (max-width: 1180px) {
        .mspf-grid { grid-template-columns: 1fr; }
        .mspf-side { order: -1; }
        .mspf-sticky { position: static; }
    }

    .mspf-card { background: var(--mspf-card); border: 1px solid var(--mspf-line); border-radius: var(--mspf-radius); padding: 16px 18px 18px; box-shadow: 0 1px 2px rgba(14, 13, 12, .04); }
    .mspf-card-head { display: flex; gap: 12px; align-items: flex-start; margin: -16px -18px 16px; padding: 14px 18px; border-bottom: 1px solid var(--mspf-row-line); }
    .mspf-card-head h2 { font-size: 16px; font-weight: 600; color: var(--mspf-ink); margin: 0; }
    .mspf-card-head h2 em { font-style: normal; font-weight: 500; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: var(--mspf-muted); margin-left: 8px; }
    .mspf-card-head p { color: var(--mspf-muted); font-size: 12px; margin: 2px 0 0; }
    .mspf-step { flex: none; width: 24px; height: 24px; border-radius: 8px; background: var(--mspf-black-3); box-shadow: inset 3px 0 0 var(--mspf-gold); color: var(--mspf-ivory); font-weight: 700; font-size: 12px; display: grid; place-items: center; margin-top: 1px; }
    

    .mspf-tiles { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; margin-bottom: 18px; }
    @media (max-width: 1400px) { .mspf-tiles { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .mspf-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .mspf-tile { position: relative; text-align: left; border: 1px solid var(--mspf-line); background: var(--mspf-card); border-radius: 10px; padding: 12px 12px 12px 14px; cursor: pointer; display: flex; flex-direction: column; gap: 2px; overflow: hidden; transition: border-color .15s, background .15s; }
    .mspf-tile:hover { border-color: var(--mspf-gold-line); background: var(--mspf-tile); }
    .mspf-tile.is-on { border-color: var(--mspf-gold); background: var(--mspf-gold-soft); }
    .mspf-tile.is-on::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--mspf-gold); }
    .mspf-tile-check { position: absolute; top: 8px; right: 8px; width: 18px; height: 18px; border-radius: 50%; background: var(--mspf-gold); color: #fff; font-size: 11px; display: grid; place-items: center; }
    .mspf-tile-icon { font-weight: 800; font-size: 14px; color: var(--mspf-gold-text); height: 22px; }
    .mspf-tile-title { font-weight: 700; color: var(--mspf-ink); font-size: 13px; }
    .mspf-tile-sub { font-size: 11px; color: var(--mspf-muted); line-height: 1.35; }

    .mspf-row { display: flex; flex-wrap: wrap; gap: 12px 16px; align-items: flex-start; margin-bottom: 2px; }
    .mspf-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
    .mspf-field > label { font-weight: 500; font-size: 12px; color: var(--mspf-text); }
    .mspf-w-xs { width: 130px; }
    .mspf-w-sm { width: 210px; }
    .mspf-w-md { width: 280px; }
    .mspf-grow { flex: 1; min-width: 220px; align-self: center; }
    .mspf-full { flex-basis: 100%; margin-top: -8px; }
    .mspf-self-start { align-self: flex-start; margin-top: 28px; }
    .mspf input[type=text], .mspf input[type=datetime-local], .mspf textarea, .mspf select {
        width: 100%; height: 40px; border: 1px solid var(--mspf-line); border-radius: 6px; padding: 0 12px; font-size: 14px; background: var(--mspf-card); color: var(--mspf-ink); outline: none; transition: border-color .15s, box-shadow .15s;
    }
    .mspf textarea { height: auto; padding: 10px 12px; resize: vertical; }
    .mspf input::placeholder, .mspf textarea::placeholder { color: var(--mspf-side-muted); }
    .mspf input:focus, .mspf textarea:focus, .mspf select:focus { border-color: var(--mspf-gold); box-shadow: 0 0 0 3px rgba(201, 162, 75, .16); }
    .mspf-affix { display: flex; align-items: stretch; border: 1px solid var(--mspf-line); border-radius: 6px; background: var(--mspf-card); overflow: hidden; }
    .mspf-affix:focus-within { border-color: var(--mspf-gold); box-shadow: 0 0 0 3px rgba(201, 162, 75, .16); }
    .mspf .mspf-affix input { border: 0 !important; box-shadow: none !important; font-size: 15px; font-weight: 600; }
    .mspf-prefix, .mspf-suffix { display: grid; place-items: center; padding: 0 12px; background: var(--mspf-tile); color: var(--mspf-muted); font-weight: 600; font-size: 12px; }
    .mspf-prefix { border-right: 1px solid var(--mspf-line); }
    .mspf-suffix { border-left: 1px solid var(--mspf-line); }
    .has-error input, .has-error .mspf-affix { border-color: var(--mspf-red) !important; }
    .mspf-hint { font-size: 12px; color: var(--mspf-muted); margin: 0; line-height: 1.4; }
    .mspf-error { font-size: 12px; color: var(--mspf-red); margin: 0; }
    .mspf-muted { color: var(--mspf-muted); }
    .mspf-ok { color: var(--mspf-green); background: var(--mspf-green-bg); font-weight: 600; padding: 1px 8px; border-radius: 999px; }
    .mspf-bad { color: var(--mspf-red); background: var(--mspf-red-bg); font-weight: 600; padding: 1px 8px; border-radius: 999px; }

    .mspf-quick { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; font-size: 12px; color: var(--mspf-muted); }
    .mspf-row > .mspf-quick { align-self: center; margin-top: 10px; }
    .mspf-chip { height: 26px; padding: 0 10px; border-radius: 999px; border: 1px solid var(--mspf-line-strong); background: var(--mspf-card); color: var(--mspf-text); font-size: 12px; font-weight: 500; cursor: pointer; transition: border-color .15s, background .15s; }
    .mspf-chip:hover { border-color: var(--mspf-gold); color: var(--mspf-gold-text); }
    .mspf-chip.is-on { background: var(--mspf-black); border-color: var(--mspf-black); color: var(--mspf-ivory); }
    .dark .mspf-chip.is-on { background: var(--mspf-gold); border-color: var(--mspf-gold); color: #0e0d0c; }
    .mspf-chip-add { border-style: dashed; color: var(--mspf-gold-text); font-weight: 600; }
    .mspf-chip-add:hover { border-color: var(--mspf-gold); background: var(--mspf-gold-soft); }

    .mspf-check { display: flex; gap: 10px; align-items: center; cursor: pointer; padding: 6px 0; font-weight: 500; color: var(--mspf-ink); }
    .mspf-check input { width: 16px; height: 16px; accent-color: var(--mspf-gold); }
    .mspf-check small { color: var(--mspf-muted); font-weight: 400; }

    .mspf-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 16px; }
    .mspf-seg button { position: relative; overflow: hidden; text-align: left; border: 1px solid var(--mspf-line); border-radius: 10px; padding: 12px 14px 12px 16px; background: var(--mspf-card); cursor: pointer; display: flex; flex-direction: column; gap: 2px; transition: border-color .15s, background .15s; }
    .mspf-seg button:hover { border-color: var(--mspf-gold-line); background: var(--mspf-tile); }
    .mspf-seg button strong { color: var(--mspf-ink); font-size: 14px; }
    .mspf-seg button span { color: var(--mspf-muted); font-size: 12px; }
    .mspf-seg button.is-on { border-color: var(--mspf-gold); background: var(--mspf-gold-soft); }
    .mspf-seg button.is-on::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--mspf-gold); }
    @media (max-width: 560px) { .mspf-seg { grid-template-columns: 1fr; } }

    .mspf-code-row { display: flex; gap: 8px; max-width: 460px; }
    .mspf .mspf-code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 17px; font-weight: 700; letter-spacing: .08em; height: 42px; text-transform: uppercase; }
    .mspf-code-row .mspf-btn { height: 42px; }
    .mspf-code-meta { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; font-size: 12px; min-height: 22px; }
    .mspf-suggest { display: inline-flex; gap: 6px; align-items: center; color: var(--mspf-muted); }

    .mspf-pills { display: flex; flex-wrap: wrap; gap: 8px; }
    .mspf-pill { position: relative; display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 14px; border-radius: 999px; border: 1px solid var(--mspf-line-strong); background: var(--mspf-card); font-weight: 500; font-size: 13px; color: var(--mspf-text); cursor: pointer; user-select: none; transition: border-color .15s, background .15s; }
    .mspf-pill:hover { border-color: var(--mspf-gold); }
    .mspf-pill input { position: absolute; opacity: 0; pointer-events: none; }
    .mspf-pill.is-on { border-color: var(--mspf-black); background: var(--mspf-black); color: var(--mspf-ivory); }
    .mspf-pill.is-on::before { content: '✓'; color: var(--mspf-gold); font-size: 11px; }
    .dark .mspf-pill.is-on { background: var(--mspf-gold); border-color: var(--mspf-gold); color: #0e0d0c; }

    .mspf-adv { border: 1px solid var(--mspf-line); border-radius: 10px; padding: 0 14px 6px; margin: 2px 0 14px; background: var(--mspf-card); }
    .mspf-adv-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; color: var(--mspf-ink); background: var(--mspf-soft); margin: 0 -14px 10px; padding: 8px 14px; border-bottom: 1px solid var(--mspf-row-line); border-radius: 10px 10px 0 0; font-size: 13px; }
    .mspf-inline { display: inline-flex; gap: 8px; align-items: center; font-size: 12px; color: var(--mspf-muted); }
    .mspf .mspf-inline select { width: auto; height: 32px; font-size: 13px; }

    .mspf-more { padding: 0; }
    .mspf-more-toggle { width: 100%; display: flex; gap: 10px; align-items: center; padding: 14px 18px; background: none; border: 0; cursor: pointer; text-align: left; font-size: 16px; font-weight: 600; color: var(--mspf-ink); }
    .mspf-more-toggle .mspf-muted { font-weight: 400; font-size: 12px; }
    .mspf-caret { margin-left: auto; width: 26px; height: 26px; border-radius: 8px; border: 1px solid var(--mspf-line-strong); display: grid; place-items: center; font-size: 16px; line-height: 1; color: var(--mspf-text); }
    .mspf-more.is-open .mspf-more-toggle { border-bottom: 1px solid var(--mspf-row-line); }
    .mspf-more-body { padding: 16px 18px; }

    .mspf-preview-label { margin: 0 0 -4px 2px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .1em; color: var(--mspf-muted); }
    .mspf-ticket { position: relative; background: var(--mspf-black); color: var(--mspf-side-text); border-radius: var(--mspf-radius); padding: 16px 18px 18px; overflow: hidden; box-shadow: inset 3px 0 0 var(--mspf-gold); }
    .mspf-ticket.is-off { filter: grayscale(1); opacity: .7; }
    .mspf-ticket-top { display: flex; justify-content: space-between; align-items: center; font-size: 10px; text-transform: uppercase; letter-spacing: .12em; color: var(--mspf-side-muted); }
    .mspf-ticket-headline { font-size: 24px; font-weight: 800; line-height: 1.15; margin: 12px 0; color: var(--mspf-ivory); letter-spacing: -.01em; }
    .mspf-ticket-code { display: inline-block; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 700; letter-spacing: .1em; font-size: 16px; color: var(--mspf-gold); background: var(--mspf-black-3); border: 1px dashed var(--mspf-gold); border-radius: 6px; padding: 6px 12px; margin-bottom: 14px; word-break: break-all; }
    .mspf-ticket-lines { list-style: none; margin: 0; padding: 12px 0 0; border-top: 1px solid var(--mspf-black-3); display: flex; flex-direction: column; gap: 6px; font-size: 13px; color: var(--mspf-side-text); }
    .mspf-ticket-lines li { display: flex; gap: 8px; }
    .mspf-ticket-lines li::before { content: ''; flex: none; width: 5px; height: 5px; border-radius: 50%; background: var(--mspf-gold); margin-top: 7px; }
    .mspf-badge { padding: 2px 8px; border-radius: 999px; font-weight: 600; letter-spacing: .08em; border: 1px solid; }
    .mspf-badge.is-live { color: var(--mspf-green); border-color: var(--mspf-green-bg); background: var(--mspf-green-bg); }
    .mspf-badge.is-scheduled { color: var(--mspf-gold-text); border-color: var(--mspf-gold-line); background: var(--mspf-gold-soft); }
    .mspf-badge.is-ended, .mspf-badge.is-off { color: var(--mspf-side-text); border-color: var(--mspf-black-3); background: var(--mspf-black-3); }

    .mspf-side-card { padding: 16px 18px; }
    .mspf-side-title { font-size: 16px; font-weight: 600; color: var(--mspf-ink); margin: 0 0 12px; }
    .mspf-side-card .mspf-field { margin-bottom: 12px; }

    .mspf-switch { position: relative; display: flex; align-items: center; gap: 10px; cursor: pointer; font-weight: 500; font-size: 13px; color: var(--mspf-ink); }
    .mspf-switch input { position: absolute; opacity: 0; pointer-events: none; }
    .mspf-switch-ui { width: 36px; height: 20px; border-radius: 999px; background: var(--mspf-line-strong); position: relative; transition: background .15s; flex: none; }
    .mspf-switch-ui::after { content: ''; position: absolute; top: 3px; left: 3px; width: 14px; height: 14px; border-radius: 50%; background: #fff; transition: transform .15s; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
    .mspf-switch input:checked + .mspf-switch-ui { background: var(--mspf-green); }
    .mspf-switch input:checked + .mspf-switch-ui::after { transform: translateX(16px); }
    .mspf-switch input:focus-visible + .mspf-switch-ui { box-shadow: 0 0 0 3px rgba(201, 162, 75, .35); }
</style>
@endPushOnce
