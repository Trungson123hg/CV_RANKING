@extends('layouts.app')

@section('title', 'Trang chủ')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1">Xin chào, {{ $user->name }}</h3>
        <p class="text-muted mb-0">Vai trò hiện tại: <strong>{{ strtoupper($user->role) }}</strong></p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary">Danh sách JD</a>
        <a href="{{ route('jobs.create') }}" class="btn btn-primary">+ Tạo JD mới</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Tổng số tin tuyển dụng (JD)</h6>
                <h2>{{ $totalJobs }}</h2>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Tổng số CV đã tải lên</h6>
                <h2>{{ $totalApplications }}</h2>
            </div>
        </div>
    </div>
</div>
@endsection
