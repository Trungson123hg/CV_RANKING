<?php

namespace App\Http\Controllers;

use App\Models\Application;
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
        $application = Application::with(['job', 'uploader'])->findOrFail($id);
        $extension = strtolower(pathinfo($application->original_filename, PATHINFO_EXTENSION));
        $isImage = false;

        if ($extension == 'jpg' || $extension == 'jpeg' || $extension == 'png') {
            $isImage = true;
        }

        return view('applications.show', [
            'application' => $application,
            'isImage' => $isImage,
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

    public function analyze($id)
    {
        set_time_limit(300);
        $application = Application::findOrFail($id);
        $result = $this->processSingleApplication($application);

        if ($result['ok'] == TRUE) {
            return back()->with('success', 'Đã đọc thành công CV "' . $application->original_filename . '" (Ngôn ngữ: ' . strtoupper((string) $application->cv_language) . ').');
        }

        return back()->with('error', 'Đọc CV thất bại: ' . $result['error']);
    }

    public function analyzePendingByJob($jobId)
    {
        set_time_limit(300);
        $job = Job::findOrFail($jobId);
        $applications = Application::where('job_id', $job->id)
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('id', 'asc')
            ->get();

        if ($applications->count() == 0) {
            return redirect()
                ->route('jobs.show', $job->id)
                ->with('success', 'Tất cả CV trong tin tuyển dụng này đã được xử lý.');
        }

        $successCount = 0;
        $failCount = 0;
        $lastError = '';

        for ($i = 0; $i < $applications->count(); $i++) {
            $app = $applications[$i];
            $result = $this->processSingleApplication($app);

            if ($result['ok'] == TRUE) {
                $successCount = $successCount + 1;
            } else {
                $failCount = $failCount + 1;
                $lastError = $result['error'];
            }
        }

        if ($failCount == 0) {
            return redirect()
                ->route('jobs.show', $job->id)
                ->with('success', 'Đã đọc thành công toàn bộ ' . $successCount . ' file CV.');
        }

        return redirect()
            ->route('jobs.show', $job->id)
            ->with('error', 'Hoàn tất ' . $successCount . ' CV, lỗi ' . $failCount . ' CV. Lỗi gần nhất: ' . $lastError);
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

    private function processSingleApplication(Application $application): array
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

            if (isset($data['raw_text']) == TRUE) {
                $rawText = (string) $data['raw_text'];
            }

            if (isset($data['cv_language']) == TRUE) {
                $cvLanguage = (string) $data['cv_language'];
            }

            $application->raw_text = $rawText;
            $application->cv_language = $cvLanguage;
            $application->status = 'completed';
            $application->error_message = null;
            $application->save();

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
}
