<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Hệ thống Sàng lọc CV AI')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('dashboard') }}">CV Ranking AI</a>
            @if (Auth::check() == TRUE)
                <div class="collapse navbar-collapse show">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('dashboard') }}">Trang chủ</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('jobs.index') }}">Tin tuyển dụng (JD)</a>
                        </li>
                        @if (Auth::user()->role == 'admin')
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.users') }}">Quản lý tài khoản</a>
                            </li>
                        @endif
                    </ul>
                    <div class="d-flex align-items-center text-white gap-3">
                        <span>{{ Auth::user()->name }} ({{ strtoupper(Auth::user()->role) }})</span>
                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-light btn-sm">Đăng xuất</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </nav>

    <main class="container py-4">
        @if (session('success') != null)
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error') != null)
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
