@extends('layouts.app')

@section('title', $job->title)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>{{ $job->title }}</h3>
    <div class="d-flex gap-2">
        <a href="{{ route('jobs.edit', $job->id) }}" class="btn-soft btn-soft-warning px-3 py-2">Sửa JD</a>
        <a href="{{ route('jobs.index') }}" class="neu-btn">Quay lại</a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-3">
                <strong>Người tạo:</strong>
                @if ($job->user != null)
                    {{ $job->user->name }} ({{ $job->user->employee_code }})
                @else
                    Không rõ
                @endif
            </div>
            <div class="col-md-2"><strong>Ngôn ngữ:</strong> {{ strtoupper($job->jd_language) }}</div>
            <div class="col-md-2"><strong>Kinh nghiệm:</strong> {{ $job->min_years }} năm</div>
            <div class="col-md-5">
                <strong>Trọng số:</strong>
                Kỹ năng {{ $job->weight_skills }} | Ngữ nghĩa {{ $job->weight_semantic }} | Kinh nghiệm {{ $job->weight_experience }}
            </div>
        </div>

        <div class="mb-3">
            <strong>Kỹ năng bắt buộc:</strong>
            @if (is_array($job->required_skills) == TRUE && count($job->required_skills) > 0)
                <div class="mt-2 d-flex flex-wrap gap-1">
                    @foreach ($job->required_skills as $skill)
                        <span class="badge bg-primary">{{ $skill }}</span>
                    @endforeach
                </div>
            @else
                <span class="text-muted">Chưa nhập kỹ năng</span>
            @endif
        </div>

        <div>
            <strong>Mô tả công việc:</strong>
            <div class="mt-2 p-3 bg-light border rounded" style="white-space: pre-line;">{{ $job->description }}</div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <h5 class="mb-0">Tải lên nhiều file CV cùng lúc</h5>
    </div>
    <div class="card-body">
        @if ($errors->any() == TRUE)
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('applications.upload', $job->id) }}" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
                <label for="cv_files" class="form-label">Chọn 1 hoặc nhiều file CV (PDF, JPG, PNG — tối đa 5MB/file, tối đa 20 file/lần)</label>
                <input
                    type="file"
                    id="cv_files"
                    name="cv_files[]"
                    class="form-control"
                    accept=".pdf,.jpg,.jpeg,.png"
                    multiple
                    required
                >
            </div>

            <button type="submit" class="neu-btn neu-btn-dark px-4">Tải lên CV</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">Danh sách CV đã tải lên ({{ $applications->count() }})</h5>
    </div>
    <div class="card-body">
        @if ($applications->count() == 0)
            <p class="text-muted mb-0">Chưa có CV nào được tải lên cho tin tuyển dụng này.</p>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Tên file CV</th>
                            <th>Người tải lên</th>
                            <th>Ngôn ngữ</th>
                            <th>Trạng thái AI</th>
                            <th>Điểm tổng</th>
                            <th style="width: 180px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($applications as $app)
                            <tr>
                                <td>{{ $app->id }}</td>
                                <td>{{ $app->original_filename }}</td>
                                <td>
                                    @if ($app->uploader != null)
                                        <div>{{ $app->uploader->name }}</div>
                                        <div class="small text-muted">{{ $app->uploader->employee_code }}</div>
                                    @else
                                        <span class="text-muted">Không rõ</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($app->cv_language != null)
                                        {{ strtoupper($app->cv_language) }}
                                    @else
                                        <span class="text-muted">Chưa xác định</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($app->status == 'pending')
                                        <span class="badge bg-secondary">Chờ xử lý</span>
                                    @elseif ($app->status == 'processing')
                                        <span class="badge bg-info text-dark">Đang phân tích</span>
                                    @elseif ($app->status == 'completed')
                                        <span class="badge bg-success">Hoàn tất</span>
                                    @else
                                        <span class="badge bg-danger">Lỗi</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($app->match_score != null)
                                        <strong>{{ $app->match_score }}</strong>
                                    @else
                                        <span class="text-muted">--</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <a href="{{ asset('storage/' . $app->cv_file_path) }}" target="_blank" class="btn-soft btn-soft-info">Mở file</a>
                                        <form method="POST" action="{{ route('applications.destroy', $app->id) }}" class="m-0" onsubmit="return confirm('Bạn có chắc muốn xóa CV này không?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-soft btn-soft-danger">Xóa</button>
                                        </form>
                                    </div>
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
