from extract_text import extract_text_from_pdf

pdf_path = "cv-test/English/karan_resume.pdf"

pdf_file = open(pdf_path, "rb")
file_bytes = pdf_file.read()
pdf_file.close()

raw_text = extract_text_from_pdf(file_bytes)
char_count = len(raw_text)
need_ocr = char_count < 50

print("Số ký tự:", char_count)
print("Cần OCR ko:", need_ocr)
print("---Nội dung---")
print(raw_text)


#python test_read_pdf.py