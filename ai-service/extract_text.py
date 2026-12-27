import os
import pymupdf


def sort_block_list_by_position(block_list):
    sorted_list = list(block_list)
    total = len(sorted_list)

    for i in range(total):
        for j in range(i + 1, total):
            y_i = round(sorted_list[i][1], 1)
            x_i = round(sorted_list[i][0], 1)
            y_j = round(sorted_list[j][1], 1)
            x_j = round(sorted_list[j][0], 1)

            should_swap = False
            if y_j < y_i - 5:
                should_swap = True
            elif abs(y_j - y_i) <= 5 and x_j < x_i:
                should_swap = True

            if should_swap == True:
                temp = sorted_list[i]
                sorted_list[i] = sorted_list[j]
                sorted_list[j] = temp

    return sorted_list


def sort_blocks_by_columns(blocks, page_width):
    text_blocks = []

    for block in blocks:
        block_text = str(block[4]).strip()
        is_text_block = block[6] == 0
        has_content = len(block_text) > 0

        if is_text_block == True and has_content == True:
            text_blocks.append(block)

    if len(text_blocks) <= 1:
        return text_blocks

    mid_x = page_width / 2.0
    left_blocks = []
    right_blocks = []
    full_width_blocks = []

    for block in text_blocks:
        x0 = block[0]
        x1 = block[2]

        if x1 <= mid_x + 20:
            left_blocks.append(block)
        elif x0 >= mid_x - 20:
            right_blocks.append(block)
        else:
            full_width_blocks.append(block)

    is_two_column = len(left_blocks) >= 2 and len(right_blocks) >= 2

    if is_two_column == False:
        return sort_block_list_by_position(text_blocks)

    sorted_left = sort_block_list_by_position(left_blocks)
    sorted_right = sort_block_list_by_position(right_blocks)
    sorted_full = sort_block_list_by_position(full_width_blocks)

    first_col_y = sorted_left[0][1]
    if sorted_right[0][1] < first_col_y:
        first_col_y = sorted_right[0][1]

    top_full = []
    bottom_full = []

    for block in sorted_full:
        if block[1] < first_col_y:
            top_full.append(block)
        else:
            bottom_full.append(block)

    ordered_blocks = []
    for block in top_full:
        ordered_blocks.append(block)
    for block in sorted_left:
        ordered_blocks.append(block)
    for block in sorted_right:
        ordered_blocks.append(block)
    for block in bottom_full:
        ordered_blocks.append(block)

    return ordered_blocks


def extract_page_text(page):
    blocks = page.get_text("blocks")
    page_width = page.rect.width
    ordered_blocks = sort_blocks_by_columns(blocks, page_width)

    lines = []
    for block in ordered_blocks:
        block_text = str(block[4]).strip()
        if len(block_text) > 0:
            lines.append(block_text)

    page_text = "\n".join(lines)
    return page_text


def extract_text_from_pdf(file_bytes):
    pdf_document = pymupdf.open(stream=file_bytes, filetype="pdf")

    if pdf_document.needs_pass == True:
        pdf_document.close()
        raise ValueError("File PDF được bảo vệ bằng mật khẩu, không thể đọc.")

    all_pages_text = []

    for page in pdf_document:
        page_text = extract_page_text(page)
        has_page_text = len(page_text) > 0
        if has_page_text == True:
            all_pages_text.append(page_text)

    pdf_document.close()
    raw_text = "\n\n".join(all_pages_text).strip()
    return raw_text


def render_pdf_pages_to_images(file_bytes, output_folder):
    pdf_document = pymupdf.open(stream=file_bytes, filetype="pdf")

    if pdf_document.needs_pass == True:
        pdf_document.close()
        raise ValueError("File PDF được bảo vệ bằng mật khẩu, không thể đọc.")

    image_paths = []
    page_index = 1

    for page in pdf_document:
        pixmap = page.get_pixmap(dpi=200)
        image_name = "page_" + str(page_index) + ".png"
        image_path = os.path.join(output_folder, image_name)
        pixmap.save(image_path)
        image_paths.append(image_path)
        page_index = page_index + 1

    pdf_document.close()
    return image_paths
