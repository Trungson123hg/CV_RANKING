<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\Request;

class RankingController extends Controller
{
    public function index(Request $request, $jobId)
    {
        $job = Job::findOrFail($jobId);
        $cvLanguage = $request->input('cv_language', '');
        $reviewStatus = $request->input('review_status', '');
        $perPageInput = (int) $request->input('per_page', 10);
        $allowedPerPage = [5, 10, 25, 50];

        if (in_array($perPageInput, $allowedPerPage) == FALSE) {
            $perPage = 10;
        } else {
            $perPage = $perPageInput;
        }

        $query = Application::with(['job', 'candidate'])
            ->where('job_id', $job->id)
            ->where('status', 'completed')
            ->orderByRaw('match_score IS NULL ASC')
            ->orderBy('match_score', 'desc')
            ->orderBy('id', 'desc');

        if ($cvLanguage != '') {
            $query->where('cv_language', $cvLanguage);
        }

        if ($reviewStatus != '') {
            $query->where('review_status', $reviewStatus);
        }

        $applications = $query->paginate($perPage)->withQueryString();

        return view('rankings.index', [
            'job' => $job,
            'applications' => $applications,
            'cvLanguage' => $cvLanguage,
            'reviewStatus' => $reviewStatus,
            'perPage' => $perPage,
        ]);
    }

    public function updateReviewStatus(Request $request, $id)
    {
        $application = Application::findOrFail($id);

        $request->validate([
            'review_status' => 'required|in:new,interview,rejected',
        ]);

        $application->review_status = $request->input('review_status');
        $application->save();

        return back()->with('success', 'Đã cập nhật trạng thái duyệt cho CV "' . $application->original_filename . '".');
    }

    public function bulkUpdateReviewStatus(Request $request, $jobId)
    {
        $job = Job::findOrFail($jobId);
        $statuses = $request->input('review_statuses', []);
        $allowedStatuses = ['new', 'interview', 'rejected'];
        $updatedCount = 0;

        if (is_array($statuses) == TRUE) {
            foreach ($statuses as $appId => $statusValue) {
                if (in_array($statusValue, $allowedStatuses) == FALSE) {
                    continue;
                }

                $application = Application::where('job_id', $job->id)
                    ->where('id', (int) $appId)
                    ->first();

                if ($application != null && $application->review_status != $statusValue) {
                    $application->review_status = $statusValue;
                    $application->save();
                    $updatedCount = $updatedCount + 1;
                }
            }
        }

        return back()->with('success', 'Đã lưu trạng thái HR thành công (' . $updatedCount . ' hồ sơ thay đổi).');
    }

    public function markEmailSent(Request $request, $jobId)
    {
        $job = Job::findOrFail($jobId);
        $ids = $request->input('application_ids', []);
        $markedCount = 0;

        if (is_array($ids) == TRUE && count($ids) > 0) {
            $applications = Application::where('job_id', $job->id)
                ->whereIn('id', $ids)
                ->whereNull('email_sent_at')
                ->get();

            for ($i = 0; $i < $applications->count(); $i++) {
                $app = $applications[$i];
                $app->email_sent_at = now();
                $app->save();
                $markedCount = $markedCount + 1;
            }
        }

        return response()->json([
            'ok' => true,
            'marked_count' => $markedCount,
        ]);
    }
}
