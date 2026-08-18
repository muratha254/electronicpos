@extends('layouts.auth')

@php
    $avatarColors = ['#3b82f6', '#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#14b8a6', '#0ea5e9'];
    $posUsers = $posUsers ?? collect();
    $selectedUser = $posUsers->first(function ($user) {
        $login = old('email');
        if (!$login) {
            return false;
        }
        return strcasecmp((string) $user->email, (string) $login) === 0
            || strcasecmp((string) ($user->username ?? ''), (string) $login) === 0;
    }) ?? $posUsers->first();
    $selectedLogin = $selectedUser
        ? ((string) ($selectedUser->email ?: $selectedUser->username))
        : old('email', '');
@endphp

@section('login')
    <div class="pos-login-card-wrap">
        <div class="pos-brand-badge">
            <span>{{ $setting->nama_perusahaan ?? config('app.name') }}</span>
        </div>

        <div class="pos-login-card">
            @if($posUsers->isEmpty())
                <p class="pos-login-error" style="margin-top:0;">No staff accounts found. Contact your administrator.</p>
            @else
                <div class="pos-user-carousel" id="pos-user-carousel">
                    @foreach($posUsers as $index => $user)
                        @php
                            $loginValue = (string) ($user->email ?: $user->username);
                            $isActive = $selectedUser && (int) $selectedUser->id === (int) $user->id;
                            $color = $avatarColors[$index % count($avatarColors)];
                            $initial = strtoupper(substr($user->name ?? 'U', 0, 1));
                        @endphp
                        <button
                            type="button"
                            class="pos-user-item {{ $isActive ? 'active' : '' }}"
                            data-login="{{ e($loginValue) }}"
                            data-user-id="{{ $user->id }}"
                            aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                        >
                            <div class="pos-user-avatar" style="{{ $user->profile_photo_url ? '' : 'background:' . $color }}" >
                                @if($user->profile_photo_url)
                                    <img src="{{ $user->profile_photo_url }}" alt="">
                                @else
                                    {{ $initial }}
                                @endif
                            </div>
                            <div class="pos-user-name">{{ $user->name }}</div>
                        </button>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('login') }}" method="post" class="form-login" id="pos-login-form">
                @csrf
                <input type="hidden" name="email" id="pos-login-email" value="{{ e($selectedLogin) }}">

                @if($errors->any())
                    <div class="pos-login-error">
                        @foreach($errors->all() as $error)
                            {{ $error }}@if(!$loop->last)<br>@endif
                        @endforeach
                    </div>
                @endif

                <div class="pos-password-block">
                    <label class="pos-password-label" for="pos-password">Password</label>
                    <div class="pos-password-row">
                        <input
                            type="password"
                            name="password"
                            id="pos-password"
                            class="pos-password-input"
                            placeholder="••••••"
                            required
                            autocomplete="current-password"
                            {{ $posUsers->isEmpty() ? 'disabled' : '' }}
                        >
                        <button type="button" class="pos-password-clear" id="pos-password-clear" aria-label="Clear password">&times;</button>
                    </div>
                </div>

                <button type="submit" class="pos-login-btn" {{ $posUsers->isEmpty() ? 'disabled' : '' }}>Login</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        function pad(n) { return n < 10 ? '0' + n : String(n); }

        function updateClock() {
            var now = new Date();
            var hours = now.getHours();
            var minutes = pad(now.getMinutes());
            var timeText = hours + ':' + minutes;
            var days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            var months = ['Jan.', 'Feb.', 'Mar.', 'Apr.', 'May', 'Jun.', 'Jul.', 'Aug.', 'Sep.', 'Oct.', 'Nov.', 'Dec.'];
            var dateText = days[now.getDay()] + ' ' + months[now.getMonth()] + ' ' + now.getDate() + getOrdinal(now.getDate()) + ', ' + now.getFullYear();

            $('#pos-clock-time').text(timeText);
            $('#pos-clock-date').text(dateText);
            $('#pos-status-time').text(timeText);
        }

        function getOrdinal(day) {
            if (day >= 11 && day <= 13) return 'th';
            switch (day % 10) {
                case 1: return 'st';
                case 2: return 'nd';
                case 3: return 'rd';
                default: return 'th';
            }
        }

        updateClock();
        setInterval(updateClock, 1000);

        var $carousel = $('#pos-user-carousel');
        var $emailInput = $('#pos-login-email');
        var $passwordInput = $('#pos-password');

        $carousel.on('click', '.pos-user-item', function () {
            var $item = $(this);
            $carousel.find('.pos-user-item').removeClass('active').attr('aria-pressed', 'false');
            $item.addClass('active').attr('aria-pressed', 'true');
            $emailInput.val($item.data('login'));
            $passwordInput.val('').focus();

            var el = $item.get(0);
            if (el && el.scrollIntoView) {
                el.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        });

        $('#pos-password-clear').on('click', function () {
            $passwordInput.val('').focus();
        });

        var $active = $carousel.find('.pos-user-item.active').first();
        if ($active.length && $active.get(0).scrollIntoView) {
            setTimeout(function () {
                $active.get(0).scrollIntoView({ inline: 'center', block: 'nearest' });
            }, 100);
        }
    })();
</script>
@endpush
