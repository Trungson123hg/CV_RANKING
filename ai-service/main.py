import os
import shutil
import tempfile

from fastapi import FastAPI, File, HTTPException, UploadFile
from pydantic import BaseModel

from extract_text import extract_text_from_pdf, render_pdf_pages_to_images
from extract_text_ocr import read_text_from_image
from gemini_ocr import has_gemini_api_key
from gemini_parser import parse_cv_to_json, parse_jd_to_json
from language_detector import detect_cv_language

app = FastAPI(title="CV Ranking AI Service")


class ParseJdRequest(BaseModel):
    title: str
    description: str


@app.get("/")
def health_check():
    result = {
        "status": "ok",
        "message": "AI Service is running",
        "gemini_ready": has_gemini_api_key()
    }
    return result


@app.post("/api/parse-jd")
def parse_jd(payload: ParseJdRequest):
    full_text = payload.title + "\n" + payload.description
    jd_language = detect_cv_language(full_text)

    try:
        parsed_jd = parse_jd_to_json(payload.title, payload.description, jd_language)
        parsed_dict = parsed_jd.model_dump()
    except Exception as err:
        raise HTTPException(status_code=502, detail="Lỗi bóc tách JD bằng AI: " + str(err))

    result = {
        "status": "completed",
        "jd_language": parsed_dict["jd_language"],
        "min_years": parsed_dict["min_years"],
        "required_skills": parsed_dict["required_skills"],
        "nice_to_have_skills": parsed_dict["nice_to_have_skills"],
        "summary": parsed_dict["summary"],
        "parsed_jd": parsed_dict
    }
    return result


def get_file_extension(filename):
    if filename is None:
        return ""

    parts = os.path.splitext(filename)
    extension = parts[1].lower()
    return extension


def read_pdf_with_ocr_fallback(file_bytes):
    raw_text = extract_text_from_pdf(file_bytes)
    char_count = len(raw_text)

    if char_count >= 50:
        return raw_text, False, "pymupdf"

    temp_dir = tempfile.mkdtemp(prefix="cv_ocr_")
    try:
        image_paths = render_pdf_pages_to_images(file_bytes, temp_dir)
        all_pages_text = []

        for image_path in image_paths:
            page_text = read_text_from_image(image_path)
            if len(page_text) > 0:
                all_pages_text.append(page_text)

        ocr_text = "\n\n".join(all_pages_text).strip()
        return ocr_text, True, "ocr_pdf_fallback"
    finally:
        shutil.rmtree(temp_dir, ignore_errors=True)


def read_image_file_with_ocr(file_bytes, extension):
    temp_dir = tempfile.mkdtemp(prefix="cv_img_")
    try:
        image_path = os.path.join(temp_dir, "cv_image" + extension)
        image_file = open(image_path, "wb")
        image_file.write(file_bytes)
        image_file.close()

        ocr_text = read_text_from_image(image_path)
        return ocr_text, True, "ocr_image"
    finally:
        shutil.rmtree(temp_dir, ignore_errors=True)


@app.post("/api/analyze-cv")
async def analyze_cv(file: UploadFile = File(...)):
    extension = get_file_extension(file.filename)
    allowed_pdf = [".pdf"]
    allowed_images = [".jpg", ".jpeg", ".png"]

    is_pdf = extension in allowed_pdf
    is_image = extension in allowed_images

    if is_pdf == False and is_image == False:
        raise HTTPException(
            status_code=422,
            detail="Định dạng file không hỗ trợ. Chỉ chấp nhận PDF, JPG, JPEG hoặc PNG."
        )

    file_bytes = await file.read()

    if len(file_bytes) == 0:
        raise HTTPException(
            status_code=422,
            detail="File tải lên bị rỗng, không có dữ liệu."
        )

    try:
        if is_pdf == True:
            raw_text, used_ocr, extraction_method = read_pdf_with_ocr_fallback(file_bytes)
        else:
            raw_text, used_ocr, extraction_method = read_image_file_with_ocr(file_bytes, extension)
    except ValueError as err:
        raise HTTPException(status_code=422, detail=str(err))
    except RuntimeError as err:
        raise HTTPException(status_code=503, detail=str(err))
    except Exception as err:
        raise HTTPException(
            status_code=422,
            detail="Không thể đọc nội dung file CV (file có thể bị hỏng): " + str(err)
        )

    cv_language = detect_cv_language(raw_text)
    char_count = len(raw_text)

    if char_count < 20:
        raise HTTPException(
            status_code=422,
            detail="Nội dung trích xuất từ CV quá ngắn hoặc ảnh quá mờ, không thể phân tích."
        )

    parsed_json = None
    ai_summary = ""
    parse_warning = None

    if has_gemini_api_key() == True:
        try:
            parsed_cv = parse_cv_to_json(raw_text, cv_language)
            parsed_json = parsed_cv.model_dump()
            ai_summary = parsed_cv.ai_summary
            cv_language = parsed_cv.cv_language
        except Exception as err:
            parse_warning = str(err)
    else:
        parse_warning = "Chưa cấu hình GEMINI_API_KEY nên bỏ qua bước bóc tách JSON."

    result = {
        "status": "completed",
        "filename": file.filename,
        "extraction_method": extraction_method,
        "used_ocr": used_ocr,
        "cv_language": cv_language,
        "char_count": char_count,
        "raw_text": raw_text,
        "parsed_json": parsed_json,
        "ai_summary": ai_summary,
        "parse_warning": parse_warning
    }
    return result
