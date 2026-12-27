<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $keyword = trim((string) $request->input('q', ''));
        $perPageInput = (int) $request->input('per_page', 3);
        $allowedPerPage = [3, 5, 10, 20];

        if (in_array($perPageInput, $allowedPerPage) == FALSE) {
            $perPage = 3;
        } else {
            $perPage = $perPageInput;
        }

        $totalJobs = Job::count();
        $openJobs = Job::where('status', 'open')->count();
        $totalApplications = Application::count();
        $pendingApplications = Application::where('status', 'pending')->count();
        $completedApplications = Application::where('status', 'completed')->count();

        $topJobs = Job::withCount('applications')
            ->orderBy('applications_count', 'desc')
            ->orderBy('id', 'desc')
            ->limit(3)
            ->get();

        $jobsQuery = Job::with('user')->withCount('applications')->orderBy('id', 'desc');

        if ($keyword != '') {
            $jobsQuery->where('title', 'like', '%' . $keyword . '%');
        }

        $recentJobs = $jobsQuery->paginate($perPage)->withQueryString();

        return view('dashboard', [
            'user' => $user,
            'keyword' => $keyword,
            'perPage' => $perPage,
            'totalJobs' => $totalJobs,
            'openJobs' => $openJobs,
            'totalApplications' => $totalApplications,
            'pendingApplications' => $pendingApplications,
            'completedApplications' => $completedApplications,
            'topJobs' => $topJobs,
            'recentJobs' => $recentJobs,
        ]);
    }

    public function adminUsers()
    {
        $users = User::orderBy('id', 'asc')->get();

        return view('admin.users', [
            'users' => $users,
        ]);
    }
}
