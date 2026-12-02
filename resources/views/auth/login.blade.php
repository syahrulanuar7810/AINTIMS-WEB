<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('ui.login') }} - AMSB Training Evaluation</title>
    
    <link rel="icon" type="image/png" href="{{ asset('ain_logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('ain_logo.png') }}">

    <script src="{{ asset('assets/theme.js') }}"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="{{ asset('assets/theme.css') }}?v={{ time() }}">
    
    <style>
        html, body {
            margin: 0;
            padding: 0;
            height: 100vh;
            overflow: hidden; /* Remove scroll */
            zoom: 1 !important; /* Prevent theme zoom from misaligning centering */
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: url('{{ asset('AIN_BG_NEW.png') }}') no-repeat center center fixed !important;
            background-size: cover !important;
            position: relative;
        }

        [data-theme="dark"] body {
            background: linear-gradient(rgba(10, 12, 18, 0.65), rgba(10, 12, 18, 0.65)), url('{{ asset('AIN_BG_NEW.png') }}') no-repeat center center fixed !important;
            background-size: cover !important;
            background-attachment: fixed !important;
        }

        /* --- Page wrapper --- */
        .login-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
            padding: 16px;
            background: transparent !important;
            transition: all 0.5s ease;
        }

        /* --- Liquid Glass Card --- */
        .login-card {
            width: 440px !important; /* Scaled to 72mm */
            max-width: 92vw !important;
            min-height: 580px;
            background: #ffffff; 
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            /* ULTRA-INTENSE multi-layered 3D drop shadow for high definition floating depth */
            box-shadow: 
                0 35px 70px -15px rgba(0, 0, 0, 0.45), 
                0 20px 40px -10px rgba(0, 0, 0, 0.3),
                0 0 30px rgba(0, 0, 0, 0.15),
                0 0 1px rgba(255, 255, 255, 0.9) inset; 
            position: relative;
            z-index: 1;
            /* Smooth Entrance Animation */
            opacity: 0;
            transform: translateY(30px) scale(0.98);
            transition: opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1), transform 0.7s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease, background 0.3s ease, border 0.3s ease;
        }

        .login-card:hover {
            box-shadow: 
                0 45px 90px -18px rgba(0, 0, 0, 0.55), 
                0 25px 50px -12px rgba(0, 0, 0, 0.4),
                0 0 40px rgba(0, 0, 0, 0.2);
            transform: translateY(-2px);
        }

        .login-card.card-loaded {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        .login-card.card-zoom-out {
            transform: scale(0.65) translateY(-25px) !important;
            opacity: 0 !important;
            filter: blur(6px) !important;
            pointer-events: none !important;
            transition: transform 0.55s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.45s ease, filter 0.45s ease !important;
        }

        .login-card-body {
            padding: 2.75rem 2.5rem 1.5rem;
            flex-grow: 1;
        }

        .login-card-footer {
            background-color: #0c2340; /* Navy Blue */
            padding: 1.25rem 2rem;
            text-align: center;
            border-top: 1px solid rgba(255,255,255,0.05);
        }

        [data-theme="dark"] .login-card {
            background: rgba(0, 0, 0, 0.45) !important; /* Liquid Glass effect */
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            backdrop-filter: blur(25px) saturate(180%);
            -webkit-backdrop-filter: blur(25px) saturate(180%);
            box-shadow: 0 40px 80px -15px rgba(0, 0, 0, 0.9), 0 0 50px rgba(0, 0, 0, 0.5) !important;
        }
        
        [data-theme="dark"] .login-card:hover {
            background: rgba(0, 0, 0, 0.55) !important;
            border-color: rgba(255, 255, 255, 0.25) !important;
            box-shadow: 0 50px 100px -15px rgba(0, 0, 0, 0.95), 0 0 60px rgba(255, 159, 67, 0.15) !important;
        }

        /* --- Brand --- */
        .login-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        .login-brand img {
            height: 80px;
            width: auto;
        }
        .login-brand-name {
            font-size: 16px !important;
            font-weight: 700;
            color: #000000;
            letter-spacing: 1px;
            text-align: center;
        }
        [data-theme="dark"] .login-brand-name { color: #ffffff; }

        /* --- Title area --- */
        .login-title {
            font-size: 16px !important;
            font-weight: 900;
            color: #0c2340;
            letter-spacing: 0.3px;
            line-height: 1.35;
            margin-bottom: 4px;
            text-transform: uppercase;
        }
        [data-theme="dark"] .login-title { color: #ffffff; }

        .login-subtitle {
            font-size: 11px;
            color: #004085;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        [data-theme="dark"] .login-subtitle { color: #38bdf8; }

        /* --- Inputs --- */
        .input-icon-group {
            position: relative;
            margin-bottom: 12px;
        }
        .input-icon-group i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
            transition: color .3s;
        }
        .input-icon-group input {
            width: 100%;
            height: 48px;
            padding-left: 50px;
            padding-right: 18px;
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
            outline: none;
            transition: all .3s;
        }
        .input-icon-group input:focus {
            border-color: #004085;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(0, 64, 133, 0.15);
        }
        .input-icon-group input:focus + i,
        .input-icon-group input:focus ~ i {
            color: #004085;
        }

        [data-theme="dark"] .input-icon-group input {
            background: rgba(26, 28, 44, 0.6); 
            border-color: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            box-shadow: none;
        }
        [data-theme="dark"] .input-icon-group input:focus {
            border-color: #ff9f43;
            background: rgba(26, 28, 44, 0.8);
            box-shadow: 0 0 15px rgba(255, 159, 67, 0.2);
        }

        .secure-mask-input {
            -webkit-text-security: disc !important;
            -moz-text-security: circle !important;
            text-security: disc !important;
        }

        /* --- Buttons --- */
        .btn-login-main {
            width: 100%;
            padding: 16px; 
            font-size: 14px !important; 
            font-weight: 700;
            border-radius: 12px;
            border: none;
            background: #025ca7; 
            color: #ffffff;
            cursor: pointer;
            transition: all .3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-login-main:hover { 
            background: #0d6efd;
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
            transform: translateY(-1px);
        }
        [data-theme="dark"] .btn-login-main {
            background: rgba(255, 159, 67, 0.1);
            border: 1px solid #ff9f43; 
            color: #ff9f43;
            box-shadow: 0 0 10px rgba(255, 159, 67, 0.1);
        }
        [data-theme="dark"] .btn-login-main:hover {
            background: #ff9f43;
            color: #000000;
            box-shadow: 0 0 20px rgba(255, 159, 67, 0.4);
        }

        .cred-hint {
            font-size: 11px; 
            color: #475569;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 400;
        }
        [data-theme="dark"] .cred-hint { color: #94a3b8; }

        /* --- Footer --- */
        .login-footer-text {
            font-size: 11px !important; 
            color: rgba(255, 255, 255, 0.85); 
            line-height: 1.5;
            font-weight: 500;
            letter-spacing: 0.3px;
        }
        [data-theme="dark"] .login-footer-text {
            color: rgba(255, 255, 255, 0.6) !important; 
        /* --- Language Switcher Pill --- */
        .lang-switcher-pill {
            background: #f1f5f9;
            border-radius: 20px;
            padding: 2px;
            border: 1px solid #cbd5e1;
            display: inline-flex;
            gap: 2px;
        }
        .lang-switcher-pill a {
            border-radius: 16px !important;
            font-size: 10px !important;
            font-weight: 800 !important;
            padding: 3px 10px !important;
            text-decoration: none !important;
            transition: all 0.2s ease;
        }
        .lang-switcher-pill a.active {
            background-color: #004085 !important;
            color: #ffffff !important;
            box-shadow: 0 2px 4px rgba(0, 64, 133, 0.25);
        }
        .lang-switcher-pill a:not(.active) {
            color: #64748b !important;
        }
        .lang-switcher-pill a:not(.active):hover {
            color: #004085 !important;
            background-color: #e2e8f0;
        }
        [data-theme="dark"] .lang-switcher-pill {
            background: rgba(15, 23, 42, 0.6);
            border-color: rgba(255, 255, 255, 0.15);
        }
        [data-theme="dark"] .lang-switcher-pill a.active {
            background-color: #ff9f43 !important;
            color: #000000 !important;
        }
        [data-theme="dark"] .lang-switcher-pill a:not(.active) {
            color: #94a3b8 !important;
        }
    </style>
</head>
<body class="{{ app()->getLocale() == 'ms' ? 'lang-ms' : '' }}">

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-card-body">
            <!-- Language Switcher in Login Card (Top Right) -->
            <div class="d-flex justify-content-end mb-2">
                <div class="lang-switcher-pill">
                    <a href="{{ route('lang.switch', 'en') }}" class="{{ app()->getLocale() == 'en' ? 'active' : '' }}" title="English">
                        🇬🇧 EN
                    </a>
                    <a href="{{ route('lang.switch', 'ms') }}" class="{{ app()->getLocale() == 'ms' ? 'active' : '' }}" title="Bahasa Melayu">
                        🇲🇾 BM
                    </a>
                </div>
            </div>

            <div class="login-brand">
                <img src="{{ asset('Logo_Ain_Baru.png') }}?v={{ time() }}" alt="Logo" style="height: 85px; width: auto; object-fit: contain;">
            </div>

            <div class="text-center mb-4">
                <div class="login-title">{{ __('ui.app_name') }}</div>
                <div class="login-subtitle mt-1">AINTRIMS Version 1.0</div>
            </div>

            @if($errors->any())
                <div class="alert alert-danger py-2 alert-dismissible fade show" id="loginAlert" style="font-size: 12px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" onclick="this.parentElement.remove()">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <form method="POST" action="{{ url('/login') }}" autocomplete="off">
                @csrf
                <!-- Chrome / Browser Credential Helper & Autofill Suppression Traps -->
                <input type="text" style="display:none;" aria-hidden="true" tabindex="-1">
                <input type="password" style="display:none;" aria-hidden="true" tabindex="-1">
                @php $loc = app()->getLocale(); @endphp

                <div class="input-icon-group mt-4">
                    <i class="bi bi-person-fill"></i>
                    <input type="text" name="username" id="login_username" value="{{ old('username') }}" placeholder="{{ __('ui.employee_no') }}" required autofocus autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other">
                </div>

                <div class="input-icon-group mt-3">
                    <i class="bi bi-lock-fill"></i>
                    <input type="text" name="password" id="login_password" class="secure-mask-input" placeholder="{{ __('ui.password') }}" required autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other">
                </div>

                <div class="cred-hint mt-4 mb-4">
                    <i class="bi bi-info-circle"></i>
                    {{ __('ui.login_credential_hint') }} <span style="color:#e74c3c; font-weight: bold;">AIN</span><span style="color:#3498db; font-weight: bold;">System</span> credential
                </div>

                <button type="submit" class="btn-login-main mt-2">{{ __('ui.login') }}</button>
            </form>
        </div>
        
        <div class="login-card-footer">
            <div class="login-footer-text">
                {{ __('ui.developed_by') }}<br>
                {{ __('ui.it_division') }}<br>
                &copy; 2026 {{ __('ui.company_name') }}
            </div>
        </div>
    </div>
</div>

<!-- Instant Transition Loading Backdrop Overlay (Login Screen Background with Gentle 2.5px Focus Blur) -->
<div id="login-transition-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 9998; background: url('{{ asset('AIN_BG_NEW.png') }}') no-repeat center center fixed; background-size: cover; opacity: 0; transition: opacity 0.35s ease;">
    <!-- Gentle 2.5px Frosted Glass Focus Layer (Preserves Clear Picture Visibility) -->
    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.18); backdrop-filter: blur(2.5px); -webkit-backdrop-filter: blur(2.5px);"></div>
</div>

<!-- Instant Transition Loading Card (System Loading) -->
<div id="login-transition-loader" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%) scale(0.85); opacity: 0; transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1); z-index: 9999; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 28px 40px; box-shadow: 0 25px 70px rgba(15, 23, 42, 0.35), 0 0 35px rgba(0, 64, 133, 0.15); text-align: center; width: 360px; max-width: 90vw;">
    <div class="spinner-border mb-3" role="status" style="width: 36px; height: 36px; border-width: 3.5px; color: #004085 !important;"></div>
    <h6 style="color: #004085; font-weight: 900; font-size: 15px; letter-spacing: 0.6px; margin-bottom: 0;">System Loading...</h6>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Reveal login form immediately on DOM ready
    var card = document.querySelector('.login-card');
    if (card) {
        card.classList.add('card-loaded');
    }

    // Auto close alert after 5 seconds
    var alert = document.getElementById('loginAlert');
    if (alert) {
        setTimeout(function() {
            alert.style.transition = "opacity 0.6s ease";
            alert.style.opacity = "0";
            setTimeout(function() {
                alert.remove();
            }, 600);
        }, 5000);
    }

    // Zoom-Out Animation & 3-Second Executive Transition on Form Submit
    var loginForm = document.querySelector('form');
    var overlay = document.getElementById('login-transition-overlay');
    var loader = document.getElementById('login-transition-loader');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            if (this.dataset.isSubmitting === 'true') {
                return; // Allow native submission
            }
            e.preventDefault();
            this.dataset.isSubmitting = 'true';

            var submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> {{ __("ui.authenticating") }}';
            }
            if (card) {
                card.classList.add('card-zoom-out');
            }
            if (overlay) {
                overlay.style.display = 'block';
                setTimeout(function() {
                    overlay.style.opacity = '1';
                }, 20);
            }
            if (loader) {
                setTimeout(function() {
                    loader.style.display = 'block';
                    setTimeout(function() {
                        loader.style.transform = 'translate(-50%, -50%) scale(1)';
                        loader.style.opacity = '1';
                    }, 20);
                }, 150);
            }

            // Show "System Loading" cleanly for 2.0 seconds, then submit
            setTimeout(function() {
                loginForm.submit();
            }, 2000);
        });
    }
});
</script>
</body>
</html>
