#!/usr/bin/env python3
"""Generate PDF/DOCX from admin_locations_qa_results.json"""

from __future__ import annotations

import json
from pathlib import Path

from docx import Document
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor
from reportlab.lib import colors
from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.lib.units import inch
from reportlab.platypus import (
    HRFlowable,
    KeepTogether,
    Paragraph,
    SimpleDocTemplate,
    Spacer,
    Table,
    TableStyle,
)

ROOT = Path(__file__).resolve().parents[1]
IN_JSON = ROOT / "tools" / "admin_locations_qa_results.json"
OUT_PDF = Path(r"c:\Users\mdmoa\Downloads\DTE Admin Locations QA Report - 5Four - 2026-11-26.pdf")
OUT_DOCX = Path(r"c:\Users\mdmoa\Downloads\DTE Admin Locations QA Report - 5Four - 2026-11-26.docx")

NAVY = colors.HexColor("#1F4E79")
ROW_ALT = colors.HexColor("#F5F8FB")
BORDER = colors.HexColor("#C5D0DC")
TEXT = colors.HexColor("#222222")
MUTED = colors.HexColor("#595959")
PASS_GREEN = colors.HexColor("#1B7A3D")
PARTIAL_AMBER = colors.HexColor("#9A6B00")
FAIL_RED = colors.HexColor("#B42318")


def styles():
    s = getSampleStyleSheet()
    s.add(ParagraphStyle(name="CoverTitle", fontName="Helvetica-Bold", fontSize=15, leading=19, textColor=NAVY, spaceAfter=4))
    s.add(ParagraphStyle(name="CoverSub", fontName="Helvetica-Oblique", fontSize=9.5, leading=12, textColor=MUTED, spaceAfter=10))
    s.add(ParagraphStyle(name="Section", fontName="Helvetica-Bold", fontSize=11, leading=14, textColor=NAVY, spaceBefore=10, spaceAfter=5))
    s.add(ParagraphStyle(name="Body", fontName="Helvetica", fontSize=8.5, leading=11, textColor=TEXT, spaceAfter=5))
    s.add(ParagraphStyle(name="Cell", fontName="Helvetica", fontSize=6.5, leading=8.5, textColor=TEXT))
    s.add(ParagraphStyle(name="CellBold", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=TEXT))
    s.add(ParagraphStyle(name="HeadCell", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=colors.white))
    s.add(ParagraphStyle(name="Pass", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=PASS_GREEN))
    s.add(ParagraphStyle(name="Partial", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=PARTIAL_AMBER))
    s.add(ParagraphStyle(name="Fail", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=FAIL_RED))
    s.add(ParagraphStyle(name="FooterNote", fontName="Helvetica-Oblique", fontSize=7.5, leading=9, textColor=MUTED, spaceBefore=8))
    return s


def res(styles_, v):
    v = (v or "").strip()
    if v == "Pass":
        return Paragraph("Pass", styles_["Pass"])
    if v in ("Partial", "Pending", "N/A"):
        key = "Partial"
        return Paragraph(v, styles_[key])
    if v == "Fail":
        return Paragraph("Fail", styles_["Fail"])
    return Paragraph(v or "—", styles_["Cell"])


def tstyle(n):
    cmds = [
        ("BACKGROUND", (0, 0), (-1, 0), NAVY),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("GRID", (0, 0), (-1, -1), 0.35, BORDER),
        ("LEFTPADDING", (0, 0), (-1, -1), 3),
        ("RIGHTPADDING", (0, 0), (-1, -1), 3),
        ("TOPPADDING", (0, 0), (-1, -1), 2),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 2),
    ]
    for i in range(1, n):
        if i % 2 == 0:
            cmds.append(("BACKGROUND", (0, i), (-1, i), ROW_ALT))
    return TableStyle(cmds)


def set_shading(cell, hex_color):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), hex_color)
    shd.set(qn("w:val"), "clear")
    tcPr.append(shd)


def make_pdf(data):
    st = styles()
    doc = SimpleDocTemplate(
        str(OUT_PDF),
        pagesize=letter,
        leftMargin=0.5 * inch,
        rightMargin=0.5 * inch,
        topMargin=0.5 * inch,
        bottomMargin=0.5 * inch,
    )
    story = []
    story.append(Paragraph("DTE Admin Locations QA Report", st["CoverTitle"]))
    story.append(
        Paragraph(
            "5Four Digital · Staging locations from admin export only · 26 Nov 2026",
            st["CoverSub"],
        )
    )
    story.append(HRFlowable(width="100%", thickness=1, color=NAVY, spaceAfter=6))

    story.append(Paragraph("1. Executive summary", st["Section"]))
    story.append(
        Paragraph(
            f"Base: <b>{data.get('base')}</b><br/>"
            f"Source: admin staging location export<br/>"
            f"Locations tested: <b>{data.get('total')}</b> &nbsp;|&nbsp; "
            f"Pass: <b>{data.get('pass')}</b> &nbsp;|&nbsp; "
            f"Partial: <b>{data.get('partial')}</b> &nbsp;|&nbsp; "
            f"Fail: <b>{data.get('fail')}</b><br/>"
            f"Generated (UTC): {data.get('generated_at','')}",
            st["Body"],
        )
    )
    story.append(
        Paragraph(
            "<b>Scope:</b> Only locations present in the staging admin export. "
            "Checks: Home / Free Assessment / Contact / Pricing form presence, package-details path, "
            "Privacy link, SMS/chat presence. "
            "<b>Phone:</b> Direct pages must match admin phone. Shared-territory / alias hubs marked "
            "<b>N/A</b> (Call Us opens location picker — not a phone mismatch). "
            "Live form → Vendasta/ServiceMinder submits were not fired.",
            st["Body"],
        )
    )

    story.append(Paragraph("2. Results by admin location", st["Section"]))
    header = [
        Paragraph("#", st["HeadCell"]),
        Paragraph("Location", st["HeadCell"]),
        Paragraph("Slug", st["HeadCell"]),
        Paragraph("Overall", st["HeadCell"]),
        Paragraph("Home", st["HeadCell"]),
        Paragraph("FA", st["HeadCell"]),
        Paragraph("Contact", st["HeadCell"]),
        Paragraph("Pricing", st["HeadCell"]),
        Paragraph("Phone", st["HeadCell"]),
        Paragraph("Admin phone", st["HeadCell"]),
    ]
    rows = [header]
    for i, r in enumerate(data.get("results") or [], 1):
        c = r.get("checks") or {}
        rows.append(
            [
                Paragraph(str(i), st["Cell"]),
                Paragraph((r.get("name") or "")[:42], st["Cell"]),
                Paragraph(r.get("slug") or "", st["Cell"]),
                res(st, r.get("overall")),
                res(st, c.get("home_form")),
                res(st, c.get("free_assessment")),
                res(st, c.get("contact_form")),
                res(st, c.get("pricing")),
                res(st, c.get("phone_link")),
                Paragraph(r.get("admin_phone") or "—", st["Cell"]),
            ]
        )

    widths = [0.25 * inch, 1.55 * inch, 0.85 * inch, 0.5 * inch, 0.42 * inch, 0.38 * inch, 0.5 * inch, 0.48 * inch, 0.48 * inch, 0.85 * inch]
    chunk = 30
    for start in range(0, len(rows) - 1, chunk):
        part = [rows[0]] + rows[1 + start : 1 + start + chunk]
        tbl = Table(part, colWidths=widths)
        tbl.setStyle(tstyle(len(part)))
        story.append(KeepTogether([tbl, Spacer(1, 5)]))

    story.append(Paragraph("3. Issues requiring attention", st["Section"]))
    issues = [r for r in (data.get("results") or []) if r.get("overall") in ("Fail", "Partial")]
    if not issues:
        story.append(Paragraph("No Fail/Partial rows.", st["Body"]))
    else:
        ih = [
            Paragraph("Location", st["HeadCell"]),
            Paragraph("Overall", st["HeadCell"]),
            Paragraph("Notes", st["HeadCell"]),
        ]
        irows = [ih]
        for r in issues:
            irows.append(
                [
                    Paragraph(f"{r.get('name')} ({r.get('slug')})", st["Cell"]),
                    res(st, r.get("overall")),
                    Paragraph((r.get("notes") or "")[:240].replace(";", " ·"), st["Cell"]),
                ]
            )
        it = Table(irows, colWidths=[1.9 * inch, 0.55 * inch, 4.8 * inch])
        it.setStyle(tstyle(len(irows)))
        story.append(it)

    story.append(Paragraph("4. Next steps", st["Section"]))
    story.append(
        Paragraph(
            "1. Fix any Fail/Partial page-load or form issues listed above.<br/>"
            "2. Shared-territory phone N/A rows are expected — no admin phone change needed.<br/>"
            "3. Run live form submit batches for Corey Vendasta/ServiceMinder confirmation.",
            st["Body"],
        )
    )
    story.append(
        Paragraph(
            "Prepared for Corey / John · Dog Training Elite staging · 5Four Digital",
            st["FooterNote"],
        )
    )

    def footer(canvas, doc_):
        canvas.saveState()
        canvas.setFont("Helvetica", 7.5)
        canvas.setFillColor(MUTED)
        canvas.drawString(0.5 * inch, 0.32 * inch, "DTE Admin Locations QA · 5Four · Confidential")
        canvas.drawRightString(letter[0] - 0.5 * inch, 0.32 * inch, f"Page {doc_.page}")
        canvas.restoreState()

    doc.build(story, onFirstPage=footer, onLaterPages=footer)
    print("PDF:", OUT_PDF)


def make_docx(data):
    doc = Document()
    for section in doc.sections:
        section.top_margin = Inches(0.65)
        section.bottom_margin = Inches(0.65)
        section.left_margin = Inches(0.65)
        section.right_margin = Inches(0.65)
    h = doc.add_heading("DTE Admin Locations QA Report", level=1)
    h.runs[0].font.color.rgb = RGBColor(0x1F, 0x4E, 0x79)
    p = doc.add_paragraph(
        f"Staging admin locations only · Pass {data.get('pass')} / Partial {data.get('partial')} / Fail {data.get('fail')} · Total {data.get('total')}"
    )
    p.runs[0].italic = True
    doc.add_paragraph(data.get("scope", ""))

    table = doc.add_table(rows=1, cols=8)
    table.style = "Table Grid"
    headers = ["#", "Location", "Slug", "Overall", "Home", "FA", "Phone", "Admin phone"]
    for i, htxt in enumerate(headers):
        cell = table.rows[0].cells[i]
        cell.text = htxt
        set_shading(cell, "1F4E79")
        for run in cell.paragraphs[0].runs:
            run.font.bold = True
            run.font.color.rgb = RGBColor(255, 255, 255)
            run.font.size = Pt(8)
    for i, r in enumerate(data.get("results") or [], 1):
        c = r.get("checks") or {}
        row = table.add_row().cells
        vals = [
            str(i),
            r.get("name", ""),
            r.get("slug", ""),
            r.get("overall", ""),
            c.get("home_form", ""),
            c.get("free_assessment", ""),
            c.get("phone_link", ""),
            r.get("admin_phone", ""),
        ]
        for j, v in enumerate(vals):
            row[j].text = v
            for para in row[j].paragraphs:
                for run in para.runs:
                    run.font.size = Pt(7)
    doc.save(str(OUT_DOCX))
    print("DOCX:", OUT_DOCX)


def main():
    if not IN_JSON.exists():
        raise SystemExit(f"Missing {IN_JSON}")
    data = json.loads(IN_JSON.read_text(encoding="utf-8"))
    if not data.get("results"):
        raise SystemExit("No results yet")
    make_pdf(data)
    make_docx(data)


if __name__ == "__main__":
    main()
