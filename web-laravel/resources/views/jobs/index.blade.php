@extends('layouts.app')

@section('title', 'Danh sách tin tuyển dụng (JD)')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="fw-bold mb-0">Danh sách tin tuyển dụng (JD)</h3>
    <a href="{{ route('jobs.create') }}" class="neu-btn neu-btn-dark">
        <i class="bi bi-plus-lg"></i>
        <span>Tạo tin tuyển dụng</span>
    </a>
</div>

<form method="GET" action="{{ route('jobs.index') }}" class="d-flex gap-2 mb-3">
    <input type="hidden" name="per_page" value="{{ $perPage }}">
    <input
        type="text"
        name="q"
        value="{{ $keyword }}"
        class="neu-inset-input"
        placeholder="Tìm tin tuyển dụng theo tên vị trí rồi bấm Enter..."
    >
    <button type="submit" class="neu-btn px-4">Tìm</button>
    @if ($keyword != '')
        <a href="{{ route('jobs.index', ['per_page' => $perPage]) }}" class="neu-btn px-3">Xóa lọc</a>
    @endif
</form>

<div class="neu-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        @if ($keyword != '')
            <div class="small text-muted">
                Tìm thấy <strong>{{ $jobs->total() }}</strong> kết quả cho từ khóa "<strong>{{ $keyword }}</strong>"
            </div>
        @else
            <div class="small text-muted">
                Tổng cộng <strong>{{ $jobs->total() }}</strong> tin tuyển dụng
            </div>
        @endif
    </div>

    @if ($jobs->total() == 0)
        <p class="text-muted mb-0">Không tìm thấy tin tuyển dụng phù hợp.</p>
    @else
        <div class="table-responsive">
            <table class="neu-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Vị trí tuyển dụng</th>
                        <th>Người tạo</th>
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
                            <td>#{{ $job->id }}</td>
                            <td>
                                <a href="{{ route('jobs.show', $job->id) }}" class="fw-semibold text-decoration-none">
                                    {{ $job->title }}
                                </a>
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
                            <td>{{ $job->weight_skills }} / {{ $job->weight_semantic }} / {{ $job->weight_experience }}</td>
                            <td><strong>{{ $job->applications_count }}</strong></td>
                            <td>
                                @if ($job->status == 'open')
                                    <span class="badge-soft-open">Đang mở</span>
                                @else
                                    <span class="badge-soft-closed">Đã đóng</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    <a href="{{ route('jobs.show', $job->id) }}" class="btn-soft btn-soft-info">Xem</a>
                                    <a href="{{ route('jobs.edit', $job->id) }}" class="btn-soft btn-soft-warning">Sửa</a>
                                    <form method="POST" action="{{ route('jobs.destroy', $job->id) }}" class="m-0" onsubmit="return confirm('Bạn có chắc muốn xóa tin này không?');">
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

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3 pt-2 border-top">
            <div class="small text-muted">
                Đang hiển thị <strong>{{ $jobs->firstItem() }}–{{ $jobs->lastItem() }}</strong> trong tổng số <strong>{{ $jobs->total() }}</strong> kết quả
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
                <form method="GET" action="{{ route('jobs.index') }}" class="d-flex align-items-center gap-2 m-0">
                    <input type="hidden" name="q" value="{{ $keyword }}">
                    <label for="per_page_jobs" class="small text-muted mb-0">Số dòng:</label>
                    <select id="per_page_jobs" name="per_page" class="neu-btn py-1 px-2" onchange="this.form.submit()">
                        <option value="3" @if ($perPage == 3) selected @endif>3</option>
                        <option value="5" @if ($perPage == 5) selected @endif>5</option>
                        <option value="10" @if ($perPage == 10) selected @endif>10</option>
                        <option value="20" @if ($perPage == 20) selected @endif>20</option>
                    </select>
                </form>

                <div class="d-flex align-items-center gap-2">
                    @if ($jobs->onFirstPage() == TRUE)
                        <span class="neu-btn py-1 px-3 text-muted opacity-50">Trước</span>
                    @else
                        <a href="{{ $jobs->previousPageUrl() }}" class="neu-btn py-1 px-3">Trước</a>
                    @endif

                    <span class="neu-btn py-1 px-3">{{ $jobs->currentPage() }} / {{ $jobs->lastPage() }}</span>

                    @if ($jobs->hasMorePages() == TRUE)
                        <a href="{{ $jobs->nextPageUrl() }}" class="neu-btn py-1 px-3">Sau</a>
                    @else
                        <span class="neu-btn py-1 px-3 text-muted opacity-50">Sau</span>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
