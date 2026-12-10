@include('msp-admin-theme::orders-styles')
@include('msp-admin-theme::team-styles')
@include('msp-admin-theme::customer-edit-styles')

@php
    $rs = $roleSwitches;
    $role = $rs['role'];
@endphp

<div class="msp-tm" data-msp-roles>
    <div class="msp-tm-head">
        <div>
            <a class="msp-ce-back" href="{{ route('admin.msp_studio.team') }}">← {{ trans('msp-admin-theme::app.team.title') }}</a>
            <h1 class="msp-orders-title">{{ trans('msp-admin-theme::app.roles.title') }}</h1>
            <p class="msp-orders-sub">{{ trans('msp-admin-theme::app.roles.subtitle') }}</p>
        </div>
        <a class="msp-orders-btn" href="{{ route('admin.settings.roles.index') }}" data-full-page>{{ trans('msp-admin-theme::app.team.full-page') }}</a>
    </div>

    @foreach (['success' => 'ok', 'warning' => 'bad', 'error' => 'bad'] as $key => $tone)
        @if (session($key))
            <p class="msp-tm-flash is-{{ $tone }}" role="status">{{ session($key) }}</p>
        @endif
    @endforeach

    <div class="msp-rl-layout">
        <nav class="msp-tm-card msp-rl-list" aria-label="{{ trans('msp-admin-theme::app.roles.title') }}">
            @foreach ($rs['roles'] as $item)
                <a href="{{ route('admin.msp_studio.roles', ['role' => $item->id]) }}" @class(['is-current' => $role?->id === $item->id]) @if ($role?->id === $item->id) aria-current="page" @endif data-role="{{ $item->id }}">
                    <b>{{ $item->name }}</b>
                    <small>{{ trans('msp-admin-theme::app.roles.people', ['count' => $rs['members'][$item->id] ?? 0]) }}</small>
                </a>
            @endforeach
        </nav>

        @if ($role)
            <form class="msp-tm-card" method="post" action="{{ route('admin.settings.roles.update', $role->id) }}" data-msw-json data-msp-role-form="{{ $role->id }}">
                @csrf
                @method('PUT')

                <h2>{{ $role->name }}</h2>

                @if ($role->permission_type === 'all')
                    <p class="msp-tm-flash is-ok" data-role-all>{{ trans('msp-admin-theme::app.roles.all') }}</p>
                @else
                    @if ($rs['editable'])
                        <input type="hidden" name="permission_type" value="custom">
                        <label class="msp-tm-field">
                            <span>{{ trans('msp-admin-theme::app.roles.name') }}</span>
                            <input type="text" name="name" value="{{ $role->name }}" required maxlength="255">
                        </label>
                        <label class="msp-tm-field">
                            <span>{{ trans('msp-admin-theme::app.roles.description') }}</span>
                            <input type="text" name="description" value="{{ $role->description }}" required maxlength="255">
                        </label>
                        @foreach ($rs['outside'] as $key)
                            <input type="hidden" name="permissions[]" value="{{ $key }}">
                        @endforeach
                    @endif

                    <div class="msp-rl-switches">
                        @foreach ($rs['switches'] as $group => $switch)
                            <div class="msp-rl-switch" data-switch="{{ $group }}" data-state="{{ $switch['on'] ? 'on' : ($switch['partly'] ? 'partly' : 'off') }}">
                                <label>
                                    <input type="checkbox" data-msp-switch @checked($switch['on']) @disabled(! $rs['editable'])>
                                    <span>
                                        <b>{{ trans('msp-admin-theme::app.roles.switches.'.$group.'.title') }}</b>
                                        <small>{{ trans('msp-admin-theme::app.roles.switches.'.$group.'.text') }}</small>
                                        @if ($switch['partly'])
                                            <em>{{ trans('msp-admin-theme::app.roles.partly') }}</em>
                                        @endif
                                    </span>
                                </label>

                                @if ($rs['editable'])
                                    <fieldset data-msp-switch-on @disabled(! $switch['on'])>
                                        @foreach ($switch['keys'] as $key)
                                            <input type="hidden" name="permissions[]" value="{{ $key }}">
                                        @endforeach
                                    </fieldset>
                                    @if ($switch['partly'])
                                        <fieldset data-msp-switch-keep>
                                            @foreach ($switch['held'] as $key)
                                                <input type="hidden" name="permissions[]" value="{{ $key }}">
                                            @endforeach
                                        </fieldset>
                                    @endif
                                @endif

                                <details class="msp-rl-keys">
                                    <summary>{{ trans('msp-admin-theme::app.roles.technical') }}</summary>
                                    <code>{{ implode(', ', $switch['keys']) }}</code>
                                </details>
                            </div>
                        @endforeach
                    </div>

                    @if ($rs['outside'])
                        <p class="msp-tm-hint">{{ trans('msp-admin-theme::app.roles.outside', ['count' => count($rs['outside'])]) }}</p>
                    @endif

                    @if ($rs['editable'])
                        <div class="msp-ce-save">
                            <small data-msw-message></small>
                            <button type="submit" class="msp-orders-btn is-gold">{{ trans('msp-admin-theme::app.roles.save') }}</button>
                        </div>
                    @else
                        <p class="msp-tm-hint">{{ trans('msp-admin-theme::app.roles.read-only') }}</p>
                    @endif
                @endif
            </form>
        @endif
    </div>
</div>

<script>
    document.querySelectorAll('[data-msp-switch]').forEach((input) => {
        input.addEventListener('change', () => {
            const box = input.closest('.msp-rl-switch');
            const on = box.querySelector('[data-msp-switch-on]');
            const keep = box.querySelector('[data-msp-switch-keep]');

            if (on) {
                on.disabled = ! input.checked;
            }

            if (keep) {
                keep.disabled = true;
            }

            box.dataset.state = input.checked ? 'on' : 'off';
        });
    });
</script>
