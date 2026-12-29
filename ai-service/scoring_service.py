import re

from embedding_service import (
    tao_danh_sach_vector_van_ban,
    tinh_cosine_similarity,
    tinh_diem_ngu_nghia,
)


def chuan_hoa_ten_ky_nang(ten_ky_nang):
    text = str(ten_ky_nang).strip().lower()

    aliases = {
        "reactjs": "react",
        "react.js": "react",
        "vuejs": "vue",
        "vue.js": "vue",
        "nodejs": "node.js",
        "node": "node.js",
        "restful api": "rest api",
        "restful apis": "rest api",
        "rest apis": "rest api",
        "js": "javascript",
        "ts": "typescript",
        "html5": "html",
        "css3": "css",
        "postgres": "postgresql",
        "ml": "machine learning",
        "manual test": "manual testing",
        "api test": "api testing",
        "object oriented programming": "oop",
        "object-oriented programming": "oop",
        "github": "git",
        "gitlab": "git",
        "fb ads": "facebook ads",
        "meta ads": "facebook ads",
        "google adwords": "google ads",
        "search engine optimization": "seo",
        "search engine marketing": "sem",
        "content writing": "content marketing",
        "social media marketing": "social media",
        "ms excel": "excel",
        "microsoft excel": "excel",
        "ms office": "microsoft office",
        "powerbi": "power bi",
        "adobe photoshop": "photoshop",
        "adobe illustrator": "illustrator",
        "b2b": "b2b sales",
        "hr": "human resources",
    }

    if text in aliases:
        return aliases[text]

    return text


def kiem_tra_xuat_hien_trong_raw_text(req_norm, raw_text_lower):
    if len(req_norm) < 4 or len(raw_text_lower) == 0:
        return False

    pattern = r"(?<![a-z0-9])" + re.escape(req_norm) + r"(?![a-z0-9])"
    found = re.search(pattern, raw_text_lower)
    if found is not None:
        return True

    return False


def kiem_tra_khop_ky_nang_chuoi(jd_skill_norm, cv_skills_norm, raw_text_lower):
    if jd_skill_norm in cv_skills_norm:
        return True

    skill_groups = {
        "sql": ["mysql", "postgresql", "sql server", "oracle", "sqlite"],
        "microsoft office": ["microsoft word", "microsoft excel", "microsoft powerpoint", "microsoft outlook", "excel", "word", "powerpoint"],
        "crm": ["salesforce", "hubspot", "zoho crm", "act!"],
    }

    if jd_skill_norm in skill_groups:
        group_items = skill_groups[jd_skill_norm]
        for group_skill in group_items:
            if group_skill in cv_skills_norm:
                return True

    for cv_skill in cv_skills_norm:
        if len(jd_skill_norm) >= 3 and jd_skill_norm in cv_skill:
            return True
        if len(cv_skill) >= 3 and cv_skill in jd_skill_norm:
            return True

    if kiem_tra_xuat_hien_trong_raw_text(jd_skill_norm, raw_text_lower) == True:
        return True

    return False


def kiem_tra_khop_ky_nang_ngu_nghia(unmatched_reqs, cv_skills_raw):
    matched_by_semantic = []

    if len(unmatched_reqs) == 0 or len(cv_skills_raw) == 0:
        return matched_by_semantic

    all_texts = []
    for req in unmatched_reqs:
        all_texts.append(str(req))
    for cv_s in cv_skills_raw:
        all_texts.append(str(cv_s))

    try:
        all_vectors = tao_danh_sach_vector_van_ban(all_texts)
    except Exception:
        return matched_by_semantic

    if len(all_vectors) != len(all_texts):
        return matched_by_semantic

    req_count = len(unmatched_reqs)
    cv_count = len(cv_skills_raw)

    for i in range(req_count):
        req_vec = all_vectors[i]
        best_sim = 0.0

        for j in range(cv_count):
            cv_vec = all_vectors[req_count + j]
            sim = tinh_cosine_similarity(req_vec, cv_vec)
            if sim > best_sim:
                best_sim = sim

        if best_sim >= 0.72:
            matched_by_semantic.append(unmatched_reqs[i])

    return matched_by_semantic


def tinh_diem_ky_nang(cv_skills, jd_required_skills, raw_text=""):
    if jd_required_skills is None or len(jd_required_skills) == 0:
        return 100.0, [], []

    cv_skills_raw = []
    cv_skills_norm = []
    if cv_skills is not None:
        for skill in cv_skills:
            clean_cv_skill = str(skill).strip()
            norm = chuan_hoa_ten_ky_nang(clean_cv_skill)
            if len(norm) > 0 and (norm in cv_skills_norm) == False:
                cv_skills_norm.append(norm)
                cv_skills_raw.append(clean_cv_skill)

    raw_text_lower = str(raw_text).lower()
    matched_skills = []
    unmatched_stage1 = []

    for req_skill in jd_required_skills:
        clean_req = str(req_skill).strip()
        if len(clean_req) == 0:
            continue

        req_norm = chuan_hoa_ten_ky_nang(clean_req)
        is_matched = kiem_tra_khop_ky_nang_chuoi(req_norm, cv_skills_norm, raw_text_lower)

        if is_matched == True:
            matched_skills.append(clean_req)
        else:
            unmatched_stage1.append(clean_req)

    semantic_matched = kiem_tra_khop_ky_nang_ngu_nghia(unmatched_stage1, cv_skills_raw)
    missing_skills = []

    for req in unmatched_stage1:
        if req in semantic_matched:
            matched_skills.append(req)
        else:
            missing_skills.append(req)

    total_required = len(matched_skills) + len(missing_skills)
    if total_required == 0:
        return 100.0, matched_skills, missing_skills

    ratio = float(len(matched_skills)) / float(total_required)
    skill_score = round(ratio * 100.0, 2)
    return skill_score, matched_skills, missing_skills


def tinh_diem_kinh_nghiem(cv_years, jd_min_years):
    min_y = float(jd_min_years)
    cv_y = float(cv_years)

    if min_y <= 0.0:
        return 100.0

    if cv_y >= min_y:
        return 100.0

    if cv_y <= 0.0:
        return 0.0

    score = round((cv_y / min_y) * 100.0, 2)
    return score


def tao_nhan_xet_doi_chieu_jd(base_summary, matched_skills, missing_skills, cv_years, jd_min_years, match_score):
    parts = []

    if base_summary is not None and len(str(base_summary).strip()) > 0:
        parts.append(str(base_summary).strip())

    if len(matched_skills) > 0:
        parts.append("Kỹ năng khớp JD: " + ", ".join(matched_skills) + ".")
    else:
        parts.append("Chưa có kỹ năng bắt buộc nào khớp trực tiếp với JD.")

    if len(missing_skills) > 0:
        parts.append("Kỹ năng còn thiếu: " + ", ".join(missing_skills) + ".")

    if float(jd_min_years) > 0:
        if float(cv_years) >= float(jd_min_years):
            parts.append("Kinh nghiệm đạt yêu cầu (" + str(cv_years) + " / " + str(jd_min_years) + " năm).")
        else:
            parts.append("Kinh nghiệm chưa đạt mức tối thiểu (" + str(cv_years) + " / " + str(jd_min_years) + " năm).")

    return " ".join(parts)


def cham_diem_cv_voi_jd(
    raw_text,
    parsed_json,
    jd_title,
    jd_description,
    jd_required_skills,
    jd_min_years,
    w_skills,
    w_semantic,
    w_experience
):
    cv_skills = []
    cv_years = 0.0
    base_summary = ""

    if parsed_json is not None:
        if "skills" in parsed_json and parsed_json["skills"] is not None:
            cv_skills = parsed_json["skills"]
        if "years_of_experience" in parsed_json and parsed_json["years_of_experience"] is not None:
            cv_years = float(parsed_json["years_of_experience"])
        if "ai_summary" in parsed_json and parsed_json["ai_summary"] is not None:
            base_summary = str(parsed_json["ai_summary"])

    skill_score, matched_skills, missing_skills = tinh_diem_ky_nang(cv_skills, jd_required_skills, raw_text)
    exp_score = tinh_diem_kinh_nghiem(cv_years, jd_min_years)

    jd_full_text = str(jd_title).strip() + "\n" + str(jd_description).strip()
    if len(jd_required_skills) > 0:
        jd_full_text = jd_full_text + "\nRequired Skills: " + ", ".join(jd_required_skills)

    semantic_score, raw_cosine = tinh_diem_ngu_nghia(raw_text, jd_full_text)

    if skill_score == 0.0 and raw_cosine < 0.55:
        exp_score = round(exp_score * 0.3, 2)

    total_w = float(w_skills) + float(w_semantic) + float(w_experience)
    if total_w <= 0.0:
        w_skills = 0.45
        w_semantic = 0.35
        w_experience = 0.20

    match_score = round(
        (float(w_skills) * skill_score)
        + (float(w_semantic) * semantic_score)
        + (float(w_experience) * exp_score),
        2
    )

    ai_summary = tao_nhan_xet_doi_chieu_jd(
        base_summary,
        matched_skills,
        missing_skills,
        cv_years,
        jd_min_years,
        match_score
    )

    result = {
        "skill_score": skill_score,
        "semantic_score": semantic_score,
        "exp_score": exp_score,
        "match_score": match_score,
        "raw_cosine": raw_cosine,
        "matched_skills": matched_skills,
        "missing_skills": missing_skills,
        "ai_summary": ai_summary
    }
    return result
