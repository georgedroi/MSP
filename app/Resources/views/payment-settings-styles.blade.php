@pushOnce('styles')
    <style>
        form:has(> .mp-pm) > div:first-of-type, .mp-payment-footer:not(.mp-pm-bar) { display: none !important; }
        .mp-pm { --pm-bg: #F4F2ED; --pm-line: #E4DFD4; --pm-line-2: #D9D3C7; --pm-gold: #B8913A; --pm-gold-text: #7A5A12; --pm-ink: #1B1A17; --pm-muted: #5C574D; --pm-ok: #2E7D4F; --pm-ok-text: #245A39; --pm-ok-bg: #E3F1E7; --pm-bad: #8C2717; --pm-bad-bg: #FBE7E3; margin-top: 8px; color: var(--pm-ink); }
        .mp-pm-page { display: flex; flex-direction: column; gap: 20px; max-width: 1180px; }
        .mp-pm .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .mp-pm button:focus-visible, .mp-pm a:focus-visible, .mp-pm input:focus-visible, .mp-pm textarea:focus-visible { outline: 2px solid var(--pm-gold-text); outline-offset: 2px; }
        .mp-pm-header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; }
        .mp-pm-crumb, .mp-pm-scope { margin: 0; font-size: 13px; color: var(--pm-muted); }
        .mp-pm-h1 { margin: 4px 0; font-size: 28px; font-weight: 700; line-height: 1.2; color: var(--pm-ink); }
        .mp-pm-sub { margin: 0 0 4px; max-width: 640px; font-size: 15px; line-height: 1.5; color: var(--pm-muted); }
        .mp-pm-header-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .mp-pm-pill { display: inline-flex; align-items: center; padding: 5px 10px; border-radius: 999px; background: #EEE9DF; color: var(--pm-muted); font-size: 13px; white-space: nowrap; }
        .mp-pm-pill-ok { background: var(--pm-ok-bg); color: var(--pm-ok-text); }
        .mp-pm-ghost { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 44px; padding: 0 16px; border: 1px solid var(--pm-line-2); border-radius: 8px; background: #fff; color: var(--pm-ink); font-size: 14px; text-decoration: none; cursor: pointer; }
        .mp-pm-ghost:hover { border-color: var(--pm-gold); }
        .mp-pm-ghost:disabled { cursor: default; opacity: .55; }
        .mp-pm-link, .mp-pm-link-danger { min-height: 44px; padding: 0 8px; border: 0; background: none; font-size: 14px; cursor: pointer; color: var(--pm-gold-text); text-decoration: underline; text-underline-offset: 3px; }
        .mp-pm-link-danger { color: var(--pm-bad); }
        .mp-pm-attention { padding: 14px 18px; border: 1px solid #EBCB8B; border-radius: 12px; background: #FFF6E5; color: #4A3B1C; }
        .mp-pm-attention h2 { margin: 0 0 6px; font-size: 14px; font-weight: 600; color: #6B4A07; }
        .mp-pm-attention ul { display: grid; gap: 4px; margin: 0; padding-inline-start: 18px; list-style: disc; font-size: 14px; line-height: 1.5; }
        .mp-pm-columns { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 20px; }
        .mp-pm-list { display: flex; flex: 1 1 300px; flex-direction: column; gap: 10px; max-width: 380px; min-width: 0; }
        .mp-pm-eyebrow { margin: 0; font-size: 12px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--pm-muted); }
        .mp-pm-card { padding: 12px; border: 1px solid var(--pm-line); border-radius: 12px; background: #fff; cursor: pointer; }
        .mp-pm-card.is-selected { padding: 11px; border: 2px solid var(--pm-gold); }
        .mp-pm-card.is-off .mp-pm-card-name, .mp-pm-card.is-off .mp-pm-card-summary { color: var(--pm-muted); }
        .mp-pm-card-row { display: flex; align-items: center; gap: 8px; }
        .mp-pm-move { display: flex; flex-direction: column; }
        .mp-pm-move button { width: 44px; height: 30px; border: 0; border-radius: 6px; background: none; color: var(--pm-muted); font-size: 12px; cursor: pointer; }
        .mp-pm-move button:hover:not(:disabled) { background: var(--pm-bg); color: var(--pm-ink); }
        .mp-pm-move button:disabled { opacity: .35; cursor: default; }
        .mp-pm-card-main { display: flex; flex: 1; flex-direction: column; align-items: flex-start; min-width: 0; min-height: 44px; padding: 4px 0; border: 0; background: none; text-align: start; cursor: pointer; }
        .mp-pm-card-name { font-size: 15px; font-weight: 600; color: var(--pm-ink); }
        .mp-pm-card-summary { margin-top: 2px; font-size: 13px; color: var(--pm-muted); overflow-wrap: anywhere; }
        .mp-pm-switch { position: relative; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; width: 52px; height: 44px; }
        .mp-pm-switch input[type="checkbox"] { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; z-index: 1; }
        .mp-pm-switch-track { position: relative; width: 44px; height: 26px; border-radius: 999px; background: #8F887B; transition: background .15s; }
        .mp-pm-switch-track::after { content: ''; position: absolute; top: 3px; inset-inline-start: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; transition: transform .15s; }
        .mp-pm-switch input:checked + .mp-pm-switch-track { background: var(--pm-ok); }
        .mp-pm-switch input:checked + .mp-pm-switch-track::after { transform: translateX(18px); }
        [dir="rtl"] .mp-pm-switch input:checked + .mp-pm-switch-track::after { transform: translateX(-18px); }
        .mp-pm-switch input:focus-visible + .mp-pm-switch-track { outline: 2px solid var(--pm-gold-text); outline-offset: 2px; }
        .mp-pm-chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0 0; padding: 0; padding-inline-start: 52px; list-style: none; }
        .mp-pm-chips li { display: inline-flex; gap: 4px; padding: 3px 8px; border-radius: 999px; font-size: 12px; }
        .mp-pm-chip-ok { background: var(--pm-ok-bg); color: var(--pm-ok-text); }
        .mp-pm-chip-bad { background: var(--pm-bad-bg); color: var(--pm-bad); }
        .mp-pm-note { margin: 4px 0 0; font-size: 13px; line-height: 1.5; color: var(--pm-muted); }
        .mp-pm-editor { flex: 999 1 480px; min-width: 0; overflow: hidden; border: 1px solid var(--pm-line); border-radius: 14px; background: #fff; }
        .mp-pm-editor-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid #EEE9DF; }
        .mp-pm-editor-head h2 { margin: 0; font-size: 20px; font-weight: 700; color: var(--pm-ink); }
        .mp-pm-editor-head p { margin: 2px 0 0; font-size: 14px; color: var(--pm-muted); }
        .mp-pm-tabs { display: flex; flex-wrap: wrap; gap: 4px; padding: 0 22px; border-bottom: 1px solid #EEE9DF; }
        .mp-pm-tabs button { min-height: 44px; padding: 12px; border: 0; border-bottom: 2px solid transparent; background: none; font-size: 14px; font-weight: 500; color: var(--pm-muted); cursor: pointer; }
        .mp-pm-tabs button[aria-selected="true"] { border-bottom-color: var(--pm-gold); font-weight: 600; color: var(--pm-ink); }
        .mp-pm-panel { display: flex; flex-direction: column; gap: 18px; padding: 22px; }
        .mp-pm-muted { margin: 0; font-size: 14px; color: var(--pm-muted); }
        .mp-pm-qr { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 16px; padding: 14px; border: 1px dashed var(--pm-line-2); border-radius: 12px; }
        .mp-pm-qr-preview { display: flex; align-items: center; justify-content: center; width: 120px; height: 120px; flex-shrink: 0; overflow: hidden; border-radius: 8px; background: var(--pm-bg); color: var(--pm-muted); font-size: 12px; text-align: center; }
        .mp-pm-qr-preview img { width: 100%; height: 100%; object-fit: contain; background: #fff; }
        .mp-pm-qr-body { flex: 1; min-width: 200px; }
        .mp-pm-qr-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
        .mp-pm-label, .mp-pm-field > label, .mp-pm-instr-head > label { margin: 0; font-size: 13px; font-weight: 600; color: var(--pm-ink); }
        .mp-pm-hint { margin: 2px 0 0; font-size: 12px; line-height: 1.5; color: #6B655A; }
        .mp-pm-changed { color: var(--pm-gold-text); }
        .mp-pm-error { margin: 0; font-size: 13px; color: var(--pm-bad); }
        p.mp-pm-hint.mp-pm-error { font-size: 12px; }
        .mp-pm-required { color: var(--pm-bad); }
        .mp-pm-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .mp-pm-field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
        .mp-pm-wide { grid-column: 1 / -1; }
        .mp-pm-field input[type="text"], .mp-pm-field textarea { width: 100%; min-height: 44px; padding: 10px 12px; border: 1px solid var(--pm-line-2); border-radius: 8px; background: #fff; color: var(--pm-ink); font-size: 14px; line-height: 1.5; }
        .mp-pm-field textarea { resize: vertical; }
        .mp-pm-field input:focus, .mp-pm-field textarea:focus { border-color: var(--pm-gold); }
        .mp-pm-field .is-changed { background: #FFFBF1; }
        .mp-pm-field .is-warn { border-color: #C0705F; }
        .mp-pm-instr-head, .mp-pm-instr-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
        .mp-pm-instr-foot .mp-pm-hint { flex: 1 1 240px; }
        .mp-pm-langs { display: flex; padding: 3px; border-radius: 8px; background: var(--pm-bg); }
        .mp-pm-langs button { display: inline-flex; align-items: center; gap: 5px; min-height: 38px; min-width: 44px; padding: 0 12px; border: 0; border-radius: 6px; background: transparent; font-size: 13px; color: var(--pm-ink); cursor: pointer; }
        .mp-pm-langs button[aria-pressed="true"] { background: #fff; font-weight: 600; box-shadow: 0 1px 2px rgba(27, 26, 23, .08); }
        .mp-pm-langs button.is-empty { color: var(--pm-bad); }
        .mp-pm-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--pm-bad); }
        .mp-pm-logo { padding-top: 18px; border-top: 1px solid #EEE9DF; }
        .mp-pm-logo .mp-payment-field > div { margin-bottom: 0; }
        .mp-pm-logo label span[class*="text-[10px]"] { display: none; }
        .mp-pm-logo p { font-style: normal; color: #6B655A; }
        .mp-pm-preview-list { display: flex; flex-direction: column; gap: 4px; padding: 6px; border: 1px solid var(--pm-line); border-radius: 12px; }
        .mp-pm-preview-item { display: flex; align-items: flex-start; gap: 10px; padding: 12px; border-radius: 8px; }
        .mp-pm-preview-item.is-selected { background: #FAF5E8; }
        .mp-pm-preview-item input { margin-top: 3px; accent-color: var(--pm-gold); }
        .mp-pm-preview-title { display: block; font-size: 15px; font-weight: 600; color: var(--pm-ink); }
        .mp-pm-preview-desc { display: block; font-size: 13px; color: var(--pm-muted); }
        .mp-pm-after { display: grid; gap: 8px; padding: 16px; border-radius: 12px; background: #FAF8F3; font-size: 14px; line-height: 1.6; }
        .mp-pm-after p { margin: 0; overflow-wrap: anywhere; }
        .mp-pm-after-instr { white-space: pre-line; }
        .mp-pm-bar.mp-config-footer { justify-content: flex-end; flex-wrap: wrap; gap: 12px; border-color: var(--pm-line); }
        .mp-pm-bar-status { margin-inline-end: auto; font-size: 14px; color: var(--pm-muted); }
        .mp-pm-bar-status.is-dirty { color: var(--pm-gold-text); font-weight: 600; }
        .mp-pm-save { min-height: 44px; }
        @media (max-width: 600px) {
            .mp-pm-h1 { font-size: 24px; }
            .mp-pm-list { max-width: none; }
            .mp-pm-grid { grid-template-columns: minmax(0, 1fr); }
            .mp-pm-panel, .mp-pm-editor-head { padding: 16px; }
            .mp-pm-tabs { padding: 0 10px; }
            .mp-pm-chips { padding-inline-start: 0; }
            .mp-pm-bar.mp-config-footer { padding: 10px 12px; }
        }
    </style>
@endPushOnce
