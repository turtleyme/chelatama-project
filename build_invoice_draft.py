from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.section import WD_SECTION
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

OUT = "Invoice_By_Request_Draft.docx"

BLUE = "087CB7"
DARK = "20313D"
LIGHT = "EAF5FA"
PALE = "F4F7F9"
GREEN = "207A52"
ORANGE = "B76118"
GRAY = "687782"


def set_cell_shading(cell, fill):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = tcPr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tcPr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_cell_margins(cell, top=90, start=120, bottom=90, end=120):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    tcMar = tcPr.first_child_found_in("w:tcMar")
    if tcMar is None:
        tcMar = OxmlElement("w:tcMar")
        tcPr.append(tcMar)
    for m, v in (("top", top), ("start", start), ("bottom", bottom), ("end", end)):
        node = tcMar.find(qn(f"w:{m}"))
        if node is None:
            node = OxmlElement(f"w:{m}")
            tcMar.append(node)
        node.set(qn("w:w"), str(v))
        node.set(qn("w:type"), "dxa")


def set_cell_border(cell, **kwargs):
    tcPr = cell._tc.get_or_add_tcPr()
    borders = tcPr.first_child_found_in("w:tcBorders")
    if borders is None:
        borders = OxmlElement("w:tcBorders")
        tcPr.append(borders)
    for edge in ("top", "start", "bottom", "end", "insideH", "insideV"):
        if edge not in kwargs:
            continue
        tag = f"w:{edge}"
        element = borders.find(qn(tag))
        if element is None:
            element = OxmlElement(tag)
            borders.append(element)
        for key, value in kwargs[edge].items():
            element.set(qn(f"w:{key}"), str(value))


def set_table_geometry(table, widths_dxa, indent=120):
    table.autofit = False
    tblPr = table._tbl.tblPr
    tblW = tblPr.find(qn("w:tblW"))
    if tblW is None:
        tblW = OxmlElement("w:tblW")
        tblPr.append(tblW)
    tblW.set(qn("w:w"), str(sum(widths_dxa)))
    tblW.set(qn("w:type"), "dxa")
    tblInd = tblPr.find(qn("w:tblInd"))
    if tblInd is None:
        tblInd = OxmlElement("w:tblInd")
        tblPr.append(tblInd)
    tblInd.set(qn("w:w"), str(indent))
    tblInd.set(qn("w:type"), "dxa")
    grid = table._tbl.tblGrid
    for child in list(grid):
        grid.remove(child)
    for width in widths_dxa:
        col = OxmlElement("w:gridCol")
        col.set(qn("w:w"), str(width))
        grid.append(col)
    for row in table.rows:
        for i, cell in enumerate(row.cells):
            tcW = cell._tc.get_or_add_tcPr().find(qn("w:tcW"))
            if tcW is None:
                tcW = OxmlElement("w:tcW")
                cell._tc.get_or_add_tcPr().append(tcW)
            tcW.set(qn("w:w"), str(widths_dxa[i]))
            tcW.set(qn("w:type"), "dxa")


def font(run, size=10, bold=False, color=DARK, italic=False, name="Arial"):
    run.font.name = name
    run._element.get_or_add_rPr().rFonts.set(qn("w:ascii"), name)
    run._element.get_or_add_rPr().rFonts.set(qn("w:hAnsi"), name)
    run.font.size = Pt(size)
    run.bold = bold
    run.italic = italic
    run.font.color.rgb = RGBColor.from_string(color)


def add_text(p, text, **kwargs):
    r = p.add_run(text)
    font(r, **kwargs)
    return r


def format_para(p, before=0, after=0, line=1.0, align=None):
    p.paragraph_format.space_before = Pt(before)
    p.paragraph_format.space_after = Pt(after)
    p.paragraph_format.line_spacing = line
    if align is not None:
        p.alignment = align


doc = Document()
sec = doc.sections[0]
sec.page_width = Inches(8.27)
sec.page_height = Inches(11.69)
sec.top_margin = Inches(0.52)
sec.bottom_margin = Inches(0.58)
sec.left_margin = Inches(0.66)
sec.right_margin = Inches(0.66)
sec.header_distance = Inches(0.25)
sec.footer_distance = Inches(0.3)

styles = doc.styles
normal = styles["Normal"]
normal.font.name = "Arial"
normal._element.rPr.rFonts.set(qn("w:ascii"), "Arial")
normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Arial")
normal.font.size = Pt(10)
normal.font.color.rgb = RGBColor.from_string(DARK)
normal.paragraph_format.space_after = Pt(0)
normal.paragraph_format.line_spacing = 1.0

# Branded masthead (customer-pack inspired, adjusted to match the supplied invoice).
head = doc.add_table(rows=1, cols=2)
set_table_geometry(head, [1350, 8000], indent=0)
head.style = "Table Grid"
for c in head.rows[0].cells:
    set_cell_border(c, top={"val": "nil"}, bottom={"val": "nil"}, start={"val": "nil"}, end={"val": "nil"})
    set_cell_margins(c, top=30, bottom=30, start=30, end=30)

logo = head.cell(0, 0)
logo.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
p = logo.paragraphs[0]
format_para(p, align=WD_ALIGN_PARAGRAPH.CENTER)
add_text(p, "CT", size=23, bold=True, color="D9272E")
add_text(p, "\nPERKASA", size=7, bold=True, color=BLUE)

brand = head.cell(0, 1)
p = brand.paragraphs[0]
format_para(p, align=WD_ALIGN_PARAGRAPH.CENTER)
add_text(p, "PT. Chela Tama Perkasa", size=21, bold=True, italic=True, color="E32119")
p = brand.add_paragraph()
format_para(p, align=WD_ALIGN_PARAGRAPH.CENTER)
add_text(p, "PRODUK KACA - ALUMINIUM - ACP", size=11, bold=True, color=BLUE)
p = brand.add_paragraph()
format_para(p, align=WD_ALIGN_PARAGRAPH.CENTER)
add_text(p, "Jl. Raya Parung No. 20 Bojongsari Lama, Kec. Bojongsari, Kota Depok", size=8.5, color=BLUE)
p = brand.add_paragraph()
format_para(p, align=WD_ALIGN_PARAGRAPH.CENTER)
add_text(p, "Phone: 0819-5859-5500; 0812-1224-9345; 081-2882-3993 | E-mail: chelatamaperkasa@gmail.com", size=7.7, color=BLUE)

rule = doc.add_paragraph()
format_para(rule, after=9)
pPr = rule._p.get_or_add_pPr()
pBdr = OxmlElement("w:pBdr")
bottom = OxmlElement("w:bottom")
bottom.set(qn("w:val"), "single")
bottom.set(qn("w:sz"), "18")
bottom.set(qn("w:space"), "1")
bottom.set(qn("w:color"), BLUE)
pBdr.append(bottom)
pPr.append(pBdr)

title = doc.add_paragraph()
format_para(title, after=3, align=WD_ALIGN_PARAGRAPH.CENTER)
add_text(title, "INVOICE PEMBAYARAN", size=16, bold=True, color=DARK)
sub = doc.add_paragraph()
format_para(sub, after=10, align=WD_ALIGN_PARAGRAPH.CENTER)
add_text(sub, "DRAF - BY REQUEST", size=8.5, bold=True, color=ORANGE)

meta = doc.add_table(rows=4, cols=2)
set_table_geometry(meta, [5100, 4250], indent=0)
for row in meta.rows:
    for c in row.cells:
        set_cell_border(c, top={"val": "nil"}, bottom={"val": "nil"}, start={"val": "nil"}, end={"val": "nil"})
        set_cell_margins(c, top=35, bottom=35, start=25, end=25)

left_lines = [
    ("Kepada Yth.", False),
    ("PT. SETYA KULINER MANDIRI", True),
    ("Dengan hormat,", False),
    ("Bersama ini kami sampaikan rincian pembayaran:", False),
]
right_lines = [
    ("Depok, 23 Februari 2026", False),
    ("No. Referensi: 281/CT/Proy/II/2026", True),
    ("Pekerjaan: Shower Screen", False),
    ("Status: Pembayaran sebagian", False),
]
for i in range(4):
    p = meta.cell(i, 0).paragraphs[0]
    format_para(p)
    add_text(p, left_lines[i][0], size=9, bold=left_lines[i][1])
    p = meta.cell(i, 1).paragraphs[0]
    format_para(p, align=WD_ALIGN_PARAGRAPH.RIGHT)
    add_text(p, right_lines[i][0], size=9, bold=right_lines[i][1])

cap = doc.add_paragraph()
format_para(cap, before=10, after=5)
add_text(cap, "RINCIAN TAGIHAN DAN PEMBAYARAN", size=9, bold=True, color=BLUE)

table = doc.add_table(rows=1, cols=5)
set_table_geometry(table, [650, 3300, 1800, 1800, 1800], indent=0)
hdr = ["No.", "Deskripsi", "Nilai Tagihan (Rp)", "Sudah Dibayar (Rp)", "Sisa (Rp)"]
for i, text in enumerate(hdr):
    c = table.rows[0].cells[i]
    set_cell_shading(c, BLUE)
    set_cell_margins(c, top=110, bottom=110, start=100, end=100)
    c.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
    p = c.paragraphs[0]
    format_para(p, align=WD_ALIGN_PARAGRAPH.CENTER)
    add_text(p, text, size=8.2, bold=True, color="FFFFFF")

rows = [
    ["1", "Pekerjaan Shower Screen", "7.854.850", "5.816.850", "2.038.000"],
    ["", "TOTAL", "7.854.850", "5.816.850", "2.038.000"],
]
for ridx, values in enumerate(rows):
    cells = table.add_row().cells
    for i, value in enumerate(values):
        c = cells[i]
        set_cell_margins(c, top=115, bottom=115, start=110, end=110)
        c.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
        if ridx == 1:
            set_cell_shading(c, LIGHT)
        p = c.paragraphs[0]
        align = WD_ALIGN_PARAGRAPH.LEFT if i == 1 else (WD_ALIGN_PARAGRAPH.CENTER if i == 0 else WD_ALIGN_PARAGRAPH.RIGHT)
        format_para(p, align=align)
        color = DARK
        if ridx == 1 and i == 3:
            color = GREEN
        if ridx == 1 and i == 4:
            color = ORANGE
        add_text(p, value, size=9, bold=(ridx == 1), color=color)
set_table_geometry(table, [650, 3300, 1800, 1800, 1800], indent=0)

note = doc.add_paragraph()
format_para(note, before=6, after=10)
add_text(note, "Terbilang sisa pembayaran: Dua juta tiga puluh delapan ribu rupiah.", size=8.5, italic=True, color=GRAY)

summary = doc.add_table(rows=3, cols=2)
set_table_geometry(summary, [6650, 2700], indent=0)
summary_data = [
    ("Total nilai pekerjaan", "Rp7.854.850"),
    ("Pembayaran telah diterima", "Rp5.816.850"),
    ("SISA PEMBAYARAN", "Rp2.038.000"),
]
for i, (label, value) in enumerate(summary_data):
    for c in summary.rows[i].cells:
        set_cell_margins(c, top=90, bottom=90, start=120, end=120)
        set_cell_border(c, top={"val": "single", "sz": "4", "color": "CBD5DC"}, bottom={"val": "single", "sz": "4", "color": "CBD5DC"}, start={"val": "single", "sz": "4", "color": "CBD5DC"}, end={"val": "single", "sz": "4", "color": "CBD5DC"})
        if i == 2:
            set_cell_shading(c, "FFF0E2")
    p = summary.cell(i, 0).paragraphs[0]
    format_para(p)
    add_text(p, label, size=9, bold=(i == 2))
    p = summary.cell(i, 1).paragraphs[0]
    format_para(p, align=WD_ALIGN_PARAGRAPH.RIGHT)
    add_text(p, value, size=9.5, bold=True, color=(ORANGE if i == 2 else (GREEN if i == 1 else DARK)))

pay = doc.add_paragraph()
format_para(pay, before=12, after=4)
add_text(pay, "PEMBAYARAN VIA TRANSFER", size=9, bold=True, color=BLUE)

bank = doc.add_table(rows=3, cols=2)
set_table_geometry(bank, [1800, 7550], indent=0)
bank_data = [
    ("Nama", "PT. Chelatama Perkasa"),
    ("Account No.", "8801580009"),
    ("Bank", "BCA Cab. Pd. Cabe Mutiara"),
]
for i, (label, value) in enumerate(bank_data):
    for c in bank.rows[i].cells:
        set_cell_border(c, top={"val": "nil"}, bottom={"val": "nil"}, start={"val": "nil"}, end={"val": "nil"})
        set_cell_margins(c, top=25, bottom=25, start=25, end=25)
    p = bank.cell(i, 0).paragraphs[0]
    format_para(p)
    add_text(p, label, size=9, bold=True)
    p = bank.cell(i, 1).paragraphs[0]
    format_para(p)
    add_text(p, f": {value}", size=9, bold=(i == 1))

closing = doc.add_paragraph()
format_para(closing, before=12, after=0)
add_text(closing, "Hormat kami,", size=8.5)
sig = doc.add_paragraph()
format_para(sig, before=25, after=0)
add_text(sig, "Faisal Hawa", size=9, bold=True)
role = doc.add_paragraph()
format_para(role)
add_text(role, "PT. Chela Tama Perkasa", size=8, color=GRAY)

footer = sec.footer
p = footer.paragraphs[0]
format_para(p, align=WD_ALIGN_PARAGRAPH.CENTER)
add_text(p, "Invoice ini merupakan draf awal dan dapat disesuaikan setelah konfirmasi data pembayaran.", size=7.5, italic=True, color=GRAY)

doc.core_properties.title = "Invoice By Request - Draft"
doc.core_properties.subject = "Rincian tagihan, pembayaran, dan sisa pembayaran"
doc.core_properties.author = "PT. Chela Tama Perkasa"
doc.save(OUT)
print(OUT)
