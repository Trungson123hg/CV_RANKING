import json
import time

from google import genai
from google.genai import types
from pydantic import ValidationError

from gemini_ocr import kiem_tra_co_api_key_gemini, tai_cau_hinh_gemini
from schemas import ParsedCvSchema, ParsedJdSchema


def lam_sach_chuoi_json(raw_output):
    text = str(raw_output).strip()

    if text.startswith("```json") == True:
        text = text[7:].strip()
    elif text.startswith("```") == True:
        text = text[3:].strip()

    if text.endswith("```") == True:
        text = text[:-3].strip()

    return text


def chuan_hoa_danh_sach_ky_nang(raw_skills):
    cleaned = []
    seen_lower = []

    if raw_skills is None:
        return cleaned

    for item in raw_skills:
        skill = str(item).strip()
        if len(skill) == 0:
            continue

        lower_skill = skill.lower()
        already_exists = lower_skill in seen_lower
        if already_exists == False:
            seen_lower.append(lower_skill)
            cleaned.append(skill)

    return cleaned


def kiem_tra_loi_gioi_han_toc_do(err):
    message = str(err).lower()
    if "429" in message or "resource_exhausted" in message or "rate limit" in message:
        return True
    return False


def goi_gemini_tra_json(system_prompt, user_content, schema_class):
    if kiem_tra_co_api_key_gemini() == False:
        raise RuntimeError("Chưa cấu hình GEMINI_API_KEY trong file ai-service/.env.")

    api_key, model_name = tai_cau_hinh_gemini()
    client = genai.Client(api_key=api_key)

    max_attempts = 3
    last_error = None

    for attempt in range(max_attempts):
        try:
            config = types.GenerateContentConfig(
                system_instruction=system_prompt,
                response_mime_type="application/json",
                response_schema=schema_class,
                temperature=0.1
            )

            response = client.models.generate_content(
                model=model_name,
                contents=user_content,
                config=config
            )

            raw_output = ""
            if response is not None and response.text is not None:
                raw_output = str(response.text).strip()

            if len(raw_output) == 0:
                raise ValueError("Gemini trả về chuỗi JSON rỗng.")

            cleaned_text = lam_sach_chuoi_json(raw_output)
            parsed_dict = json.loads(cleaned_text)
            validated_obj = schema_class.model_validate(parsed_dict)
            return validated_obj

        except (json.JSONDecodeError, ValidationError, ValueError) as parse_err:
            last_error = parse_err
            if attempt < max_attempts - 1:
                time.sleep(1.5)
        except Exception as api_err:
            last_error = api_err
            if attempt < max_attempts - 1:
                if kiem_tra_loi_gioi_han_toc_do(api_err) == True:
                    wait_seconds = 5 * (attempt + 1)
                    time.sleep(wait_seconds)
                else:
                    time.sleep(2)

    raise RuntimeError("Không thể bóc tách JSON sau 3 lần thử: " + str(last_error))


def boc_tach_cv_thanh_json(raw_text, detected_language):
    system_prompt = (
        "Bạn là hệ thống trích xuất thông tin CV ứng viên chuyên ngành CNTT. "
        "Hãy đọc văn bản CV (có thể bằng tiếng Việt hoặc tiếng Anh) và trả về đúng cấu trúc JSON theo schema. "
        "Quy tắc bắt buộc:\n"
        "1. Chuẩn hóa TẤT CẢ tên kỹ năng trong mảng skills về thuật ngữ tiếng Anh phổ biến, ngắn gọn, thống nhất "
        "(ví dụ: 'Lập trình PHP' -> 'PHP', 'Cơ sở dữ liệu MySQL' -> 'MySQL', 'An toàn thông tin' -> 'Information Security', "
        "'Kiểm thử thủ công' -> 'Manual Testing', 'Thiết kế RESTful API' -> 'REST API').\n"
        "2. Ước tính years_of_experience là tổng số năm kinh nghiệm làm việc thực tế (số thực, ví dụ 1.5 hoặc 4.0; nếu là sinh viên chưa có kinh nghiệm đi làm thì ghi 0.0).\n"
        "3. Nếu không tìm thấy email hoặc số điện thoại thì để null. Không tự bịa thông tin không có trong CV.\n"
        "4. Trường ai_summary viết ngắn gọn 2-3 câu bằng tiếng Việt, nêu rõ vị trí phù hợp, số năm kinh nghiệm và các kỹ năng nổi bật của ứng viên.\n"
        "5. Giữ nguyên cv_language là 'vi' nếu CV viết bằng tiếng Việt, hoặc 'en' nếu viết bằng tiếng Anh."
    )

    user_content = "Ngôn ngữ nhận diện sơ bộ: " + str(detected_language) + "\n\nNội dung CV:\n" + str(raw_text)
    parsed = goi_gemini_tra_json(system_prompt, user_content, ParsedCvSchema)

    parsed.skills = chuan_hoa_danh_sach_ky_nang(parsed.skills)

    if detected_language == "vi" or detected_language == "en":
        parsed.cv_language = detected_language

    if parsed.years_of_experience < 0:
        parsed.years_of_experience = 0.0

    for project in parsed.projects:
        project.technologies = chuan_hoa_danh_sach_ky_nang(project.technologies)

    return parsed


def boc_tach_jd_thanh_json(title, description, detected_language):
    system_prompt = (
        "Bạn là hệ thống phân tích tin tuyển dụng (JD) ngành CNTT. "
        "Hãy trích xuất yêu cầu công việc và trả về đúng cấu trúc JSON theo schema. "
        "Quy tắc bắt buộc:\n"
        "1. Chuẩn hóa TẤT CẢ kỹ năng trong required_skills và nice_to_have_skills về thuật ngữ tiếng Anh ngắn gọn, thống nhất "
        "(ví dụ: 'PHP', 'Laravel', 'MySQL', 'REST API', 'Git', 'Docker', 'Python', 'FastAPI', 'React').\n"
        "2. Trích xuất min_years là số năm kinh nghiệm tối thiểu yêu cầu (nếu không nêu rõ thì để 0.0).\n"
        "3. Trường summary viết ngắn gọn 1-2 câu bằng tiếng Việt tóm tắt yêu cầu chính của JD."
    )

    user_content = "Tiêu đề JD: " + str(title) + "\n\nMô tả JD:\n" + str(description)
    parsed = goi_gemini_tra_json(system_prompt, user_content, ParsedJdSchema)

    parsed.required_skills = chuan_hoa_danh_sach_ky_nang(parsed.required_skills)
    parsed.nice_to_have_skills = chuan_hoa_danh_sach_ky_nang(parsed.nice_to_have_skills)

    if detected_language == "vi" or detected_language == "en":
        parsed.jd_language = detected_language

    if parsed.min_years < 0:
        parsed.min_years = 0.0

    return parsed
