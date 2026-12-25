<style>
    .msp-studio-menu { background: var(--msp-black); color: var(--msp-side-text); }
    .msp-studio-menu .msw-menu-list { border-top: 0; padding: 4px 0; }
    .msp-studio-logo { flex-direction: column; align-items: flex-start; justify-content: center; gap: 0; height: auto; padding: 22px 22px 18px; line-height: 1.05; text-decoration: none; }
    .msp-studio-word { display: block; color: var(--msp-ivory); font-size: 16px; font-weight: 700; letter-spacing: .06em; }
    .msp-studio-tag { display: block; margin-top: 6px; color: var(--msp-gold); font-size: 11px; letter-spacing: .2em; }
    .msp-studio-menu .msw-menu-search { margin-bottom: 10px; }
    .msp-studio-menu summary { height: auto; min-height: 44px; margin: 0 8px 2px; padding: 0 10px 0 0; border-radius: 8px; color: var(--msp-side-text); }
    .msp-studio-menu summary > .msw-icon { width: 14px; height: 14px; color: var(--msp-side-muted); }
    .msp-studio-menu details > summary:hover { background: var(--msp-black-hover); color: var(--msp-ivory); }
    .msp-studio-menu details.is-current > summary, .msp-studio-menu details:has(a.is-active) > summary { background: var(--msp-black-3); box-shadow: inset 3px 0 0 var(--msp-gold); color: var(--msp-ivory); font-weight: 600; }
    .msp-studio-menu .msw-menu-list a.msp-studio-main { display: flex; flex: 1; align-items: center; gap: 12px; height: auto; min-height: 44px; padding: 0 0 0 12px; background: transparent; color: inherit; font-size: 14px; font-weight: inherit; }
    .msp-studio-menu summary span.msp-studio-label { flex: 1; margin: 0; text-align: left; }
    .msp-studio-menu summary span.msp-studio-glyph { display: grid; flex: none; place-items: center; width: 20px; height: 20px; margin: 0; color: var(--msp-side-muted); }
    .msp-studio-menu .msw-menu-list details > summary .msp-studio-glyph .msw-icon { display: block; width: 20px; height: 20px; margin: 0; transform: none; }
    .msp-studio-menu summary span.msp-studio-count, .msp-studio-menu summary .msp-studio-count span { flex: none; margin: 0; }
    .msp-studio-menu summary:hover span.msp-studio-glyph { color: var(--msp-ivory); }
    .msp-studio-menu details.is-current summary span.msp-studio-glyph { color: var(--msp-gold); }
    .msp-studio-menu summary span.msp-studio-count { display: grid; place-items: center; min-width: 22px; height: 22px; padding: 0 7px; box-sizing: border-box; border-radius: 999px; background: var(--msp-gold); color: var(--msp-black); font-size: 12px; font-weight: 700; }
    .msp-studio-sub { flex: none; margin-left: auto; padding-left: 2px; }
    .msp-studio-menu .is-fly .msw-menu-links a { padding-right: 12px; }
    .msp-studio-sub .msp-studio-count { position: relative; display: inline-grid; place-items: center; min-width: 20px; height: 20px; padding: 0 6px; box-sizing: border-box; border-radius: 999px; background: var(--msp-gold); color: var(--msp-black); font-size: 11px; font-weight: 700; line-height: 1; vertical-align: middle; }
    .msp-studio-menu .msw-menu-links { margin: 0 8px 8px; padding: 2px 0; }
    .msp-studio-menu .msw-menu-list .msw-menu-links a, .msp-studio-menu .msw-menu-list details:first-child .msw-menu-links a { height: 40px; padding-left: 32px; }
    @media (min-width: 1024px) {
        .msp-studio-menu details:not(.is-fly) .msw-menu-links { margin: 2px 8px 10px 29px; padding: 0 0 0 14px; border-left: 1px solid var(--msp-black-3); border-radius: 0; background: transparent; }
        .msp-studio-menu .msw-menu-list details:not(.is-fly) .msw-menu-links a, .msp-studio-menu .msw-menu-list details:first-child:not(.is-fly) .msw-menu-links a { position: relative; display: flex; align-items: center; height: auto; min-height: 38px; padding: 4px 6px 4px 10px; border-radius: 8px; line-height: 1.3; }
        .msp-studio-menu .msw-menu-list details:not(.is-fly) .msw-menu-links a:hover, .msp-studio-menu .msw-menu-list details:not(.is-fly) .msw-menu-links a.is-active { background: var(--msp-black-3); }
        .msp-studio-menu details:not(.is-fly) .msw-menu-links a.is-active::before { content: ""; position: absolute; inset: 9px auto 9px -16px; width: 3px; border-radius: 3px; background: var(--msp-gold); }
    }
    .msp-studio-menu details.msp-studio-single:not(.is-fly) .msw-menu-links { display: none; }
    .msp-studio-foot { flex: none; display: flex; flex-direction: column; gap: 2px; padding: 12px 8px 10px; border-top: 1px solid var(--msp-black-3); }
    .msp-studio-me { display: flex; align-items: center; gap: 10px; min-height: 44px; padding: 0 10px; color: var(--msp-side-text); }
    .msp-studio-avatar { display: grid; place-items: center; flex: none; width: 32px; height: 32px; border-radius: 999px; background: var(--msp-black-3); color: var(--msp-gold); font-size: 12px; font-weight: 700; }
    .msp-studio-who { display: flex; flex-direction: column; min-width: 0; line-height: 1.3; }
    .msp-studio-name { overflow: hidden; color: var(--msp-ivory); font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
    .msp-studio-role { color: var(--msp-gold); font-size: 11px; letter-spacing: .04em; }
    .msp-studio-foot form { margin: 0; }
    .msp-studio-foot-link { display: flex; align-items: center; gap: 10px; width: 100%; min-height: 44px; padding: 0 12px; border: 0; border-radius: 8px; background: transparent; color: var(--msp-side-muted); font: inherit; text-align: left; cursor: pointer; }
    .msp-studio-foot-link:hover, .msp-studio-me:hover { background: var(--msp-black-hover); color: var(--msp-ivory); }
    .msp-studio-foot-link:focus-visible, .msp-studio-me:focus-visible, .msp-studio-main:focus-visible { outline: 2px solid var(--msp-gold); outline-offset: -2px; }
    @media (min-width: 1024px) {
        html.msw-collapsed .msp-studio-logo { align-items: center; padding: 12px 0; }
        html.msw-collapsed .msp-studio-logo > :not(.msw-logo-mark) { display: none; }
        html.msw-collapsed .msp-studio-menu summary { justify-content: center; width: 44px; margin-left: 5px; padding: 0; }
        html.msw-collapsed .msp-studio-menu .msw-menu-list a.msp-studio-main { flex: none; justify-content: center; padding: 0; }
        html.msw-collapsed .msp-studio-main > :not(.msp-studio-glyph), html.msw-collapsed .msp-studio-menu summary > .msw-icon { display: none; }
        html.msw-collapsed .msp-studio-menu summary span.msp-studio-glyph { display: grid; }
        html.msw-collapsed .msp-studio-foot { align-items: center; padding-inline: 0; }
        html.msw-collapsed .msp-studio-who, html.msw-collapsed .msp-studio-foot-link span { display: none; }
        html.msw-collapsed .msp-studio-foot-link, html.msw-collapsed .msp-studio-me { justify-content: center; width: 44px; padding: 0; }
    }
    @media (max-width: 1023px) {
        .msp-studio-logo { flex-direction: row; align-items: center; gap: 6px; height: 56px; padding: 0 16px; }
        .msp-studio-tag { margin: 0 0 0 4px; }
        .msp-studio-menu .msw-menu-list { flex-wrap: wrap; gap: 4px; padding: 6px 8px; overflow: visible; }
        .msp-studio-menu .msw-menu-list details { display: contents; }
        .msp-studio-menu .msw-menu-list details > summary { display: flex; flex: none; margin: 0; padding: 0 12px 0 0; white-space: nowrap; }
        .msp-studio-menu .msw-menu-list details > summary > .msw-icon { display: none; }
        .msp-studio-menu .msw-menu-list details:first-child a.msp-studio-main { display: flex; }
        .msp-studio-menu .msw-menu-list .msw-menu-links { display: none; order: 1; }
        .msp-studio-menu .msw-menu-list details.is-current:not(.msp-studio-single) .msw-menu-links { display: flex; flex-basis: 100%; flex-wrap: nowrap; gap: 4px; margin: 0; overflow-x: auto; background: var(--msp-black-2); }
        .msp-studio-menu .msw-menu-list details.is-current .msw-menu-links a { display: flex; flex: none; height: 44px; padding: 0 12px; }
        .msp-studio-foot { flex-direction: row; flex-wrap: wrap; justify-content: flex-end; padding: 6px 8px; }
        .msp-studio-foot .msp-studio-me { margin-right: auto; }
        .msp-studio-foot-link { width: auto; }
    }
</style>
