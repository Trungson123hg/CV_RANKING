import json
import os
import shutil
import tempfile

from fastapi import FastAPI, File, Form, HTTPException, UploadFile
from pydantic import BaseModel

from extract_text import trich_xuat_chu_tu_pdf, chuyen_trang_pdf_thanh_anh
from extract_text_ocr import doc_chu_tu_anh
from gemini_ocr import kiem_tra_co_api_key_gemini
from gemini_parser import boc_tach_cv_thanh_json, boc_tach_jd_thanh_json
from language_detector import nhan_dien_ngon_ngu_cv
from scoring_service import cham_diem_cv_voi_jd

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


def chuyen_chuoi_json_thanh_mang_ky_nang(skills_json):
    if skills_json is None or len(str(skills_json).strip()) == 0:
        return []

    try:
        data = json.loads(skills_json)
        if isinstance(data, list) == True:
            return data
    except Exception:
        return []

    return []


@app.post("/api/analyze-cv")
async def phan_tich_cv(
    file: UploadFile = File(...),
    jd_title: str = Form(""),
    jd_description: str = Form(""),
    jd_required_skills: str = Form("[]"),
    jd_min_years: float = Form(0.0),
    weight_skills: float = Form(0.45),
    weight_semantic: float = Form(0.35),
    weight_experience: float = Form(0.20)
):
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

    skill_score = None
    semantic_score = None
    exp_score = None
    match_score = None
    matched_skills = []
    missing_skills = []

    has_jd_info = len(jd_title.strip()) > 0 or len(jd_description.strip()) > 0
    if has_jd_info == True and parsed_json is not None:
        required_skills_list = chuyen_chuoi_json_thanh_mang_ky_nang(jd_required_skills)
        try:
            score_data = cham_diem_cv_voi_jd(
                raw_text=raw_text,
                parsed_json=parsed_json,
                jd_title=jd_title,
                jd_description=jd_description,
                jd_required_skills=required_skills_list,
                jd_min_years=jd_min_years,
                w_skills=weight_skills,
                w_semantic=weight_semantic,
                w_experience=weight_experience
            )
            skill_score = score_data["skill_score"]
            semantic_score = score_data["semantic_score"]
            exp_score = score_data["exp_score"]
            match_score = score_data["match_score"]
            matched_skills = score_data["matched_skills"]
            missing_skills = score_data["missing_skills"]
            ai_summary = score_data["ai_summary"]
            parsed_json["matched_skills"] = matched_skills
            parsed_json["missing_skills"] = missing_skills
            parsed_json["raw_cosine"] = score_data["raw_cosine"]
        except Exception as err:
            if parse_warning is None:
                parse_warning = "Lỗi bước chấm điểm Embedding: " + str(err)
            else:
                parse_warning = parse_warning + " | Lỗi chấm điểm: " + str(err)

    result = {
        "status": "completed",
        "filename": file.filename,
        "extraction_method": extraction_method,
        "used_ocr": used_ocr,
        "cv_language": cv_language,
        "char_count": char_count,
        "raw_text": raw_text,
        "parsed_json": parsed_json,
        "skill_score": skill_score,
        "semantic_score": semantic_score,
        "exp_score": exp_score,
        "match_score": match_score,
        "matched_skills": matched_skills,
        "missing_skills": missing_skills,
        "ai_summary": ai_summary,
        "parse_warning": parse_warning
    }
    return result
