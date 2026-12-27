@extends('layouts.app')

@section('title', 'Đổi mật khẩu')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Đổi mật khẩu cá nhân</h3>
    <a href="{{ route('dashboard') }}" class="neu-btn">Quay lại</a>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="neu-card">
            @if ($errors->any() == TRUE)
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.change.submit') }}">
                @csrf

                <div class="mb-3">
                    <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label">Mật khẩu mới (tối thiểu 6 ký tự)</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="new_password_confirmation" class="form-label">Nhập lại mật khẩu mới</label>
                    <input type="password" id="new_password_confirmation" name="new_password_confirmation" class="form-control" required>
                </div>

                <button type="submit" class="neu-btn neu-btn-dark px-4">Cập nhật mật khẩu</button>
            </form>
        </div>
    </div>
</div>
@endsection
