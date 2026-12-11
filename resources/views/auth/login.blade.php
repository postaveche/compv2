<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Autentificare — {{ config('app.name', 'Comp.MD') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/admin/plugins/fontawesome-free/css/all.min.css">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }
        :root {
            --brand: #ff6b35;
            --brand-hover: #ea580c;
            --slate-950: #0b1120;
            --slate-900: #0f172a;
            --slate-800: #1e293b;
            --slate-600: #475569;
            --slate-500: #64748b;
            --slate-300: #cbd5e1;
            --slate-200: #e2e8f0;
            --slate-100: #f1f5f9;
            --slate-50: #f8fafc;
        }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--slate-50);
            color: var(--slate-900);
            -webkit-font-smoothing: antialiased;
        }
        .login-shell {
            display: flex;
            min-height: 100vh;
        }

        /* Left Hero / Branding Panel */
        .login-brand {
            position: relative;
            flex: 0 0 46%;
            background: linear-gradient(145deg, var(--slate-950) 0%, var(--slate-900) 55%, #1a2438 100%);
            color: #fff;
            padding: 48px 52px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }
        .login-brand::before {
            content: '';
            position: absolute;
            top: -120px;
            right: -120px;
            width: 380px;
            height: 380px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 107, 53, 0.22) 0%, rgba(255, 107, 53, 0) 70%);
            pointer-events: none;
        }
        .login-brand::after {
            content: '';
            position: absolute;
            bottom: -140px;
            left: -100px;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(59, 130, 246, 0.18) 0%, rgba(59, 130, 246, 0) 70%);
            pointer-events: none;
        }
        .brand-logo-wrap {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(8px);
            padding: 10px 16px;
            border-radius: 12px;
            width: fit-content;
            text-decoration: none;
        }
        .brand-logo-wrap img {
            height: 34px;
            width: auto;
            display: block;
            object-fit: contain;
        }
        .brand-copy {
            position: relative;
            z-index: 1;
            max-width: 420px;
            margin: auto 0;
            padding: 36px 0;
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #ffb08f;
            background: rgba(255, 107, 53, 0.14);
            border: 1px solid rgba(255, 107, 53, 0.28);
            padding: 5px 12px;
            border-radius: 999px;
            margin-bottom: 20px;
        }
        .brand-copy h1 {
            margin: 0 0 14px;
            font-size: 2.15rem;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }
        .brand-copy p {
            margin: 0 0 28px;
            color: #94a3b8;
            font-size: 0.98rem;
            line-height: 1.6;
        }
        .brand-features {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .brand-feature {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
            color: #cbd5e1;
        }
        .brand-feature-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.09);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--brand);
            flex-shrink: 0;
        }
        .brand-footer {
            position: relative;
            z-index: 1;
            font-size: 0.82rem;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Right Form Panel */
        .login-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
            background: var(--slate-50);
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border: 1px solid var(--slate-200);
            border-radius: 18px;
            padding: 38px 36px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06), 0 2px 6px rgba(15, 23, 42, 0.03);
        }
        .mobile-logo {
            display: none;
            justify-content: center;
            margin-bottom: 22px;
        }
        .mobile-logo img {
            height: 36px;
            object-fit: contain;
        }
        .login-title {
            margin: 0 0 6px;
            font-size: 1.55rem;
            font-weight: 700;
            color: var(--slate-900);
            letter-spacing: -0.02em;
        }
        .login-subtitle {
            margin: 0 0 26px;
            font-size: 0.9rem;
            color: var(--slate-500);
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 0.86rem;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .alert-error i {
            margin-top: 2px;
            flex-shrink: 0;
        }

        .form-group {
            margin-bottom: 18px;
        }
        .form-label {
            display: block;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--slate-800);
            margin-bottom: 7px;
        }
        .input-wrap {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--slate-500);
            font-size: 0.92rem;
            pointer-events: none;
            transition: color 0.15s;
        }
        .form-input {
            width: 100%;
            height: 46px;
            padding: 0 42px 0 42px;
            border: 1.5px solid var(--slate-200);
            border-radius: 11px;
            font-family: inherit;
            font-size: 0.94rem;
            color: var(--slate-900);
            background: #fff;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-input:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3.5px rgba(255, 107, 53, 0.14);
        }
        .form-input:focus + .input-icon,
        .input-wrap:focus-within .input-icon {
            color: var(--brand);
        }
        .form-input.is-invalid {
            border-color: #ef4444;
        }
        .toggle-pass {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 32px;
            height: 32px;
            border: none;
            background: transparent;
            color: var(--slate-500);
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s, color 0.15s;
        }
        .toggle-pass:hover {
            background: var(--slate-100);
            color: var(--slate-900);
        }
        .field-error {
            display: block;
            margin-top: 6px;
            font-size: 0.8rem;
            color: #dc2626;
            font-weight: 500;
        }

        .form-row-between {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
            font-size: 0.86rem;
        }
        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--slate-600);
            cursor: pointer;
            user-select: none;
        }
        .remember-label input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--brand);
            cursor: pointer;
        }
        .forgot-link {
            color: var(--brand);
            text-decoration: none;
            font-weight: 500;
        }
        .forgot-link:hover {
            text-decoration: underline;
        }

        .btn-submit {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(135deg, #ff6b35 0%, #f9571e 100%);
            color: #fff;
            font-family: inherit;
            font-size: 0.96rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 6px 16px rgba(255, 107, 53, 0.28);
            transition: transform 0.12s, box-shadow 0.15s, opacity 0.15s;
        }
        .btn-submit:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(255, 107, 53, 0.34);
        }
        .btn-submit:active {
            transform: translateY(0);
        }
        .btn-submit:disabled {
            opacity: 0.75;
            cursor: not-allowed;
            transform: none;
        }

        .back-site {
            margin-top: 22px;
            text-align: center;
            font-size: 0.85rem;
        }
        .back-site a {
            color: var(--slate-500);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s;
        }
        .back-site a:hover {
            color: var(--slate-900);
        }

        @media (max-width: 960px) {
            .login-brand {
                display: none;
            }
            .mobile-logo {
                display: flex;
            }
            .login-card {
                padding: 32px 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-shell">
        <!-- Left Branding Panel -->
        <aside class="login-brand">
            <a href="/" class="brand-logo-wrap" aria-label="Comp.MD">
                <img src="/logo.png" alt="Comp.MD">
            </a>

            <div class="brand-copy">
                <span class="brand-badge">
                    <i class="fas fa-shield-alt"></i> Admin Control Panel
                </span>
                <h1>Administrare rapidă și sigură</h1>
                <p>Gestionează catalogul de produse, sincronizarea B2B Accent, comenzile Service Center, hostingul și operațiunile zilnice dintr-un singur loc.</p>

                <div class="brand-features">
                    <div class="brand-feature">
                        <span class="brand-feature-icon"><i class="fas fa-bolt"></i></span>
                        <span>Import &amp; sincronizare automată B2B Accent V2</span>
                    </div>
                    <div class="brand-feature">
                        <span class="brand-feature-icon"><i class="fas fa-tools"></i></span>
                        <span>Evidență comenzi reparații și notificări Telegram</span>
                    </div>
                    <div class="brand-feature">
                        <span class="brand-feature-icon"><i class="fas fa-layer-group"></i></span>
                        <span>Gestionare completă categorii, produse și SEO RO/RU</span>
                    </div>
                </div>
            </div>

            <div class="brand-footer">
                <span>&copy; {{ date('Y') }} Comp.MD</span>
                <span>Acces securizat</span>
            </div>
        </aside>

        <!-- Right Login Panel -->
        <main class="login-main">
            <div class="login-card">
                <div class="mobile-logo">
                    <a href="/"><img src="/logo.png" alt="Comp.MD"></a>
                </div>

                <h2 class="login-title">Bine ai revenit</h2>
                <p class="login-subtitle">Introdu datele contului tău pentru a accesa panoul de administrare.</p>

                @if (isset($errors) && $errors->any())
                    <div class="alert-error" role="alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>{{ $errors->first() }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" id="loginForm">
                    @csrf

                    <div class="form-group">
                        <label for="email" class="form-label">Adresă de email</label>
                        <div class="input-wrap">
                            <i class="fas fa-envelope input-icon"></i>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                class="form-input @error('email') is-invalid @enderror"
                                placeholder="admin@comp.md"
                                required
                                autocomplete="email"
                                autofocus
                            >
                        </div>
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Parolă</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock input-icon"></i>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="form-input @error('password') is-invalid @enderror"
                                placeholder="••••••••"
                                required
                                autocomplete="current-password"
                            >
                            <button type="button" class="toggle-pass" id="togglePassBtn" aria-label="Arată sau ascunde parola">
                                <i class="far fa-eye" id="togglePassIcon"></i>
                            </button>
                        </div>
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-row-between">
                        <label class="remember-label" for="remember">
                            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <span>Ține-mă minte</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a class="forgot-link" href="{{ route('password.request') }}">Ai uitat parola?</a>
                        @endif
                    </div>

                    <button type="submit" class="btn-submit" id="loginSubmitBtn">
                        <span>Autentificare</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <div class="back-site">
                    <a href="/">
                        <i class="fas fa-arrow-left"></i> Înapoi pe site-ul Comp.MD
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script>
        (function () {
            var passInput = document.getElementById('password');
            var toggleBtn = document.getElementById('togglePassBtn');
            var toggleIcon = document.getElementById('togglePassIcon');

            if (toggleBtn && passInput) {
                toggleBtn.addEventListener('click', function () {
                    var isHidden = passInput.type === 'password';
                    passInput.type = isHidden ? 'text' : 'password';
                    toggleIcon.className = isHidden ? 'far fa-eye-slash' : 'far fa-eye';
                });
            }

            var form = document.getElementById('loginForm');
            var submitBtn = document.getElementById('loginSubmitBtn');
            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Se autentifică...</span>';
                });
            }
        })();
    </script>
</body>
</html>
