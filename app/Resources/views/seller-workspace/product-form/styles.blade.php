<style>
    .msw-pf [hidden], .msw-pf-bar [hidden] { display: none !important; }
    .msw-pf-intro { margin: 4px 0 20px; color: var(--msp-muted); font-size: 15px; }
    .msw-pf { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 24px; font-family: var(--msp-font); font-size: 15px; line-height: 1.45; color: var(--msp-ink); }
    .msw-pf-main { flex: 999 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 16px; }
    .msw-pf-side { flex: 1 1 280px; min-width: 0; display: flex; flex-direction: column; gap: 16px; }
    .msw-pf-card { display: flex; flex-direction: column; gap: 20px; padding: 24px; border: 1px solid var(--msp-line); border-radius: var(--msp-radius); background: #fff; }
    .msw-pf-card h2 { margin: 0; font-size: 18px; font-weight: 600; line-height: 1.3; color: var(--msp-ink); }
    .msw-pf-card h2 small { font-size: 15px; font-weight: 400; color: var(--msp-muted); }
    .msw-pf-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .msw-pf-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .msw-pf-label { display: block; font-weight: 600; color: var(--msp-ink); }
    .msw-pf-label small { font-weight: 400; color: var(--msp-muted); }
    .msw-pf-note { margin: 0; font-size: 13px; color: var(--msp-muted); }
    .msw-pf-note.is-bad, .msw-pf-error { margin: 0; font-size: 13px; color: var(--msp-bad); }
    .msw-pf-input { box-sizing: border-box; width: 100%; height: 44px; padding: 0 12px; border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; font: inherit; font-size: 15px; color: var(--msp-ink); }
    .msw-pf-input::placeholder { color: var(--msp-muted); }
    textarea.msw-pf-input { height: auto; padding: 12px; line-height: 1.5; resize: vertical; }
    .msw-pf-input:focus { border-color: var(--msp-gold); outline: 2px solid var(--msp-gold); outline-offset: 0; }
    .msw-pf-input[aria-invalid="true"], .msw-pf [aria-invalid="true"] { border-color: var(--msp-bad); }
    .msw-pf button, .msw-pf-bar button { font: inherit; cursor: pointer; }
    .msw-pf button:focus-visible, .msw-pf a:focus-visible, .msw-pf label:focus-within, .msw-pf [tabindex]:focus-visible, .msw-pf-bar button:focus-visible { outline: 2px solid var(--msp-gold); outline-offset: 2px; }
    .msw-pf-search { width: 240px; max-width: 100%; }
    .msw-pf-count-wrap { position: relative; }
    .msw-pf-count-wrap .msw-pf-input { padding-right: 72px; }
    .msw-pf-count { position: absolute; top: 50%; right: 12px; transform: translateY(-50%); font-size: 12px; color: var(--msp-muted); }
    .msw-pf-link { min-height: 44px; padding: 0; border: 0; background: none; color: var(--msp-gold-text); font-weight: 500; text-align: left; text-decoration: underline; }
    .msw-pf-link:hover { color: var(--msp-ink); }

    .msw-pf-photos { display: flex; flex-wrap: wrap; gap: 12px; }
    .msw-pf-photo-list { display: contents; margin: 0; padding: 0; list-style: none; }
    .msw-pf-photo { width: 112px; }
    .msw-pf-photo-img { box-sizing: border-box; display: block; width: 112px; height: 140px; aspect-ratio: 4 / 5; border: 1px solid var(--msp-line); border-radius: 8px; background: var(--msp-tile); object-fit: contain; }
    .msw-pf-photo.is-main .msw-pf-photo-img { border: 2px solid var(--msp-gold); }
    .msw-pf-photo-tools { display: flex; align-items: center; justify-content: space-between; min-height: 44px; font-size: 13px; }
    .msw-pf-photo-tools b { font-weight: 600; color: var(--msp-gold-text); white-space: nowrap; }
    .msw-pf-photo-tools .msw-pf-link { font-size: 13px; }
    .msw-pf-icon-button { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; padding: 0; border: 0; border-radius: 8px; background: none; color: var(--msp-muted); }
    .msw-pf-icon-button:hover { background: var(--msp-head); color: var(--msp-ink); }
    .msw-pf-icon-button .msw-icon { width: 16px; height: 16px; }
    .msw-pf-drop { position: relative; box-sizing: border-box; flex: 1 1 220px; display: flex; align-items: center; justify-content: center; gap: 14px; height: 140px; padding: 12px; border: 1.5px dashed var(--msp-gold); border-radius: 8px; background: var(--msp-gold-bg); color: var(--msp-ink); cursor: pointer; }
    .msw-pf-drop.is-over { background: #fff; }
    .msw-pf-drop[aria-invalid="true"], .msw-pf-drop.is-bad { border-color: var(--msp-bad); }
    .msw-pf-drop .msw-icon { flex: none; width: 28px; height: 28px; color: var(--msp-gold-text); }
    .msw-pf-drop b, .msw-pf-drop small { display: block; }
    .msw-pf-drop b { font-weight: 600; }
    .msw-pf-drop small { font-size: 13px; color: var(--msp-muted); }
    .msw-pf-drop small.msw-pf-drop-size { margin-top: 2px; font-weight: 600; color: var(--msp-ink); }
    .msw-pf-drop input { position: absolute; width: 1px; height: 1px; opacity: 0; }

    .msw-pf-cats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
    .msw-pf-cat, .msw-pf-pill { box-sizing: border-box; border: 1px solid var(--msp-line-2); background: #fff; color: var(--msp-ink); font-size: 14px; font-weight: 500; }
    .msw-pf-cat { min-height: 52px; padding: 8px 12px; border-radius: 8px; line-height: 1.25; text-align: left; }
    .msw-pf-pill { min-height: 44px; min-width: 48px; padding: 0 16px; border-radius: 22px; }
    .msw-pf-cat:hover, .msw-pf-pill:hover { border-color: var(--msp-ink); }
    .msw-pf-cat[aria-pressed="true"], .msw-pf-pill[aria-pressed="true"] { border-color: var(--msp-black); background: var(--msp-black); color: #fff; }
    .msw-pf-pills { display: flex; flex-wrap: wrap; gap: 8px; }
    .msw-pf-subs { display: flex; flex-direction: column; gap: 8px; }
    .msw-pf-sublabel { font-size: 14px; color: var(--msp-muted); }
    .msw-pf-extra { display: flex; flex-direction: column; gap: 12px; padding-top: 8px; }
    .msw-pf-extra-group { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 8px 0; border-top: 1px solid var(--msp-row-line); }
    .msw-pf-extra-group > b { flex: 0 0 100%; font-size: 13px; font-weight: 600; color: var(--msp-muted); }

    .msw-pf-row { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 16px 20px; }
    .msw-pf-grow { flex: 2 1 220px; }
    .msw-pf-grow-small { flex: 1 1 140px; }
    .msw-pf-inline { display: flex; align-items: center; gap: 8px; }
    .msw-pf-wrap { flex-wrap: wrap; }
    .msw-pf-divided { padding-top: 20px; border-top: 1px solid var(--msp-row-line); }
    .msw-pf-weight { width: 96px; flex: none; }
    .msw-pf-quick { padding: 0 10px; border-radius: 8px; }
    .msw-pf-button { box-sizing: border-box; flex: none; height: 44px; padding: 0 14px; border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; color: var(--msp-ink); font-weight: 500; white-space: nowrap; }
    .msw-pf-button:hover { border-color: var(--msp-ink); }
    .msw-pf-button:disabled { opacity: .55; cursor: progress; }
    .msw-pf-switch { display: flex; align-items: center; gap: 12px; min-height: 48px; padding: 0; border: 0; background: none; color: var(--msp-ink); text-align: left; }
    .msw-pf-switch b, .msw-pf-switch small { display: block; }
    .msw-pf-switch b { font-weight: 600; }
    .msw-pf-switch small { font-size: 13px; color: var(--msp-muted); }
    .msw-pf-switch-track { position: relative; flex: none; display: block; width: 44px; height: 26px; border-radius: 13px; background: var(--msp-side-muted); transition: background .15s; }
    .msw-pf-switch-track span { position: absolute; top: 3px; left: 3px; display: block; width: 20px; height: 20px; border-radius: 10px; background: #fff; transition: left .15s; }
    .msw-pf-switch[aria-checked="true"] .msw-pf-switch-track { background: var(--msp-black); }
    .msw-pf-switch[aria-checked="true"] .msw-pf-switch-track span { left: 21px; }
    #msw-pf-sale-fields { display: flex; flex-direction: column; gap: 8px; padding-top: 10px; }

    .msw-pf-modes { display: flex; flex-wrap: wrap; gap: 8px; }
    .msw-pf-mode { flex: 1 1 220px; min-height: 60px; padding: 8px 16px; border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; color: var(--msp-ink); text-align: left; }
    .msw-pf-mode b, .msw-pf-mode small { display: block; }
    .msw-pf-mode b { font-weight: 600; }
    .msw-pf-mode small { font-size: 13px; color: var(--msp-muted); }
    .msw-pf-mode[aria-pressed='true'] { border-color: var(--msp-black); background: var(--msp-black); color: #fff; }
    .msw-pf-mode[aria-pressed='true'] small { color: var(--msp-ivory); }
    .msw-pf-versions, .msw-pf-options, .msw-pf-versions-list { display: flex; flex-direction: column; gap: 16px; }
    .msw-pf-option { display: flex; flex-direction: column; gap: 10px; padding: 16px; border-radius: 8px; background: var(--msp-head); }
    .msw-pf-option-head { display: flex; flex-direction: column; gap: 6px; }
    .msw-pf-option-name { width: 220px; max-width: 100%; font-weight: 600; }
    .msw-pf-muted-link { color: var(--msp-muted); font-weight: 400; }
    .msw-pf-values { display: flex; flex-wrap: wrap; gap: 8px; margin: 0; padding: 0; list-style: none; }
    .msw-pf-value { box-sizing: border-box; display: flex; align-items: center; gap: 4px; min-height: 44px; padding: 0 2px 0 6px; border: 1px solid var(--msp-gold-line); border-radius: 22px; background: var(--msp-gold-bg); font-size: 14px; }
    .msw-pf-value.is-bad { border-color: var(--msp-bad); }
    .msw-pf-value-move { min-height: 40px; padding: 0 6px; border: 0; background: none; color: var(--msp-ink); font-weight: 500; cursor: grab; }
    .msw-pf-value-remove { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 40px; padding: 0; border: 0; background: none; color: var(--msp-muted); }
    .msw-pf-value-remove .msw-icon { width: 12px; height: 12px; }
    .msw-pf-value-pic { position: relative; box-sizing: border-box; flex: none; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; border: 1px solid var(--msp-gold-line); border-radius: 16px; background-color: #fff; background-position: center; background-size: cover; color: var(--msp-gold-text); cursor: pointer; }
    .msw-pf-value-pic.is-empty { border-style: dashed; border-color: var(--msp-gold-hover); }
    .msw-pf-value-pic input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .msw-pf-value-input { width: 240px; max-width: 100%; }
    .msw-pf-notes { display: flex; flex-direction: column; gap: 8px; }
    .msw-pf-note-row { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 12px; }
    .msw-pf-note-row label { flex: 0 0 160px; font-size: 14px; }
    .msw-pf-note-row .msw-pf-input { flex: 1 1 220px; }
    .msw-pf-dashed { align-self: flex-start; min-height: 44px; padding: 0 16px; border: 1px dashed var(--msp-gold); border-radius: 8px; background: #fff; color: var(--msp-gold-text); font-weight: 500; }
    .msw-pf-dark, .msw-pf-dark:hover { border-color: var(--msp-black-3); background: var(--msp-black-3); color: #fff; }
    .msw-pf-all { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .msw-pf-all b { margin-right: 4px; font-weight: 600; }
    .msw-pf-all .msw-pf-input { width: 130px; }
    .msw-pf-tablewrap { overflow-x: auto; border: 1px solid var(--msp-line); border-radius: 8px; }
    .msw-pf-table { width: 100%; min-width: 640px; border-collapse: collapse; font-size: 14px; }
    .msw-pf-table caption { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
    .msw-pf-table th, .msw-pf-table td { padding: 6px; border-bottom: 1px solid var(--msp-row-line); text-align: left; vertical-align: top; }
    .msw-pf-table thead th { padding: 10px 6px; background: var(--msp-head); font-weight: 600; color: var(--msp-ink); }
    .msw-pf-table th:first-child { padding-left: 12px; }
    .msw-pf-table tbody th { padding-top: 16px; font-weight: 500; white-space: nowrap; }
    .msw-pf-table tbody tr:last-child > * { border-bottom: 0; }
    .msw-pf-table .msw-pf-input.is-bad, .msw-pf-input.is-bad, .msw-pf-dates.is-bad { border-color: var(--msp-bad); color: var(--msp-bad); }
    .msw-pf-dates { min-height: 32px; font-size: 13px; }
    .msw-pf-dialog-note { padding: 0 20px; }

    .msw-pf-editor-wrap { border: 1px solid var(--msp-line-2); border-radius: 8px; background: #fff; }
    .msw-pf-editor-wrap:focus-within { border-color: var(--msp-gold); outline: 2px solid var(--msp-gold); }
    .msw-pf-editor-wrap.is-bad { border-color: var(--msp-bad); }
    .msw-pf-tools { display: flex; flex-wrap: wrap; gap: 4px; padding: 4px; border-bottom: 1px solid var(--msp-row-line); }
    .msw-pf-tools .msw-pf-icon-button { color: var(--msp-soft-text); }
    .msw-pf-tool-text { display: inline-flex; align-items: center; gap: 6px; height: 44px; padding: 0 12px; border: 0; border-radius: 8px; background: none; color: var(--msp-soft-text); font-size: 14px; font-weight: 500; }
    .msw-pf-tool-text:hover { background: var(--msp-head); }
    .msw-pf-tool-text .msw-icon { width: 18px; height: 18px; }
    .msw-pf-editor { min-height: 180px; max-height: 520px; overflow-y: auto; padding: 12px; line-height: 1.55; outline: none; }
    .msw-pf-editor.is-empty::before { content: attr(data-placeholder); color: var(--msp-muted); pointer-events: none; }
    .msw-pf-editor img { max-width: 100%; height: auto; }
    .msw-pf-editor p { margin: 0 0 8px; }
    .msw-pf-progress { display: flex; align-items: center; gap: 12px; font-size: 13px; color: var(--msp-muted); }
    .msw-pf-progress-bar { flex: none; display: block; width: 120px; height: 6px; overflow: hidden; border-radius: 3px; background: var(--msp-row-line); }
    .msw-pf-progress-bar span { display: block; height: 6px; background: var(--msp-gold); }
    .msw-pf-progress-bar span.is-done { background: var(--msp-ok); }
    .msw-pf-count-low { top: auto; bottom: 10px; transform: none; }
    .msw-pf-details { display: flex; flex-direction: column; gap: 18px; }
    .msw-pf-details:empty { display: none; }
    .msw-pf-detail { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 8px 16px; }
    .msw-pf-detail-label { flex: 0 0 150px; padding-top: 11px; font-weight: 500; }
    .msw-pf-detail-control { flex: 1 1 300px; display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .msw-pf-detail .msw-pf-pills { gap: 6px; }
    .msw-pf-detail .msw-pf-pill { padding: 0 14px; }
    .msw-pf-detail .msw-pf-pills.is-bad .msw-pf-pill { border-color: var(--msp-bad); }
    .msw-pf-short-input { max-width: 200px; }
    .msw-pf-switches { display: flex; flex-direction: column; gap: 6px; }
    #msw-pf-store .msw-pf-head { align-items: baseline; }

    .msw-pf-side > .msw-pf-card:first-child { position: sticky; top: 16px; }
    .msw-pf-checklist { display: flex; flex-direction: column; gap: 2px; margin: 0; padding: 0; list-style: none; }
    .msw-pf-check { box-sizing: border-box; display: flex; align-items: center; gap: 10px; width: 100%; min-height: 40px; padding: 4px 6px; border: 0; border-radius: 6px; background: none; color: var(--msp-ink); font-size: 14px; text-align: left; }
    .msw-pf-check:hover { background: var(--msp-head); }
    .msw-pf-check-mark { box-sizing: border-box; flex: none; display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; border: 1.5px solid var(--msp-line-2); border-radius: 10px; font-size: 12px; font-weight: 700; color: #fff; }
    .is-done .msw-pf-check-mark { border-color: var(--msp-ok); background: var(--msp-ok); }
    .is-done .msw-pf-check { color: var(--msp-muted); }
    .msw-pf-preview { display: flex; flex-direction: column; gap: 6px; }
    .msw-pf-preview-photo { display: flex; align-items: center; justify-content: center; aspect-ratio: 1; border-radius: 8px; background: var(--msp-head) center / cover no-repeat; color: var(--msp-muted); font-size: 13px; }
    .msw-pf-preview-photo.has-photo span { display: none; }
    .msw-pf-preview-badges { display: flex; gap: 6px; min-height: 0; }
    .msw-pf-preview-badges span { padding: 2px 8px; border-radius: 4px; background: var(--msp-black); color: #fff; font-size: 12px; font-weight: 600; }
    .msw-pf-preview-badges .is-sale { background: var(--msp-bad); }
    .msw-pf-preview-name { margin: 0; font-weight: 500; overflow-wrap: anywhere; }
    .msw-pf-preview-name.is-empty { color: var(--msp-muted); }
    .msw-pf-preview-price { display: flex; flex-wrap: wrap; align-items: baseline; gap: 8px; margin: 0; }
    .msw-pf-preview-price s { color: var(--msp-muted); font-size: 14px; }
    .msw-pf-bar { position: sticky; bottom: 0; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px; margin: 24px -16px -24px; padding: 12px 16px; border-top: 1px solid var(--msp-line); background: #fff; box-shadow: 0 -4px 16px rgba(0, 0, 0, .06); font-family: var(--msp-font); }
    .msw-pf-bar-status { flex: 1 1 280px; margin: 0; font-size: 14px; color: var(--msp-soft-text); }
    .msw-pf-bar-status.is-bad { color: var(--msp-bad); }
    .msw-pf-bar-buttons { display: flex; gap: 8px; margin-left: auto; }
    .msw-pf-bar .msw-button { min-height: 44px; }

    .msw-pf-dialog { max-width: min(480px, calc(100vw - 32px)); }
    .msw-pf-dialog .msw-modal-body p { margin: 0; }
    .msw-pf-dialog .msw-modal-foot { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }
    .msw-pf-dialog .msw-button { min-height: 44px; }

    @media (max-width: 860px) {
        .msw-pf-cats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .msw-pf-card { padding: 18px; }
        .msw-pf-search { width: 100%; }
    }
</style>
