<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', '文章') — @yield('site-name', config('app.name'))</title>
    <meta name="description" content="@yield('meta-desc', '文章列表')">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-light: #6366f1;
            --text-heading: #0f172a;
            --text-body: #334155;
            --text-muted: #94a3b8;
            --bg: #f8fafc;
            --bg-card: #ffffff;
            --border: #e2e8f0;
            --radius: 14px;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text-body);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        img { max-width: 100%; display: block; }

        /* ── Navbar ── */
        .navbar {
            position: sticky; top: 0; z-index: 100;
            background: rgba(255,255,255,.88);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
        }
        .navbar-inner {
            max-width: 1100px; margin: 0 auto;
            padding: .85rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between;
        }
        .nav-brand {
            display: flex; align-items: center; gap: .6rem;
            font-weight: 700; font-size: 1.1rem; color: var(--text-heading);
        }
        .nav-brand-icon {
            width: 32px; height: 32px;
            background: var(--primary);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: .85rem;
        }
        .nav-links { display: flex; align-items: center; gap: .6rem; }
        .nav-btn {
            display: inline-flex; align-items: center; gap: .35rem;
            font-size: .8rem; font-weight: 600;
            padding: .4rem 1rem; border-radius: 8px;
            border: 1px solid rgba(99,102,241,.2);
            background: rgba(99,102,241,.06);
            color: var(--primary);
            transition: all .15s;
        }
        .nav-btn:hover {
            background: rgba(99,102,241,.12);
            border-color: rgba(99,102,241,.35);
        }
        .nav-btn.active {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        /* ── Container ── */
        .container { max-width: 1100px; margin: 0 auto; padding: 0 1.5rem; }

        /* ── Footer ── */
        .footer {
            border-top: 1px solid var(--border);
            padding: 2rem 1.5rem;
            text-align: center;
            color: var(--text-muted);
            font-size: .82rem;
            margin-top: 4rem;
        }

        /* ── Pagination ── */
        .pagination { display: flex; gap: .35rem; justify-content: center; flex-wrap: wrap; }
        .pagination .page-link {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 36px; height: 36px; padding: 0 .6rem;
            border-radius: 8px; border: 1px solid var(--border);
            font-size: .83rem; color: var(--text-body);
            transition: all .15s;
        }
        .pagination .page-link:hover { background: var(--primary); color: #fff; border-color: var(--primary); }
        .pagination .page-item.active .page-link {
            background: var(--primary); color: #fff; border-color: var(--primary); font-weight: 600;
        }
        .pagination .page-item.disabled .page-link { opacity: .4; pointer-events: none; }

        @yield('extra-styles')
    </style>
    @stack('styles')
</head>
<body>

<nav class="navbar">
    <div class="navbar-inner">
        <a href="{{ route('blog.index') }}" class="nav-brand">
            <div class="nav-brand-icon"><i class="bi bi-journal-text"></i></div>
            {{ config('app.name') }}
        </a>
        <div class="nav-links">
            <a href="{{ route('blog.index') }}" class="nav-btn {{ request()->routeIs('blog.index') ? 'active' : '' }}">
                <i class="bi bi-journal-text" style="font-size:.75rem"></i>文章
            </a>
            <a href="{{ route('minesweeper.page') }}" class="nav-btn {{ request()->routeIs('minesweeper.page') ? 'active' : '' }}">
                <i class="bi bi-grid-3x3-gap" style="font-size:.75rem"></i>扫雷
            </a>
            <a href="{{ route('admin.dashboard') }}" class="nav-btn {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2" style="font-size:.75rem"></i>管理后台
            </a>
        </div>
    </div>
</nav>

@yield('content')

<footer class="footer">
    <p>© {{ date('Y') }} {{ config('app.name') }} · Powered by Laravel</p>
</footer>

@stack('scripts')
</body>
</html>
