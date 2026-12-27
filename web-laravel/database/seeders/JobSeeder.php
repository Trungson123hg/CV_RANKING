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
                'description' => "Trách nhiệm công việc:\n"
                    . "- Phân tích yêu cầu và phát triển tính năng mới bằng PHP và Laravel Framework.\n"
                    . "- Thiết kế cơ sở dữ liệu MySQL và tối ưu truy vấn cho hệ thống.\n"
                    . "- Xây dựng và bảo trì RESTful API ổn định, bảo mật cho Web và Mobile.\n"
                    . "- Tích hợp gửi email, lưu trữ tệp và hàng đợi chạy nền (Laravel Queue).\n"
                    . "- Viết mã nguồn sạch, review code và phối hợp QA kiểm thử, sửa lỗi.\n\n"
                    . "Yêu cầu ứng viên:\n"
                    . "- Tốt nghiệp chuyên ngành CNTT, Kỹ thuật phần mềm hoặc tương đương.\n"
                    . "- Tối thiểu 1 năm kinh nghiệm làm việc với PHP 8.x và Laravel MVC.\n"
                    . "- Nắm vững OOP, thiết kế bảng MySQL và tối ưu chỉ mục (Indexing).\n"
                    . "- Thành thạo RESTful API, xác thực người dùng và bảo mật web cơ bản.\n"
                    . "- Sử dụng thành thạo Git (GitHub/GitLab) trong quy trình làm việc nhóm.\n"
                    . "- Có tư duy giải quyết vấn đề tốt và đọc hiểu tài liệu tiếng Anh.\n\n"
                    . "Điểm cộng (Ưu tiên):\n"
                    . "- Có kinh nghiệm dùng Redis cho caching, Queue hoặc đóng gói bằng Docker.\n"
                    . "- Biết viết Unit Test, Feature Test với PHPUnit và quy trình CI/CD.\n"
                    . "- Có kiến thức cơ bản về HTML, CSS, JavaScript, Bootstrap hoặc ReactJS.\n"
                    . "- Từng triển khai hệ thống trên máy chủ Linux và cấu hình Nginx.",
                'required_skills' => ['PHP', 'Laravel', 'MySQL', 'REST API', 'Git', 'OOP'],
                'min_years' => 1.0,
                'jd_language' => 'vi',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'Frontend Developer (ReactJS)',
                'description' => "Trách nhiệm công việc:\n"
                    . "- Xây dựng giao diện web hiện đại, tương thích đa thiết bị bằng ReactJS.\n"
                    . "- Chuyển đổi bản thiết kế từ Figma thành các Component dễ tái sử dụng.\n"
                    . "- Phối hợp nhóm Backend tích hợp RESTful API và xử lý trạng thái tải dữ liệu.\n"
                    . "- Quản lý trạng thái ứng dụng, tối ưu tốc độ tải trang và trải nghiệm UI/UX.\n"
                    . "- Tham gia review code, sửa lỗi trình duyệt và nâng cấp tính năng sản phẩm.\n\n"
                    . "Yêu cầu ứng viên:\n"
                    . "- Tối thiểu 1 năm kinh nghiệm phát triển web với ReactJS và JavaScript (ES6+).\n"
                    . "- Nắm vững HTML5, CSS3, Flexbox, Grid và dùng tốt Bootstrap hoặc Tailwind CSS.\n"
                    . "- Thành thạo React Hooks, React Router và quản lý State (Context hoặc Redux).\n"
                    . "- Có kinh nghiệm gọi RESTful API (Axios/Fetch) và xử lý dữ liệu JSON.\n"
                    . "- Sử dụng thành thạo Git và đọc hiểu bản thiết kế trên Figma.\n"
                    . "- Cẩn thận, có thẩm mỹ giao diện tốt và phối hợp nhóm chủ động.\n\n"
                    . "Điểm cộng (Ưu tiên):\n"
                    . "- Có kinh nghiệm dùng TypeScript hoặc Next.js để tối ưu SEO.\n"
                    . "- Biết kiểm thử giao diện với Jest hoặc vẽ biểu đồ với Chart.js.\n"
                    . "- Hiểu cơ bản về Vite/Webpack và tối ưu hiệu năng tải trang.\n"
                    . "- Quen làm việc theo Agile/Scrum và đọc tài liệu tiếng Anh tốt.",
                'required_skills' => ['HTML', 'CSS', 'JavaScript', 'React', 'REST API', 'Git'],
                'min_years' => 1.0,
                'jd_language' => 'vi',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'Python AI / Backend Engineer',
                'description' => "Responsibilities:\n"
                    . "- Design, build, and maintain scalable Python backend services and RESTful APIs using FastAPI for AI-powered applications.\n"
                    . "- Develop end-to-end document processing and NLP pipelines including PDF parsing, OCR fallback, structured JSON extraction, and semantic matching.\n"
                    . "- Integrate Large Language Models (Gemini, OpenAI) and multilingual embedding models to evaluate and rank unstructured text accurately.\n"
                    . "- Collaborate with web backend engineers to connect asynchronous queues, optimize inference latency, and ensure stable API contracts.\n"
                    . "- Monitor system logs, handle edge cases (corrupted files, rate limits, schema validation errors), and continuously improve model accuracy.\n\n"
                    . "Requirements:\n"
                    . "- Bachelor's degree in Computer Science, Data Science, Information Technology, or equivalent practical experience.\n"
                    . "- At least 2 years of hands-on experience programming in Python and building production web APIs with FastAPI or Django.\n"
                    . "- Strong knowledge of data validation with Pydantic, HTTP services, and relational databases (MySQL or PostgreSQL).\n"
                    . "- Practical experience working with NLP, LLM prompting, structured output parsing, or vector embeddings (Cosine Similarity).\n"
                    . "- Solid understanding of Docker containerization, Linux command line, and version control workflows using Git.\n"
                    . "- Good problem-solving mindset, clean coding habits, and clear written communication in English.\n\n"
                    . "Nice-to-have:\n"
                    . "- Hands-on experience with OCR engines such as PaddleOCR, Tesseract, or PDF extraction tools like PyMuPDF.\n"
                    . "- Familiarity with Hugging Face Transformers, sentence-transformers (e.g., BAAI/bge-m3), or fine-tuning pretrained language models.\n"
                    . "- Experience with background task workers (Celery, Redis, or FastAPI BackgroundTasks) and cloud deployment (AWS/GCP).\n"
                    . "- Knowledge of evaluation metrics for ranking and classification systems (Precision, Recall, F1-score, NDCG).",
                'required_skills' => ['Python', 'FastAPI', 'SQL', 'Docker', 'Machine Learning', 'NLP'],
                'min_years' => 2.0,
                'jd_language' => 'en',
                'weight_skills' => 0.50,
                'weight_semantic' => 0.30,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'Mobile Developer (Flutter)',
                'description' => "Trách nhiệm công việc:\n"
                    . "- Phát triển và bảo trì ứng dụng Android và iOS sử dụng Flutter và Dart.\n"
                    . "- Xây dựng giao diện chuẩn thiết kế Figma, hiển thị mượt trên nhiều màn hình.\n"
                    . "- Tích hợp RESTful API, lưu dữ liệu cục bộ và thông báo đẩy qua Firebase.\n"
                    . "- Tối ưu hiệu năng, giảm bộ nhớ tiêu thụ và xử lý lỗi crash trên thiết bị thật.\n"
                    . "- Phối hợp Backend và QA đóng gói, phát hành bản cập nhật lên Store.\n\n"
                    . "Yêu cầu ứng viên:\n"
                    . "- Có từ 1.5 năm kinh nghiệm lập trình di động thực tế bằng Flutter và Dart.\n"
                    . "- Nắm chắc OOP, Widget và quản lý State (Provider, Bloc hoặc Riverpod).\n"
                    . "- Thành thạo RESTful API, JSON, bất đồng bộ (Future/Stream) và SQLite/Hive.\n"
                    . "- Có kinh nghiệm dùng Firebase (Auth, Cloud Messaging, Crashlytics).\n"
                    . "- Sử dụng thành thạo Git và thành thạo kỹ năng gỡ lỗi (debug).\n"
                    . "- Trách nhiệm cao, chủ động đề xuất giải pháp cải thiện trải nghiệm người dùng.\n\n"
                    . "Điểm cộng (Ưu tiên):\n"
                    . "- Từng đưa ít nhất 1 ứng dụng hoàn chỉnh lên Google Play hoặc App Store.\n"
                    . "- Có kiến thức cơ bản về Native Android (Kotlin/Java) hoặc iOS (Swift).\n"
                    . "- Hiểu Clean Architecture, viết Unit/Widget Test và thiết lập CI/CD.\n"
                    . "- Từng tích hợp Google Maps, camera, quét mã QR hoặc cổng thanh toán.",
                'required_skills' => ['Flutter', 'Dart', 'Firebase', 'REST API', 'Git', 'Mobile UI'],
                'min_years' => 1.5,
                'jd_language' => 'vi',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'QA / Software Tester (Manual & Automation)',
                'description' => "Responsibilities:\n"
                    . "- Review business requirements, technical specifications, and UI designs to create clear, comprehensive test plans and test cases.\n"
                    . "- Execute functional, regression, smoke, and edge-case manual testing across Web and API systems before every release.\n"
                    . "- Perform RESTful API testing using Postman to validate request payloads, HTTP status codes, error handling, and response schemas.\n"
                    . "- Develop and maintain basic automated UI test scripts using Selenium to reduce repetitive regression testing effort.\n"
                    . "- Log detailed, reproducible bug reports in Jira and work closely with developers to verify fixes and ensure product quality.\n\n"
                    . "Requirements:\n"
                    . "- Bachelor's degree in Information Technology, Software Engineering, or related technical field.\n"
                    . "- At least 1 year of experience in software testing (Manual Testing for Web applications and APIs).\n"
                    . "- Solid understanding of Software Development Life Cycle (SDLC), Software Testing Life Cycle (STLC), and test design techniques.\n"
                    . "- Hands-on experience with Postman for API testing, Jira for defect tracking, and basic SQL queries to verify database records.\n"
                    . "- Basic programming skills (Python, Java, or JavaScript) and practical familiarity with Selenium WebDriver.\n"
                    . "- High attention to detail, analytical thinking, and ability to read technical documentation in English.\n\n"
                    . "Nice-to-have:\n"
                    . "- Experience with modern automation frameworks such as Playwright, Cypress, or Pytest.\n"
                    . "- Familiarity with performance and load testing tools like JMeter or k6 for batch upload scenarios.\n"
                    . "- Understanding of Git workflows and integrating automated test suites into CI/CD pipelines (GitHub Actions, Jenkins).\n"
                    . "- Holding an ISTQB Foundation Level certification or experience testing AI/data-driven applications.",
                'required_skills' => ['Manual Testing', 'Selenium', 'Postman', 'SQL', 'Jira', 'API Testing'],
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
            $existingJob = Job::where('title', $item['title'])->first();

            if ($existingJob == null) {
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
            } else {
                $existingJob->description = $item['description'];
                $existingJob->required_skills = $item['required_skills'];
                $existingJob->min_years = $item['min_years'];
                $existingJob->jd_language = $item['jd_language'];
                $existingJob->weight_skills = $item['weight_skills'];
                $existingJob->weight_semantic = $item['weight_semantic'];
                $existingJob->weight_experience = $item['weight_experience'];
                $existingJob->save();
            }
        }
    }
}
