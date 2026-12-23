# Đồ án 2: Hệ thống sàng lọc và xếp hạng CV tự động ứng dụng AI

## Cấu trúc thư mục
- `web-laravel`: Web Backend Laravel MVC + MySQL + Bootstrap
- `ai-service`: Dịch vụ AI bằng Python FastAPI

## Hướng dẫn cài đặt khi kéo code từ GitHub về máy mới

### 1. Bật XAMPP và tạo Database
- Mở XAMPP -> Start **Apache** và **MySQL**.
- Vào `http://localhost/phpmyadmin` -> tạo database tên `doan2_cv_ranking`.

### 2. Cài đặt phần Web Laravel
Mở Terminal tại thư mục `web-laravel` và chạy lần lượt:
```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan db:seed --class=JobSeeder
php artisan storage:link
php artisan serve
```

Tài khoản mẫu sau khi seed:
- Admin: `admin@example.com` / `123456`
- HR: `hr@example.com` / `123456`

### 3. Cài đặt phần AI Service (Python FastAPI)
Mở Terminal tại thư mục `ai-service` và chạy lần lượt:
```powershell
python -m venv venv
.\venv\Scripts\pip.exe install -r requirements.txt
```
