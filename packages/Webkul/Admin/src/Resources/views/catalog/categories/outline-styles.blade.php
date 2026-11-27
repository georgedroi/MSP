@pushOnce('styles')
    <style>
        .mp-category-outline { --mp-outline-border: #d1d5db; --mp-outline-muted: #4b5563; --mp-outline-text: #111827; --mp-outline-surface: #fff; box-sizing: border-box; max-width: 860px; padding: 16px; border: 1px solid var(--mp-outline-border); border-radius: 12px; background: var(--mp-outline-surface); color: var(--mp-outline-text); }
        .mp-category-outline h2 { margin: 0 0 8px; font-size: 18px; font-weight: 600; }
        .mp-category-outline h3 { margin: 0 0 8px; font-size: 15px; font-weight: 600; }
        .mp-category-outline-help { margin: 0 0 14px; padding-inline-start: 18px; list-style: disc; color: var(--mp-outline-muted); font-size: 14px; line-height: 1.6; }
        .mp-category-outline label { display: block; margin-block-end: 6px; font-size: 14px; font-weight: 500; }
        .mp-category-outline textarea { box-sizing: border-box; display: block; width: 100%; padding: 10px 12px; border: 1px solid var(--mp-outline-border); border-radius: 8px; background: var(--mp-outline-surface); color: var(--mp-outline-text); font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 16px; line-height: 1.6; tab-size: 2; white-space: pre; overflow-x: auto; resize: vertical; }
        .mp-category-outline-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; margin-block-start: 12px; }
        .mp-category-outline-actions a { color: #2563eb; font-size: 14px; padding: 10px 0; }
        .mp-category-outline :is(button, .primary-button, .secondary-button) { min-height: 44px; }
        .mp-category-outline-result { margin-block-start: 18px; padding-block-start: 16px; border-block-start: 1px solid var(--mp-outline-border); font-size: 14px; }
        .mp-category-outline-changes, .mp-category-outline-errors { margin: 0 0 14px; padding: 0; list-style: none; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 14px; line-height: 1.7; overflow-wrap: anywhere; }
        .mp-category-outline-changes li::before { display: inline-block; width: 1.6em; font-weight: 700; }
        .mp-category-outline-changes [data-change=add]::before { content: '+'; color: #15803d; }
        .mp-category-outline-changes [data-change=rename]::before { content: '~'; color: #1d4ed8; }
        .mp-category-outline-changes [data-change=move]::before, .mp-category-outline-changes [data-change=order]::before { content: '>'; color: #1d4ed8; }
        .mp-category-outline-changes [data-change=hide]::before { content: '-'; color: #b45309; }
        .mp-category-outline-changes [data-change=show]::before { content: '+'; color: #15803d; }
        .mp-category-outline-errors li, .mp-category-outline-error { color: #b91c1c; }
        .mp-category-outline-note { margin: 0 0 14px; color: #b45309; }
        .mp-category-outline-rows { margin: 0 0 14px; padding-inline-start: 1.8em; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 14px; line-height: 1.7; overflow-wrap: anywhere; }
        .mp-category-outline-rows [data-hidden] { color: var(--mp-outline-muted); text-decoration: line-through; }
        .mp-category-outline-status { margin: 0 0 12px; color: var(--mp-outline-muted); font-size: 14px; }
        .mp-category-outline :is(textarea, button, a):focus-visible { outline: 2px solid #3b82f6; outline-offset: 2px; }
        .dark .mp-category-outline { --mp-outline-border: #293547; --mp-outline-muted: #9aaac1; --mp-outline-text: #edf2fa; --mp-outline-surface: #0f1724; }
        .dark .mp-category-outline-errors li, .dark .mp-category-outline-error { color: #fca5a5; }
        .dark .mp-category-outline-note { color: #fcd34d; }
    </style>
@endPushOnce
