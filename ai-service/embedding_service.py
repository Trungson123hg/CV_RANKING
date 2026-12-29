import math
import os
import time

from google import genai

from gemini_ocr import kiem_tra_co_api_key_gemini, tai_cau_hinh_gemini

_bge_model = None


def lay_nha_cung_cap_embedding():
    tai_cau_hinh_gemini()
    provider = str(os.getenv("EMBEDDING_PROVIDER", "gemini")).strip().lower()
    if provider == "":
        provider = "gemini"
    return provider


def tao_vector_gemini(van_ban):
    if kiem_tra_co_api_key_gemini() == False:
        raise RuntimeError("Chưa cấu hình GEMINI_API_KEY để tạo vector Embedding.")

    api_key, _ = tai_cau_hinh_gemini()
    embed_model = str(os.getenv("GEMINI_EMBEDDING_MODEL", "gemini-embedding-001")).strip()
    if embed_model == "":
        embed_model = "gemini-embedding-001"

    client = genai.Client(api_key=api_key)
    short_text = str(van_ban).strip()
    if len(short_text) > 8000:
        short_text = short_text[:8000]

    last_error = None
    for attempt in range(3):
        try:
            response = client.models.embed_content(
                model=embed_model,
                contents=short_text
            )
            if response is not None and response.embeddings is not None and len(response.embeddings) > 0:
                values = response.embeddings[0].values
                if values is not None and len(values) > 0:
                    return list(values)
            last_error = RuntimeError("Gemini Embedding trả về vector rỗng.")
        except Exception as err:
            last_error = err
            if attempt < 2:
                time.sleep(3 * (attempt + 1))

    raise RuntimeError("Lỗi tạo vector Gemini Embedding: " + str(last_error))


def tao_vector_bge_m3(van_ban):
    global _bge_model

    if _bge_model is None:
        from sentence_transformers import SentenceTransformer
        _bge_model = SentenceTransformer("BAAI/bge-m3")

    vector = _bge_model.encode(str(van_ban), normalize_embeddings=True)
    return vector.tolist()


def tao_vector_van_ban(van_ban):
    provider = lay_nha_cung_cap_embedding()

    if provider == "bge-m3":
        return tao_vector_bge_m3(van_ban)

    return tao_vector_gemini(van_ban)


def tao_danh_sach_vector_van_ban(danh_sach_chuoi):
    if danh_sach_chuoi is None or len(danh_sach_chuoi) == 0:
        return []

    provider = lay_nha_cung_cap_embedding()
    if provider == "bge-m3":
        ket_qua = []
        for chuoi in danh_sach_chuoi:
            ket_qua.append(tao_vector_bge_m3(chuoi))
        return ket_qua

    if kiem_tra_co_api_key_gemini() == False:
        return []

    api_key, _ = tai_cau_hinh_gemini()
    embed_model = str(os.getenv("GEMINI_EMBEDDING_MODEL", "gemini-embedding-001")).strip()
    if embed_model == "":
        embed_model = "gemini-embedding-001"

    client = genai.Client(api_key=api_key)
    last_error = None

    for attempt in range(3):
        try:
            response = client.models.embed_content(
                model=embed_model,
                contents=danh_sach_chuoi
            )
            if response is not None and response.embeddings is not None:
                ket_qua = []
                for emb in response.embeddings:
                    ket_qua.append(list(emb.values))
                return ket_qua
            last_error = RuntimeError("Gemini Embedding batch trả về rỗng.")
        except Exception as err:
            last_error = err
            if attempt < 2:
                time.sleep(2 * (attempt + 1))

    raise RuntimeError("Lỗi tạo danh sách vector Embedding: " + str(last_error))


def tinh_cosine_similarity(vector_a, vector_b):
    if vector_a is None or vector_b is None:
        return 0.0

    length_a = len(vector_a)
    length_b = len(vector_b)

    if length_a == 0 or length_a != length_b:
        return 0.0

    dot_product = 0.0
    sum_sq_a = 0.0
    sum_sq_b = 0.0

    for i in range(length_a):
        a_val = float(vector_a[i])
        b_val = float(vector_b[i])
        dot_product = dot_product + (a_val * b_val)
        sum_sq_a = sum_sq_a + (a_val * a_val)
        sum_sq_b = sum_sq_b + (b_val * b_val)

    norm_a = math.sqrt(sum_sq_a)
    norm_b = math.sqrt(sum_sq_b)

    if norm_a == 0.0 or norm_b == 0.0:
        return 0.0

    cosine = dot_product / (norm_a * norm_b)
    return cosine


def tinh_diem_ngu_nghia(cv_text, jd_text):
    clean_cv = str(cv_text).strip()
    clean_jd = str(jd_text).strip()

    if len(clean_cv) == 0 or len(clean_jd) == 0:
        return 0.0, 0.0

    vector_cv = tao_vector_van_ban(clean_cv)
    vector_jd = tao_vector_van_ban(clean_jd)
    raw_cosine = tinh_cosine_similarity(vector_cv, vector_jd)

    if raw_cosine < 0.0:
        clamped = 0.0
    elif raw_cosine > 1.0:
        clamped = 1.0
    else:
        clamped = raw_cosine

    semantic_score = round(clamped * 100.0, 2)
    return semantic_score, round(raw_cosine, 4)
