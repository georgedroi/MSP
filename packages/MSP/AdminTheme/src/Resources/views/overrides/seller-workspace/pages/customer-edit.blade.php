@include('msp-admin-theme::orders-styles')
@include('msp-admin-theme::customers-styles')
@include('msp-admin-theme::customer-edit-styles')

@php
    $ce = $customerEdit;
    $c = $ce['customer'];
    $stats = $ce['stats'];
    $can = $ce['can'];
    $lock = $can['edit'] ? '' : 'disabled';
@endphp

<div class="msp-ce" data-msp-customer-edit="{{ $c->id }}">
    <a class="msp-ce-back" href="{{ route('admin.seller_workspace.customers') }}">← {{ trans('msp-admin-theme::app.customer-edit.back') }}</a>

    <div class="msp-ce-head">
        <span class="msp-cu-avatar">{{ mb_strtoupper(mb_substr((string) $c->first_name, 0, 1)) }}</span>
        <div>
            <h1>{{ trim($c->first_name.' '.$c->last_name) }}</h1>
            <p>{{ trans('msp-admin-theme::app.customer-edit.since', ['date' => $c->created_at?->format('j M Y')]) }}</p>
        </div>
        @if (! $c->status)
            <span class="msp-cu-blocked">{{ trans('msp-admin-theme::app.customers.blocked') }}</span>
        @endif
    </div>

    <div class="msp-ce-layout">
        <div class="msp-ce-main">
            <form class="msp-ce-card" method="post" action="{{ route('admin.customers.customers.update', $c->id) }}" data-msw-json data-msp-customer-form>
                @csrf
                @method('PUT')

                <h2>{{ trans('msp-admin-theme::app.customer-edit.contact') }}</h2>

                <div class="msp-ce-grid">
                    <label>
                        <span>{{ trans('msp-admin-theme::app.customer-edit.first-name') }}</span>
                        <input type="text" name="first_name" value="{{ $c->first_name }}" required maxlength="255" {{ $lock }}>
                    </label>

                    <label>
                        <span>{{ trans('msp-admin-theme::app.customer-edit.last-name') }}</span>
                        <input type="text" name="last_name" value="{{ $c->last_name }}" required maxlength="255" {{ $lock }}>
                    </label>

                    <label>
                        <span>{{ trans('msp-admin-theme::app.customer-edit.email') }}</span>
                        <input type="email" name="email" value="{{ $c->email }}" required autocomplete="off" {{ $lock }}>
                    </label>

                    <label>
                        <span>{{ trans('msp-admin-theme::app.customer-edit.phone') }}</span>
                        <input type="tel" name="phone" value="{{ $c->phone }}" inputmode="tel" pattern="^(\+?60|0)?\s?1[0-9][\s\-]?[0-9]{3,4}[\s\-]?[0-9]{4}$" title="{{ trans('msp-admin-theme::app.customer-edit.phone-hint') }}" {{ $lock }}>
                        <small>{{ trans('msp-admin-theme::app.customer-edit.phone-hint') }}</small>
                    </label>

                    <label>
                        <span>{{ trans('msp-admin-theme::app.customer-edit.gender') }}</span>
                        <select name="gender" required {{ $lock }}>
                            @foreach (['Male' => 'male', 'Female' => 'female', 'Other' => 'other'] as $value => $key)
                                <option value="{{ $value }}" @selected($c->gender === $value)>{{ trans('msp-admin-theme::app.customer-edit.genders.'.$key) }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        <span>{{ trans('msp-admin-theme::app.customer-edit.group') }}</span>
                        <select name="customer_group_id" {{ $lock }}>
                            @foreach ($ce['groups'] as $group)
                                <option value="{{ $group->id }}" @selected($c->customer_group_id === $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <input type="hidden" name="status" value="0">

                <label class="msp-ce-switch">
                    <input type="checkbox" name="status" value="1" @checked($c->status) {{ $lock }}>
                    <span>
                        <b>{{ trans('msp-admin-theme::app.customer-edit.active') }}</b>
                        <small>{{ trans('msp-admin-theme::app.customer-edit.active-hint') }}</small>
                    </span>
                </label>

                @if ($can['edit'])
                    <div class="msp-ce-save">
                        <small data-msw-message></small>
                        <button type="submit" class="msp-orders-btn is-gold">{{ trans('msp-admin-theme::app.customer-edit.save') }}</button>
                    </div>
                @endif
            </form>

            <section class="msp-ce-card" data-msp-addresses>
                <h2>{{ trans('msp-admin-theme::app.customer-edit.addresses') }}</h2>

                @forelse ($c->addresses as $address)
                    <div class="msp-ce-address">
                        <p>
                            <b>{{ trim($address->first_name.' '.$address->last_name) }}</b>
                            @if ($address->default_address)
                                <span class="msp-cu-group">{{ trans('msp-admin-theme::app.customer-edit.default') }}</span>
                            @endif
                        </p>
                        <p>{{ $address->address }}, {{ $address->postcode }} {{ $address->city }}, {{ $address->state }}</p>
                        @if ($address->phone)
                            <p>{{ $address->phone }}</p>
                        @endif
                    </div>
                @empty
                    <p class="msp-ce-empty">{{ trans('msp-admin-theme::app.customer-edit.no-addresses') }}</p>
                @endforelse

                <a class="msp-ce-link" href="{{ route('admin.customers.customers.view', $c->id) }}">{{ trans('msp-admin-theme::app.customer-edit.manage-addresses') }}</a>
            </section>
        </div>

        <aside class="msp-ce-side">
            <section class="msp-ce-card">
                <h2>{{ trans('msp-admin-theme::app.customer-edit.glance') }}</h2>

                <dl class="msp-ce-stats">
                    <div><dt>{{ trans('msp-admin-theme::app.customers.columns.orders') }}</dt><dd data-stat="orders">{{ (int) ($stats->orders ?? 0) }}</dd></div>
                    <div><dt>{{ trans('msp-admin-theme::app.customers.columns.spent') }}</dt><dd data-stat="spent">{{ core()->formatBasePrice((float) ($stats->spent ?? 0)) }}</dd></div>
                    <div><dt>{{ trans('msp-admin-theme::app.customers.columns.last') }}</dt><dd>{{ $stats?->last_order ? \Illuminate\Support\Carbon::parse($stats->last_order)->format('j M Y') : '—' }}</dd></div>
                </dl>

                <div class="msp-ce-actions">
                    @if ($can['orders'])
                        <a class="msp-orders-btn" href="{{ route('admin.seller_workspace.orders', ['search' => $c->email]) }}">{{ trans('msp-admin-theme::app.customer-edit.see-orders') }}</a>
                    @endif

                    @if ($can['voucher'])
                        <a class="msp-orders-btn" href="{{ route('admin.marketing.promotions.cart_rules.create') }}">{{ trans('msp-admin-theme::app.customer-edit.voucher') }}</a>
                    @endif
                </div>
            </section>

            <section class="msp-ce-card" data-msp-notes>
                <h2>{{ trans('msp-admin-theme::app.customer-edit.notes') }}</h2>
                <p class="msp-ce-empty">{{ trans('msp-admin-theme::app.customer-edit.notes-hint') }}</p>

                @if ($can['note'])
                    <form method="post" action="{{ route('admin.customer.note.store', $c->id) }}" data-msw-json>
                        @csrf
                        <textarea name="note" rows="3" required maxlength="2000"></textarea>
                        <div class="msp-ce-save">
                            <small data-msw-message></small>
                            <button type="submit" class="msp-orders-btn">{{ trans('msp-admin-theme::app.customer-edit.add-note') }}</button>
                        </div>
                    </form>
                @endif

                @foreach ($ce['notes'] as $note)
                    <div class="msp-ce-note">
                        <p>{{ $note->note }}</p>
                        <small>{{ $note->created_at?->format('j M Y, H:i') }}</small>
                    </div>
                @endforeach
            </section>
        </aside>
    </div>
</div>
