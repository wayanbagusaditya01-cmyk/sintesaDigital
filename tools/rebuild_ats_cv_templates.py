from pathlib import Path
import re

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.style import WD_STYLE_TYPE
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Mm, Pt


ROOT = Path(__file__).resolve().parents[1]
SOURCE_DIR = ROOT / "resources" / "documents" / "cv-templates"
OUTPUT_DIR = SOURCE_DIR / ".ats-rebuilt"


def clean_text(value: str) -> str:
    value = value.replace("�", " - ").replace("\u2013", " - ").replace("\u2014", " - ").replace("|", ",")
    value = re.sub(r"\s+", " ", value).strip()
    return re.sub(r"\s*,\s*", ", ", value)


def is_section_heading(value: str) -> bool:
    letters = re.sub(r"[^A-Za-zÀ-ÿ]", "", value)
    return bool(letters) and value == value.upper() and len(letters) >= 4 and len(value) <= 70 and "[" not in value


def set_font(style, name: str, size: float, bold: bool = False, italic: bool = False) -> None:
    style.font.name = name
    style._element.rPr.rFonts.set(qn("w:eastAsia"), name)
    style.font.size = Pt(size)
    style.font.bold = bold
    style.font.italic = italic


def add_bottom_border(paragraph, color: str = "202124", size: str = "8") -> None:
    p_pr = paragraph._p.get_or_add_pPr()
    borders = p_pr.find(qn("w:pBdr"))
    if borders is None:
        borders = OxmlElement("w:pBdr")
        p_pr.append(borders)
    bottom = OxmlElement("w:bottom")
    bottom.set(qn("w:val"), "single")
    bottom.set(qn("w:sz"), size)
    bottom.set(qn("w:space"), "4")
    bottom.set(qn("w:color"), color)
    borders.append(bottom)


def set_keep_with_next(paragraph) -> None:
    paragraph.paragraph_format.keep_with_next = True


def add_labelled_body(document, text: str, bullet: bool = False) -> None:
    style_name = "List Bullet" if bullet else "CV Body"
    paragraph = document.add_paragraph(style=style_name)
    paragraph.paragraph_format.space_before = Pt(0)
    paragraph.paragraph_format.space_after = Pt(4)
    paragraph.paragraph_format.line_spacing = 1.05
    if ":" in text and not text.startswith("["):
        label, body = text.split(":", 1)
        paragraph.add_run(label.strip() + ": ").bold = True
        paragraph.add_run(body.strip())
    else:
        paragraph.add_run(text)


def build_document(source_path: Path, output_path: Path) -> None:
    source = Document(source_path)
    content = [clean_text(paragraph.text) for paragraph in source.paragraphs]
    content = [text for text in content if text]
    if len(content) < 4:
        raise ValueError(f"Isi dokumen terlalu pendek: {source_path.name}")

    document = Document()
    section = document.sections[0]
    section.page_width = Mm(210)
    section.page_height = Mm(297)
    section.top_margin = Mm(16)
    section.bottom_margin = Mm(16)
    section.left_margin = Mm(18)
    section.right_margin = Mm(18)
    section.header_distance = Mm(8)
    section.footer_distance = Mm(8)

    styles = document.styles
    set_font(styles["Normal"], "Arial", 10.5)
    set_font(styles["List Bullet"], "Arial", 10.5)

    for name, size, bold, italic in (
        ("CV Name", 18, True, False),
        ("CV Subtitle", 11.5, True, False),
        ("CV Contact", 9.5, False, False),
        ("CV Body", 10.5, False, False),
        ("CV Section", 11.5, True, False),
    ):
        if name in styles:
            style = styles[name]
        else:
            style = styles.add_style(name, WD_STYLE_TYPE.PARAGRAPH)
        set_font(style, "Arial", size, bold, italic)

    name = document.add_paragraph(style="CV Name")
    name.alignment = WD_ALIGN_PARAGRAPH.CENTER
    name.paragraph_format.space_after = Pt(1)
    name.add_run(content[0])

    subtitle = document.add_paragraph(style="CV Subtitle")
    subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
    subtitle.paragraph_format.space_after = Pt(2)
    subtitle.add_run(content[1])

    contact = document.add_paragraph(style="CV Contact")
    contact.alignment = WD_ALIGN_PARAGRAPH.CENTER
    contact.paragraph_format.space_after = Pt(11)
    contact.add_run(content[2])

    current_section = ""
    for text in content[3:]:
        if is_section_heading(text):
            heading = document.add_paragraph(style="CV Section")
            heading.paragraph_format.space_before = Pt(8)
            heading.paragraph_format.space_after = Pt(5)
            heading.add_run(text)
            add_bottom_border(heading)
            set_keep_with_next(heading)
            current_section = text
            continue

        bullet = any(keyword in current_section for keyword in ("PROYEK", "KEGIATAN", "PRAKTIK", "SOROTAN", "KEMAMPUAN"))
        add_labelled_body(document, text, bullet=bullet)

    footer = section.footer.paragraphs[0]
    footer.alignment = WD_ALIGN_PARAGRAPH.CENTER
    footer.paragraph_format.space_before = Pt(4)
    footer.paragraph_format.space_after = Pt(0)
    footer.add_run("Curriculum Vitae PKL").font.size = Pt(8)

    document.core_properties.title = f"Template CV PKL ATS - {source_path.stem}"
    document.core_properties.subject = "Template CV Praktik Kerja Lapangan yang ramah ATS"
    document.core_properties.author = "Sintesa Digital"
    document.save(output_path)


def main() -> None:
    OUTPUT_DIR.mkdir(exist_ok=True)
    source_paths = sorted(SOURCE_DIR.glob("template-cv-*.docx"))
    if len(source_paths) != 9:
        raise RuntimeError(f"Ditemukan {len(source_paths)} template aktif, seharusnya 9")
    for source_path in source_paths:
        build_document(source_path, OUTPUT_DIR / source_path.name)
    print(f"Generated {len(source_paths)} ATS-friendly CV templates in {OUTPUT_DIR}")


if __name__ == "__main__":
    main()
