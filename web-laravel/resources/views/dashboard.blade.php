@extends('layouts.app')

@section('title', 'Dashboard - Tổng quan tuyển dụng')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Tổng quan tuyển dụng</h2>
        <div class="text-muted small">Hôm nay: {{ date('d/m/Y') }} • Vai trò: {{ strtoupper($user->role) }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('jobs.index') }}" class="neu-btn">
            <i class="bi bi-list-ul"></i>
            <span>Tất cả JD</span>
        </a>
        <a href="{{ route('jobs.create') }}" class="neu-btn neu-btn-dark">
            <i class="bi bi-plus-lg"></i>
            <span>Tạo JD mới</span>
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="neu-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="text-muted small fw-semibold">Tin tuyển dụng (JD)</span>
                <span class="neu-kpi-icon"><i class="bi bi-briefcase"></i></span>
            </div>
            <div class="neu-kpi-value">{{ $totalJobs }}</div>
            <div class="text-muted small">{{ $openJobs }} vị trí đang mở tuyển</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="neu-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="text-muted small fw-semibold">CV đã tải lên</span>
                <span class="neu-kpi-icon"><i class="bi bi-file-earmark-pdf"></i></span>
            </div>
            <div class="neu-kpi-value">{{ $totalApplications }}</div>
            <div class="text-muted small">{{ $pendingApplications }} CV đang chờ AI xử lý</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="neu-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="text-muted small fw-semibold">CV đã chấm điểm</span>
                <span class="neu-kpi-icon"><i class="bi bi-check2-circle"></i></span>
            </div>
            <div class="neu-kpi-value">{{ $completedApplications }}</div>
            <div class="text-muted small">Sẵn sàng xem bảng xếp hạng</div>
        </div>
    </div>
</div>

<div class="neu-card mb-4">
    <div class="mb-3">
        <h6 class="fw-bold mb-0">Top vị trí tuyển dụng</h6>
        <div class="text-muted small">Xếp theo số lượng CV đã nộp vào từng JD</div>
    </div>

    @if ($topJobs->count() == 0)
        <p class="text-muted small mb-0">Chưa có vị trí tuyển dụng nào.</p>
    @else
        <div class="row g-3">
            @foreach ($topJobs as $topJob)
                <div class="col-md-4">
                    <a href="{{ route('jobs.show', $topJob->id) }}" class="neu-mini-card">
                        <div class="neu-mini-thumb">{{ strtoupper($topJob->jd_language) }}</div>
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $topJob->title }}</div>
                            <div class="text-muted small">{{ $topJob->applications_count }} CV đã nộp</div>
                            <div class="fw-bold small">Tối thiểu {{ $topJob->min_years }} năm</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif
</div>

<form method="GET" action="{{ route('dashboard') }}" class="d-flex gap-2 mb-3">
    <input type="hidden" name="per_page" value="{{ $perPage }}">
    <input
        type="text"
        name="q"
        value="{{ $keyword }}"
        class="neu-inset-input"
        placeholder="Tìm vị trí tuyển dụng theo tên rồi bấm Enter..."
    >
    <button type="submit" class="neu-btn px-4">Tìm</button>
    @if ($keyword != '')
        <a href="{{ route('dashboard', ['per_page' => $perPage]) }}" class="neu-btn px-3">Xóa lọc</a>
    @endif
</form>

<div class="neu-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        @if ($keyword != '')
            <div class="small text-muted">
                Tìm thấy <strong>{{ $recentJobs->total() }}</strong> kết quả cho từ khóa "<strong>{{ $keyword }}</strong>"
            </div>
        @else
            <div class="small text-muted">
                Tổng cộng <strong>{{ $recentJobs->total() }}</strong> tin tuyển dụng
            </div>
        @endif
    </div>

    @if ($recentJobs->total() == 0)
        <p class="text-muted mb-0">Không tìm thấy tin tuyển dụng phù hợp.</p>
    @else
        <div class="table-responsive">
            <table class="neu-table">
                <thead>
                    <tr>
                        <th>Vị trí tuyển dụng</th>
                        <th>Người tạo</th>
                        <th>Ngôn ngữ</th>
                        <th>Kinh nghiệm</th>
                        <th>Số CV</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentJobs as $job)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="neu-mini-thumb" style="width: 38px; height: 38px;">
                                        #{{ $job->id }}
                                    </div>
                                    <div>
                                        <div class="fw-semibold">{{ $job->title }}</div>
                                        <div class="text-muted small">Trọng số: {{ $job->weight_skills }} / {{ $job->weight_semantic }} / {{ $job->weight_experience }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if ($job->user != null)
                                    <div>{{ $job->user->name }}</div>
                                    <div class="small text-muted">{{ $job->user->employee_code }}</div>
                                @else
                                    <span class="text-muted">Không rõ</span>
                                @endif
                            </td>
                            <td>{{ strtoupper($job->jd_language) }}</td>
                            <td>{{ $job->min_years }} năm</td>
                            <td><strong>{{ $job->applications_count }}</strong></td>
                            <td>
                                @if ($job->status == 'open')
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3">Đang mở</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3">Đã đóng</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('jobs.show', $job->id) }}" class="neu-btn py-1 px-3">Xem & Upload CV</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3 pt-2 border-top">
            <div class="small text-muted">
                Đang hiển thị <strong>{{ $recentJobs->firstItem() }}–{{ $recentJobs->lastItem() }}</strong> trong tổng số <strong>{{ $recentJobs->total() }}</strong> kết quả
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
                <form method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 m-0">
                    <input type="hidden" name="q" value="{{ $keyword }}">
                    <label for="per_page" class="small text-muted mb-0">Số dòng:</label>
                    <select id="per_page" name="per_page" class="neu-btn py-1 px-2" onchange="this.form.submit()">
                        <option value="3" @if ($perPage == 3) selected @endif>3</option>
                        <option value="5" @if ($perPage == 5) selected @endif>5</option>
                        <option value="10" @if ($perPage == 10) selected @endif>10</option>
                        <option value="20" @if ($perPage == 20) selected @endif>20</option>
                    </select>
                </form>

                <div class="d-flex align-items-center gap-2">
                    @if ($recentJobs->onFirstPage() == TRUE)
                        <span class="neu-btn py-1 px-3 text-muted opacity-50">Trước</span>
                    @else
                        <a href="{{ $recentJobs->previousPageUrl() }}" class="neu-btn py-1 px-3">Trước</a>
                    @endif

                    <span class="neu-btn py-1 px-3">{{ $recentJobs->currentPage() }} / {{ $recentJobs->lastPage() }}</span>

                    @if ($recentJobs->hasMorePages() == TRUE)
                        <a href="{{ $recentJobs->nextPageUrl() }}" class="neu-btn py-1 px-3">Sau</a>
                    @else
                        <span class="neu-btn py-1 px-3 text-muted opacity-50">Sau</span>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
