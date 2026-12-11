@include('msp-admin-theme::orders-styles')
@include('msp-admin-theme::customers-styles')
@include('msp-admin-theme::team-styles')

@php
    $t = $team;
    $can = $t['can'];
@endphp

<div class="msp-tm" data-msp-team>
    <div class="msp-tm-head">
        <div>
            <h1 class="msp-orders-title">{{ trans('msp-admin-theme::app.team.title') }}</h1>
            <p class="msp-orders-sub">{{ trans('msp-admin-theme::app.team.subtitle') }}</p>
        </div>
        <div class="msp-tm-actions">
            @if ($can['roles'])
                <a class="msp-orders-btn" href="{{ route('admin.msp_studio.roles') }}">{{ trans('msp-admin-theme::app.team.roles-link') }}</a>
            @endif
            <a class="msp-orders-btn" href="{{ route('admin.settings.users.index') }}" data-full-page>{{ trans('msp-admin-theme::app.team.full-page') }}</a>
        </div>
    </div>

    @foreach (['success' => 'ok', 'warning' => 'bad', 'error' => 'bad'] as $key => $tone)
        @if (session($key))
            <p class="msp-tm-flash is-{{ $tone }}" role="status">{{ session($key) }}</p>
        @endif
    @endforeach
    @if ($errors->any())
        <p class="msp-tm-flash is-bad" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="msp-tm-layout">
        <section class="msp-tm-card">
            <h2>{{ trans('msp-admin-theme::app.team.members', ['count' => $t['members']->count()]) }}</h2>

            @foreach ($t['members'] as $member)
                @php
                    $manageable = $can['edit'] && $member->id !== $t['me'] && bouncer()->canGrantRole($member->role);
                @endphp
                <div class="msp-tm-row" data-member="{{ $member->id }}">
                    <div class="msp-cu-c-who">
                        <span class="msp-cu-avatar">{{ mb_strtoupper(mb_substr((string) $member->name, 0, 1)) }}</span>
                        <span>
                            <b>{{ $member->name }}</b>
                            @if ($member->id === $t['me'])
                                <span class="msp-cu-group">{{ trans('msp-admin-theme::app.team.you') }}</span>
                            @endif
                            <small>{{ $member->email }}</small>
                        </span>
                    </div>

                    @if ($manageable)
                        <form class="msp-tm-edit" method="post" action="{{ route('admin.msp_studio.team.update', $member->id) }}">
                            @csrf
                            @method('PUT')
                            <select name="role_id" aria-label="{{ trans('msp-admin-theme::app.team.role') }}">
                                @foreach ($t['grantable'] as $role)
                                    <option value="{{ $role->id }}" @selected($member->role_id === $role->id)>{{ $role->name }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="status" value="0">
                            <label class="msp-tm-active">
                                <input type="checkbox" name="status" value="1" @checked($member->status)>
                                {{ trans('msp-admin-theme::app.team.active') }}
                            </label>
                            <button type="submit" class="msp-orders-btn">{{ trans('msp-admin-theme::app.team.save') }}</button>
                        </form>

                        <form method="post" action="{{ route('admin.msp_studio.team.invite', $member->id) }}">
                            @csrf
                            <button type="submit" class="msp-tm-link">{{ trans('msp-admin-theme::app.team.resend') }}</button>
                        </form>
                    @else
                        <p class="msp-tm-static">
                            <span class="msp-cu-group">{{ $member->role?->name }}</span>
                            @unless ($member->status)
                                <span class="msp-cu-blocked">{{ trans('msp-admin-theme::app.team.off') }}</span>
                            @endunless
                        </p>
                    @endif
                </div>
            @endforeach
        </section>

        @if ($can['create'])
            <form class="msp-tm-card" method="post" action="{{ route('admin.msp_studio.team.store') }}" data-msp-invite>
                @csrf
                <h2>{{ trans('msp-admin-theme::app.team.add') }}</h2>
                <p class="msp-tm-hint">{{ trans('msp-admin-theme::app.team.add-hint') }}</p>

                <label class="msp-tm-field">
                    <span>{{ trans('msp-admin-theme::app.team.name') }}</span>
                    <input type="text" name="name" value="{{ old('name') }}" required maxlength="255">
                </label>

                <label class="msp-tm-field">
                    <span>{{ trans('msp-admin-theme::app.team.email') }}</span>
                    <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="off">
                </label>

                <fieldset class="msp-tm-roles">
                    <legend>{{ trans('msp-admin-theme::app.team.role') }}</legend>
                    @foreach ($t['grantable'] as $role)
                        <label>
                            <input type="radio" name="role_id" value="{{ $role->id }}" required @checked((int) old('role_id') === $role->id)>
                            <span>
                                <b>{{ $role->name }}</b>
                                <small>{{ $role->description }}</small>
                            </span>
                        </label>
                    @endforeach
                </fieldset>

                <button type="submit" class="msp-orders-btn is-gold">{{ trans('msp-admin-theme::app.team.send') }}</button>
            </form>
        @endif
    </div>
</div>
