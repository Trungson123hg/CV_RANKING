import os
import shutil
import tempfile

from fastapi import FastAPI, File, HTTPException, UploadFile
from pydantic import BaseModel

from extract_text import trich_xuat_chu_tu_pdf, chuyen_trang_pdf_thanh_anh
from extract_text_ocr import doc_chu_tu_anh
from gemini_ocr import kiem_tra_co_api_key_gemini
from gemini_parser import boc_tach_cv_thanh_json, boc_tach_jd_thanh_json
from language_detector import nhan_dien_ngon_ngu_cv

app = FastAPI(title="CV Ranking AI Service")


class ParseJdRequest(BaseModel):
    title: str
    description: str


@app.get("/")
def kiem_tra_trang_thai():
    result = {
        "status": "ok",
        "message": "AI Service is running",
        "gemini_ready": kiem_tra_co_api_key_gemini()
    }
    return result


@app.post("/api/parse-jd")
def phan_tich_jd(payload: ParseJdRequest):
    full_text = payload.title + "\n" + payload.description
    jd_language = nhan_dien_ngon_ngu_cv(full_text)

    try:
        parsed_jd = boc_tach_jd_thanh_json(payload.title, payload.description, jd_language)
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


def lay_duoi_file(filename):
    if filename is None:
        return ""

    parts = os.path.splitext(filename)
    extension = parts[1].lower()
    return extension


def doc_pdf_kem_du_phong_ocr(file_bytes):
    raw_text = trich_xuat_chu_tu_pdf(file_bytes)
    char_count = len(raw_text)

    if char_count >= 50:
        return raw_text, False, "pymupdf"

    temp_dir = tempfile.mkdtemp(prefix="cv_ocr_")
    try:
        image_paths = chuyen_trang_pdf_thanh_anh(file_bytes, temp_dir)
        all_pages_text = []

        for image_path in image_paths:
            page_text = doc_chu_tu_anh(image_path)
            if len(page_text) > 0:
                all_pages_text.append(page_text)

        ocr_text = "\n\n".join(all_pages_text).strip()
        return ocr_text, True, "ocr_pdf_fallback"
    finally:
        shutil.rmtree(temp_dir, ignore_errors=True)


def doc_anh_bang_ocr(file_bytes, extension):
    temp_dir = tempfile.mkdtemp(prefix="cv_img_")
    try:
        image_path = os.path.join(temp_dir, "cv_image" + extension)
        image_file = open(image_path, "wb")
        image_file.write(file_bytes)
        image_file.close()

        ocr_text = doc_chu_tu_anh(image_path)
        return ocr_text, True, "ocr_image"
    finally:
        shutil.rmtree(temp_dir, ignore_errors=True)


@app.post("/api/analyze-cv")
async def phan_tich_cv(file: UploadFile = File(...)):
    extension = lay_duoi_file(file.filename)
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
            raw_text, used_ocr, extraction_method = doc_pdf_kem_du_phong_ocr(file_bytes)
        else:
            raw_text, used_ocr, extraction_method = doc_anh_bang_ocr(file_bytes, extension)
    except ValueError as err:
        raise HTTPException(status_code=422, detail=str(err))
    except RuntimeError as err:
        raise HTTPException(status_code=503, detail=str(err))
    except Exception as err:
        raise HTTPException(
            status_code=422,
            detail="Không thể đọc nội dung file CV (file có thể bị hỏng): " + str(err)
        )

    cv_language = nhan_dien_ngon_ngu_cv(raw_text)
    char_count = len(raw_text)

    if char_count < 20:
        raise HTTPException(
            status_code=422,
            detail="Nội dung trích xuất từ CV quá ngắn hoặc ảnh quá mờ, không thể phân tích."
        )

    parsed_json = None
    ai_summary = ""
    parse_warning = None

    if kiem_tra_co_api_key_gemini() == True:
        try:
            parsed_cv = boc_tach_cv_thanh_json(raw_text, cv_language)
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
