<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeApplicationJob;
use App\Jobs\AnalyzeCvJob;
use App\Models\Application;
use App\Models\Job;
use App\Services\ApplicationAnalyzerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ApplicationController extends Controller
{
    public function upload(Request $request, $jobId)
    {
        $job = Job::findOrFail($jobId);

        $request->validate([
            'cv_files' => 'required|array|min:1|max:20',
            'cv_files.*' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'cv_files.required' => 'Vui lòng chọn ít nhất 1 file CV.',
            'cv_files.max' => 'Chỉ được tải lên tối đa 20 file mỗi lần.',
            'cv_files.*.mimes' => 'Chỉ chấp nhận file định dạng PDF, JPG, JPEG hoặc PNG.',
            'cv_files.*.max' => 'Mỗi file CV không được vượt quá 5MB.',
        ]);

        $files = $request->file('cv_files');
        $uploadedCount = 0;

        for ($i = 0; $i < count($files); $i++) {
            $file = $files[$i];
            $originalName = $file->getClientOriginalName();
            $folderPath = 'cvs/job_' . $job->id;
            $storedPath = $file->store($folderPath, 'public');

            Application::create([
                'job_id' => $job->id,
                'uploaded_by' => Auth::id(),
                'original_filename' => $originalName,
                'cv_file_path' => $storedPath,
                'status' => 'pending',
                'review_status' => 'new',
            ]);

            $uploadedCount = $uploadedCount + 1;
        }

        return redirect()
            ->route('jobs.show', $job->id)
            ->with('success', 'Đã tải lên thành công ' . $uploadedCount . ' file CV.');
    }

    public function show($id)
    {
        $application = Application::with(['job', 'uploader', 'candidate'])->findOrFail($id);
        $extension = strtolower(pathinfo($application->original_filename, PATHINFO_EXTENSION));
        $isImage = false;

        if ($extension == 'jpg' || $extension == 'jpeg' || $extension == 'png') {
            $isImage = true;
        }

        $parsed = $application->parsed_json;
        if (is_array($parsed) == FALSE) {
            $parsed = [];
        }

        return view('applications.show', [
            'application' => $application,
            'isImage' => $isImage,
            'parsed' => $parsed,
        ]);
    }

    public function preview($id)
    {
        $application = Application::findOrFail($id);
        $fileExists = Storage::disk('public')->exists($application->cv_file_path);

        if ($fileExists == FALSE) {
            abort(404);
        }

        $absolutePath = Storage::disk('public')->path($application->cv_file_path);
        $mimeType = Storage::disk('public')->mimeType($application->cv_file_path);

        if ($mimeType == false || $mimeType == null) {
            $mimeType = 'application/octet-stream';
        }

        return response()->file($absolutePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline',
        ]);
    }

    public function analyze(Request $request, $id)
    {
        set_time_limit(300);
        $application = Application::with('job')->findOrFail($id);
        $service = new ApplicationAnalyzerService();
        $result = $service->analyze($application);

        if ($request->expectsJson() == TRUE) {
            $application->refresh();
            $application->load('candidate');
            $payload = $this->formatApplicationStatusItem($application);
            $payload['ok'] = $result['ok'];

            if ($result['ok'] == FALSE) {
                $payload['error_message'] = $result['error'];
            }

            return response()->json($payload, 200);
        }

        if ($result['ok'] == TRUE) {
            return back()->with('success', 'Đã phân tích và chấm điểm xong CV "' . $application->original_filename . '" (Điểm: ' . $application->match_score . ').');
        }

        return back()->with('error', 'Đọc CV thất bại: ' . $result['error']);
    }

    public function analyzePendingByJob(Request $request, $jobId)
    {
        $job = Job::findOrFail($jobId);
        $applications = Application::with('job')
            ->where('job_id', $job->id)
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('id', 'asc')
            ->get();

        if ($applications->count() == 0) {
            if ($request->expectsJson() == TRUE) {
                return response()->json([
                    'ok' => true,
                    'queued_count' => 0,
                    'message' => 'Tất cả CV trong tin tuyển dụng này đã được xử lý.',
                ]);
            }

            return redirect()
                ->route('jobs.show', $job->id)
                ->with('success', 'Tất cả CV trong tin tuyển dụng này đã được xử lý.');
        }

        $queuedCount = 0;

        for ($i = 0; $i < $applications->count(); $i++) {
            $app = $applications[$i];
            $app->status = 'processing';
            $app->error_message = null;
            $app->save();

            AnalyzeApplicationJob::dispatch($app->id);
            $queuedCount = $queuedCount + 1;
        }

        if ($request->expectsJson() == TRUE) {
            return response()->json([
                'ok' => true,
                'queued_count' => $queuedCount,
                'message' => 'Đã đưa ' . $queuedCount . ' CV vào hàng đợi chạy nền.',
            ]);
        }

        return redirect()
            ->route('jobs.show', $job->id)
            ->with('success', 'Đã đưa ' . $queuedCount . ' CV vào hàng đợi chạy nền. Bạn có thể chuyển trang thoải mái.');
    }

    public function statusesByJob($jobId)
    {
        $job = Job::findOrFail($jobId);
        $applications = Application::with('candidate')
            ->where('job_id', $job->id)
            ->orderBy('id', 'desc')
            ->get();

        $items = [];
        $completedCount = 0;
        $processingCount = 0;
        $failedCount = 0;
        $pendingCount = 0;

        for ($i = 0; $i < $applications->count(); $i++) {
            $app = $applications[$i];

            if ($app->status == 'completed') {
                $completedCount = $completedCount + 1;
            } elseif ($app->status == 'processing') {
                $processingCount = $processingCount + 1;
            } elseif ($app->status == 'failed') {
                $failedCount = $failedCount + 1;
            } else {
                $pendingCount = $pendingCount + 1;
            }

            $charCount = 0;
            if ($app->raw_text != null) {
                $charCount = mb_strlen($app->raw_text, 'UTF-8');
            }

            $candidateName = '';
            if ($app->candidate != null && $app->candidate->full_name != null) {
                $candidateName = (string) $app->candidate->full_name;
            }

            $skillsCount = 0;
            $yearsExp = null;
            if (is_array($app->parsed_json) == TRUE) {
                if (isset($app->parsed_json['skills']) == TRUE && is_array($app->parsed_json['skills']) == TRUE) {
                    $skillsCount = count($app->parsed_json['skills']);
                }
                if (isset($app->parsed_json['years_of_experience']) == TRUE) {
                    $yearsExp = $app->parsed_json['years_of_experience'];
                }
            }

            $items[] = [
                'ok' => $app->status == 'completed',
                'id' => $app->id,
                'status' => $app->status,
                'cv_language' => $app->cv_language,
                'char_count' => $charCount,
                'candidate_name' => $candidateName,
                'skills_count' => $skillsCount,
                'years_of_experience' => $yearsExp,
                'error_message' => $app->error_message,
            ];
        }

        return response()->json([
            'total' => $applications->count(),
            'completed' => $completedCount,
            'processing' => $processingCount,
            'failed' => $failedCount,
            'pending' => $pendingCount,
            'items' => $items,
        ]);
    }

    public function queuePendingByJob($jobId)
    {
        $job = Job::findOrFail($jobId);
        $applications = Application::where('job_id', $job->id)
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('id', 'asc')
            ->get();

        if ($applications->count() == 0) {
            return redirect()
                ->route('jobs.show', $job->id)
                ->with('success', 'Không có CV nào đang chờ xử lý để đưa vào hàng đợi.');
        }

        $queuedCount = 0;

        for ($i = 0; $i < $applications->count(); $i++) {
            $app = $applications[$i];
            $app->status = 'pending';
            $app->error_message = null;
            $app->save();

            AnalyzeApplicationJob::dispatch($app->id);
            $queuedCount = $queuedCount + 1;
        }

        return redirect()
            ->route('jobs.show', $job->id)
            ->with('success', 'Đã đưa ' . $queuedCount . ' CV vào hàng đợi chạy nền (Laravel Queue). Hãy đảm bảo bạn đang bật lệnh "php artisan queue:work".');
    }

    public function statusByJob($jobId)
    {
        $job = Job::findOrFail($jobId);
        $applications = Application::with('candidate')
            ->where('job_id', $job->id)
            ->orderBy('match_score', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $items = [];
        $pendingOrProcessing = 0;

        for ($i = 0; $i < $applications->count(); $i++) {
            $app = $applications[$i];
            if ($app->status == 'pending' || $app->status == 'processing') {
                $pendingOrProcessing = $pendingOrProcessing + 1;
            }
            $items[] = $this->formatApplicationStatusItem($app);
        }

        return response()->json([
            'total' => $applications->count(),
            'pending_or_processing' => $pendingOrProcessing,
            'items' => $items,
        ]);
    }

    public function destroy($id)
    {
        $application = Application::findOrFail($id);
        $jobId = $application->job_id;
        $fileExists = Storage::disk('public')->exists($application->cv_file_path);

        if ($fileExists == TRUE) {
            Storage::disk('public')->delete($application->cv_file_path);
        }

        $application->delete();

        return redirect()
            ->route('jobs.show', $jobId)
            ->with('success', 'Đã xóa file CV khỏi hệ thống.');
    }

    public function bulkDestroy(Request $request, $jobId)
    {
        $job = Job::findOrFail($jobId);

        $request->validate([
            'application_ids' => 'required|array|min:1',
            'application_ids.*' => 'integer',
        ], [
            'application_ids.required' => 'Vui lòng chọn ít nhất 1 CV để xóa.',
            'application_ids.min' => 'Vui lòng chọn ít nhất 1 CV để xóa.',
        ]);

        $selectedIds = $request->input('application_ids');
        $applications = Application::where('job_id', $job->id)
            ->whereIn('id', $selectedIds)
            ->get();

        $deletedCount = 0;

        for ($i = 0; $i < $applications->count(); $i++) {
            $application = $applications[$i];
            $fileExists = Storage::disk('public')->exists($application->cv_file_path);

            if ($fileExists == TRUE) {
                Storage::disk('public')->delete($application->cv_file_path);
            }

            $application->delete();
            $deletedCount = $deletedCount + 1;
        }

        return redirect()
            ->route('jobs.show', $job->id)
            ->with('success', 'Đã xóa thành công ' . $deletedCount . ' file CV.');
    }

    private function formatApplicationStatusItem(Application $application): array
    {
        $charCount = 0;
        if ($application->raw_text != null) {
            $charCount = mb_strlen($application->raw_text, 'UTF-8');
        }

        $candidateName = '';
        if ($application->candidate != null && $application->candidate->full_name != null) {
            $candidateName = (string) $application->candidate->full_name;
        }

        $skillsCount = 0;
        $yearsExp = null;
        if (is_array($application->parsed_json) == TRUE) {
            if (isset($application->parsed_json['skills']) == TRUE && is_array($application->parsed_json['skills']) == TRUE) {
                $skillsCount = count($application->parsed_json['skills']);
            }
            if (isset($application->parsed_json['years_of_experience']) == TRUE) {
                $yearsExp = $application->parsed_json['years_of_experience'];
            }
        }

        return [
            'id' => $application->id,
            'status' => $application->status,
            'cv_language' => $application->cv_language,
            'char_count' => $charCount,
            'candidate_name' => $candidateName,
            'skills_count' => $skillsCount,
            'years_of_experience' => $yearsExp,
            'skill_score' => $application->skill_score,
            'semantic_score' => $application->semantic_score,
            'exp_score' => $application->exp_score,
            'match_score' => $application->match_score,
            'error_message' => $application->error_message,
        ];
    }
}
