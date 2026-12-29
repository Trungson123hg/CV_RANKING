import os
import time

from dotenv import load_dotenv
from PIL import Image


def tai_cau_hinh_gemini():
    env_path = os.path.join(os.path.dirname(os.path.abspath(__file__)), ".env")
    load_dotenv(env_path, override=True)

    api_key = str(os.getenv("GEMINI_API_KEY", "")).strip()
    model_name = str(os.getenv("GEMINI_MODEL", "gemini-3.5-flash-lite")).strip()

    if model_name == "":
        model_name = "gemini-3.5-flash-lite"

    return api_key, model_name


def kiem_tra_co_api_key_gemini():
    api_key, _ = tai_cau_hinh_gemini()

    if len(api_key) > 10:
        return True

    return False


def doc_chu_tu_anh_gemini(image_path):
    api_key, model_name = tai_cau_hinh_gemini()

    if len(api_key) <= 10:
        raise RuntimeError("Chưa cấu hình GEMINI_API_KEY trong file ai-service/.env.")

    from google import genai

    client = genai.Client(api_key=api_key)
    prompt = (
        "Hãy trích xuất chính xác toàn bộ nội dung chữ có trong ảnh CV này. "
        "Giữ nguyên đầy đủ dấu tiếng Việt và tiếng Anh. "
        "Nếu CV chia thành 2 cột, hãy đọc hết cột bên trái từ trên xuống dưới rồi mới đọc sang cột bên phải. "
        "Chỉ trả về phần văn bản trích xuất, không thêm lời mở đầu, không giải thích và không dùng khối markdown."
    )

    last_error = None

    for attempt in range(2):
        img = Image.open(image_path)
        try:
            response = client.models.generate_content(
                model=model_name,
                contents=[prompt, img]
            )
            img.close()

            text_result = ""
            if response is not None and response.text is not None:
                text_result = str(response.text).strip()

            if len(text_result) > 0:
                return text_result

            finish_reason = "unknown"
            if response is not None and response.candidates is not None and len(response.candidates) > 0:
                finish_reason = str(response.candidates[0].finish_reason)

            last_error = RuntimeError("Gemini trả về nội dung rỗng (finish_reason=" + finish_reason + ").")
            if attempt == 0:
                time.sleep(2)
        except Exception as err:
            img.close()
            last_error = err
            if attempt == 0:
                time.sleep(2)

    raise RuntimeError("Lỗi gọi Gemini Vision OCR: " + str(last_error))
