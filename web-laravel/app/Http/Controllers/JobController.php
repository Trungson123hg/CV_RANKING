<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $keyword = trim((string) $request->input('q', ''));
        $perPageInput = (int) $request->input('per_page', 5);
        $allowedPerPage = [3, 5, 10, 20];

        if (in_array($perPageInput, $allowedPerPage) == FALSE) {
            $perPage = 5;
        } else {
            $perPage = $perPageInput;
        }

        $query = Job::with('user')
            ->withCount('applications')
            ->orderBy('id', 'desc');

        if ($keyword != '') {
            $query->where('title', 'like', '%' . $keyword . '%');
        }

        $jobs = $query->paginate($perPage)->withQueryString();

        return view('jobs.index', [
            'jobs' => $jobs,
            'keyword' => $keyword,
            'perPage' => $perPage,
        ]);
    }

    public function create()
    {
        return view('jobs.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'required_skills_text' => 'nullable|string',
            'min_years' => 'required|numeric|min:0|max:50',
            'jd_language' => 'required|in:vi,en',
            'weight_skills' => 'required|numeric|min:0|max:1',
            'weight_semantic' => 'required|numeric|min:0|max:1',
            'weight_experience' => 'required|numeric|min:0|max:1',
            'status' => 'required|in:open,closed',
        ]);

        $weightSkills = (float) $request->input('weight_skills');
        $weightSemantic = (float) $request->input('weight_semantic');
        $weightExperience = (float) $request->input('weight_experience');
        $totalWeight = round($weightSkills + $weightSemantic + $weightExperience, 2);

        if ($totalWeight != 1.00) {
            return back()
                ->withInput()
                ->with('error', 'Tổng 3 trọng số phải bằng 1.00 (hiện tại là ' . $totalWeight . ').');
        }

        $skillsArray = $this->parseSkillsText($request->input('required_skills_text'));

        Job::create([
            'user_id' => Auth::id(),
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'required_skills' => $skillsArray,
            'min_years' => $request->input('min_years'),
            'jd_language' => $request->input('jd_language'),
            'weight_skills' => $weightSkills,
            'weight_semantic' => $weightSemantic,
            'weight_experience' => $weightExperience,
            'status' => $request->input('status'),
        ]);

        return redirect()
            ->route('jobs.index')
            ->with('success', 'Đã tạo tin tuyển dụng thành công.');
    }

    public function show(Request $request, $id)
    {
        $job = Job::with('user')->findOrFail($id);
        $perPageInput = (int) $request->input('per_page', 10);
        $allowedPerPage = [5, 10, 25, 50];

        if (in_array($perPageInput, $allowedPerPage) == FALSE) {
            $perPage = 10;
        } else {
            $perPage = $perPageInput;
        }

        $applications = Application::with(['uploader', 'candidate'])
            ->where('job_id', $job->id)
            ->orderByRaw('CASE WHEN match_score IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('match_score', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('jobs.show', [
            'job' => $job,
            'applications' => $applications,
            'perPage' => $perPage,
        ]);
    }

    public function edit($id)
    {
        $job = Job::findOrFail($id);
        $skillsText = $this->formatSkillsToText($job->required_skills);

        return view('jobs.edit', [
            'job' => $job,
            'skillsText' => $skillsText,
        ]);
    }

    public function update(Request $request, $id)
    {
        $job = Job::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'required_skills_text' => 'nullable|string',
            'min_years' => 'required|numeric|min:0|max:50',
            'jd_language' => 'required|in:vi,en',
            'weight_skills' => 'required|numeric|min:0|max:1',
            'weight_semantic' => 'required|numeric|min:0|max:1',
            'weight_experience' => 'required|numeric|min:0|max:1',
            'status' => 'required|in:open,closed',
        ]);

        $weightSkills = (float) $request->input('weight_skills');
        $weightSemantic = (float) $request->input('weight_semantic');
        $weightExperience = (float) $request->input('weight_experience');
        $totalWeight = round($weightSkills + $weightSemantic + $weightExperience, 2);

        if ($totalWeight != 1.00) {
            return back()
                ->withInput()
                ->with('error', 'Tổng 3 trọng số phải bằng 1.00 (hiện tại là ' . $totalWeight . ').');
        }

        $skillsArray = $this->parseSkillsText($request->input('required_skills_text'));

        $job->title = $request->input('title');
        $job->description = $request->input('description');
        $job->required_skills = $skillsArray;
        $job->min_years = $request->input('min_years');
        $job->jd_language = $request->input('jd_language');
        $job->weight_skills = $weightSkills;
        $job->weight_semantic = $weightSemantic;
        $job->weight_experience = $weightExperience;
        $job->status = $request->input('status');
        $job->save();

        return redirect()
            ->route('jobs.index')
            ->with('success', 'Đã cập nhật tin tuyển dụng thành công.');
    }

    public function destroy($id)
    {
        $job = Job::findOrFail($id);
        $job->delete();

        return redirect()
            ->route('jobs.index')
            ->with('success', 'Đã xóa tin tuyển dụng.');
    }

    private function parseSkillsText($skillsText): array
    {
        if ($skillsText == null) {
            return [];
        }

        $rawItems = explode(',', $skillsText);
        $cleanSkills = [];

        for ($i = 0; $i < count($rawItems); $i++) {
            $skill = trim($rawItems[$i]);
            if ($skill != '') {
                $cleanSkills[] = $skill;
            }
        }

        return $cleanSkills;
    }

    private function formatSkillsToText($skillsArray): string
    {
        if (is_array($skillsArray) == FALSE) {
            return '';
        }

        return implode(', ', $skillsArray);
    }
}
