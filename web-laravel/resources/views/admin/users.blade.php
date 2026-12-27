@extends('layouts.app')

@section('title', 'Quản lý tài khoản')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-1">Quản lý tài khoản (Chỉ Admin)</h3>
        <div class="text-muted small">Tạo tài khoản kèm mã nhân viên (VD: HR-355), khóa hoặc mở khóa và đặt lại mật khẩu</div>
    </div>
</div>

<div class="neu-card mb-4">
    <h5 class="fw-bold mb-3">Tạo tài khoản mới</h5>

    @if ($errors->any() == TRUE)
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-2">
                <label for="employee_code" class="form-label">Mã nhân viên</label>
                <input type="text" id="employee_code" name="employee_code" class="form-control" value="{{ old('employee_code') }}" placeholder="Để trống tự sinh">
            </div>
            <div class="col-md-3">
                <label for="name" class="form-label">Họ tên</label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-3">
                <label for="email" class="form-label">Email đăng nhập</label>
                <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="col-md-2">
                <label for="password" class="form-label">Mật khẩu</label>
                <input type="text" id="password" name="password" class="form-control" value="{{ old('password', '123456') }}" required>
            </div>
            <div class="col-md-2">
                <label for="role" class="form-label">Vai trò</label>
                <select id="role" name="role" class="form-select">
                    <option value="hr" @if (old('role', 'hr') == 'hr') selected @endif>HR</option>
                    <option value="admin" @if (old('role') == 'admin') selected @endif>Admin</option>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="neu-btn neu-btn-dark px-4 py-2">+ Tạo tài khoản</button>
            </div>
        </div>
    </form>
</div>

<form method="GET" action="{{ route('admin.users') }}" class="d-flex gap-2 mb-3">
    <input type="hidden" name="per_page" value="{{ $perPage }}">
    <input
        type="text"
        name="q"
        value="{{ $keyword }}"
        class="neu-inset-input"
        placeholder="Tìm tài khoản theo Mã NV (VD: HR-001), Họ tên hoặc Email..."
    >
    <button type="submit" class="neu-btn px-4">Tìm</button>
    @if ($keyword != '')
        <a href="{{ route('admin.users', ['per_page' => $perPage]) }}" class="neu-btn px-3">Xóa lọc</a>
    @endif
</form>

<div class="neu-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0">Danh sách tài khoản</h5>
        @if ($keyword != '')
            <div class="small text-muted">
                Tìm thấy <strong>{{ $users->total() }}</strong> kết quả cho từ khóa "<strong>{{ $keyword }}</strong>"
            </div>
        @else
            <div class="small text-muted">
                Tổng cộng <strong>{{ $users->total() }}</strong> tài khoản
            </div>
        @endif
    </div>

    @if ($users->total() == 0)
        <p class="text-muted mb-0">Không tìm thấy tài khoản phù hợp.</p>
    @else
        <div class="table-responsive">
            <table class="neu-table">
                <thead>
                    <tr>
                        <th>Mã NV</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th>Khóa / Mở khóa</th>
                        <th>Đặt lại mật khẩu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $item)
                        <tr>
                            <td>
                                <span class="badge bg-primary-subtle text-primary px-2 py-1">{{ $item->employee_code }}</span>
                            </td>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td>{{ $item->email }}</td>
                            <td>{{ strtoupper($item->role) }}</td>
                            <td>
                                @if ($item->is_active == TRUE)
                                    <span class="badge-soft-open">Hoạt động</span>
                                @else
                                    <span class="badge-soft-closed" style="color: #f87171; border-color: rgba(248,113,113,0.35);">Đã khóa</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->id == Auth::id())
                                    <span class="text-muted small">Đang đăng nhập</span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.toggle', $item->id) }}" class="m-0">
                                        @csrf
                                        @if ($item->is_active == TRUE)
                                            <button type="submit" class="btn-soft btn-soft-danger" onclick="return confirm('Khóa tài khoản này?');">Khóa</button>
                                        @else
                                            <button type="submit" class="btn-soft btn-soft-success">Mở khóa</button>
                                        @endif
                                    </form>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.users.reset-password', $item->id) }}" class="d-flex gap-2 m-0">
                                    @csrf
                                    <input type="text" name="new_password" class="form-control form-control-sm" placeholder="Mật khẩu mới..." style="max-width: 140px;" required>
                                    <button type="submit" class="btn-soft btn-soft-warning">Đặt lại</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3 pt-2 border-top">
            <div class="small text-muted">
                Đang hiển thị <strong>{{ $users->firstItem() }}–{{ $users->lastItem() }}</strong> trong tổng số <strong>{{ $users->total() }}</strong> kết quả
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
                <form method="GET" action="{{ route('admin.users') }}" class="d-flex align-items-center gap-2 m-0">
                    <input type="hidden" name="q" value="{{ $keyword }}">
                    <label for="per_page_users" class="small text-muted mb-0">Số dòng:</label>
                    <select id="per_page_users" name="per_page" class="neu-btn py-1 px-2" onchange="this.form.submit()">
                        <option value="3" @if ($perPage == 3) selected @endif>3</option>
                        <option value="5" @if ($perPage == 5) selected @endif>5</option>
                        <option value="10" @if ($perPage == 10) selected @endif>10</option>
                        <option value="20" @if ($perPage == 20) selected @endif>20</option>
                    </select>
                </form>

                <div class="d-flex align-items-center gap-2">
                    @if ($users->onFirstPage() == TRUE)
                        <span class="neu-btn py-1 px-3 text-muted opacity-50">Trước</span>
                    @else
                        <a href="{{ $users->previousPageUrl() }}" class="neu-btn py-1 px-3">Trước</a>
                    @endif

                    <span class="neu-btn py-1 px-3">{{ $users->currentPage() }} / {{ $users->lastPage() }}</span>

                    @if ($users->hasMorePages() == TRUE)
                        <a href="{{ $users->nextPageUrl() }}" class="neu-btn py-1 px-3">Sau</a>
                    @else
                        <span class="neu-btn py-1 px-3 text-muted opacity-50">Sau</span>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
