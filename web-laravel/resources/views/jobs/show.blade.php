@extends('layouts.app')

@section('title', $job->title)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">{{ $job->title }}</h3>
        <div class="d-flex gap-2">
            <a href="{{ route('jobs.edit', $job->id) }}" class="btn-soft btn-soft-warning px-3 py-2">Sửa JD</a>
            <a href="{{ route('jobs.index') }}" class="neu-btn">Quay lại</a>
        </div>
    </div>

    <div class="neu-card mb-4">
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
                Kỹ năng {{ $job->weight_skills }} | Ngữ nghĩa {{ $job->weight_semantic }} | Kinh nghiệm
                {{ $job->weight_experience }}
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

    <div class="neu-card mb-4">
        <h5 class="fw-bold mb-3">Tải lên nhiều file CV cùng lúc</h5>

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
                <label for="cv_files" class="form-label">Chọn 1 hoặc nhiều file CV (PDF, JPG, PNG — tối đa 5MB/file, tối đa
                    20 file/lần)</label>
                <input type="file" id="cv_files" name="cv_files[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png"
                    multiple required>
            </div>

            <button type="submit" class="neu-btn neu-btn-dark px-4">Tải lên CV</button>
        </form>
    </div>

    <div class="neu-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-bold mb-0">Danh sách CV đã tải lên ({{ $applications->total() }})</h5>
            @if ($applications->total() > 0)
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('jobs.show', $job->id) }}" class="d-flex align-items-center gap-2 m-0">
                        <label for="per_page" class="small text-muted mb-0">Hiển thị</label>
                        <select id="per_page" name="per_page" class="form-select form-select-sm" style="width: auto;"
                            onchange="this.form.submit()">
                            <option value="5" @if ($perPage == 5) selected @endif>5</option>
                            <option value="10" @if ($perPage == 10) selected @endif>10</option>
                            <option value="25" @if ($perPage == 25) selected @endif>25</option>
                            <option value="50" @if ($perPage == 50) selected @endif>50</option>
                        </select>
                    </form>

                    <button type="button" id="btnBulkDelete" class="btn-soft btn-soft-danger px-3 py-2" style="display: none;"
                        onclick="submitBulkDelete()">
                        Xóa đã chọn (<span id="selectedCvCount">0</span>)
                    </button>

                    <button type="button" id="btnAnalyzeAll" class="neu-btn neu-btn-dark" onclick="analyzeAllPendingCvs()">
                        <i class="bi bi-cpu"></i>
                        <span id="btnAnalyzeAllText">Đọc tất cả CV chờ xử lý (AI)</span>
                    </button>
                </div>
            @endif
        </div>

        <form id="bulkDeleteForm" method="POST" action="{{ route('applications.bulk-delete', $job->id) }}"
            style="display: none;">
            @csrf
            @method('DELETE')
            <div id="bulkDeleteInputs"></div>
        </form>

        <div id="batchProgressBox" class="p-3 mb-3 rounded-4 border" style="display: none; background: var(--bg-input);">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong id="batchProgressLabel" class="small">Đang chuẩn bị xử lý...</strong>
                <strong id="batchProgressPercent" class="small">0%</strong>
            </div>
            <div class="progress" style="height: 10px; border-radius: 999px;">
                <div id="batchProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                    style="width: 0%;"></div>
            </div>
        </div>

        @if ($applications->count() == 0)
            <p class="text-muted mb-0">Chưa có CV nào được tải lên cho tin tuyển dụng này.</p>
        @else
            <div class="table-responsive">
                <table class="neu-table">
                    <thead>
                        <tr>
                            <th style="width: 42px;">
                                <input type="checkbox" id="selectAllCvs" class="form-check-input" onclick="toggleAllCvs()">
                            </th>
                            <th>Tên file CV & Tiến trình</th>
                            <th>Người tải lên</th>
                            <th>Ngôn ngữ</th>
                            <th>Trạng thái AI</th>
                            <th>Thông tin bóc tách</th>
                            <th style="width: 240px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($applications as $app)
                            <tr id="app-row-{{ $app->id }}" data-app-id="{{ $app->id }}" data-app-status="{{ $app->status }}"
                                data-app-name="{{ $app->original_filename }}"
                                data-analyze-url="{{ route('applications.analyze', $app->id) }}">
                                <td>
                                    <input type="checkbox" class="form-check-input cv-checkbox" value="{{ $app->id }}"
                                        onchange="updateSelectedCount()">
                                </td>

                                <td style="min-width: 260px;">
                                    <a href="{{ route('applications.show', $app->id) }}" class="fw-semibold text-decoration-none">
                                        {{ $app->original_filename }}
                                    </a>
                                    <div id="candidate-name-{{ $app->id }}" class="small text-muted">
                                        @if ($app->candidate != null && $app->candidate->full_name != '')
                                            Ứng viên: <strong>{{ $app->candidate->full_name }}</strong>
                                        @endif
                                    </div>

                                    <div id="progress-wrap-{{ $app->id }}" class="mt-2">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span id="progress-text-{{ $app->id }}" class="text-muted" style="font-size: 12px;">
                                                @if ($app->status == 'completed')
                                                    Hoàn tất xử lý AI
                                                @elseif ($app->status == 'failed')
                                                    Xử lý gặp lỗi
                                                @elseif ($app->status == 'processing')
                                                    Đang phân tích...
                                                @else
                                                    Chưa xử lý
                                                @endif
                                            </span>
                                            <span id="progress-percent-{{ $app->id }}" class="fw-semibold" style="font-size: 12px;">
                                                @if ($app->status == 'completed')
                                                    100%
                                                @else
                                                    0%
                                                @endif
                                            </span>
                                        </div>
                                        <div class="progress" style="height: 7px; border-radius: 999px;">
                                            @if ($app->status == 'completed')
                                                <div id="progress-bar-{{ $app->id }}" class="progress-bar bg-success"
                                                    style="width: 100%;"></div>
                                            @elseif ($app->status == 'failed')
                                                <div id="progress-bar-{{ $app->id }}" class="progress-bar bg-danger"
                                                    style="width: 100%;"></div>
                                            @else
                                                <div id="progress-bar-{{ $app->id }}" class="progress-bar bg-primary"
                                                    style="width: 0%;"></div>
                                            @endif
                                        </div>
                                    </div>

                                    <div id="error-box-{{ $app->id }}" class="small text-danger mt-1">
                                        @if ($app->error_message != null){{ $app->error_message }}@endif
                                    </div>
                                </td>
                                <td>
                                    @if ($app->uploader != null)
                                        <div>{{ $app->uploader->name }}</div>
                                        <div class="small text-muted">{{ $app->uploader->employee_code }}</div>
                                    @else
                                        <span class="text-muted">Không rõ</span>
                                    @endif
                                </td>
                                <td id="lang-cell-{{ $app->id }}">
                                    @if ($app->cv_language != null)
                                        <span
                                            class="badge bg-primary-subtle text-primary px-2 py-1">{{ strtoupper($app->cv_language) }}</span>
                                    @else
                                        <span class="text-muted">Chưa xác định</span>
                                    @endif
                                </td>
                                <td id="status-cell-{{ $app->id }}">
                                    @if ($app->status == 'pending')
                                        <span class="badge-soft-closed">Chờ xử lý</span>
                                    @elseif ($app->status == 'processing')
                                        <span class="badge bg-info text-dark rounded-pill px-3">Đang phân tích</span>
                                    @elseif ($app->status == 'completed')
                                        <span class="badge-soft-open">Hoàn tất</span>
                                    @else
                                        <span class="badge bg-danger rounded-pill px-3">Lỗi</span>
                                    @endif
                                </td>
                                <td id="chars-cell-{{ $app->id }}">
                                    @if (is_array($app->parsed_json) == TRUE && isset($app->parsed_json['skills']) == TRUE)
                                        <div class="small"><strong>{{ count($app->parsed_json['skills']) }}</strong> kỹ năng</div>
                                        <div class="small text-muted">{{ $app->parsed_json['years_of_experience'] }} năm KN</div>
                                    @elseif ($app->raw_text != null)
                                        <div class="small"><strong>{{ mb_strlen($app->raw_text, 'UTF-8') }}</strong> ký tự</div>
                                    @else
                                        <span class="text-muted">--</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <button type="button" id="btn-analyze-{{ $app->id }}" class="btn-soft btn-soft-success"
                                            onclick="analyzeOneCv({{ $app->id }})">Đọc AI</button>
                                        <a href="{{ route('applications.show', $app->id) }}" class="btn-soft btn-soft-info">Chi
                                            tiết</a>
                                        <form method="POST" action="{{ route('applications.destroy', $app->id) }}" class="m-0"
                                            onsubmit="return confirm('Bạn có chắc muốn xóa CV này không?');">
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

            @if ($applications->hasPages() == TRUE)
                <div class="mt-3 d-flex justify-content-end">
                    {{ $applications->links('pagination::bootstrap-5') }}
                </div>
            @endif
        @endif
    </div>

    <script>
        var csrfTokenValue = "{{ csrf_token() }}";
        var isBatchRunning = false;

        function toggleAllCvs() {
            var selectAll = document.getElementById('selectAllCvs');
            var checkboxes = document.querySelectorAll('.cv-checkbox');
            var isChecked = false;

            if (selectAll != null) {
                isChecked = selectAll.checked;
            }

            for (var i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = isChecked;
            }

            updateSelectedCount();
        }

        function updateSelectedCount() {
            var checkboxes = document.querySelectorAll('.cv-checkbox');
            var checkedCount = 0;

            for (var i = 0; i < checkboxes.length; i++) {
                if (checkboxes[i].checked == true) {
                    checkedCount = checkedCount + 1;
                }
            }

            var countEl = document.getElementById('selectedCvCount');
            var btnDelete = document.getElementById('btnBulkDelete');
            var btnAnalyzeText = document.getElementById('btnAnalyzeAllText');
            var selectAll = document.getElementById('selectAllCvs');

            if (countEl != null) {
                countEl.textContent = checkedCount;
            }

            if (btnDelete != null) {
                if (checkedCount > 0) {
                    btnDelete.style.display = 'inline-flex';
                } else {
                    btnDelete.style.display = 'none';
                }
            }

            if (btnAnalyzeText != null) {
                if (checkedCount > 0) {
                    btnAnalyzeText.textContent = 'Đọc ' + checkedCount + ' CV chờ xử lý (AI)';
                } else {
                    btnAnalyzeText.textContent = 'Đọc tất cả CV chờ xử lý (AI)';
                }
            }

            if (selectAll != null && checkboxes.length > 0) {
                if (checkedCount == checkboxes.length) {
                    selectAll.checked = true;
                } else {
                    selectAll.checked = false;
                }
            }
        }

        function submitBulkDelete() {
            var checkboxes = document.querySelectorAll('.cv-checkbox');
            var selectedIds = [];

            for (var i = 0; i < checkboxes.length; i++) {
                if (checkboxes[i].checked == true) {
                    selectedIds.push(checkboxes[i].value);
                }
            }

            if (selectedIds.length == 0) {
                return;
            }

            var confirmed = confirm('Bạn có chắc muốn xóa ' + selectedIds.length + ' CV đã chọn không?');
            if (confirmed == false) {
                return;
            }

            var inputsContainer = document.getElementById('bulkDeleteInputs');
            var form = document.getElementById('bulkDeleteForm');

            if (inputsContainer == null || form == null) {
                return;
            }

            inputsContainer.innerHTML = '';

            for (var j = 0; j < selectedIds.length; j++) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'application_ids[]';
                input.value = selectedIds[j];
                inputsContainer.appendChild(input);
            }

            form.submit();
        }

        function setRowProgress(appId, percent, text, barClass) {
            var bar = document.getElementById('progress-bar-' + appId);
            var label = document.getElementById('progress-text-' + appId);
            var percentEl = document.getElementById('progress-percent-' + appId);

            if (bar != null) {
                bar.style.width = percent + '%';
                bar.className = 'progress-bar ' + barClass;
            }
            if (label != null) {
                label.textContent = text;
            }
            if (percentEl != null) {
                percentEl.textContent = percent + '%';
            }
        }

        function updateRowAfterResult(appId, data) {
            var row = document.getElementById('app-row-' + appId);
            var langCell = document.getElementById('lang-cell-' + appId);
            var statusCell = document.getElementById('status-cell-' + appId);
            var charsCell = document.getElementById('chars-cell-' + appId);
            var errorBox = document.getElementById('error-box-' + appId);

            if (data.ok == true) {
                setRowProgress(appId, 100, 'Hoàn tất xử lý AI', 'bg-success');

                if (row != null) {
                    row.setAttribute('data-app-status', 'completed');
                }
                if (langCell != null) {
                    var langCode = String(data.cv_language || 'unknown').toUpperCase();
                    langCell.innerHTML = '<span class="badge bg-primary-subtle text-primary px-2 py-1">' + langCode + '</span>';
                }
                if (statusCell != null) {
                    statusCell.innerHTML = '<span class="badge-soft-open">Hoàn tất</span>';
                }
                if (charsCell != null) {
                    if (data.skills_count > 0 || data.years_of_experience != null) {
                        charsCell.innerHTML = '<div class="small"><strong>' + data.skills_count + '</strong> kỹ năng</div><div class="small text-muted">' + data.years_of_experience + ' năm KN</div>';
                    } else {
                        charsCell.innerHTML = '<div class="small"><strong>' + data.char_count + '</strong> ký tự</div>';
                    }
                }
                var candidateEl = document.getElementById('candidate-name-' + appId);
                if (candidateEl != null && data.candidate_name != null && data.candidate_name != '') {
                    candidateEl.innerHTML = 'Ứng viên: <strong>' + data.candidate_name + '</strong>';
                }
                if (errorBox != null) {
                    errorBox.textContent = '';
                }
            } else {
                setRowProgress(appId, 100, 'Xử lý gặp lỗi', 'bg-danger');

                if (row != null) {
                    row.setAttribute('data-app-status', 'failed');
                }
                if (statusCell != null) {
                    statusCell.innerHTML = '<span class="badge bg-danger rounded-pill px-3">Lỗi</span>';
                }
                if (errorBox != null) {
                    errorBox.textContent = data.error_message || 'Có lỗi xảy ra khi gọi AI Service.';
                }
            }
        }

        function runSingleAnalyzeRequest(appId) {
            var row = document.getElementById('app-row-' + appId);
            var btn = document.getElementById('btn-analyze-' + appId);
            var statusCell = document.getElementById('status-cell-' + appId);
            var errorBox = document.getElementById('error-box-' + appId);

            if (row == null) {
                return Promise.resolve({ ok: false });
            }

            var analyzeUrl = row.getAttribute('data-analyze-url');

            if (btn != null) {
                btn.disabled = true;
                btn.textContent = 'Đang đọc...';
            }
            if (statusCell != null) {
                statusCell.innerHTML = '<span class="badge bg-info text-dark rounded-pill px-3">Đang phân tích</span>';
            }
            if (errorBox != null) {
                errorBox.textContent = '';
            }

            var currentPercent = 12;
            setRowProgress(appId, currentPercent, 'Đang gửi file sang AI Service...', 'progress-bar-striped progress-bar-animated bg-primary');

            var timerId = setInterval(function () {
                if (currentPercent < 40) {
                    currentPercent = currentPercent + 6;
                    setRowProgress(appId, currentPercent, 'Đang đọc văn bản (PDF / OCR)...', 'progress-bar-striped progress-bar-animated bg-primary');
                } else if (currentPercent < 75) {
                    currentPercent = currentPercent + 4;
                    setRowProgress(appId, currentPercent, 'Đang bóc tách JSON & chuẩn hóa kỹ năng...', 'progress-bar-striped progress-bar-animated bg-primary');
                } else if (currentPercent < 92) {
                    currentPercent = currentPercent + 2;
                    setRowProgress(appId, currentPercent, 'Đang chờ AI hoàn tất & lưu MySQL...', 'progress-bar-striped progress-bar-animated bg-primary');
                }
            }, 700);

            return fetch(analyzeUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfTokenValue,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    clearInterval(timerId);
                    updateRowAfterResult(appId, data);

                    if (btn != null) {
                        btn.disabled = false;
                        btn.textContent = 'Đọc AI';
                    }
                    return data;
                })
                .catch(function (err) {
                    clearInterval(timerId);
                    updateRowAfterResult(appId, {
                        ok: false,
                        error_message: 'Mất kết nối tới máy chủ: ' + err.message
                    });

                    if (btn != null) {
                        btn.disabled = false;
                        btn.textContent = 'Đọc AI';
                    }
                    return { ok: false };
                });
        }

        function analyzeOneCv(appId) {
            if (isBatchRunning == true) {
                return;
            }
            runSingleAnalyzeRequest(appId);
        }

        var analyzePendingUrl = "{{ route('applications.analyze-pending', $job->id) }}";
        var statusesUrl = "{{ route('applications.statuses', $job->id) }}";
        var pollTimerId = null;

        function applyQueueItemToRow(item) {
            var row = document.getElementById('app-row-' + item.id);
            if (row == null) {
                return;
            }

            if (item.status == 'processing') {
                row.setAttribute('data-app-status', 'processing');
                setRowProgress(item.id, 50, 'Đang xử lý trong hàng đợi nền...', 'progress-bar-striped progress-bar-animated bg-primary');
                var statusCell = document.getElementById('status-cell-' + item.id);
                if (statusCell != null) {
                    statusCell.innerHTML = '<span class="badge bg-info text-dark rounded-pill px-3">Đang phân tích</span>';
                }
            } else if (item.status == 'completed' || item.status == 'failed') {
                updateRowAfterResult(item.id, item);
            }
        }

        function pollStatusesOnce() {
            fetch(statusesUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    var items = data.items || [];
                    for (var i = 0; i < items.length; i++) {
                        applyQueueItemToRow(items[i]);
                    }

                    var box = document.getElementById('batchProgressBox');
                    var label = document.getElementById('batchProgressLabel');
                    var percentEl = document.getElementById('batchProgressPercent');
                    var bar = document.getElementById('batchProgressBar');
                    var btnAll = document.getElementById('btnAnalyzeAll');

                    var total = data.total || 0;
                    var done = (data.completed || 0) + (data.failed || 0);
                    var processing = data.processing || 0;
                    var percent = 0;

                    if (total > 0) {
                        percent = Math.round((done / total) * 100);
                    }

                    if (processing > 0) {
                        if (box != null) {
                            box.style.display = 'block';
                            label.textContent = 'Hàng đợi: hoàn tất ' + done + ' / ' + total + ' CV (đang chờ: ' + processing + ').';
                            percentEl.textContent = percent + '%';
                            bar.style.width = percent + '%';
                            bar.className = 'progress-bar progress-bar-striped progress-bar-animated bg-primary';
                        }
                        if (btnAll != null) {
                            btnAll.disabled = true;
                        }
                        isBatchRunning = true;
                    } else {
                        if (pollTimerId != null) {
                            clearInterval(pollTimerId);
                            pollTimerId = null;
                        }
                        if (box != null && box.style.display != 'none') {
                            percentEl.textContent = '100%';
                            bar.style.width = '100%';
                            if ((data.failed || 0) == 0) {
                                label.textContent = 'Hoàn tất 100%! Đã xử lý thành công ' + (data.completed || 0) + ' / ' + total + ' file CV.';
                                bar.className = 'progress-bar bg-success';
                            } else {
                                label.textContent = 'Đã chạy xong: Thành công ' + (data.completed || 0) + ' CV, Lỗi ' + (data.failed || 0) + ' CV.';
                                bar.className = 'progress-bar bg-warning';
                            }
                        }
                        if (btnAll != null) {
                            btnAll.disabled = false;
                        }
                        isBatchRunning = false;
                    }
                })
                .catch(function () {
                });
        }

        function startPollingStatuses() {
            if (pollTimerId != null) {
                return;
            }
            pollStatusesOnce();
            pollTimerId = setInterval(pollStatusesOnce, 3000);
        }

        function analyzeAllPendingCvs() {
            if (isBatchRunning == true) {
                return;
            }

            var box = document.getElementById('batchProgressBox');
            var label = document.getElementById('batchProgressLabel');
            var percentEl = document.getElementById('batchProgressPercent');
            var bar = document.getElementById('batchProgressBar');
            var btnAll = document.getElementById('btnAnalyzeAll');

            if (btnAll != null) {
                btnAll.disabled = true;
            }

            var checkboxes = document.querySelectorAll('.cv-checkbox');
            var selectedIds = [];

            for (var i = 0; i < checkboxes.length; i++) {
                if (checkboxes[i].checked == true) {
                    selectedIds.push(parseInt(checkboxes[i].value, 10));
                }
            }

            var requestBody = {};
            if (selectedIds.length > 0) {
                requestBody.application_ids = selectedIds;
            }

            fetch(analyzePendingUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfTokenValue,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(requestBody)
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    if (box != null) {
                        box.style.display = 'block';
                        label.textContent = data.message || 'Đã đưa CV vào hàng đợi chạy nền.';
                        percentEl.textContent = '0%';
                        bar.style.width = '0%';
                    }

                    if ((data.queued_count || 0) > 0) {
                        isBatchRunning = true;
                        startPollingStatuses();
                    } else {
                        if (bar != null) {
                            percentEl.textContent = '100%';
                            bar.style.width = '100%';
                            bar.className = 'progress-bar bg-success';
                        }
                        if (btnAll != null) {
                            btnAll.disabled = false;
                        }
                    }
                })
                .catch(function (err) {
                    if (box != null) {
                        box.style.display = 'block';
                        label.textContent = 'Không thể đưa CV vào hàng đợi: ' + err.message;
                        bar.className = 'progress-bar bg-danger';
                    }
                    if (btnAll != null) {
                        btnAll.disabled = false;
                    }
                });
        }

        document.addEventListener('DOMContentLoaded', function () {
            var processingRows = document.querySelectorAll('tr[data-app-status="processing"]');
            if (processingRows.length > 0) {
                startPollingStatuses();
            }
        });
    </script>
@endsection