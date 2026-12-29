@extends('layouts.app')

@section('title', 'Chi tiết CV - ' . $application->original_filename)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h3 class="fw-bold mb-1">
            @if ($application->candidate != null && $application->candidate->full_name != '')
                {{ $application->candidate->full_name }}
            @else
                {{ $application->original_filename }}
            @endif
        </h3>
        <div class="text-muted small">
            File: <strong>{{ $application->original_filename }}</strong>
            • Thuộc JD: <strong>{{ $application->job->title }}</strong>
            @if ($application->uploader != null)
                • Tải lên bởi: {{ $application->uploader->name }} ({{ $application->uploader->employee_code }})
            @endif
        </div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" id="btnReanalyze" class="neu-btn neu-btn-dark" onclick="reanalyzeDetailCv()">
            <i class="bi bi-cpu"></i>
            <span>Phân tích lại bằng AI</span>
        </button>
        <a href="{{ route('jobs.show', $application->job_id) }}" class="neu-btn">Quay lại JD</a>
    </div>
</div>

<div id="detailProgressBox" class="neu-card mb-4" style="display: none;">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <strong id="detailProgressText" class="small">Đang gửi file sang AI Service...</strong>
        <strong id="detailProgressPercent" class="small">10%</strong>
    </div>
    <div class="progress" style="height: 10px; border-radius: 999px;">
        <div id="detailProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width: 10%;"></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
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

    <div class="col-md-3">
        <div class="neu-kpi-card">
            <div class="text-muted small fw-semibold">Ngôn ngữ CV</div>
            <div class="fs-4 fw-bold mt-1">
                @if ($application->cv_language != null)
                    {{ strtoupper($application->cv_language) }}
                @else
                    Chưa xác định
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="neu-kpi-card">
            <div class="text-muted small fw-semibold">Kinh nghiệm ước tính</div>
            <div class="fs-4 fw-bold mt-1">
                @if (isset($parsed['years_of_experience']) == TRUE)
                    {{ $parsed['years_of_experience'] }} năm
                @else
                    --
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="neu-kpi-card">
            <div class="text-muted small fw-semibold">Kỹ năng đã chuẩn hóa</div>
            <div class="fs-4 fw-bold mt-1">
                @if (isset($parsed['skills']) == TRUE && is_array($parsed['skills']) == TRUE)
                    {{ count($parsed['skills']) }} kỹ năng
                @else
                    0 kỹ năng
                @endif
            </div>
        </div>
    </div>
</div>

@if ($application->match_score !== null)
    <div class="neu-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Kết quả chấm điểm & So khớp JD</h5>
            <span class="fs-4 fw-bold @if ($application->match_score >= 70) text-success @elseif ($application->match_score >= 50) text-warning @else text-danger @endif">
                {{ $application->match_score }} / 100 điểm
            </span>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="d-flex justify-content-between small mb-1">
                    <span>Kỹ năng bắt buộc ({{ $application->job->weight_skills * 100 }}%)</span>
                    <strong>{{ $application->skill_score }} / 100</strong>
                </div>
                <div class="progress" style="height: 8px; border-radius: 999px;">
                    <div class="progress-bar bg-primary" style="width: {{ $application->skill_score }}%;"></div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="d-flex justify-content-between small mb-1">
                    <span>Ngữ nghĩa Embedding ({{ $application->job->weight_semantic * 100 }}%)</span>
                    <strong>{{ $application->semantic_score }} / 100</strong>
                </div>
                <div class="progress" style="height: 8px; border-radius: 999px;">
                    <div class="progress-bar bg-info" style="width: {{ $application->semantic_score }}%;"></div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="d-flex justify-content-between small mb-1">
                    <span>Kinh nghiệm ({{ $application->job->weight_experience * 100 }}%)</span>
                    <strong>{{ $application->exp_score }} / 100</strong>
                </div>
                <div class="progress" style="height: 8px; border-radius: 999px;">
                    <div class="progress-bar bg-success" style="width: {{ $application->exp_score }}%;"></div>
                </div>
            </div>
        </div>
    </div>
@endif

@if ($application->error_message != null)
    <div class="alert alert-warning border-0 rounded-4 mb-4">
        <strong>Ghi chú từ AI Service:</strong> {{ $application->error_message }}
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

    <div class="col-lg-6 d-flex flex-column gap-3">
        <div class="neu-card">
            <h5 class="fw-bold mb-3">Hồ sơ chuẩn hóa (Gemini + Pydantic JSON)</h5>

            @if (count($parsed) == 0)
                <p class="text-muted mb-0">Chưa có dữ liệu JSON bóc tách. Hãy bấm nút <strong>Phân tích lại bằng AI</strong> ở góc trên bên phải.</p>
            @else
                <div class="row g-2 mb-3 small">
                    <div class="col-md-6">
                        <strong>Họ tên:</strong>
                        @if (isset($parsed['full_name']) == TRUE && $parsed['full_name'] != '')
                            {{ $parsed['full_name'] }}
                        @else
                            <span class="text-muted">Chưa rõ</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>Email:</strong>
                        @if (isset($parsed['email']) == TRUE && $parsed['email'] != null)
                            <a href="mailto:{{ trim($parsed['email']) }}" class="text-decoration-none">{{ $parsed['email'] }}</a>
                        @else
                            <span class="text-muted">Chưa rõ</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>Điện thoại:</strong>
                        @if (isset($parsed['phone']) == TRUE && $parsed['phone'] != null)
                            @php
                                $cleanPhone = preg_replace('/[^0-9+]/', '', $parsed['phone']);
                            @endphp
                            <a href="tel:{{ $cleanPhone }}" class="text-decoration-none">{{ $parsed['phone'] }}</a>
                        @else
                            <span class="text-muted">Chưa rõ</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>Kinh nghiệm:</strong>
                        {{ $parsed['years_of_experience'] }} năm
                    </div>
                </div>

                @if ($application->ai_summary != null)
                    <div class="p-3 rounded-3 mb-3" style="background: var(--bg-input); border: 1px solid var(--border-soft);">
                        <div class="fw-semibold small mb-1">Nhận xét tóm tắt của AI:</div>
                        <div class="small">{{ $application->ai_summary }}</div>
                    </div>
                @endif

                @if (isset($parsed['matched_skills']) == TRUE || isset($parsed['missing_skills']) == TRUE)
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="fw-semibold small mb-1 text-success">Kỹ năng khớp với JD:</div>
                            @if (isset($parsed['matched_skills']) == TRUE && is_array($parsed['matched_skills']) == TRUE && count($parsed['matched_skills']) > 0)
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach ($parsed['matched_skills'] as $mSkill)
                                        <span class="badge-soft-open">{{ $mSkill }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted small">Chưa khớp kỹ năng bắt buộc nào</span>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <div class="fw-semibold small mb-1 text-danger">Kỹ năng còn thiếu:</div>
                            @if (isset($parsed['missing_skills']) == TRUE && is_array($parsed['missing_skills']) == TRUE && count($parsed['missing_skills']) > 0)
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach ($parsed['missing_skills'] as $missSkill)
                                        <span class="btn-soft btn-soft-danger py-1 px-2">{{ $missSkill }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-success small">Đã đáp ứng đủ kỹ năng bắt buộc!</span>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="mb-3">
                    <div class="fw-semibold small mb-2">Kỹ năng (đã chuẩn hóa tiếng Anh):</div>
                    @if (isset($parsed['skills']) == TRUE && is_array($parsed['skills']) == TRUE && count($parsed['skills']) > 0)
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($parsed['skills'] as $skill)
                                <span class="badge bg-primary-subtle text-primary px-2 py-1">{{ $skill }}</span>
                            @endforeach
                        </div>
                    @else
                        <span class="text-muted small">Không tìm thấy kỹ năng</span>
                    @endif
                </div>

                <div class="mb-3">
                    <div class="fw-semibold small mb-2">Học vấn:</div>
                    @if (isset($parsed['education']) == TRUE && is_array($parsed['education']) == TRUE && count($parsed['education']) > 0)
                        <ul class="mb-0 ps-3 small">
                            @foreach ($parsed['education'] as $edu)
                                <li class="mb-1">
                                    <strong>{{ $edu['school'] }}</strong>
                                    @if ($edu['degree'] != '' || $edu['major'] != '')
                                        — {{ $edu['degree'] }} {{ $edu['major'] }}
                                    @endif
                                    @if ($edu['period'] != '')
                                        ({{ $edu['period'] }})
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <span class="text-muted small">Không có thông tin học vấn</span>
                    @endif
                </div>

                <div>
                    <div class="fw-semibold small mb-2">Dự án tiêu biểu:</div>
                    @if (isset($parsed['projects']) == TRUE && is_array($parsed['projects']) == TRUE && count($parsed['projects']) > 0)
                        @foreach ($parsed['projects'] as $project)
                            <div class="p-2 rounded-3 mb-2 small" style="background: var(--bg-input); border: 1px solid var(--border-soft);">
                                <div class="fw-semibold">{{ $project['name'] }}</div>
                                @if ($project['description'] != '')
                                    <div class="text-muted mt-1">{{ $project['description'] }}</div>
                                @endif
                                @if (isset($project['technologies']) == TRUE && is_array($project['technologies']) == TRUE && count($project['technologies']) > 0)
                                    <div class="mt-1 d-flex flex-wrap gap-1">
                                        @foreach ($project['technologies'] as $tech)
                                            <span class="badge bg-secondary-subtle text-secondary">{{ $tech }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @else
                        <span class="text-muted small">Không có thông tin dự án</span>
                    @endif
                </div>
            @endif
        </div>

        <div class="neu-card">
            <details>
                <summary class="fw-bold" style="cursor: pointer;">Xem dữ liệu JSON gốc (parsed_json)</summary>
                @if (count($parsed) > 0)
                    <pre class="p-3 mt-2 rounded border mb-0" style="white-space: pre-wrap; max-height: 280px; overflow-y: auto; font-size: 12px; background: var(--bg-input); color: var(--text-primary);">{{ json_encode($parsed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                @else
                    <p class="text-muted small mt-2 mb-0">Chưa có dữ liệu JSON.</p>
                @endif
            </details>
        </div>

        <div class="neu-card">
            <details>
                <summary class="fw-bold" style="cursor: pointer;">Xem văn bản trích xuất thô (raw_text)</summary>
                @if ($application->raw_text != null && trim($application->raw_text) != '')
                    <pre class="p-3 mt-2 rounded border mb-0" style="white-space: pre-wrap; max-height: 280px; overflow-y: auto; font-family: inherit; font-size: 12px; background: var(--bg-input); color: var(--text-primary);">{{ $application->raw_text }}</pre>
                @else
                    <p class="text-muted small mt-2 mb-0">Chưa có văn bản trích xuất.</p>
                @endif
            </details>
        </div>
    </div>
</div>

<script>
    function reanalyzeDetailCv() {
        var btn = document.getElementById('btnReanalyze');
        var box = document.getElementById('detailProgressBox');
        var textEl = document.getElementById('detailProgressText');
        var percentEl = document.getElementById('detailProgressPercent');
        var bar = document.getElementById('detailProgressBar');

        btn.disabled = true;
        box.style.display = 'block';

        var percent = 15;
        textEl.textContent = 'Đang gửi file sang AI Service...';
        percentEl.textContent = percent + '%';
        bar.style.width = percent + '%';
        bar.className = 'progress-bar progress-bar-striped progress-bar-animated bg-primary';

        var timerId = setInterval(function () {
            if (percent < 40) {
                percent = percent + 6;
                textEl.textContent = 'Đang đọc văn bản (PyMuPDF / Gemini Vision OCR)...';
            } else if (percent < 75) {
                percent = percent + 5;
                textEl.textContent = 'Đang bóc tách JSON & chuẩn hóa kỹ năng bằng Gemini...';
            } else if (percent < 92) {
                percent = percent + 2;
                textEl.textContent = 'Đang kiểm tra Pydantic Schema & lưu MySQL...';
            }
            percentEl.textContent = percent + '%';
            bar.style.width = percent + '%';
        }, 600);

        fetch("{{ route('applications.analyze', $application->id) }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (response) {
            return response.json();
        })
        .then(function (data) {
            clearInterval(timerId);

            if (data.ok == true) {
                textEl.textContent = 'Hoàn tất 100%! Đang cập nhật hồ sơ JSON mới...';
                percentEl.textContent = '100%';
                bar.style.width = '100%';
                bar.className = 'progress-bar bg-success';
                setTimeout(function () {
                    window.location.reload();
                }, 500);
            } else {
                textEl.textContent = 'Lỗi: ' + (data.error_message || 'Không thể phân tích CV.');
                percentEl.textContent = '100%';
                bar.style.width = '100%';
                bar.className = 'progress-bar bg-danger';
                btn.disabled = false;
            }
        })
        .catch(function (err) {
            clearInterval(timerId);
            textEl.textContent = 'Mất kết nối tới máy chủ: ' + err.message;
            percentEl.textContent = '100%';
            bar.style.width = '100%';
            bar.className = 'progress-bar bg-danger';
            btn.disabled = false;
        });
    }
</script>
@endsection
