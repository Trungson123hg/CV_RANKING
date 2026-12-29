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
            [
                'title' => 'Chuyên viên Digital Marketing (SEO & Ads)',
                'description' => "Trách nhiệm công việc:\n"
                    . "- Lập kế hoạch và triển khai các chiến dịch Digital Marketing đa kênh (Facebook Ads, Google Ads, TikTok).\n"
                    . "- Nghiên cứu từ khóa, tối ưu hóa SEO On-page/Off-page nhằm tăng lượng truy cập tự nhiên cho website.\n"
                    . "- Sáng tạo nội dung truyền thông, bài viết bán hàng và quản lý các kênh Social Media của thương hiệu.\n"
                    . "- Theo dõi, đo lường hiệu quả chiến dịch qua Google Analytics, Meta Business Suite và tối ưu chi phí quảng cáo.\n"
                    . "- Phối hợp cùng đội Thiết kế và Kinh doanh để xây dựng phễu chuyển đổi và nâng cao doanh số.\n\n"
                    . "Yêu cầu ứng viên:\n"
                    . "- Tốt nghiệp Đại học hoặc Cao đẳng chuyên ngành Marketing, Truyền thông, Quản trị kinh doanh hoặc liên quan.\n"
                    . "- Có tối thiểu 1 năm kinh nghiệm thực tế triển khai Digital Marketing, SEO hoặc chạy quảng cáo trả phí.\n"
                    . "- Thành thạo các công cụ quảng cáo Google Ads, Facebook Ads và quản trị Fanpage/Social Media.\n"
                    . "- Có kỹ năng viết Content Marketing thu hút, tư duy hình ảnh tốt và nắm bắt nhanh xu hướng thị trường.\n"
                    . "- Biết đọc và phân tích các chỉ số đo lường hiệu quả (CTR, CPC, CPA, ROAS) để báo cáo định kỳ.\n"
                    . "- Chủ động, sáng tạo, làm việc nhóm tốt và chịu được áp lực theo KPI doanh số.\n\n"
                    . "Điểm cộng (Ưu tiên):\n"
                    . "- Có kinh nghiệm sử dụng Google Analytics 4, Google Tag Manager, Ahrefs hoặc SEMrush.\n"
                    . "- Biết thiết kế ấn phẩm cơ bản trên Canva, Photoshop hoặc dựng video ngắn cho chiến dịch truyền thông.\n"
                    . "- Có kinh nghiệm triển khai Email Marketing, CRM hoặc chiến dịch ra mắt sản phẩm mới.\n"
                    . "- Có khả năng đọc hiểu và viết nội dung truyền thông bằng tiếng Anh là một lợi thế lớn.",
                'required_skills' => ['Digital Marketing', 'SEO', 'Google Ads', 'Facebook Ads', 'Content Marketing', 'Social Media'],
                'min_years' => 1.0,
                'jd_language' => 'vi',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'Marketing & Advertising Coordinator',
                'description' => "Responsibilities:\n"
                    . "- Plan, develop, and execute company-wide marketing plans and promotional strategies aligned with business goals.\n"
                    . "- Manage promotional materials, direct-mail campaigns, monthly circulars, and website content updates across multiple retail locations.\n"
                    . "- Organize, coordinate, and lead onsite promotional events and local community marketing activations.\n"
                    . "- Maintain and negotiate co-operative advertising contracts with local advertising agencies and external vendors while optimizing budget.\n"
                    . "- Conduct market research, track advertising performance, organize sales databases, and deliver regular management reports.\n\n"
                    . "Requirements:\n"
                    . "- Bachelor's degree in Marketing, Business Administration, Communications, or a related business field.\n"
                    . "- At least 2 years of hands-on experience in marketing coordination, advertising, or promotional campaign execution.\n"
                    . "- Strong capabilities in Marketing Plan Development, Advertising management, Market Research, and Event Promotion.\n"
                    . "- Proven experience in Vendor Management, strategic partnership building, and cross-departmental coordination.\n"
                    . "- Proficient in Microsoft Office suite (Word, Excel, PowerPoint, Outlook, Access) for tracking, presentations, and reporting.\n"
                    . "- Excellent presentation, negotiation, leadership, and relationship-building skills.\n\n"
                    . "Nice-to-have:\n"
                    . "- Experience supporting multi-location retail promotions and working with external web designers to launch company websites.\n"
                    . "- Background in purchasing coordination, component tracking, or creating sales reference books.\n"
                    . "- Familiarity with CRM tools (such as ACT!) and Microsoft Project for campaign scheduling.\n"
                    . "- Active involvement in community volunteering, marketing associations, or team leadership initiatives.",
                'required_skills' => ['Marketing Plan Development', 'Advertising', 'Market Research', 'Event Promotion', 'Microsoft Office', 'Vendor Management'],
                'min_years' => 2.0,
                'jd_language' => 'en',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
                'weight_experience' => 0.20,
                'status' => 'open',
            ],
            [
                'title' => 'Trưởng phòng Marketing (Marketing Manager)',
                'description' => "Trách nhiệm công việc:\n"
                    . "- Xây dựng chiến lược Marketing tổng thể và triển khai kế hoạch tiếp thị đa kênh phù hợp với mục tiêu kinh doanh và định vị thương hiệu.\n"
                    . "- Chịu trách nhiệm về các chỉ số KPI của phòng Marketing: số lượng khách hàng tiềm năng (leads), tỷ lệ chuyển đổi và tối ưu ROI.\n"
                    . "- Quản lý, dẫn dắt và đào tạo đội ngũ nhân sự Marketing (Content, Performance, Design) hoạt động hiệu quả.\n"
                    . "- Lập kế hoạch và quản lý ngân sách Marketing, triển khai các chiến dịch Digital Marketing (SEO, SEM, Social Media, Email Marketing, Paid Ads) và truyền thông thương hiệu (PR, OOH, KOLs).\n"
                    . "- Nghiên cứu thị trường, phân tích hành vi khách hàng, đối thủ cạnh tranh và phối hợp với bộ phận Kinh doanh xây dựng phễu chuyển đổi (funnel).\n\n"
                    . "Yêu cầu ứng viên:\n"
                    . "- Tốt nghiệp Đại học chuyên ngành Marketing, Quản trị kinh doanh, Kinh tế hoặc lĩnh vực liên quan.\n"
                    . "- Có tối thiểu 3 năm kinh nghiệm ở vị trí Trưởng nhóm hoặc Trưởng phòng Marketing (ưu tiên ngành Tài chính, Bảo hiểm, Thương mại).\n"
                    . "- Nắm vững kỹ năng lập kế hoạch chiến lược (Marketing Strategy), nghiên cứu thị trường (Market Research) và phân tích dữ liệu.\n"
                    . "- Am hiểu sâu các kênh Digital Marketing (SEO, SEM, Social Media, Email Marketing, Paid Ads) và chiến dịch Marketing 360 độ.\n"
                    . "- Thành thạo các công cụ đo lường và quản trị như Google Analytics, Search Console, CRM (Salesforce, HubSpot) và Data Studio.\n"
                    . "- Có kỹ năng lãnh đạo, quản lý đội nhóm, xử lý khủng hoảng truyền thông và tư duy hướng tới doanh số.\n\n"
                    . "Điểm cộng (Ưu tiên):\n"
                    . "- Đã từng trực tiếp ra mắt thành công nhiều sản phẩm hoặc dịch vụ mới giúp tăng trưởng doanh số rõ rệt.\n"
                    . "- Có mạng lưới đối tác truyền thông, KOLs và Influencers rộng để triển khai các chiến dịch lan tỏa thương hiệu.\n"
                    . "- Kinh nghiệm triển khai hệ thống Marketing Automation và tối ưu kịch bản chuyển đổi cùng đội Telesales.\n"
                    . "- Có định hướng phát triển lâu dài lên các vị trí quản lý cấp cao (CMO).",
                'required_skills' => ['Marketing Strategy', 'Digital Marketing', 'SEO', 'Google Analytics', 'CRM', 'Market Research', 'Leadership'],
                'min_years' => 3.0,
                'jd_language' => 'vi',
                'weight_skills' => 0.45,
                'weight_semantic' => 0.35,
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
