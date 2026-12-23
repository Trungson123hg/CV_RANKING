<?php

namespace Database\Seeders;

use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Seeder;

class JobSeeder extends Seeder
{
    public function run(): void
    {
        $hrUser = User::where('email', 'hr@example.com')->first();

        if ($hrUser == null) {
            $hrUser = User::first();
        }

        if ($hrUser == null) {
            return;
        }

        $sampleJobs = [
            [
                'title' => 'Backend Developer (PHP / Laravel)',
                'description' => "Phát triển và bảo trì các hệ thống web bằng PHP và Laravel Framework.\nThiết kế cơ sở dữ liệu MySQL, xây dựng RESTful API cho frontend và mobile.\nPhối hợp với nhóm kỹ thuật để kiểm thử, tối ưu hiệu năng và triển khai sản phẩm.",
                'required_skills' => ['PHP', 'Laravel', 'MySQL', 'REST API', 'Git'],
                'min_years' => 1.0,
                'jd_language' => 'vi',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'Frontend Developer (ReactJS)',
                'description' => "Xây dựng giao diện web thân thiện, tương thích trên nhiều thiết bị bằng HTML, CSS, JavaScript và ReactJS.\nKết nối dữ liệu từ REST API của Backend.\nĐảm bảo tốc độ tải trang và trải nghiệm người dùng mượt mà.",
                'required_skills' => ['HTML', 'CSS', 'JavaScript', 'React', 'Git'],
                'min_years' => 1.0,
                'jd_language' => 'vi',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'Python AI / Backend Engineer',
                'description' => "Design and build scalable backend services and AI pipelines using Python and FastAPI.\nIntegrate OCR, LLM, and embedding models for document processing tasks.\nCollaborate with web engineers to deploy containerized services using Docker and SQL databases.",
                'required_skills' => ['Python', 'FastAPI', 'SQL', 'Docker', 'Machine Learning'],
                'min_years' => 2.0,
                'jd_language' => 'en',
                'weight_skills' => 0.50,
                'weight_semantic' => 0.30,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'Mobile Developer (Flutter)',
                'description' => "Phát triển ứng dụng di động đa nền tảng Android và iOS sử dụng Flutter và Dart.\nTích hợp Firebase, thông báo đẩy và RESTful API.\nSửa lỗi, tối ưu giao diện và phát hành ứng dụng lên kho ứng dụng.",
                'required_skills' => ['Flutter', 'Dart', 'Firebase', 'REST API', 'Git'],
                'min_years' => 1.5,
                'jd_language' => 'vi',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'QA / Software Tester (Manual & Automation)',
                'description' => "Analyze software requirements and write clear test cases for web applications.\nPerform manual testing, API testing with Postman, and basic automation testing using Selenium.\nTrack bugs in Jira and work closely with developers to ensure software quality.",
                'required_skills' => ['Manual Testing', 'Selenium', 'Postman', 'SQL', 'Jira'],
                'min_years' => 1.0,
                'jd_language' => 'en',
                'weight_skills' => 0.40,
                'weight_semantic' => 0.40,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
        ];

        for ($i = 0; $i < count($sampleJobs); $i++) {
            $item = $sampleJobs[$i];
            $exists = Job::where('title', $item['title'])->exists();

            if ($exists == FALSE) {
                Job::create([
                    'user_id' => $hrUser->id,
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'required_skills' => $item['required_skills'],
                    'min_years' => $item['min_years'],
                    'jd_language' => $item['jd_language'],
                    'weight_skills' => $item['weight_skills'],
                    'weight_semantic' => $item['weight_semantic'],
                    'weight_experience' => $item['weight_experience'],
                    'status' => $item['status'],
                ]);
            }
        }
    }
}
