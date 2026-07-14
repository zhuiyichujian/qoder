<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录 - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; font-family: 'Inter', 'Segoe UI', sans-serif; }

        .login-wrap {
            display: flex;
            min-height: 100vh;
        }

        /* ── 左侧背景面板 ── */
        .login-visual {
            flex: 1;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 3rem;
            background-image: url('/images/login-bg.png');
            background-size: cover;
            background-position: center;
            overflow: hidden;
        }
        .login-visual::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                to bottom,
                rgba(10, 10, 30, 0.25) 0%,
                rgba(10, 10, 30, 0.7) 70%,
                rgba(10, 10, 40, 0.92) 100%
            );
        }
        .login-visual-content {
            position: relative;
            z-index: 1;
        }
        .visual-badge {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.18);
            backdrop-filter: blur(8px);
            color: rgba(255,255,255,.9);
            font-size: .75rem;
            font-weight: 500;
            letter-spacing: .5px;
            text-transform: uppercase;
            padding: .35rem .85rem;
            border-radius: 100px;
            margin-bottom: 1.25rem;
        }
        .visual-title {
            font-size: 2.4rem;
            font-weight: 700;
            color: #fff;
            line-height: 1.2;
            margin-bottom: .75rem;
            letter-spacing: -.5px;
        }
        .visual-title span {
            background: linear-gradient(90deg, #a78bfa, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .visual-desc {
            color: rgba(255,255,255,.55);
            font-size: .95rem;
            line-height: 1.6;
            max-width: 380px;
            margin-bottom: 2rem;
        }
        .visual-features {
            display: flex;
            gap: 1.5rem;
            flex-wrap: wrap;
        }
        .visual-feature {
            display: flex;
            align-items: center;
            gap: .5rem;
            color: rgba(255,255,255,.7);
            font-size: .82rem;
        }
        .visual-feature i {
            width: 28px;
            height: 28px;
            background: rgba(99,102,241,.35);
            border: 1px solid rgba(99,102,241,.5);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .85rem;
            color: #a5b4fc;
            flex-shrink: 0;
        }

        /* 光晕装饰 */
        .glow {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
        }
        .glow-1 {
            width: 400px; height: 400px;
            background: rgba(99,102,241,.18);
            top: -100px; right: -100px;
        }
        .glow-2 {
            width: 300px; height: 300px;
            background: rgba(139,92,246,.15);
            bottom: 100px; left: -80px;
        }

        /* ── 右侧表单面板 ── */
        .login-form-panel {
            width: 480px;
            flex-shrink: 0;
            background: #0f0f17;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem 3.5rem;
            position: relative;
        }
        .login-form-panel::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(99,102,241,.6), transparent);
        }

        .form-logo {
            display: flex;
            align-items: center;
            gap: .75rem;
            margin-bottom: 2.5rem;
        }
        .form-logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; color: #fff;
            box-shadow: 0 0 20px rgba(99,102,241,.4);
        }
        .form-logo-text {
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: -.2px;
        }
        .form-logo-sub {
            font-size: .7rem;
            color: rgba(255,255,255,.35);
            font-weight: 400;
            display: block;
            margin-top: .1rem;
        }

        .form-heading {
            font-size: 1.65rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: -.4px;
            margin-bottom: .4rem;
        }
        .form-subheading {
            font-size: .875rem;
            color: rgba(255,255,255,.38);
            margin-bottom: 2rem;
        }

        /* 表单控件 */
        .field-label {
            font-size: .78rem;
            font-weight: 600;
            color: rgba(255,255,255,.45);
            letter-spacing: .4px;
            text-transform: uppercase;
            margin-bottom: .5rem;
            display: block;
        }
        .field-wrap {
            position: relative;
            margin-bottom: 1.25rem;
        }
        .field-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255,255,255,.25);
            font-size: .95rem;
            pointer-events: none;
        }
        .field-input {
            width: 100%;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 10px;
            color: #fff;
            padding: .75rem 1rem .75rem 2.75rem;
            font-size: .9rem;
            font-family: inherit;
            outline: none;
            transition: border-color .2s, background .2s, box-shadow .2s;
        }
        .field-input::placeholder { color: rgba(255,255,255,.2); }
        .field-input:focus {
            border-color: #6366f1;
            background: rgba(99,102,241,.1);
            box-shadow: 0 0 0 3px rgba(99,102,241,.15);
        }
        .field-input.is-invalid {
            border-color: #f87171;
        }

        .error-msg {
            background: rgba(239,68,68,.1);
            border: 1px solid rgba(239,68,68,.25);
            border-radius: 8px;
            color: #fca5a5;
            font-size: .82rem;
            padding: .6rem .9rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .remember-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.75rem;
        }
        .remember-check {
            display: flex;
            align-items: center;
            gap: .5rem;
            cursor: pointer;
        }
        .remember-check input[type=checkbox] {
            width: 16px; height: 16px;
            accent-color: #6366f1;
            cursor: pointer;
        }
        .remember-check span {
            font-size: .82rem;
            color: rgba(255,255,255,.4);
        }

        .btn-submit {
            width: 100%;
            padding: .85rem;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-size: .95rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            letter-spacing: .2px;
            transition: opacity .2s, transform .15s, box-shadow .2s;
            box-shadow: 0 4px 20px rgba(99,102,241,.4);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
        }
        .btn-submit:hover {
            opacity: .92;
            transform: translateY(-1px);
            box-shadow: 0 6px 28px rgba(99,102,241,.5);
        }
        .btn-submit:active { transform: translateY(0); }

        .hint-text {
            text-align: center;
            margin-top: 1.5rem;
            font-size: .78rem;
            color: rgba(255,255,255,.2);
            line-height: 1.6;
        }
        .hint-text code {
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 4px;
            padding: .1rem .4rem;
            color: rgba(255,255,255,.4);
            font-size: .75rem;
        }

        /* 响应式 */
        @media (max-width: 900px) {
            .login-visual { display: none; }
            .login-form-panel { width: 100%; padding: 2.5rem 2rem; }
        }
    </style>
</head>
<body>

<div class="login-wrap">
    <!-- 左侧视觉区 -->
    <div class="login-visual">
        <div class="glow glow-1"></div>
        <div class="glow glow-2"></div>
        <div class="login-visual-content">
            <div class="visual-badge">
                <i class="bi bi-shield-check" style="font-size:.8rem"></i>
                Enterprise RBAC System
            </div>
            <h1 class="visual-title">
                安全、可控的<br>
                <span>权限管理平台</span>
            </h1>
            <p class="visual-desc">
                基于角色的访问控制，精细化权限分配，<br>
                让系统安全治理变得简单高效。
            </p>
            <div class="visual-features">
                <div class="visual-feature">
                    <i class="bi bi-person-badge"></i>
                    <span>RBAC 权限控制</span>
                </div>
                <div class="visual-feature">
                    <i class="bi bi-clock-history"></i>
                    <span>操作审计日志</span>
                </div>
                <div class="visual-feature">
                    <i class="bi bi-file-earmark-text"></i>
                    <span>Markdown 内容管理</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 右侧表单区 -->
    <div class="login-form-panel">
        <div class="form-logo">
            <div class="form-logo-icon"><i class="bi bi-shield-lock"></i></div>
            <div>
                <div class="form-logo-text">{{ config('app.name') }}</div>
                <span class="form-logo-sub">管理控制台</span>
            </div>
        </div>

        <div class="form-heading">欢迎回来</div>
        <div class="form-subheading">请登录您的管理账号继续操作</div>

        @if($errors->any())
            <div class="error-msg">
                <i class="bi bi-exclamation-circle"></i>
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}">
            @csrf
            <div>
                <label class="field-label">邮箱地址</label>
                <div class="field-wrap">
                    <i class="bi bi-envelope field-icon"></i>
                    <input type="email" name="email" class="field-input @error('email') is-invalid @enderror"
                           placeholder="admin@example.com" value="{{ old('email') }}" required autofocus>
                </div>
            </div>
            <div>
                <label class="field-label">密码</label>
                <div class="field-wrap">
                    <i class="bi bi-lock field-icon"></i>
                    <input type="password" name="password" class="field-input @error('password') is-invalid @enderror"
                           placeholder="••••••••" required>
                </div>
            </div>
            <div class="remember-row">
                <label class="remember-check">
                    <input type="checkbox" name="remember">
                    <span>记住登录状态</span>
                </label>
            </div>
            <button type="submit" class="btn-submit">
                <i class="bi bi-box-arrow-in-right"></i>
                登录系统
            </button>
        </form>

        <div class="hint-text">
            默认账号 <code>admin@example.com</code> 密码 <code>password</code>
        </div>
    </div>
</div>

</body>
</html>
