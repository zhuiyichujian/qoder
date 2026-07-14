<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '控制台') - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --sidebar-width: 240px;
            --topbar-height: 56px;
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --sidebar-bg: #1e1e2d;
            --sidebar-text: #a2a3b7;
            --sidebar-active: #ffffff;
            --sidebar-hover-bg: rgba(255,255,255,.06);
            --sidebar-active-bg: var(--primary);
        }
        body { background: #f4f5f7; font-family: 'Segoe UI', system-ui, sans-serif; }

        /* Sidebar */
        #sidebar {
            position: fixed; top: 0; left: 0; bottom: 0;
            width: var(--sidebar-width); background: var(--sidebar-bg);
            display: flex; flex-direction: column; z-index: 1000;
            transition: transform .25s ease;
        }
        .sidebar-brand {
            height: var(--topbar-height); display: flex; align-items: center;
            padding: 0 1.25rem; border-bottom: 1px solid rgba(255,255,255,.07);
            text-decoration: none;
        }
        .sidebar-brand .brand-icon {
            width: 32px; height: 32px; background: var(--primary);
            border-radius: 8px; display: flex; align-items: center; justify-content: center;
            font-size: 1rem; color: #fff; margin-right: .75rem; flex-shrink: 0;
        }
        .sidebar-brand .brand-name { color: #fff; font-weight: 700; font-size: .95rem; letter-spacing: .3px; }
        .sidebar-nav { flex: 1; overflow-y: auto; padding: .75rem 0; }
        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.1); border-radius: 2px; }
        .nav-section-title {
            font-size: .68rem; font-weight: 700; letter-spacing: 1px;
            text-transform: uppercase; color: rgba(255,255,255,.3);
            padding: .75rem 1.25rem .25rem;
        }
        .nav-item-link {
            display: flex; align-items: center; padding: .5rem 1.25rem;
            color: var(--sidebar-text); text-decoration: none; border-radius: 0;
            transition: background .15s, color .15s; font-size: .875rem; gap: .65rem;
        }
        .nav-item-link i { font-size: 1rem; width: 1.25rem; text-align: center; flex-shrink: 0; }
        .nav-item-link:hover { background: var(--sidebar-hover-bg); color: var(--sidebar-active); }
        .nav-item-link.active {
            background: var(--primary); color: #fff; font-weight: 500;
            border-radius: 6px; margin: 0 .5rem; padding: .5rem .75rem;
        }
        .nav-sub { padding-left: 2.25rem; }
        .nav-sub .nav-item-link { font-size: .825rem; padding: .375rem 1rem; }

        /* Topbar */
        #topbar {
            position: fixed; top: 0; left: var(--sidebar-width); right: 0;
            height: var(--topbar-height); background: #fff;
            border-bottom: 1px solid #e9ecef; display: flex;
            align-items: center; padding: 0 1.5rem; z-index: 999;
            gap: 1rem;
        }
        .topbar-title { font-weight: 600; font-size: .95rem; color: #212529; }
        .topbar-spacer { flex: 1; }
        .user-avatar {
            width: 32px; height: 32px; border-radius: 50%;
            background: var(--primary); color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: .8rem; font-weight: 700;
        }

        /* Main */
        #main { margin-left: var(--sidebar-width); margin-top: var(--topbar-height); padding: 1.5rem; min-height: calc(100vh - var(--topbar-height)); }

        /* Cards */
        .card { border: 1px solid #e9ecef; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
        .card-header { background: #fff; border-bottom: 1px solid #e9ecef; font-weight: 600; padding: .875rem 1.25rem; }

        /* Stat cards */
        .stat-card { border-left: 4px solid var(--primary); }
        .stat-card .stat-icon { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
        .stat-value { font-size: 1.75rem; font-weight: 700; line-height: 1; }
        .stat-label { font-size: .8rem; color: #6c757d; margin-top: .2rem; }

        /* Table */
        .table th { font-size: .8rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: #6c757d; background: #f8f9fa; border-top: none; }
        .table td { vertical-align: middle; font-size: .875rem; }

        /* Badge */
        .badge-status-active { background-color: #d1fae5; color: #065f46; }
        .badge-status-inactive { background-color: #fee2e2; color: #991b1b; }

        /* Markdown editor */
        #md-editor { font-family: 'SFMono-Regular', Consolas, monospace; font-size: .875rem; resize: vertical; min-height: 400px; }
        #md-preview { min-height: 400px; padding: 1rem; border: 1px solid #dee2e6; border-radius: .375rem; background: #fff; overflow-y: auto; }
        #md-preview h1,#md-preview h2,#md-preview h3 { border-bottom: 1px solid #e9ecef; padding-bottom: .3rem; }
        #md-preview pre { background: #f8f9fa; padding: 1rem; border-radius: .375rem; overflow-x: auto; }
        #md-preview code { background: #f1f3f5; padding: .1rem .3rem; border-radius: 3px; font-size: .85em; }
        #md-preview blockquote { border-left: 4px solid #4f46e5; padding-left: 1rem; color: #6c757d; }
        #md-preview table { width: 100%; border-collapse: collapse; }
        #md-preview th,#md-preview td { border: 1px solid #dee2e6; padding: .5rem; }
        #md-preview th { background: #f8f9fa; }

        @media (max-width: 768px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.show { transform: translateX(0); }
            #topbar, #main { left: 0; margin-left: 0; }
        }
    </style>
    @stack('styles')
</head>
<body>

<!-- Sidebar -->
<nav id="sidebar">
    <a class="sidebar-brand" href="{{ route('admin.dashboard') }}">
        <div class="brand-icon"><i class="bi bi-shield-check"></i></div>
        <span class="brand-name">RBAC Admin</span>
    </a>
    <div class="sidebar-nav">
        @php
            $sidebarMenus = \App\Models\Menu::active()->topLevel()
                ->with(['children' => fn ($q) => $q->active()->orderBy('sort')])
                ->orderBy('sort')->get();
        @endphp
        @foreach($sidebarMenus as $group)
            @php
                // 按权限过滤子菜单：permission 为空则人人可见，否则需具备对应权限
                $visibleItems = $group->children->filter(function ($item) {
                    return empty($item->permission) || auth()->user()->can($item->permission);
                });
            @endphp
            @if($visibleItems->isNotEmpty())
                <span class="nav-section-title">{{ $group->name }}</span>
                @foreach($visibleItems as $item)
                    @php
                        $segments = explode('.', (string) $item->route);
                        $pattern = count($segments) > 2
                            ? implode('.', array_slice($segments, 0, -1)) . '.*'
                            : $item->route;
                        $isActive = $item->route && request()->routeIs($pattern);
                        $href = $item->route ? route($item->route) : ($item->url ?: '#');
                    @endphp
                    <a href="{{ $href }}" class="nav-item-link {{ $isActive ? 'active' : '' }}">
                        <i class="{{ $item->icon }}"></i> {{ $item->name }}
                    </a>
                @endforeach
            @endif
        @endforeach
    </div>
    <div class="p-3 border-top border-secondary border-opacity-25">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.profile.edit') }}" class="text-decoration-none">
                @if(auth()->user()->avatar)
                    <img src="{{ asset('storage/' . auth()->user()->avatar) }}" alt="头像" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                @else
                    <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</div>
                @endif
            </a>
            <div class="flex-1 overflow-hidden">
                <a href="{{ route('admin.profile.edit') }}" class="text-decoration-none" style="color:#fff;font-size:.8rem;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;">{{ auth()->user()->name }}</a>
                <div style="color:var(--sidebar-text);font-size:.72rem;">{{ auth()->user()->getRoleNames()->first() ?? '普通用户' }}</div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}" class="ms-auto">
                @csrf
                <button type="submit" class="btn btn-link p-0" style="color:var(--sidebar-text);" title="退出登录">
                    <i class="bi bi-box-arrow-right"></i>
                </button>
            </form>
        </div>
    </div>
</nav>

<!-- Topbar -->
<header id="topbar">
    <button class="btn btn-sm d-md-none" id="sidebarToggle"><i class="bi bi-list fs-5"></i></button>
    <span class="topbar-title">@yield('page-title', '控制台')</span>
    <div class="topbar-spacer"></div>
    <span style="font-size:.8rem;color:#6c757d;">{{ now()->format('Y-m-d') }}</span>
</header>

<!-- Main content -->
<main id="main">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @yield('content')
</main>

<script src="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('show');
});
</script>
@stack('scripts')
</body>
</html>
