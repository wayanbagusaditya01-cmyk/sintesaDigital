from pathlib import Path
from zipfile import ZipFile

from docx import Document


directory = Path("resources/documents/cv-templates")
files = sorted(directory.glob("template-cv-*.docx"))
assert len(files) == 9, len(files)

for path in files:
    with ZipFile(path) as archive:
        assert "[Content_Types].xml" in archive.namelist()
    document = Document(path)
    assert not document.tables, path.name
    assert len(document.paragraphs) >= 10, path.name
    assert all("\ufffd" not in paragraph.text for paragraph in document.paragraphs), path.name
    assert sum(paragraph.style.name == "CV Section" for paragraph in document.paragraphs) >= 3, path.name
    assert document.sections[0].page_width == 7560310, path.name
    preview = Path("public/images/cv-templates") / f"{path.stem.removeprefix('template-cv-')}.png"
    assert preview.read_bytes().startswith(b"\x89PNG\r\n\x1a\n"), preview.name

print(f"Validated {len(files)} ATS CV DOCX files and matching PNG previews")
