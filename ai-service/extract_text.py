import pymupdf
from fastapi import FastAPI, File, UploadFile

app = FastAPI()


def extract_page_text(page): #Lấy nội dung trên 1 trang pdf
    blocks = page.get_text("blocks") 
    #Chia nội dung thành các khối, chiều dọc tính theo mức dãn dòng theo cỡ chữ
    #Chiều ngang tính theo khoảng cách các chữ
    
    #[0] đến [3]: Tọa độ 4 góc của khối (x0, y0, x1, y1)
    #[4]: Nội dung bên trong khối (text_or_info)
    # [5]: Số thứ tự của khối (block_no)B
    # [6]: Loại khối = 0 là chữ, = 1 là ảnh (block_type)



    lines = []

    for block in blocks:
        block_text = block[4].strip() #Lấy nội dung bên trong khối
        is_text_block = block[6] == 0 #Check khối đó có phải khối chữ ko
        has_content = len(block_text) > 0 #Check khối đó có nội dung ko?

        if is_text_block == True and has_content == True:
            lines.append(block_text)

    page_text = "\n".join(lines) #Mỗi dòng cách nhau \n
    return page_text


def extract_text_from_pdf(file_bytes): #Lấy full nội dung trên file pdf
    pdf_document = pymupdf.open(stream=file_bytes, filetype="pdf") #Mở file pdf trực tiếp từ trong RAM
    all_pages_text = []

    for page in pdf_document:
        page_text = extract_page_text(page) #Lấy nội dung trên 1 trang pdf
        has_page_text = len(page_text) > 0 #Check trang đó có chữ ko
        if has_page_text == True:
            all_pages_text.append(page_text)

    pdf_document.close()
    raw_text = "\n\n".join(all_pages_text).strip() #Mỗi trang cách nhau /n/n
    return raw_text
