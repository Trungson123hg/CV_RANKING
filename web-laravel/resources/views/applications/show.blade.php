@extends('layouts.app')

@section('title', 'Chi tiết CV - ' . $application->original_filename)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="fw-bold mb-1">{{ $application->original_filename }}</h3>
        <div class="text-muted small">
            Thuộc JD: <strong>{{ $application->job->title }}</strong>
            @if ($application->uploader != null)
                • Tải lên bởi: {{ $application->uploader->name }} ({{ $application->uploader->employee_code }})
            @endif
        </div>
    </div>
    <div class="d-flex gap-2">
        <form method="POST" action="{{ route('applications.analyze', $application->id) }}" class="m-0">
            @csrf
            <button type="submit" class="neu-btn neu-btn-dark">
                <i class="bi bi-cpu"></i>
                <span>Đọc lại bằng AI</span>
            </button>
        </form>
        <a href="{{ route('jobs.show', $application->job_id) }}" class="neu-btn">Quay lại JD</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="neu-kpi-card">
            <div class="text-muted small fw-semibold">Trạng thái xử lý AI</div>
            <div class="mt-2">
                @if ($application->status == 'completed')
                    <span class="badge-soft-open">Hoàn tất</span>
                @elseif ($application->status == 'processing')
                    <span class="badge bg-info text-dark rounded-pill px-3">Đang phân tích</span>
                @elseif ($application->status == 'failed')
                    <span class="badge bg-danger rounded-pill px-3">Lỗi</span>
                @else
                    <span class="badge-soft-closed">Chờ xử lý</span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="neu-kpi-card">
            <div class="text-muted small fw-semibold">Ngôn ngữ CV (tự động nhận diện)</div>
            <div class="fs-4 fw-bold mt-1">
                @if ($application->cv_language != null)
                    {{ strtoupper($application->cv_language) }}
                @else
                    Chưa xác định
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="neu-kpi-card">
            <div class="text-muted small fw-semibold">Độ dài văn bản trích xuất</div>
            <div class="fs-4 fw-bold mt-1">
                @if ($application->raw_text != null)
                    {{ mb_strlen($application->raw_text, 'UTF-8') }} ký tự
                @else
                    0 ký tự
                @endif
            </div>
        </div>
    </div>
</div>

@if ($application->error_message != null)
    <div class="alert alert-danger border-0 rounded-4 mb-4">
        <strong>Thông báo lỗi từ AI Service:</strong> {{ $application->error_message }}
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="neu-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">File CV gốc</h5>
                <a href="{{ route('applications.preview', $application->id) }}" target="_blank" class="btn-soft btn-soft-info">Mở tab mới</a>
            </div>

            @if ($isImage == TRUE)
                <div class="text-center">
                    <img src="{{ route('applications.preview', $application->id) }}" alt="{{ $application->original_filename }}" class="img-fluid rounded border">
                </div>
            @else
                <iframe src="{{ route('applications.preview', $application->id) }}" style="width: 100%; height: 640px; border: 1px solid var(--border-soft); border-radius: 12px;"></iframe>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="neu-card h-100">
            <h5 class="fw-bold mb-3">Văn bản trích xuất (raw_text)</h5>

            @if ($application->raw_text != null && trim($application->raw_text) != '')
                <pre class="p-3 rounded border mb-0" style="white-space: pre-wrap; max-height: 640px; overflow-y: auto; font-family: inherit; font-size: 13px; background: var(--bg-input); color: var(--text-primary);">{{ $application->raw_text }}</pre>
            @else
                <p class="text-muted mb-0">Chưa có văn bản trích xuất. Hãy bấm nút "Đọc lại bằng AI" ở góc trên bên phải.</p>
            @endif
        </div>
    </div>
</div>
@endsection
