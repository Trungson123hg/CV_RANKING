@extends('layouts.app')

@section('title', 'Danh sách tin tuyển dụng (JD)')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Danh sách tin tuyển dụng (JD)</h3>
    <a href="{{ route('jobs.create') }}" class="btn btn-primary">+ Tạo tin tuyển dụng</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        @if ($jobs->count() == 0)
            <p class="text-muted mb-0">Chưa có tin tuyển dụng nào. Hãy bấm nút "+ Tạo tin tuyển dụng" để thêm mới.</p>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Vị trí tuyển dụng</th>
                            <th>Ngôn ngữ</th>
                            <th>Kinh nghiệm</th>
                            <th>Trọng số (KN / NN / EXP)</th>
                            <th>Số CV</th>
                            <th>Trạng thái</th>
                            <th style="width: 210px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jobs as $job)
                            <tr>
                                <td>{{ $job->id }}</td>
                                <td>
                                    <a href="{{ route('jobs.show', $job->id) }}" class="fw-semibold text-decoration-none">
                                        {{ $job->title }}
                                    </a>
                                </td>
                                <td>{{ strtoupper($job->jd_language) }}</td>
                                <td>{{ $job->min_years }} năm</td>
                                <td>{{ $job->weight_skills }} / {{ $job->weight_semantic }} / {{ $job->weight_experience }}</td>
                                <td>{{ $job->applications_count }}</td>
                                <td>
                                    @if ($job->status == 'open')
                                        <span class="badge bg-success">Đang mở</span>
                                    @else
                                        <span class="badge bg-secondary">Đã đóng</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('jobs.show', $job->id) }}" class="btn btn-sm btn-info text-white">Xem</a>
                                    <a href="{{ route('jobs.edit', $job->id) }}" class="btn btn-sm btn-warning">Sửa</a>
                                    <form method="POST" action="{{ route('jobs.destroy', $job->id) }}" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa tin này không?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
