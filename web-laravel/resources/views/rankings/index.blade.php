@extends('layouts.app')

@section('title', 'Bảng xếp hạng CV - ' . $job->title)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h3 class="fw-bold mb-1">Bảng xếp hạng CV: {{ $job->title }}</h3>
            <div class="text-muted small">Danh sách các CV đã phân tích bằng AI thuộc tin tuyển dụng này, sắp xếp theo điểm
                phù hợp từ cao xuống thấp.</div>
        </div>
        <a href="{{ route('jobs.show', $job->id) }}" class="neu-btn">Quay lại JD</a>
    </div>

    <div class="neu-card mb-4">
        <form method="GET" action="{{ route('jobs.rankings', $job->id) }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="cv_language" class="form-label small fw-semibold mb-1">Ngôn ngữ CV</label>
                <select id="cv_language" name="cv_language" class="form-select form-select-sm"
                    onchange="this.form.submit()">
                    <option value="">Tất cả</option>
                    <option value="vi" @if ($cvLanguage == 'vi') selected @endif>Tiếng Việt (VI)</option>
                    <option value="en" @if ($cvLanguage == 'en') selected @endif>Tiếng Anh (EN)</option>
                </select>
            </div>

            <div class="col-md-4">
                <label for="review_status" class="form-label small fw-semibold mb-1">Trạng thái duyệt HR</label>
                <select id="review_status" name="review_status" class="form-select form-select-sm"
                    onchange="this.form.submit()">
                    <option value="">Tất cả trạng thái</option>
                    <option value="new" @if ($reviewStatus == 'new') selected @endif>Mới</option>
                    <option value="interview" @if ($reviewStatus == 'interview') selected @endif>Mời phỏng vấn</option>
                    <option value="rejected" @if ($reviewStatus == 'rejected') selected @endif>Từ chối</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="per_page" class="form-label small fw-semibold mb-1">Hiển thị</label>
                <select id="per_page" name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="5" @if ($perPage == 5) selected @endif>5 CV</option>
                    <option value="10" @if ($perPage == 10) selected @endif>10 CV</option>
                    <option value="25" @if ($perPage == 25) selected @endif>25 CV</option>
                    <option value="50" @if ($perPage == 50) selected @endif>50 CV</option>
                </select>
            </div>

            <div class="col-md-2">
                <a href="{{ route('jobs.rankings', $job->id) }}"
                    class="neu-btn w-100 justify-content-center py-1 px-2 small">Đặt lại</a>
            </div>
        </form>
    </div>

    <div class="neu-card">
        <form id="bulkStatusForm" method="POST" action="{{ route('jobs.rankings.save-statuses', $job->id) }}">
            @csrf

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="fw-bold mb-0">Kết quả xếp hạng ({{ $applications->total() }} CV)</h5>

                @if ($applications->count() > 0)
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="neu-btn neu-btn-dark">
                            <i class="bi bi-check2-circle"></i>
                            <span>Lưu trạng thái</span>
                        </button>
                        <button type="button" class="btn-soft btn-soft-info px-3 py-2" onclick="sendBulkEmailToSelected()">
                            <i class="bi bi-envelope"></i>
                            <span>Gửi email (Mời phỏng vấn)</span>
                        </button>
                    </div>
                @endif
            </div>

            @if ($applications->count() == 0)
                <p class="text-muted mb-0">Chưa có CV nào hoàn tất phân tích AI phù hợp với bộ lọc hiện tại.</p>
            @else
                <div class="table-responsive">
                    <table class="neu-table">
                        <thead>
                            <tr>
                                <th style="width: 68px;">Hạng</th>
                                <th>Ứng viên & Vị trí</th>
                                <th style="width: 165px;">Điểm tổng</th>
                                <th style="width: 165px;">Điểm thành phần</th>
                                <th style="width: 240px;">Trạng thái HR</th>
                                <th style="width: 235px;">Liên hệ & Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($applications as $index => $app)
                                @php
                                    $rankNumber = ($applications->currentPage() - 1) * $applications->perPage() + $index + 1;

                                    $candidateName = $app->original_filename;
                                    if ($app->candidate != null && $app->candidate->full_name != '') {
                                        $candidateName = $app->candidate->full_name;
                                    }

                                    $email = '';
                                    if ($app->candidate != null && $app->candidate->email != null) {
                                        $email = trim((string) $app->candidate->email);
                                    } elseif (is_array($app->parsed_json) == TRUE && isset($app->parsed_json['email']) == TRUE && $app->parsed_json['email'] != null) {
                                        $email = trim((string) $app->parsed_json['email']);
                                    }

                                    $phone = '';
                                    if ($app->candidate != null && $app->candidate->phone != null) {
                                        $phone = trim((string) $app->candidate->phone);
                                    } elseif (is_array($app->parsed_json) == TRUE && isset($app->parsed_json['phone']) == TRUE && $app->parsed_json['phone'] != null) {
                                        $phone = trim((string) $app->parsed_json['phone']);
                                    }

                                    $cleanPhone = preg_replace('/[^0-9+]/', '', $phone);
                                    $jobTitle = $job->title;

                                    $mailSubject = rawurlencode('Mời phỏng vấn vị trí ' . $jobTitle);
                                    $mailBody = rawurlencode('Chào ' . $candidateName . ",\n\nChúng tôi đã xem hồ sơ ứng tuyển của bạn cho vị trí " . $jobTitle . " và mong muốn trao đổi thêm lịch phỏng vấn.");

                                    $isEmailSent = '0';
                                    if ($app->email_sent_at != null) {
                                        $isEmailSent = '1';
                                    }
                                @endphp
                                <tr class="ranking-row" data-app-id="{{ $app->id }}" data-email="{{ $email }}"
                                    data-email-sent="{{ $isEmailSent }}">
                                    <td>
                                        @if ($rankNumber == 1)
                                            <span class="badge bg-warning text-dark rounded-pill px-3 py-2">#1</span>
                                        @elseif ($rankNumber == 2)
                                            <span class="badge bg-secondary rounded-pill px-3 py-2">#2</span>
                                        @elseif ($rankNumber == 3)
                                            <span class="badge bg-info text-dark rounded-pill px-3 py-2">#3</span>
                                        @else
                                            <span class="fw-semibold text-muted">#{{ $rankNumber }}</span>
                                        @endif
                                    </td>

                                    <td style="min-width: 220px;">
                                        <a href="{{ route('applications.show', $app->id) }}" class="fw-bold text-decoration-none">
                                            {{ $candidateName }}
                                        </a>
                                        <div class="small text-muted">{{ $app->original_filename }}</div>
                                        <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                                            @if ($app->cv_language != null)
                                                <span
                                                    class="badge bg-primary-subtle text-primary">{{ strtoupper($app->cv_language) }}</span>
                                            @endif
                                            <span id="emailed-badge-{{ $app->id }}" class="badge bg-success-subtle text-success" @if ($app->email_sent_at == null) style="display: none;" @endif>
                                                Đã gửi email
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        @if ($app->match_score != null)
                                            @php
                                                $scoreVal = (float) $app->match_score;
                                                $barColor = 'bg-danger';
                                                if ($scoreVal >= 75) {
                                                    $barColor = 'bg-success';
                                                } elseif ($scoreVal >= 50) {
                                                    $barColor = 'bg-warning';
                                                }
                                            @endphp
                                            <div class="fw-bold fs-5 mb-1">{{ number_format($scoreVal, 1) }} / 100</div>
                                            <div class="progress" style="height: 8px; border-radius: 999px;">
                                                <div class="progress-bar {{ $barColor }}"
                                                    style="width: {{ min(100, max(0, $scoreVal)) }}%;"></div>
                                            </div>
                                        @else
                                            <span class="badge-soft-closed">Chưa chấm điểm</span>
                                        @endif
                                    </td>

                                    <td class="small">
                                        @if ($app->match_score != null)
                                            <div>Kỹ năng: <strong>{{ number_format((float) $app->skill_score, 1) }}</strong></div>
                                            <div>Ngữ nghĩa: <strong>{{ number_format((float) $app->semantic_score, 1) }}</strong></div>
                                            <div>Kinh nghiệm: <strong>{{ number_format((float) $app->exp_score, 1) }}</strong></div>
                                        @else
                                            <span class="text-muted">--</span>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="d-flex flex-column gap-1 small">
                                            <label class="d-flex align-items-center gap-1 mb-0" style="cursor: pointer;">
                                                <input type="radio" name="review_statuses[{{ $app->id }}]" value="new"
                                                    class="form-check-input mt-0" @if ($app->review_status == 'new') checked @endif>
                                                <span>Chờ quyết định</span>
                                            </label>
                                            <label class="d-flex align-items-center gap-1 mb-0 text-success"
                                                style="cursor: pointer;">
                                                <input type="radio" name="review_statuses[{{ $app->id }}]" value="interview"
                                                    class="form-check-input mt-0" @if ($app->review_status == 'interview') checked
                                                    @endif>
                                                <span>Mời phỏng vấn</span>
                                            </label>
                                            <label class="d-flex align-items-center gap-1 mb-0 text-danger"
                                                style="cursor: pointer;">
                                                <input type="radio" name="review_statuses[{{ $app->id }}]" value="rejected"
                                                    class="form-check-input mt-0" @if ($app->review_status == 'rejected') checked
                                                    @endif>
                                                <span>Từ chối</span>
                                            </label>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="d-flex flex-wrap gap-1 align-items-center">
                                            @if ($cleanPhone != '')
                                                <a href="tel:{{ $cleanPhone }}" class="btn-soft btn-soft-success"
                                                    title="Gọi {{ $phone }}">
                                                    <i class="bi bi-telephone"></i> Gọi
                                                </a>
                                            @endif

                                            @if ($email != '')
                                                <a href="mailto:{{ $email }}?subject={{ $mailSubject }}&body={{ $mailBody }}"
                                                    class="btn-soft btn-soft-info" onclick="markEmailsSent([{{ $app->id }}])"
                                                    title="Gửi email tới {{ $email }}">
                                                    <i class="bi bi-envelope"></i> Email
                                                </a>
                                            @endif

                                            @if ($phone != '' || $email != '')
                                                <button type="button" class="btn-soft btn-soft-warning"
                                                    onclick="copyContactInfo('{{ addslashes($phone) }}', '{{ addslashes($email) }}')"
                                                    title="Sao chép thông tin liên hệ">
                                                    <i class="bi bi-clipboard"></i> Copy
                                                </button>
                                            @endif

                                            <a href="{{ route('applications.show', $app->id) }}" class="btn-soft btn-soft-info">Chi
                                                tiết</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($applications->hasPages() == TRUE)
                    <div class="mt-3 d-flex justify-content-end">
                        {{ $applications->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </form>
    </div>

    <script>
        var jobTitleText = "{{ addslashes($job->title) }}";
        var markEmailedUrl = "{{ route('jobs.rankings.mark-emailed', $job->id) }}";
        var csrfTokenValue = "{{ csrf_token() }}";

        function markEmailsSent(appIds) {
            if (appIds.length == 0) {
                return;
            }

            for (var i = 0; i < appIds.length; i++) {
                var id = appIds[i];
                var row = document.querySelector('.ranking-row[data-app-id="' + id + '"]');
                if (row != null) {
                    row.setAttribute('data-email-sent', '1');
                }
                var badge = document.getElementById('emailed-badge-' + id);
                if (badge != null) {
                    badge.style.display = 'inline-block';
                }
            }

            fetch(markEmailedUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfTokenValue,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ application_ids: appIds })
            });
        }

        function copyContactInfo(phone, email) {
            var parts = [];
            if (phone != '') {
                parts.push('SĐT: ' + phone);
            }
            if (email != '') {
                parts.push('Email: ' + email);
            }

            if (parts.length == 0) {
                return;
            }

            var text = parts.join(' | ');
            navigator.clipboard.writeText(text).then(function () {
                alert('Đã sao chép: ' + text);
            });
        }

        function sendBulkEmailToSelected() {
            var rows = document.querySelectorAll('.ranking-row');
            var emails = [];
            var appIdsToMark = [];

            for (var i = 0; i < rows.length; i++) {
                var appId = rows[i].getAttribute('data-app-id');
                var email = rows[i].getAttribute('data-email');
                var emailSent = rows[i].getAttribute('data-email-sent');
                var selectedRadio = document.querySelector('input[name="review_statuses[' + appId + ']"]:checked');

                if (selectedRadio != null && email != null && email != '' && emailSent == '0') {
                    if (selectedRadio.value == 'interview') {
                        emails.push(email);
                        appIdsToMark.push(parseInt(appId, 10));
                    }
                }
            }

            if (emails.length == 0) {
                alert('Không có ứng viên "Mời phỏng vấn" nào chưa gửi email (các ứng viên đã gửi sẽ được bỏ qua).');
                return;
            }

            markEmailsSent(appIdsToMark);

            var subject = encodeURIComponent('Mời phỏng vấn vị trí ' + jobTitleText);
            var body = encodeURIComponent('Chào bạn,\n\nChúng tôi đã xem hồ sơ ứng tuyển của bạn cho vị trí ' + jobTitleText + ' và mong muốn trao đổi thêm lịch phỏng vấn.');
            window.location.href = 'mailto:' + emails.join(',') + '?subject=' + subject + '&body=' + body;
        }
    </script>
@endsection