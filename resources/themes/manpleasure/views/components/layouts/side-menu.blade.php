@php
    $sideMenu = app(\App\Support\NavigationMenu::class)->sidePanelItems(url()->current());
@endphp

@if ($sideMenu)
    <div class="mp-side-rail" v-pre>
        <nav class="mp-market-categories" aria-label="{{ trans('manpleasure.market.categories') }}">
            <ul class="mp-side-menu">
                @foreach ($sideMenu as $index => $item)
                    <li>
                        <div class="mp-side-menu-row">
                            <a
                                href="{{ $item['url'] }}"
                                @class(['mp-side-link', 'is-active' => $item['active']])
                                @if ($item['active']) aria-current="page" @endif
                            >
                                <span class="mp-side-icon" aria-hidden="true">
                                    @if ($item['image'])
                                        <img src="{{ $item['image'] }}" alt="" width="40" height="40" loading="lazy">
                                    @else
                                        {{ mb_strtoupper(mb_substr($item['name'], 0, 1)) }}
                                    @endif
                                </span>
                                <span class="mp-side-label">{{ $item['name'] }}</span>
                            </a>

                            @if ($item['children'])
                                <button
                                    type="button"
                                    class="mp-side-menu-toggle"
                                    aria-expanded="{{ $item['open'] ? 'true' : 'false' }}"
                                    aria-controls="mp-side-menu-{{ $index }}"
                                    aria-label="{{ trans('manpleasure.market.toggle-menu', ['name' => $item['name']]) }}"
                                >
                                    <span class="icon-arrow-down" aria-hidden="true"></span>
                                </button>
                            @endif
                        </div>

                        @if ($item['children'])
                            <ul class="mp-side-submenu" id="mp-side-menu-{{ $index }}" @if (! $item['open']) hidden @endif>
                                @foreach ($item['children'] as $child)
                                    <li>
                                        <a href="{{ $child['url'] }}" @class(['is-active' => $child['active']]) @if ($child['active']) aria-current="page" @endif>{{ $child['name'] }}</a>

                                        @if ($child['children'])
                                            <ul class="mp-side-submenu-deep">
                                                @foreach ($child['children'] as $grandchild)
                                                    <li><a href="{{ $grandchild['url'] }}" @class(['is-active' => $grandchild['active']]) @if ($grandchild['active']) aria-current="page" @endif>{{ $grandchild['name'] }}</a></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>

    @pushOnce('scripts')
        <script>
            /**
             * Open or close one main item's sub-menu in the side panel, leaving the other sub-menus as they are.
             */
            document.addEventListener('click', function (event) {
                const toggle = event.target.closest('.mp-side-menu-toggle');

                if (! toggle) {
                    return;
                }

                const open = toggle.getAttribute('aria-expanded') !== 'true';

                toggle.setAttribute('aria-expanded', String(open));
                document.getElementById(toggle.getAttribute('aria-controls')).hidden = ! open;
            });

            /**
             * Fix the side panel under the sticky header down to the bottom of the window, whatever the page content
             * does; a long open menu scrolls inside the panel on its own.
             */
            function mpPlaceSideMenu() {
                const header = document.querySelector('header');

                if (! header) {
                    return;
                }

                const top = Math.max(0, header.getBoundingClientRect().bottom);
                const height = Math.max(0, window.innerHeight - top);

                document.documentElement.style.setProperty('--mp-side-height', height + 'px');
                document.documentElement.style.setProperty('--mp-side-top', top + 'px');
            }

            ['DOMContentLoaded', 'load', 'resize', 'scroll'].forEach((name) => window.addEventListener(name, mpPlaceSideMenu, { passive: true }));
            mpPlaceSideMenu();
        </script>
    @endPushOnce
@endif
