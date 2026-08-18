<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $setting->nama_perusahaan ?? config('app.name') }} — Log in</title>
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    @if(!empty($setting->path_logo))
    <link rel="icon" href="{{ url($setting->path_logo) }}" type="image/png">
    @endif
    <link rel="stylesheet" href="{{ asset('AdminLTE-2/bower_components/font-awesome/css/font-awesome.min.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pos-teal: #5ec4b6;
            --pos-teal-dark: #45b5a6;
            --pos-teal-deep: #3aa897;
            --pos-teal-light: #8fd9cf;
            --pos-navy: #1e2a44;
            --pos-white: #ffffff;
            --pos-text: #4b5563;
            --pos-muted: #9ca3af;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            min-height: 100%;
        }

        body.pos-login-page {
            min-height: 100vh;
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--pos-white);
            overflow-x: hidden;
            background: linear-gradient(180deg, #7fd4c8 0%, #5ec4b6 38%, #4db8aa 100%);
        }

        .pos-login-bg {
            position: fixed;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
        }

        .pos-bubble {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.14);
        }

        .pos-bubble-1 { width: 56px; height: 56px; top: 12%; left: 8%; }
        .pos-bubble-2 { width: 34px; height: 34px; top: 22%; right: 14%; }
        .pos-bubble-3 { width: 22px; height: 22px; top: 34%; left: 18%; }
        .pos-bubble-4 { width: 44px; height: 44px; bottom: 28%; right: 10%; }
        .pos-bubble-5 { width: 18px; height: 18px; bottom: 38%; left: 12%; }
        .pos-bubble-6 { width: 28px; height: 28px; top: 48%; right: 22%; }

        .pos-wave {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            line-height: 0;
        }

        .pos-wave svg {
            display: block;
            width: 100%;
            height: auto;
        }

        .pos-status-bar {
            position: fixed;
            top: 14px;
            right: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.92);
            z-index: 5;
        }

        .pos-status-bar i {
            font-size: 14px;
            opacity: 0.9;
        }

        .pos-clock-wrap {
            position: fixed;
            left: 28px;
            bottom: 28px;
            z-index: 5;
            color: rgba(255, 255, 255, 0.95);
        }

        .pos-clock-time {
            font-size: 56px;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.02em;
        }

        .pos-clock-date {
            margin-top: 6px;
            font-size: 16px;
            font-weight: 600;
            opacity: 0.92;
        }

        .pos-login-stage {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 24px 120px;
            position: relative;
            z-index: 2;
        }

        .pos-login-card-wrap {
            position: relative;
            width: min(460px, 100%);
        }

        .pos-brand-badge {
            position: absolute;
            top: -18px;
            left: -10px;
            z-index: 4;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: var(--pos-navy);
            color: #fff;
            padding: 10px 18px 10px 12px;
            border-radius: 999px;
            box-shadow: 0 10px 24px rgba(30, 42, 68, 0.28);
            max-width: calc(100% - 80px);
        }

        .pos-brand-badge img {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
        }

        .pos-brand-badge span {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pos-login-card {
            background: var(--pos-white);
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(17, 94, 89, 0.18);
            padding: 42px 34px 30px;
            color: var(--pos-text);
        }

        .pos-user-carousel {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 14px;
            margin-bottom: 34px;
            min-height: 118px;
            overflow-x: auto;
            padding: 0 4px 6px;
            scrollbar-width: none;
        }

        .pos-user-carousel::-webkit-scrollbar { display: none; }

        .pos-user-item {
            flex: 0 0 auto;
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s ease, opacity 0.2s ease;
            opacity: 0.55;
            border: none;
            background: none;
            padding: 0;
        }

        .pos-user-item.active {
            opacity: 1;
            transform: translateY(-4px);
        }

        .pos-user-avatar {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            margin: 0 auto 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 3px solid transparent;
            transition: width 0.2s ease, height 0.2s ease, border-color 0.2s ease;
            font-size: 20px;
            font-weight: 800;
            color: #fff;
        }

        .pos-user-item.active .pos-user-avatar {
            width: 78px;
            height: 78px;
            border-color: var(--pos-teal);
            font-size: 26px;
        }

        .pos-user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .pos-user-name {
            font-size: 13px;
            font-weight: 700;
            color: #6b7280;
            max-width: 78px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pos-user-item.active .pos-user-name {
            color: #374151;
            font-size: 14px;
        }

        .pos-password-block {
            margin-bottom: 28px;
        }

        .pos-password-label {
            display: block;
            font-size: 13px;
            color: var(--pos-muted);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .pos-password-row {
            position: relative;
            display: flex;
            align-items: center;
            border-bottom: 2px solid #d1d5db;
            padding-bottom: 8px;
        }

        .pos-password-row:focus-within {
            border-bottom-color: var(--pos-teal);
        }

        .pos-password-input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 28px;
            letter-spacing: 0.22em;
            color: var(--pos-teal-deep);
            background: transparent;
            padding: 0;
            min-width: 0;
        }

        .pos-password-input::placeholder {
            color: #cbd5e1;
            letter-spacing: 0.08em;
            font-size: 16px;
        }

        .pos-password-clear {
            border: none;
            background: none;
            color: #cbd5e1;
            font-size: 18px;
            cursor: pointer;
            padding: 4px 0 4px 8px;
            line-height: 1;
        }

        .pos-password-clear:hover {
            color: #94a3b8;
        }

        .pos-login-error {
            margin: 0 0 16px;
            padding: 10px 12px;
            border-radius: 10px;
            background: #fef2f2;
            color: #dc2626;
            font-size: 13px;
            font-weight: 600;
        }

        .pos-login-btn {
            width: 100%;
            height: 52px;
            border: none;
            border-radius: 12px;
            background: var(--pos-teal);
            color: #fff;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            cursor: pointer;
            box-shadow: 0 12px 24px rgba(94, 196, 182, 0.35);
            transition: background 0.2s ease, transform 0.15s ease;
        }

        .pos-login-btn:hover,
        .pos-login-btn:focus {
            background: var(--pos-teal-dark);
            outline: none;
            transform: translateY(-1px);
        }

        .pos-login-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
            transform: none;
        }

        @media (max-width: 640px) {
            .pos-clock-time { font-size: 42px; }
            .pos-clock-date { font-size: 14px; }
            .pos-login-card { padding: 36px 22px 26px; }
            .pos-brand-badge {
                left: 0;
                max-width: calc(100% - 70px);
            }
        }
    </style>
</head>
<body class="pos-login-page">
    <div class="pos-login-bg" aria-hidden="true">
        <div class="pos-bubble pos-bubble-1"></div>
        <div class="pos-bubble pos-bubble-2"></div>
        <div class="pos-bubble pos-bubble-3"></div>
        <div class="pos-bubble pos-bubble-4"></div>
        <div class="pos-bubble pos-bubble-5"></div>
        <div class="pos-bubble pos-bubble-6"></div>
        <div class="pos-wave">
            <svg viewBox="0 0 1440 220" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0,120 C240,180 480,60 720,110 C960,160 1200,80 1440,130 L1440,220 L0,220 Z" fill="rgba(255,255,255,0.10)"/>
                <path d="M0,150 C320,210 640,90 960,150 C1120,180 1280,130 1440,160 L1440,220 L0,220 Z" fill="rgba(255,255,255,0.08)"/>
                <path d="M0,170 C360,120 720,210 1080,170 C1260,150 1380,180 1440,190 L1440,220 L0,220 Z" fill="rgba(62,168,151,0.35)"/>
            </svg>
        </div>
    </div>

    <div class="pos-status-bar" aria-hidden="true">
        <i class="fa fa-signal"></i>
        <i class="fa fa-wifi"></i>
        <span id="pos-status-time">--:--</span>
        <i class="fa fa-battery-three-quarters"></i>
    </div>

    <div class="pos-clock-wrap">
        <div class="pos-clock-time" id="pos-clock-time">9:41</div>
        <div class="pos-clock-date" id="pos-clock-date">Loading…</div>
    </div>

    <div class="pos-login-stage">
        @yield('login')
    </div>

    <script src="{{ asset('AdminLTE-2/bower_components/jquery/dist/jquery.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
