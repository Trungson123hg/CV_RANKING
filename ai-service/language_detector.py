from langdetect import DetectorFactory, LangDetectException, detect

DetectorFactory.seed = 0


def co_dau_tieng_viet(text):
    vietnamese_chars = "ăâđêôơưáàảãạấầẩẫậắằẳẵặéèẻẽẹếềểễệíìỉĩịóòỏõọốồổỗộớờởỡợúùủũụứừửữựýỳỷỹỵ"
    lower_text = text.lower()
    count = 0

    for ch in lower_text:
        if ch in vietnamese_chars:
            count = count + 1
            if count >= 5:
                return True

    return False


def nhan_dien_ngon_ngu_cv(raw_text):
    clean_text = str(raw_text).strip()

    if len(clean_text) < 20:
        return "unknown"

    if co_dau_tieng_viet(clean_text) == True:
        return "vi"

    try:
        detected_code = detect(clean_text)
    except LangDetectException:
        return "unknown"

    if detected_code == "vi":
        return "vi"

    if detected_code == "en":
        return "en"

    return detected_code
