#!/usr/bin/env python3
"""Generate professional PDF + DOCX from location_rollout_qa_results.json"""

from __future__ import annotations

import json
from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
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
IN_JSON = ROOT / "tools" / "location_rollout_qa_results.json"
OUT_PDF = Path(r"c:\Users\mdmoa\Downloads\DTE Location Rollout QA Report - 5Four - 2026-11-26.pdf")
OUT_DOCX = Path(r"c:\Users\mdmoa\Downloads\DTE Location Rollout QA Report - 5Four - 2026-11-26.docx")

NAVY = colors.HexColor("#1F4E79")
NAVY_LIGHT = colors.HexColor("#D6E3F0")
ROW_ALT = colors.HexColor("#F5F8FB")
BORDER = colors.HexColor("#C5D0DC")
TEXT = colors.HexColor("#222222")
MUTED = colors.HexColor("#595959")
PASS_GREEN = colors.HexColor("#1B7A3D")
PARTIAL_AMBER = colors.HexColor("#9A6B00")
FAIL_RED = colors.HexColor("#B42318")


def load():
    return json.loads(IN_JSON.read_text(encoding="utf-8"))


def build_styles():
    styles = getSampleStyleSheet()
    styles.add(ParagraphStyle(name="CoverTitle", fontName="Helvetica-Bold", fontSize=16, leading=20, textColor=NAVY, spaceAfter=6))
    styles.add(ParagraphStyle(name="CoverSub", fontName="Helvetica-Oblique", fontSize=10, leading=13, textColor=MUTED, spaceAfter=12))
    styles.add(ParagraphStyle(name="Section", fontName="Helvetica-Bold", fontSize=11, leading=14, textColor=NAVY, spaceBefore=12, spaceAfter=6))
    styles.add(ParagraphStyle(name="Body", fontName="Helvetica", fontSize=9, leading=12, textColor=TEXT, spaceAfter=6))
    styles.add(ParagraphStyle(name="Cell", fontName="Helvetica", fontSize=7, leading=9, textColor=TEXT))
    styles.add(ParagraphStyle(name="CellBold", fontName="Helvetica-Bold", fontSize=7, leading=9, textColor=TEXT))
    styles.add(ParagraphStyle(name="HeadCell", fontName="Helvetica-Bold", fontSize=7, leading=9, textColor=colors.white))
    styles.add(ParagraphStyle(name="Pass", fontName="Helvetica-Bold", fontSize=7, leading=9, textColor=PASS_GREEN))
    styles.add(ParagraphStyle(name="Partial", fontName="Helvetica-Bold", fontSize=7, leading=9, textColor=PARTIAL_AMBER))
    styles.add(ParagraphStyle(name="Fail", fontName="Helvetica-Bold", fontSize=7, leading=9, textColor=FAIL_RED))
    styles.add(ParagraphStyle(name="FooterNote", fontName="Helvetica-Oblique", fontSize=8, leading=10, textColor=MUTED, spaceBefore=10))
    return styles


def result_para(styles, value: str):
    v = (value or "").strip()
    if v == "Pass":
        return Paragraph("Pass", styles["Pass"])
    if v == "Partial":
        return Paragraph("Partial", styles["Partial"])
    if v == "Fail":
        return Paragraph("Fail", styles["Fail"])
    if v in ("Pending", "N/A"):
        return Paragraph(v, styles["Partial"])
    return Paragraph(v or "—", styles["Cell"])


def table_style(n_rows: int):
    cmds = [
        ("BACKGROUND", (0, 0), (-1, 0), NAVY),
        ("TEXTCOLOR", (0, 0), (-1, 0), colors.white),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("GRID", (0, 0), (-1, -1), 0.4, BORDER),
        ("LEFTPADDING", (0, 0), (-1, -1), 4),
        ("RIGHTPADDING", (0, 0), (-1, -1), 4),
        ("TOPPADDING", (0, 0), (-1, -1), 3),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 3),
    ]
    for i in range(1, n_rows):
        if i % 2 == 0:
            cmds.append(("BACKGROUND", (0, i), (-1, i), ROW_ALT))
    return TableStyle(cmds)


def make_pdf(data: dict):
    styles = build_styles()
    doc = SimpleDocTemplate(
        str(OUT_PDF),
        pagesize=letter,
        leftMargin=0.55 * inch,
        rightMargin=0.55 * inch,
        topMargin=0.55 * inch,
        bottomMargin=0.55 * inch,
    )
    story = []
    story.append(Paragraph("DTE Location Rollout QA Report", styles["CoverTitle"]))
    story.append(
        Paragraph(
            "5Four Digital · Staging structural matrix (Corey Albuquerque pilot benchmark) · 26 Nov 2026",
            styles["CoverSub"],
        )
    )
    story.append(HRFlowable(width="100%", thickness=1, color=NAVY, spaceAfter=8))

    story.append(Paragraph("1. Executive summary", styles["Section"]))
    story.append(
        Paragraph(
            f"Staging base: <b>{data.get('base')}</b><br/>"
            f"Locations tested: <b>{data.get('total')}</b> &nbsp;|&nbsp; "
            f"Pass: <b>{data.get('pass')}</b> &nbsp;|&nbsp; "
            f"Partial: <b>{data.get('partial')}</b> &nbsp;|&nbsp; "
            f"Fail: <b>{data.get('fail')}</b><br/>"
            f"Method: {data.get('method', 'Automated QA')}<br/>"
            f"Generated (UTC): {data.get('generated_at', '')}",
            styles["Body"],
        )
    )
    story.append(
        Paragraph(
            "<b>Scope note:</b> This rollout run applies the same front-end checks from Corey’s "
            "Albuquerque pilot matrix (form placements present, pages load, phone vs approved number, "
            "SMS consent copy, Privacy / SMS Terms links, package-details path). "
            "<b>Live form submissions were intentionally not fired</b> across all locations to avoid "
            "flooding Vendasta / ServiceMinder with hundreds of test leads. Albuquerque remains the "
            "CRM-verified pilot (Corey confirmed 25 Nov 2026). Live receipt matching for remaining "
            "locations should proceed in agreed batches.",
            styles["Body"],
        )
    )

    story.append(Paragraph("2. Benchmark used (Corey’s matrix)", styles["Section"]))
    bench = [
        [Paragraph("Check", styles["HeadCell"]), Paragraph("Pass if", styles["HeadCell"])],
        [
            Paragraph("Assessment / contact forms", styles["CellBold"]),
            Paragraph("Distinct local placements load with form present (Home, Free Assessment, Contact, Pricing).", styles["Cell"]),
        ],
        [
            Paragraph("Package Details path", styles["CellBold"]),
            Paragraph("Package Details reachable; known pattern `/package-details` → 404 with `/pricing` OK counts as Pass (ABQ pilot).", styles["Cell"]),
        ],
        [
            Paragraph("SMS controls", styles["CellBold"]),
            Paragraph("SMS consent copy present on form pages.", styles["Cell"]),
        ],
        [
            Paragraph("Phone", styles["CellBold"]),
            Paragraph("Published tel: link matches approved CallRail / import number.", styles["Cell"]),
        ],
        [
            Paragraph("Privacy / SMS Terms", styles["CellBold"]),
            Paragraph("Privacy Policy link present; Text Messaging Terms available on privacy page.", styles["Cell"]),
        ],
        [
            Paragraph("Chat", styles["CellBold"]),
            Paragraph("Widget often async-injected — marked Partial/Pending unless snippet detected in HTML.", styles["Cell"]),
        ],
        [
            Paragraph("Live CRM (out of scope this run)", styles["CellBold"]),
            Paragraph("Vendasta record + ServiceMinder receipt — requires live submit + Corey confirmation per location.", styles["Cell"]),
        ],
    ]
    t = Table(bench, colWidths=[1.7 * inch, 5.5 * inch])
    t.setStyle(table_style(len(bench)))
    story.append(t)

    story.append(Paragraph("3. Results summary by location", styles["Section"]))
    header = [
        Paragraph("#", styles["HeadCell"]),
        Paragraph("Location", styles["HeadCell"]),
        Paragraph("Slug", styles["HeadCell"]),
        Paragraph("Overall", styles["HeadCell"]),
        Paragraph("Home", styles["HeadCell"]),
        Paragraph("FA", styles["HeadCell"]),
        Paragraph("Contact", styles["HeadCell"]),
        Paragraph("Pricing", styles["HeadCell"]),
        Paragraph("Phone", styles["HeadCell"]),
        Paragraph("SMS", styles["HeadCell"]),
        Paragraph("Privacy", styles["HeadCell"]),
    ]
    rows = [header]
    for i, r in enumerate(data.get("results") or [], 1):
        c = r.get("checks") or {}
        rows.append(
            [
                Paragraph(str(i), styles["Cell"]),
                Paragraph(r.get("name", ""), styles["Cell"]),
                Paragraph(r.get("slug", ""), styles["Cell"]),
                result_para(styles, r.get("overall", "")),
                result_para(styles, c.get("home_form", "")),
                result_para(styles, c.get("free_assessment", "")),
                result_para(styles, c.get("contact_form", "")),
                result_para(styles, c.get("pricing_footer_or_modal", "")),
                result_para(styles, c.get("phone_link", "")),
                result_para(styles, c.get("sms_controls_present", "")),
                result_para(styles, c.get("privacy_link", "")),
            ]
        )
    # split into chunks for page flow
    chunk = 28
    for start in range(0, len(rows) - 1, chunk):
        part = [rows[0]] + rows[1 + start : 1 + start + chunk]
        tbl = Table(
            part,
            colWidths=[
                0.28 * inch,
                1.35 * inch,
                0.95 * inch,
                0.55 * inch,
                0.45 * inch,
                0.4 * inch,
                0.55 * inch,
                0.5 * inch,
                0.5 * inch,
                0.4 * inch,
                0.55 * inch,
            ],
        )
        tbl.setStyle(table_style(len(part)))
        story.append(KeepTogether([tbl, Spacer(1, 6)]))

    # Issues
    story.append(Paragraph("4. Issues & notes requiring attention", styles["Section"]))
    issues = []
    for r in data.get("results") or []:
        if r.get("overall") in ("Fail", "Partial"):
            issues.append(r)
        else:
            c = r.get("checks") or {}
            if c.get("phone_link") == "Fail" or c.get("sms_controls_present") == "Fail":
                issues.append(r)
    if not issues:
        story.append(Paragraph("No hard fails beyond expected package-details path note / chat Pending.", styles["Body"]))
    else:
        ih = [
            Paragraph("Location", styles["HeadCell"]),
            Paragraph("Overall", styles["HeadCell"]),
            Paragraph("Notes", styles["HeadCell"]),
        ]
        irows = [ih]
        for r in issues:
            note = (r.get("notes") or "")[:220]
            irows.append(
                [
                    Paragraph(f"{r.get('name')} ({r.get('slug')})", styles["Cell"]),
                    result_para(styles, r.get("overall", "")),
                    Paragraph(note.replace(";", " ·"), styles["Cell"]),
                ]
            )
        it = Table(irows, colWidths=[1.8 * inch, 0.6 * inch, 4.8 * inch])
        it.setStyle(table_style(len(irows)))
        story.append(it)

    story.append(Paragraph("5. Recommended next steps", styles["Section"]))
    story.append(
        Paragraph(
            "1. Review Fail / Partial rows in Section 4 and fix phone mismatches or missing pages first.<br/>"
            "2. Agree a live-submit batch size with Corey (e.g. 5–10 locations) using "
            "“DTE WEBSITE TEST — no follow-up needed” and unique test emails.<br/>"
            "3. Corey confirms Vendasta + ServiceMinder receipts per batch, then expand.<br/>"
            "4. Chat open/send + mobile nav remain live spot-checks (async widgets).",
            styles["Body"],
        )
    )
    story.append(
        Paragraph(
            "Prepared for Corey Purcella / John D Saunders · Dog Training Elite staging rollout · 5Four Digital",
            styles["FooterNote"],
        )
    )

    def footer(canvas, doc_):
        canvas.saveState()
        canvas.setFont("Helvetica", 8)
        canvas.setFillColor(MUTED)
        canvas.drawString(0.55 * inch, 0.35 * inch, "DTE Location Rollout QA · 5Four · Confidential")
        canvas.drawRightString(letter[0] - 0.55 * inch, 0.35 * inch, f"Page {doc_.page}")
        canvas.restoreState()

    doc.build(story, onFirstPage=footer, onLaterPages=footer)
    print("PDF:", OUT_PDF)


def set_cell_shading(cell, hex_color):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), hex_color)
    shd.set(qn("w:val"), "clear")
    tcPr.append(shd)


def make_docx(data: dict):
    doc = Document()
    for section in doc.sections:
        section.top_margin = Inches(0.7)
        section.bottom_margin = Inches(0.7)
        section.left_margin = Inches(0.7)
        section.right_margin = Inches(0.7)

    title = doc.add_heading("DTE Location Rollout QA Report", level=1)
    title.runs[0].font.color.rgb = RGBColor(0x1F, 0x4E, 0x79)
    p = doc.add_paragraph(
        "5Four Digital · Staging structural matrix (Corey Albuquerque pilot benchmark) · 26 Nov 2026"
    )
    p.runs[0].italic = True

    doc.add_heading("Executive summary", level=2)
    doc.add_paragraph(
        f"Base: {data.get('base')} | Locations: {data.get('total')} | "
        f"Pass: {data.get('pass')} | Partial: {data.get('partial')} | Fail: {data.get('fail')}"
    )
    doc.add_paragraph(data.get("scope", ""))

    doc.add_heading("Results by location", level=2)
    table = doc.add_table(rows=1, cols=8)
    table.style = "Table Grid"
    headers = ["#", "Location", "Slug", "Overall", "Home", "FA", "Contact", "Phone"]
    for i, h in enumerate(headers):
        cell = table.rows[0].cells[i]
        cell.text = h
        set_cell_shading(cell, "1F4E79")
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
            c.get("contact_form", ""),
            c.get("phone_link", ""),
        ]
        for j, v in enumerate(vals):
            row[j].text = v
            for para in row[j].paragraphs:
                for run in para.runs:
                    run.font.size = Pt(8)

    doc.add_heading("Next steps", level=2)
    doc.add_paragraph(
        "Fix Fail/Partial items, then run live form submits in small batches for Corey Vendasta/ServiceMinder confirmation."
    )
    doc.save(str(OUT_DOCX))
    print("DOCX:", OUT_DOCX)


def main():
    if not IN_JSON.exists():
        raise SystemExit(f"Missing results: {IN_JSON}")
    data = load()
    if not data.get("results"):
        raise SystemExit("No results in JSON yet")
    make_pdf(data)
    make_docx(data)


if __name__ == "__main__":
    main()
