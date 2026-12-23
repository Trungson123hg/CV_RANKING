<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $totalJobs = Job::count();
        $totalApplications = Application::count();

        return view('dashboard', [
            'user' => $user,
            'totalJobs' => $totalJobs,
            'totalApplications' => $totalApplications,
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
