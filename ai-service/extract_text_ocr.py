import os

os.environ["FLAGS_use_mkldnn"] = "0"

from PIL import Image, ImageEnhance
from paddleocr import PaddleOCR



def read_text_from_image(image_path):
    ocr_engine = PaddleOCR(
        lang="vi", #Model tiếng Việt đọc luôn tiếng Anh
        enable_mkldnn=False,
        use_doc_orientation_classify=False, #Bỏ qua nhận diện góc xoay của tài liệu
        use_doc_unwarping=False, #Ko cần chỉnh lại độ méo, cong
        use_textline_orientation=False #Bỏ qua phân loại góc xoay của chữ
    ) 
    ocr_result = ocr_engine.predict(image_path)
    lines = []

    has_result = ocr_result is not None and len(ocr_result) > 0 #KT AI nó có trả về gì ko?
    if has_result == False:
        return ""


    for page in ocr_result: #Duyệt từng ảnh trong pdf
        has_page = page is not None #KT ảnh có chữ ko?
        if has_page == True:
            rec_texts = page.get("rec_texts", []) #Lấy mảng chữ ra, ko có mảng chữ thì trả về mảng rỗng
            if rec_texts is not None:
                for text_item in rec_texts: #Xét từng phần tử chữ trong mảng
                    clean_text = str(text_item).strip()
                    if len(clean_text) > 0:
                        lines.append(clean_text)


    raw_text = "\n".join(lines) #Mỗi dòng cái nhau \n
    return raw_text