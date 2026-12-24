# So Sánh Phương Án AI Chạy Local (Thay Thế Gemini API)

Tài liệu này so sánh chi tiết **Phương án A** và **Phương án B** để thay thế `Gemini API` trong đồ án sàng lọc và xếp hạng CV tự động.

## 1. Cấu hình máy hiện tại
- GPU: `NVIDIA GeForce RTX 2050` (4GB VRAM)
- RAM: `15.3 GB` khả dụng (~16GB)
- Kiến trúc hiện tại: `web-laravel` (Laravel + MySQL) gọi sang `ai-service` (Python FastAPI)

---

## 2. Luồng xử lý chung (Input → Process → Output)

1. **Input:** File CV (PDF, JPG, PNG) hoặc nội dung JD.
2. **Process:**
   - Đọc văn bản bằng `PyMuPDF` (`fitz`). Nếu ít hơn khoảng 50 ký tự thì chuyển sang `PaddleOCR`.
   - Nhận diện ngôn ngữ bằng `langdetect` (`vi` hoặc `en`).
   - Gọi `Ollama` chạy local (`http://localhost:11434/api/chat`) để bóc tách dữ liệu theo JSON Schema của `Pydantic` và chuẩn hóa kỹ năng sang tiếng Anh.
   - Tạo vector (Embedding) cho CV và JD để tính độ tương đồng ngữ nghĩa (`Cosine Similarity`).
   - Chấm điểm theo công thức: `Score = 0.45 * S_skills + 0.35 * S_semantic + 0.20 * S_experience`.
3. **Output:** JSON chuẩn hóa, điểm thành phần, điểm tổng và nhận xét ngắn (`ai_summary`) lưu vào MySQL.

---

## 3. Phương án A: `Ollama (qwen2.5:3b)` + `BAAI/bge-m3`

### Thành phần
- **Đọc PDF / OCR:** `PyMuPDF` + `PaddleOCR`
- **Bóc tách JSON:** `Ollama` + `qwen2.5:3b` (bản Q4, khoảng 1.9GB VRAM)
- **Embedding (`S_semantic`):** `BAAI/bge-m3` (khoảng 2.2GB VRAM/RAM)

### Cách hoạt động trên máy 4GB VRAM
- `qwen2.5:3b` chiếm khoảng 1.9GB VRAM.
- `BAAI/bge-m3` chiếm thêm khoảng 2.2GB nếu nạp lên GPU → tổng khoảng 4.1GB (sát hoặc vượt 4GB VRAM).
- Nếu để cả hai tự động lên GPU sẽ dễ bị lỗi hết VRAM hoặc Windows đẩy bớt sang RAM khiến chạy chậm.
- Muốn chạy ổn phải ép `BAAI/bge-m3` chạy trên **CPU** (tốn RAM, tốc độ chậm hơn GPU).

### Ưu điểm
- Giữ nguyên mô hình Embedding đúng như file lộ trình ban đầu (`BAAI/bge-m3`).
- Độ chính xác so khớp ngữ nghĩa chéo Việt – Anh rất cao.
- Hỗ trợ văn bản dài tốt.

### Nhược điểm
- Nặng VRAM và RAM hơn.
- Chạy `bge-m3` trên CPU sẽ làm tăng thời gian xử lý mỗi CV.
- Khó chạy mượt khi mở kèm nhiều ứng dụng nặng lúc demo bảo vệ.

---

## 4. Phương án B: `Ollama (qwen2.5:3b)` trên GPU + Embedding nhẹ trên CPU

### Thành phần
- **Đọc PDF / OCR:** `PyMuPDF` + `PaddleOCR` (CPU)
- **Bóc tách JSON:** `Ollama` + `qwen2.5:3b` (bản Q4, khoảng 1.9GB VRAM trên GPU)
- **Embedding (`S_semantic`):** chọn 1 trong 2 mô hình nhẹ (~470MB RAM, chạy CPU):
  - `intfloat/multilingual-e5-small`
  - `sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2`

### Cách hoạt động trên máy 4GB VRAM
- GPU (RTX 2050 4GB) chỉ phục vụ `Ollama` (`qwen2.5:3b`) → luôn dư VRAM, phản hồi nhanh và ổn định.
- CPU và RAM phục vụ `PaddleOCR` + Embedding nhẹ (~470MB) → không tranh VRAM với LLM.

### Ưu điểm
- Tối ưu phần cứng máy hiện tại, ít rủi ro sập hoặc tràn VRAM khi demo.
- Thời gian tải mô hình Embedding nhanh hơn nhiều.
- Vẫn hỗ trợ so khớp ngữ nghĩa chéo Việt – Anh tốt trong phạm vi CV/JD ngành CNTT.
- Dễ đổi sang `BAAI/bge-m3` sau này qua file cấu hình (`.env`) nếu chuyển sang máy có GPU mạnh hơn.

### Nhược điểm
- Độ sâu ngữ nghĩa của mô hình nhỏ kém hơn `BAAI/bge-m3` một chút với câu văn quá dài hoặc phức tạp.
- Cần thêm tiền tố đúng chuẩn cho `multilingual-e5-small` (ví dụ: `query: ` và `passage: `).

---

## 5. Bảng so sánh nhanh

| Tiêu chí | Phương án A (`bge-m3`) | Phương án B (`e5-small` / `MiniLM`) |
|---|---|---|
| LLM bóc tách JSON | `Ollama` + `qwen2.5:3b` (~1.9GB VRAM) | `Ollama` + `qwen2.5:3b` (~1.9GB VRAM) |
| Mô hình Embedding | `BAAI/bge-m3` (~2.2GB) | `multilingual-e5-small` (~470MB) |
| Nguy cơ tràn 4GB VRAM | Cao (nếu cả 2 chạy GPU) | Thấp (LLM GPU, Embedding CPU) |
| Độ chính xác Việt – Anh | Rất cao | Tốt, đủ dùng cho đồ án |
| Tốc độ trên máy hiện tại | Trung bình – chậm | Nhanh hơn và ổn định hơn |
| Bảo mật & Chi phí | Offline, 0 đồng | Offline, 0 đồng |
| Độ khó triển khai | Trung bình | Thấp – trung bình |

---

## 6. Ghi chú chung khi triển khai Ollama (áp dụng cho cả A và B)
- Chấp nhận thời gian xử lý chậm hơn API cloud → bắt buộc giữ `Laravel Queue` để tránh timeout khi tải 15–20 CV.
- Model 3B đôi khi trả thiếu trường hoặc sai kiểu JSON → giữ bước kiểm tra `Pydantic` và cho phép thử lại (retry) 1–2 lần.
- Có thể đặt tên model vào biến môi trường (`.env`) để dễ thử nghiệm đổi giữa `qwen2.5:1.5b`, `qwen2.5:3b` và `gemma3:4b`.
- Vì chỉ khác nhau ở mô hình Embedding ở Tuần 6, hiện tại chưa cần chốt cứng ngay — có thể làm xong phần đọc PDF/OCR (Tuần 3–4) trước rồi thử thực tế cả hai model trên bộ CV mẫu để chọn.
