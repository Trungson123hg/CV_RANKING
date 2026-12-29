import os
import tempfile

os.environ["FLAGS_use_mkldnn"] = "0"
os.environ["PADDLE_PDX_DISABLE_MODEL_SOURCE_CHECK"] = "True"

from PIL import Image
from gemini_ocr import kiem_tra_co_api_key_gemini, doc_chu_tu_anh_gemini

_ocr_engine = None


def lay_bo_doc_ocr():
    global _ocr_engine

    if _ocr_engine is not None:
        return _ocr_engine

    try:
        from paddleocr import PaddleOCR
    except ImportError:
        raise RuntimeError("Chưa cài đặt thư viện PaddleOCR trong môi trường Python.")

    cpu_count = os.cpu_count()
    if cpu_count is None or cpu_count < 2:
        cpu_count = 4

    _ocr_engine = PaddleOCR(
        lang="vi",
        enable_mkldnn=False,
        cpu_threads=cpu_count,
        text_det_limit_side_len=960,
        use_doc_orientation_classify=False,
        use_doc_unwarping=False,
        use_textline_orientation=False
    )
    return _ocr_engine


def thu_nho_anh_neu_qua_lon(image_path, max_side):
    img = Image.open(image_path)
    width, height = img.size
    largest_side = width

    if height > largest_side:
        largest_side = height

    if largest_side <= max_side:
        img.close()
        return image_path, False

    scale = max_side / float(largest_side)
    new_width = int(width * scale)
    new_height = int(height * scale)

    resized_img = img.resize((new_width, new_height))
    temp_file = tempfile.NamedTemporaryFile(delete=False, suffix=".png")
    temp_path = temp_file.name
    temp_file.close()

    resized_img.save(temp_path)
    img.close()
    resized_img.close()
    return temp_path, True


def sap_xep_dong_ocr_theo_vi_tri(items):
    sorted_items = list(items)
    total = len(sorted_items)

    for i in range(total):
        for j in range(i + 1, total):
            y_i = sorted_items[i]["y0"]
            x_i = sorted_items[i]["x0"]
            y_j = sorted_items[j]["y0"]
            x_j = sorted_items[j]["x0"]

            should_swap = False
            if y_j < y_i - 10:
                should_swap = True
            elif abs(y_j - y_i) <= 10 and x_j < x_i:
                should_swap = True

            if should_swap == True:
                temp = sorted_items[i]
                sorted_items[i] = sorted_items[j]
                sorted_items[j] = temp

    return sorted_items


def sap_xep_dong_ocr_theo_cot(rec_texts, rec_boxes, image_width):
    items = []
    total = len(rec_texts)

    for i in range(total):
        clean_text = str(rec_texts[i]).strip()
        if len(clean_text) == 0:
            continue

        if rec_boxes is not None and i < len(rec_boxes):
            box = rec_boxes[i]
            x0 = float(box[0])
            y0 = float(box[1])
            x1 = float(box[2])
        else:
            x0 = 0.0
            y0 = float(i * 20)
            x1 = float(image_width)

        items.append({
            "text": clean_text,
            "x0": x0,
            "y0": y0,
            "x1": x1
        })

    if len(items) <= 2:
        lines = []
        for item in items:
            lines.append(item["text"])
        return lines

    mid_x = float(image_width) / 2.0
    left_items = []
    right_items = []
    full_items = []

    for item in items:
        if item["x1"] <= mid_x + 30:
            left_items.append(item)
        elif item["x0"] >= mid_x - 30:
            right_items.append(item)
        else:
            full_items.append(item)

    is_two_column = len(left_items) >= 3 and len(right_items) >= 3

    if is_two_column == False:
        ordered = sap_xep_dong_ocr_theo_vi_tri(items)
    else:
        sorted_left = sap_xep_dong_ocr_theo_vi_tri(left_items)
        sorted_right = sap_xep_dong_ocr_theo_vi_tri(right_items)
        sorted_full = sap_xep_dong_ocr_theo_vi_tri(full_items)

        first_col_y = sorted_left[0]["y0"]
        if sorted_right[0]["y0"] < first_col_y:
            first_col_y = sorted_right[0]["y0"]

        top_full = []
        bottom_full = []
        for item in sorted_full:
            if item["y0"] < first_col_y:
                top_full.append(item)
            else:
                bottom_full.append(item)

        ordered = []
        for item in top_full:
            ordered.append(item)
        for item in sorted_left:
            ordered.append(item)
        for item in sorted_right:
            ordered.append(item)
        for item in bottom_full:
            ordered.append(item)

    lines = []
    for item in ordered:
        lines.append(item["text"])

    return lines


def doc_chu_tu_anh_paddle(image_path):
    ocr_engine = lay_bo_doc_ocr()
    process_path, is_temp = thu_nho_anh_neu_qua_lon(image_path, 1200)

    img = Image.open(process_path)
    image_width = img.size[0]
    img.close()

    try:
        ocr_result = ocr_engine.predict(process_path)
    finally:
        if is_temp == True and os.path.exists(process_path) == True:
            os.remove(process_path)

    lines = []

    has_result = ocr_result is not None and len(ocr_result) > 0
    if has_result == False:
        return ""

    for page in ocr_result:
        has_page = page is not None
        if has_page == True:
            rec_texts = page.get("rec_texts", [])
            rec_boxes = page.get("rec_boxes", None)
            if rec_texts is not None and len(rec_texts) > 0:
                ordered_lines = sap_xep_dong_ocr_theo_cot(rec_texts, rec_boxes, image_width)
                for line in ordered_lines:
                    lines.append(line)

    raw_text = "\n".join(lines)
    return raw_text


def doc_chu_tu_anh(image_path):
    if kiem_tra_co_api_key_gemini() == False:
        raise RuntimeError("Chưa cấu hình GEMINI_API_KEY trong file ai-service/.env.")

    gemini_text = doc_chu_tu_anh_gemini(image_path)
    return gemini_text
