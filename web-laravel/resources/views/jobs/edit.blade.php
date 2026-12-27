@extends('layouts.app')

@section('title', 'Chỉnh sửa tin tuyển dụng')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Chỉnh sửa tin tuyển dụng #{{ $job->id }}</h3>
    <a href="{{ route('jobs.index') }}" class="btn btn-secondary">Quay lại</a>
</div>

<div class="card shadow-sm">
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

        <form method="POST" action="{{ route('jobs.update', $job->id) }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="title" class="form-label">Tiêu đề vị trí</label>
                <input type="text" id="title" name="title" class="form-control" value="{{ old('title', $job->title) }}" required>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Mô tả công việc (JD)</label>
                <textarea id="description" name="description" rows="12" class="form-control" required>{{ old('description', $job->description) }}</textarea>
            </div>

            <div class="mb-3">
                <label for="required_skills_text" class="form-label">Kỹ năng bắt buộc (ngăn cách bởi dấu phẩy)</label>
                <input type="text" id="required_skills_text" name="required_skills_text" class="form-control" value="{{ old('required_skills_text', $skillsText) }}">
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="min_years" class="form-label">Kinh nghiệm tối thiểu (năm)</label>
                    <input type="number" step="0.5" min="0" id="min_years" name="min_years" class="form-control" value="{{ old('min_years', $job->min_years) }}" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="jd_language" class="form-label">Ngôn ngữ JD</label>
                    <select id="jd_language" name="jd_language" class="form-select">
                        <option value="vi" @if (old('jd_language', $job->jd_language) == 'vi') selected @endif>Tiếng Việt (VI)</option>
                        <option value="en" @if (old('jd_language', $job->jd_language) == 'en') selected @endif>Tiếng Anh (EN)</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label">Trạng thái</label>
                    <select id="status" name="status" class="form-select">
                        <option value="open" @if (old('status', $job->status) == 'open') selected @endif>Đang mở</option>
                        <option value="closed" @if (old('status', $job->status) == 'closed') selected @endif>Đã đóng</option>
                    </select>
                </div>
            </div>

            <hr>
            <h6 class="mb-3">Cấu hình trọng số chấm điểm (Tổng 3 số phải bằng 1.00)</h6>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="weight_skills" class="form-label">Trọng số Kỹ năng</label>
                    <input type="number" step="0.05" min="0" max="1" id="weight_skills" name="weight_skills" class="form-control" value="{{ old('weight_skills', $job->weight_skills) }}" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="weight_semantic" class="form-label">Trọng số Ngữ nghĩa</label>
                    <input type="number" step="0.05" min="0" max="1" id="weight_semantic" name="weight_semantic" class="form-control" value="{{ old('weight_semantic', $job->weight_semantic) }}" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label for="weight_experience" class="form-label">Trọng số Kinh nghiệm</label>
                    <input type="number" step="0.05" min="0" max="1" id="weight_experience" name="weight_experience" class="form-control" value="{{ old('weight_experience', $job->weight_experience) }}" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Cập nhật tin tuyển dụng</button>
        </form>
    </div>
</div>
@endsection
