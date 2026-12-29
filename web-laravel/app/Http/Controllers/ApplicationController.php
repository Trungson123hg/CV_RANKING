<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeCvJob;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Job;
use App\Services\AiServiceClient;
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
        $application = Application::findOrFail($id);
        $result = $this->processSingleApplication($application);

        if ($request->expectsJson() == TRUE) {
            $application->load('candidate');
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

            if ($result['ok'] == TRUE) {
                return response()->json([
                    'ok' => true,
                    'id' => $application->id,
                    'status' => $application->status,
                    'cv_language' => $application->cv_language,
                    'char_count' => $charCount,
                    'candidate_name' => $candidateName,
                    'skills_count' => $skillsCount,
                    'years_of_experience' => $yearsExp,
                    'error_message' => null,
                ]);
            }

            return response()->json([
                'ok' => false,
                'id' => $application->id,
                'status' => $application->status,
                'cv_language' => $application->cv_language,
                'char_count' => $charCount,
                'candidate_name' => $candidateName,
                'skills_count' => $skillsCount,
                'years_of_experience' => $yearsExp,
                'error_message' => $result['error'],
            ], 200);
        }

        if ($result['ok'] == TRUE) {
            return back()->with('success', 'Đã phân tích xong CV "' . $application->original_filename . '" (Ngôn ngữ: ' . strtoupper((string) $application->cv_language) . ').');
        }

        return back()->with('error', 'Đọc CV thất bại: ' . $result['error']);
    }

    public function analyzePendingByJob(Request $request, $jobId)
    {
        $job = Job::findOrFail($jobId);
        $selectedIds = $request->input('application_ids', []);

        if (is_array($selectedIds) == TRUE && count($selectedIds) > 0) {
            $applications = Application::where('job_id', $job->id)
                ->whereIn('id', $selectedIds)
                ->orderBy('id', 'asc')
                ->get();
        } else {
            $applications = Application::where('job_id', $job->id)
                ->whereIn('status', ['pending', 'failed'])
                ->orderBy('id', 'asc')
                ->get();
        }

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

            AnalyzeCvJob::dispatch($app->id);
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

    public function processSingleApplication(Application $application): array
    {
        $application->status = 'processing';
        $application->error_message = null;
        $application->save();

        $client = new AiServiceClient();
        $result = $client->analyzeCv($application);

        if ($result['ok'] == TRUE) {
            $data = $result['data'];
            $rawText = '';
            $cvLanguage = 'unknown';
            $parsedJson = null;
            $aiSummary = null;
            $parseWarning = null;

            if (isset($data['raw_text']) == TRUE) {
                $rawText = (string) $data['raw_text'];
            }

            if (isset($data['cv_language']) == TRUE) {
                $cvLanguage = (string) $data['cv_language'];
            }

            if (isset($data['parsed_json']) == TRUE && is_array($data['parsed_json']) == TRUE) {
                $parsedJson = $data['parsed_json'];
            }

            if (isset($data['ai_summary']) == TRUE && trim((string) $data['ai_summary']) != '') {
                $aiSummary = (string) $data['ai_summary'];
            }

            if (isset($data['parse_warning']) == TRUE && trim((string) $data['parse_warning']) != '') {
                $parseWarning = (string) $data['parse_warning'];
            }

            $application->raw_text = $rawText;
            $application->cv_language = $cvLanguage;
            $application->parsed_json = $parsedJson;
            $application->ai_summary = $aiSummary;
            $application->status = 'completed';
            $application->error_message = $parseWarning;
            $application->save();

            if ($parsedJson != null) {
                $this->syncCandidateFromParsedJson($application, $parsedJson);
            }

            return [
                'ok' => true,
            ];
        }

        $application->status = 'failed';
        $application->error_message = $result['error'];
        $application->save();

        return [
            'ok' => false,
            'error' => $result['error'],
        ];
    }

    private function syncCandidateFromParsedJson(Application $application, array $parsedJson): void
    {
        $fullName = '';
        $email = null;
        $phone = null;

        if (isset($parsedJson['full_name']) == TRUE) {
            $fullName = trim((string) $parsedJson['full_name']);
        }

        if (isset($parsedJson['email']) == TRUE && trim((string) $parsedJson['email']) != '') {
            $email = trim((string) $parsedJson['email']);
        }

        if (isset($parsedJson['phone']) == TRUE && trim((string) $parsedJson['phone']) != '') {
            $phone = trim((string) $parsedJson['phone']);
        }

        if ($fullName == '' && $email == null && $phone == null) {
            return;
        }

        $candidate = null;

        if ($application->candidate_id != null) {
            $candidate = Candidate::find($application->candidate_id);
        }

        if ($candidate == null && $email != null) {
            $candidate = Candidate::where('email', $email)->first();
        }

        if ($candidate == null) {
            $candidate = Candidate::create([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
            ]);
        } else {
            if ($fullName != '') {
                $candidate->full_name = $fullName;
            }
            if ($email != null) {
                $candidate->email = $email;
            }
            if ($phone != null) {
                $candidate->phone = $phone;
            }
            $candidate->save();
        }

        $application->candidate_id = $candidate->id;
        $application->save();
    }
}
