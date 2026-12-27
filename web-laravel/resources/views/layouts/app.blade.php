<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Hệ thống Sàng lọc CV AI')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/soft-ui.css') }}" rel="stylesheet">
</head>
<body>
    @if (Auth::check() == TRUE)
        <div class="neu-shell">
            <div class="neu-topbar">
                <a class="neu-brand" href="{{ route('dashboard') }}" style="gap: 12px;">
                    <svg width="44" height="40" viewBox="0 0 48 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M16.5 31.8C13.4 29.1 11.5 25.1 11.5 20.6C11.5 12.5 18.1 6 26.2 6C34.3 6 40.9 12.5 40.9 20.6C40.9 25.1 39 29.1 35.9 31.8" stroke="currentColor" stroke-width="5.2" stroke-linecap="butt"/>
                        <line x1="14.2" y1="27.8" x2="8.8" y2="31.2" stroke="currentColor" stroke-width="3.6" stroke-linecap="round"/>
                        <rect x="2.2" y="31.2" width="10.2" height="5.2" rx="2.2" transform="rotate(-32 2.2 31.2)" fill="currentColor"/>
                        <circle cx="26.2" cy="19.5" r="6.8" fill="#2563EB"/>
                        <path d="M24.2 29.5L26.2 28.2L28.2 29.5L27.4 31.2L28.8 38.2L26.2 41L23.6 38.2L25 31.2L24.2 29.5Z" fill="#2563EB"/>
                    </svg>
                    <span style="width: 1.5px; height: 34px; background-color: currentColor; opacity: 0.35; display: inline-block;"></span>
                    <span style="display: flex; flex-direction: column; line-height: 1.1; letter-spacing: 2.5px; font-weight: 700; font-size: 13px; text-transform: uppercase;">
                        <span>CV</span>
                        <span>RANKING</span>
                    </span>
                </a>

                <form method="GET" action="{{ route('dashboard') }}" class="neu-search-box">
                    <i class="bi bi-search text-muted"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm nhanh vị trí tuyển dụng...">
                </form>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="themeToggleTop" class="neu-btn py-2 px-3" onclick="toggleTheme()" title="Đổi chế độ sáng / tối">
                        <i id="themeIconTop" class="bi bi-sun"></i>
                    </button>

                    <div class="neu-user-pill">
                        <div class="neu-avatar">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1, 'UTF-8'), 'UTF-8') }}</div>
                        <div class="lh-sm">
                            <div class="small text-muted" style="font-size: 11px;">{{ Auth::user()->employee_code }}</div>
                            <div class="fw-semibold" style="font-size: 13px;">{{ Auth::user()->name }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="m-0 ms-2">
                            @csrf
                            <button type="submit" class="neu-btn py-1 px-2" title="Đăng xuất">
                                <i class="bi bi-box-arrow-right"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="neu-layout">
                <div class="neu-icon-rail">
                    <a href="{{ route('dashboard') }}" class="neu-rail-btn @if (request()->routeIs('dashboard') == TRUE) active @endif" title="Tổng quan">
                        <i class="bi bi-house-door"></i>
                    </a>
                    <a href="{{ route('jobs.index') }}" class="neu-rail-btn @if (request()->routeIs('jobs.*') == TRUE) active @endif" title="Tin tuyển dụng">
                        <i class="bi bi-briefcase"></i>
                    </a>
                    <a href="{{ route('jobs.create') }}" class="neu-rail-btn" title="Tạo JD mới">
                        <i class="bi bi-plus-circle"></i>
                    </a>
                    @if (Auth::user()->role == 'admin')
                        <a href="{{ route('admin.users') }}" class="neu-rail-btn @if (request()->routeIs('admin.users') == TRUE) active @endif" title="Quản lý tài khoản">
                            <i class="bi bi-people"></i>
                        </a>
                    @endif
                    <button type="button" class="neu-rail-btn border-0 bg-transparent" onclick="toggleTheme()" title="Đổi chế độ sáng / tối">
                        <i id="themeIconRail" class="bi bi-sun"></i>
                    </button>
                </div>

                <aside class="neu-sidebar">
                    <a href="{{ route('dashboard') }}" class="neu-nav-link @if (request()->routeIs('dashboard') == TRUE) active @endif">
                        <i class="bi bi-grid"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('jobs.index') }}" class="neu-nav-link @if (request()->routeIs('jobs.index') == TRUE || request()->routeIs('jobs.show') == TRUE || request()->routeIs('jobs.edit') == TRUE) active @endif">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>Tin tuyển dụng</span>
                    </a>
                    <a href="{{ route('jobs.create') }}" class="neu-nav-link @if (request()->routeIs('jobs.create') == TRUE) active @endif">
                        <i class="bi bi-plus-square"></i>
                        <span>Tạo JD mới</span>
                    </a>
                    @if (Auth::user()->role == 'admin')
                        <a href="{{ route('admin.users') }}" class="neu-nav-link @if (request()->routeIs('admin.users') == TRUE) active @endif">
                            <i class="bi bi-person-badge"></i>
                            <span>Tài khoản</span>
                        </a>
                    @endif
                    <a href="{{ route('password.change.form') }}" class="neu-nav-link @if (request()->routeIs('password.change.form') == TRUE) active @endif">
                        <i class="bi bi-key"></i>
                        <span>Đổi mật khẩu</span>
                    </a>
                </aside>

                <main class="neu-main">
                    @if (session('success') != null)
                        <div class="alert alert-success border-0 rounded-4 shadow-sm">{{ session('success') }}</div>
                    @endif

                    @if (session('error') != null)
                        <div class="alert alert-danger border-0 rounded-4 shadow-sm">{{ session('error') }}</div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    @else
        <main class="container py-5">
            <div class="d-flex justify-content-end mb-3">
                <button type="button" class="neu-btn py-2 px-3" onclick="toggleTheme()" title="Đổi chế độ sáng / tối">
                    <i id="themeIconTop" class="bi bi-sun"></i>
                    <span>Sáng / Tối</span>
                </button>
            </div>

            @if (session('success') != null)
                <div class="alert alert-success border-0 rounded-4 shadow-sm">{{ session('success') }}</div>
            @endif

            @if (session('error') != null)
                <div class="alert alert-danger border-0 rounded-4 shadow-sm">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    @endif

    <script>
        function updateThemeIcons(mode) {
            var iconTop = document.getElementById('themeIconTop');
            var iconRail = document.getElementById('themeIconRail');
            var iconClass = 'bi bi-sun';

            if (mode == 'light') {
                iconClass = 'bi bi-moon-stars';
            }

            if (iconTop != null) {
                iconTop.className = iconClass;
            }

            if (iconRail != null) {
                iconRail.className = iconClass;
            }
        }

        function applySavedTheme() {
            var savedTheme = localStorage.getItem('theme_mode_v2');

            if (savedTheme == 'dark') {
                document.body.classList.remove('light-mode');
                updateThemeIcons('dark');
            } else {
                document.body.classList.add('light-mode');
                updateThemeIcons('light');
            }
        }

        function toggleTheme() {
            var isLight = document.body.classList.contains('light-mode');

            if (isLight == true) {
                document.body.classList.remove('light-mode');
                localStorage.setItem('theme_mode_v2', 'dark');
                updateThemeIcons('dark');
            } else {
                document.body.classList.add('light-mode');
                localStorage.setItem('theme_mode_v2', 'light');
                updateThemeIcons('light');
            }
        }

        applySavedTheme();
    </script>
</body>
</html>
