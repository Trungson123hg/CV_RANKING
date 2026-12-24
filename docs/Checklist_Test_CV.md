# Checklist Test Bộ CV Mẫu (`ai-service/cv-test`)

Tổng cộng: **10 file / 5 nhóm**

- `English/`: `Dev_Raj_Resume.pdf`, `karan_resume.pdf`
- `Vietnamese/`: `PhamVanHoan.pdf`, `VuDucNam.pdf`
- `LaTeX/`: `CarlJohnson.pdf`, `JaneDoe.pdf`
- `Marketing/`: `Sample_Resume-Marketing.pdf`, `SophiaTaylor.pdf`
- `Images/`: `NguyenThanhTrungMinh.png`, `TranAnhHuy.png`

---

## Bước 0 — Chuẩn bị an toàn
- [ ] Thêm `ai-service/cv-test/` vào `.gitignore` để tránh đẩy CV thật lên GitHub.
- [ ] Kiểm tra 1–2 JD mẫu ngành CNTT (ví dụ: Laravel/PHP) để dùng cho Bước 5.

---

## Bước 1 — Test đọc PDF thường (`PyMuPDF`, Mục 10)
- [ ] Cài `pymupdf` vào `ai-service/venv`.
- [ ] Viết chức năng đọc `raw_text` cho `POST /api/analyze-cv` trong `ai-service/main.py`.
- [ ] Test đọc 8 file PDF:
  - [ ] `English/Dev_Raj_Resume.pdf`
  - [ ] `English/karan_resume.pdf`
  - [ ] `Vietnamese/PhamVanHoan.pdf`
  - [ ] `Vietnamese/VuDucNam.pdf`
  - [ ] `LaTeX/CarlJohnson.pdf`
  - [ ] `LaTeX/JaneDoe.pdf`
  - [ ] `Marketing/Sample_Resume-Marketing.pdf`
  - [ ] `Marketing/SophiaTaylor.pdf`
- **Tiêu chí đạt:**
  - [ ] In ra `raw_text` đầy đủ, không rỗng.
  - [ ] File tiếng Việt không bị lỗi dấu.
  - [ ] File 2–3 cột không bị trộn dòng giữa các cột.

---

## Bước 2 — Test OCR fallback (`PaddleOCR`, Mục 11)
- [ ] Cài `paddleocr` vào `ai-service/venv`.
- [ ] Cài quy tắc fallback: file ảnh hoặc PDF có `raw_text` ít hơn ~50 ký tự → chuyển sang `PaddleOCR`.
- [ ] Test 2 file ảnh:
  - [ ] `Images/NguyenThanhTrungMinh.png`
  - [ ] `Images/TranAnhHuy.png`
- **Tiêu chí đạt:**
  - [ ] Đọc được tên, kỹ năng, kinh nghiệm từ ảnh.
  - [ ] Không crash khi gặp file ảnh hoặc PDF scan.

---

## Bước 3 — Test nhận diện ngôn ngữ (`langdetect`, Mục 12)
- [ ] Cài `langdetect` và gán nhãn `cv_language` (`vi` / `en`).
- [ ] Kiểm tra kết quả trên cả 10 file:
  - [ ] `English/`, `LaTeX/`, `Marketing/` → trả về `en`.
  - [ ] `Vietnamese/` (và ảnh tiếng Việt) → trả về `vi`.

---

## Bước 4 — Test bóc tách JSON (`Ollama` + `Pydantic`, Mục 13)
- [ ] Cài `Ollama` và kéo model `qwen2.5:3b`.
- [ ] Tạo JSON Schema bằng `Pydantic`: `skills`, `min_years`, `education`, `projects`, `cv_language`, `ai_summary`.
- [ ] Thêm cơ chế retry 1–2 lần khi JSON trả sai định dạng.
- [ ] Test trên 10/10 file.
- **Tiêu chí đạt:**
  - [ ] 10/10 file trả về JSON đúng schema, không sập API.
  - [ ] Tên kỹ năng được chuẩn hóa sang tiếng Anh thống nhất.

---

## Bước 5 — Test chấm điểm & phân hóa (`Embedding` + `Score`, Mục 14–15)
- [ ] Chạy chấm điểm cả 10 CV theo cùng 1 JD ngành CNTT.
- [ ] Ghi lại bảng so sánh điểm:
  - [ ] `English/` (đúng ngành)
  - [ ] `Vietnamese/` (đúng ngành)
  - [ ] `LaTeX/` (đúng ngành)
  - [ ] `Images/` (đúng ngành, qua OCR)
  - [ ] `Marketing/` (trái ngành)
- **Tiêu chí đạt:**
  - [ ] CV đúng ngành có điểm cao hơn rõ rệt so với 2 file `Marketing/`.
  - [ ] So khớp chéo ngôn ngữ (CV Anh – JD Việt hoặc ngược lại) cho điểm hợp lý.
