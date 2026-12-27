import os
import tempfile

os.environ["FLAGS_use_mkldnn"] = "0"
os.environ["PADDLE_PDX_DISABLE_MODEL_SOURCE_CHECK"] = "True"

from PIL import Image

_ocr_engine = None


def get_ocr_engine():
    global _ocr_engine

    if _ocr_engine is not None:
        return _ocr_engine

    try:
        from paddleocr import PaddleOCR
    except ImportError:
        raise RuntimeError("Chưa cài đặt thư viện PaddleOCR trong môi trường Python.")

    _ocr_engine = PaddleOCR(
        lang="vi",
        enable_mkldnn=False,
        use_doc_orientation_classify=False,
        use_doc_unwarping=False,
        use_textline_orientation=False
    )
    return _ocr_engine


def resize_image_if_too_large(image_path, max_side):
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


def read_text_from_image(image_path):
    ocr_engine = get_ocr_engine()
    process_path, is_temp = resize_image_if_too_large(image_path, 1600)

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
            if rec_texts is not None:
                for text_item in rec_texts:
                    clean_text = str(text_item).strip()
                    if len(clean_text) > 0:
                        lines.append(clean_text)

    raw_text = "\n".join(lines)
    return raw_text
