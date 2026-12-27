<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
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
}
