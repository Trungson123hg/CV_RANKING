# CHƯA BIẾT LÀM GÌ
# @app.post("/api/analyze-cv")
# async def analyze_cv(file: UploadFile = File(...)):
#     file_bytes = await file.read()
#     raw_text = extract_text_from_pdf(file_bytes)
#     char_count = len(raw_text)
#     need_ocr = char_count < 50

#     result = {
#         "filename": file.filename,
#         "char_count": char_count,
#         "need_ocr": need_ocr,
#         "raw_text": raw_text
#     }
#     return result