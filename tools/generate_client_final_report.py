#!/usr/bin/env python3
"""Client-ready DTE staging rollout QA report (PDF + DOCX)."""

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
    ListFlowable,
    ListItem,
    Paragraph,
    SimpleDocTemplate,
    Spacer,
    Table,
    TableStyle,
)

ROOT = Path(__file__).resolve().parents[1]
IN_JSON = ROOT / "tools" / "admin_locations_qa_results.json"
OUT_PDF = Path(r"c:\Users\mdmoa\Downloads\DTE Staging Location Rollout QA Report - 5Four - 2026-11-26.pdf")
OUT_DOCX = Path(r"c:\Users\mdmoa\Downloads\DTE Staging Location Rollout QA Report - 5Four - 2026-11-26.docx")

NAVY = colors.HexColor("#1F4E79")
ROW_ALT = colors.HexColor("#F5F8FB")
BORDER = colors.HexColor("#C5D0DC")
TEXT = colors.HexColor("#222222")
MUTED = colors.HexColor("#595959")
PASS_GREEN = colors.HexColor("#1B7A3D")
PARTIAL_AMBER = colors.HexColor("#9A6B00")
FAIL_RED = colors.HexColor("#B42318")


def build_styles():
    s = getSampleStyleSheet()
    s.add(ParagraphStyle(name="CoverTitle", fontName="Helvetica-Bold", fontSize=16, leading=20, textColor=NAVY, spaceAfter=4))
    s.add(ParagraphStyle(name="CoverSub", fontName="Helvetica-Oblique", fontSize=10, leading=13, textColor=MUTED, spaceAfter=10))
    s.add(ParagraphStyle(name="Section", fontName="Helvetica-Bold", fontSize=11, leading=14, textColor=NAVY, spaceBefore=12, spaceAfter=6))
    s.add(ParagraphStyle(name="Body", fontName="Helvetica", fontSize=9, leading=12, textColor=TEXT, spaceAfter=6))
    s.add(ParagraphStyle(name="Cell", fontName="Helvetica", fontSize=6.5, leading=8.5, textColor=TEXT))
    s.add(ParagraphStyle(name="CellBold", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=TEXT))
    s.add(ParagraphStyle(name="HeadCell", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=colors.white))
    s.add(ParagraphStyle(name="Pass", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=PASS_GREEN))
    s.add(ParagraphStyle(name="Partial", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=PARTIAL_AMBER))
    s.add(ParagraphStyle(name="Fail", fontName="Helvetica-Bold", fontSize=6.5, leading=8.5, textColor=FAIL_RED))
    s.add(ParagraphStyle(name="FooterNote", fontName="Helvetica-Oblique", fontSize=8, leading=10, textColor=MUTED, spaceBefore=10))
    return s


def res(st, v):
    v = (v or "").strip()
    if v == "Pass":
        return Paragraph("Pass", st["Pass"])
    if v in ("Partial", "Pending", "N/A"):
        return Paragraph(v, st["Partial"])
    if v == "Fail":
        return Paragraph("Fail", st["Fail"])
    return Paragraph(v or "—", st["Cell"])


def tstyle(n):
    cmds = [
        ("BACKGROUND", (0, 0), (-1, 0), NAVY),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("GRID", (0, 0), (-1, -1), 0.35, BORDER),
        ("LEFTPADDING", (0, 0), (-1, -1), 3),
        ("RIGHTPADDING", (0, 0), (-1, -1), 3),
        ("TOPPADDING", (0, 0), (-1, -1), 2.5),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 2.5),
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
    st = build_styles()
    doc = SimpleDocTemplate(
        str(OUT_PDF),
        pagesize=letter,
        leftMargin=0.55 * inch,
        rightMargin=0.55 * inch,
        topMargin=0.55 * inch,
        bottomMargin=0.55 * inch,
    )
    story = []
    story.append(Paragraph("DTE Staging Location Rollout QA Report", st["CoverTitle"]))
    story.append(
        Paragraph(
            "5Four Digital · Expansion beyond Albuquerque pilot · 26 November 2026",
            st["CoverSub"],
        )
    )
    story.append(HRFlowable(width="100%", thickness=1.2, color=NAVY, spaceAfter=8))

    # 1 metadata
    story.append(Paragraph("1. Report metadata", st["Section"]))
    meta = [
        [Paragraph("Field", st["HeadCell"]), Paragraph("Detail", st["HeadCell"])],
        [Paragraph("Prepared by", st["CellBold"]), Paragraph("5Four Digital (MD)", st["Cell"])],
        [Paragraph("Prepared for", st["CellBold"]), Paragraph("Corey Purcella / John D Saunders / DTE", st["Cell"])],
        [Paragraph("Benchmark", st["CellBold"]), Paragraph("Corey’s DTE Website Test Matrix (Albuquerque pilot, Nov 24–25)", st["Cell"])],
        [Paragraph("Environment", st["CellBold"]), Paragraph("Staging — https://dogtrainings.wpenginepowered.com", st["Cell"])],
        [Paragraph("Location source", st["CellBold"]), Paragraph("Staging admin Locations export (108 studios)", st["Cell"])],
        [Paragraph("Test date", st["CellBold"]), Paragraph("26 November 2026", st["Cell"])],
        [
            Paragraph("Overall status", st["CellBold"]),
            Paragraph(
                f"<b>Pass {data.get('pass')}</b> / Partial {data.get('partial')} / Fail {data.get('fail')} "
                f"(of {data.get('total')} admin locations)",
                st["Cell"],
            ),
        ],
        [
            Paragraph("CRM / receipts", st["CellBold"]),
            Paragraph(
                "Front-end matrix complete. Live Vendasta + ServiceMinder receipt matching to proceed in batches with Corey "
                "(same process as Albuquerque pilot confirmation).",
                st["Cell"],
            ),
        ],
    ]
    mt = Table(meta, colWidths=[1.5 * inch, 5.7 * inch])
    mt.setStyle(tstyle(len(meta)))
    story.append(mt)

    # 2 scope
    story.append(Paragraph("2. Scope & method", st["Section"]))
    story.append(
        Paragraph(
            "This rollout applies the Albuquerque pilot benchmark across <b>every location present in staging admin</b> "
            "(not the wider marketing URL list). For each studio we verified:",
            st["Body"],
        )
    )
    story.append(
        ListFlowable(
            [
                ListItem(Paragraph("Home, Free Assessment (/get-started), Contact, and Pricing pages load", st["Body"]), leftIndent=12),
                ListItem(Paragraph("Assessment / lead form presence on those placements", st["Body"]), leftIndent=12),
                ListItem(Paragraph("Package Details path note (/package-details vs /pricing)", st["Body"]), leftIndent=12),
                ListItem(Paragraph("Phone link vs admin approved number (or N/A on shared-territory hubs)", st["Body"]), leftIndent=12),
                ListItem(Paragraph("Privacy Policy link presence; SMS consent / Terms availability", st["Body"]), leftIndent=12),
            ],
            bulletType="bullet",
            start="•",
        )
    )
    story.append(
        Paragraph(
            "<b>Intentionally not fired in this run:</b> live form submissions to Vendasta/ServiceMinder across all 108 "
            "locations (would create hundreds of live leads). Albuquerque remains the CRM-verified pilot "
            "(Corey confirmed 25 Nov 2026: “Everything looks correct… Let’s keep going!”).",
            st["Body"],
        )
    )

    # 3 benchmark
    story.append(Paragraph("3. Benchmark used (Corey’s matrix)", st["Section"]))
    bench = [
        [Paragraph("Check", st["HeadCell"]), Paragraph("Pass if", st["HeadCell"])],
        [
            Paragraph("Assessment / contact forms", st["CellBold"]),
            Paragraph("Distinct local placements load with form present (Home, Free Assessment, Contact, Pricing).", st["Cell"]),
        ],
        [
            Paragraph("Package Details path", st["CellBold"]),
            Paragraph("Package Details reachable; known pattern /package-details → 404 with /pricing OK (ABQ pilot).", st["Cell"]),
        ],
        [
            Paragraph("Phone", st["CellBold"]),
            Paragraph(
                "Direct locations: tel: link matches admin phone. Shared-territory hubs: Call Us opens location picker → N/A (by design).",
                st["Cell"],
            ),
        ],
        [
            Paragraph("SMS / Privacy", st["CellBold"]),
            Paragraph("SMS consent copy and/or Privacy / Text Messaging Terms links available.", st["Cell"]),
        ],
        [
            Paragraph("Chat", st["CellBold"]),
            Paragraph("Widget often async — marked Pending unless snippet detected; live inbox check remains batch follow-up.", st["Cell"]),
        ],
        [
            Paragraph("Live CRM", st["CellBold"]),
            Paragraph("Vendasta record + ServiceMinder receipt — requires live submit + Corey confirmation per batch.", st["Cell"]),
        ],
    ]
    bt = Table(bench, colWidths=[1.7 * inch, 5.5 * inch])
    bt.setStyle(tstyle(len(bench)))
    story.append(bt)

    # 4 summary
    story.append(Paragraph("4. Executive results", st["Section"]))
    summary_rows = [
        [Paragraph("Result", st["HeadCell"]), Paragraph("Count", st["HeadCell"]), Paragraph("Meaning", st["HeadCell"])],
        [
            Paragraph("Pass", st["Pass"]),
            Paragraph(str(data.get("pass")), st["Cell"]),
            Paragraph("Front-end matrix met for admin location (forms/pages/phone rule).", st["Cell"]),
        ],
        [
            Paragraph("Partial", st["Partial"]),
            Paragraph(str(data.get("partial")), st["Cell"]),
            Paragraph("Soft issue remaining (page or secondary check).", st["Cell"]),
        ],
        [
            Paragraph("Fail", st["Fail"]),
            Paragraph(str(data.get("fail")), st["Cell"]),
            Paragraph("Hard front-end failure after verification.", st["Cell"]),
        ],
    ]
    stbl = Table(summary_rows, colWidths=[1.0 * inch, 0.8 * inch, 5.4 * inch])
    stbl.setStyle(tstyle(len(summary_rows)))
    story.append(stbl)
    story.append(
        Paragraph(
            "<b>Verdict:</b> Staging admin locations are ready to continue rollout. "
            "Recommend starting live form-submit batches for Vendasta/ServiceMinder confirmation.",
            st["Body"],
        )
    )

    # 5 notes
    story.append(Paragraph("5. Issues / notes found", st["Section"]))
    notes_rows = [
        [Paragraph("Severity", st["HeadCell"]), Paragraph("Item", st["HeadCell"]), Paragraph("Detail", st["HeadCell"])],
        [
            Paragraph("Path note", st["CellBold"]),
            Paragraph("Package Details URL", st["Cell"]),
            Paragraph(
                "Many locations: /{slug}/package-details returns 404; nav “Package Details” correctly uses /{slug}/pricing "
                "(same as Albuquerque pilot).",
                st["Cell"],
            ),
        ],
        [
            Paragraph("Path note", st["CellBold"]),
            Paragraph("MA URL casing", st["Cell"]),
            Paragraph(
                "Fitchburg, Lowell, North Shore, Worcester: lowercase admin path (e.g. /fitchburg) redirects to homepage; "
                "Title-Case public URL (/Fitchburg, /Lowell, /North-Shore, /Worcester) serves the location correctly with "
                "matching admin phone. Recommend normalizing redirects or stored paths.",
                st["Cell"],
            ),
        ],
        [
            Paragraph("By design", st["CellBold"]),
            Paragraph("Shared territory phones", st["Cell"]),
            Paragraph(
                "Alias/hub locations (e.g. chicagoland→chicago, austintx→austin): Call Us opens shared territory picker. "
                "Phone marked N/A — not an admin phone mismatch.",
                st["Cell"],
            ),
        ],
        [
            Paragraph("Pending", st["CellBold"]),
            Paragraph("Live CRM receipts", st["Cell"]),
            Paragraph(
                "Front-end Pass does not replace per-location Vendasta + ServiceMinder receipt confirmation. "
                "Expand in batches using “DTE WEBSITE TEST — no follow-up needed”.",
                st["Cell"],
            ),
        ],
        [
            Paragraph("Pending", st["CellBold"]),
            Paragraph("Chat inbox / call forwarding", st["Cell"]),
            Paragraph(
                "Same gap as Albuquerque retest: chat UI / phone link verified where applicable; "
                "inbox delivery and live forwarding calls remain optional live checks.",
                st["Cell"],
            ),
        ],
    ]
    nt = Table(notes_rows, colWidths=[0.9 * inch, 1.4 * inch, 4.9 * inch])
    nt.setStyle(tstyle(len(notes_rows)))
    story.append(nt)

    # 6 full results
    story.append(Paragraph("6. Full results by admin location", st["Section"]))
    story.append(
        Paragraph(
            "Phone = Pass (matches admin), N/A (shared territory), or Fail. "
            "Home / FA / Contact / Pricing = form placement presence on staging.",
            st["Body"],
        )
    )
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
                Paragraph((r.get("name") or "")[:40], st["Cell"]),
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
    widths = [
        0.28 * inch,
        1.45 * inch,
        0.85 * inch,
        0.5 * inch,
        0.42 * inch,
        0.38 * inch,
        0.5 * inch,
        0.48 * inch,
        0.48 * inch,
        0.9 * inch,
    ]
    chunk = 28
    for start in range(0, len(rows) - 1, chunk):
        part = [rows[0]] + rows[1 + start : 1 + start + chunk]
        tbl = Table(part, colWidths=widths)
        tbl.setStyle(tstyle(len(part)))
        story.append(KeepTogether([tbl, Spacer(1, 5)]))

    # 7 next steps
    story.append(Paragraph("7. Recommended next steps", st["Section"]))
    next_rows = [
        [Paragraph("#", st["HeadCell"]), Paragraph("Action", st["HeadCell"]), Paragraph("Owner", st["HeadCell"])],
        [
            Paragraph("1", st["Cell"]),
            Paragraph(
                "Confirm this front-end rollout report; proceed with live form-submit batches (5–10 locations) using "
                "labeled test emails + “DTE WEBSITE TEST — no follow-up needed”.",
                st["Cell"],
            ),
            Paragraph("5Four + Corey", st["Cell"]),
        ],
        [
            Paragraph("2", st["Cell"]),
            Paragraph("Corey confirms Vendasta records + ServiceMinder receipts per batch.", st["Cell"]),
            Paragraph("Corey / DTE ops", st["Cell"]),
        ],
        [
            Paragraph("3", st["Cell"]),
            Paragraph(
                "Normalize MA path casing (lowercase /fitchburg etc. currently redirects home; Title-Case works).",
                st["Cell"],
            ),
            Paragraph("5Four", st["Cell"]),
        ],
        [
            Paragraph("4", st["Cell"]),
            Paragraph("Optional: chat inbox + call-forwarding spot checks per batch (same as ABQ).", st["Cell"]),
            Paragraph("5Four / DTE", st["Cell"]),
        ],
    ]
    nxt = Table(next_rows, colWidths=[0.35 * inch, 5.5 * inch, 1.35 * inch])
    nxt.setStyle(tstyle(len(next_rows)))
    story.append(nxt)

    story.append(
        Paragraph(
            "Prepared by 5Four Digital · 26 November 2026 · Staging only · Labeled test traffic — no follow-up needed",
            st["FooterNote"],
        )
    )

    def footer(canvas, doc_):
        canvas.saveState()
        canvas.setFont("Helvetica", 8)
        canvas.setFillColor(MUTED)
        canvas.drawString(0.55 * inch, 0.35 * inch, "DTE Staging Location Rollout QA · 5Four · Confidential")
        canvas.drawRightString(letter[0] - 0.55 * inch, 0.35 * inch, f"Page {doc_.page}")
        canvas.restoreState()

    doc.build(story, onFirstPage=footer, onLaterPages=footer)
    print("PDF:", OUT_PDF)


def make_docx(data):
    doc = Document()
    for section in doc.sections:
        section.top_margin = Inches(0.7)
        section.bottom_margin = Inches(0.7)
        section.left_margin = Inches(0.7)
        section.right_margin = Inches(0.7)

    title = doc.add_heading("DTE Staging Location Rollout QA Report", level=1)
    title.runs[0].font.color.rgb = RGBColor(0x1F, 0x4E, 0x79)
    sub = doc.add_paragraph(
        "5Four Digital · Expansion beyond Albuquerque pilot · 26 November 2026"
    )
    sub.runs[0].italic = True

    doc.add_heading("Executive summary", level=2)
    doc.add_paragraph(
        f"Staging admin locations tested: {data.get('total')}. "
        f"Pass: {data.get('pass')} · Partial: {data.get('partial')} · Fail: {data.get('fail')}."
    )
    doc.add_paragraph(
        "Benchmark: Corey’s Albuquerque pilot matrix. Front-end forms/pages/phone rules verified. "
        "Live Vendasta/ServiceMinder receipt matching to continue in batches with Corey."
    )
    doc.add_paragraph(
        "Notes: (1) /package-details often 404s; /pricing is correct. "
        "(2) MA Title-Case URLs required (/Fitchburg etc.); lowercase redirects home. "
        "(3) Shared-territory hubs phone = N/A by design."
    )

    doc.add_heading("Full results by admin location", level=2)
    table = doc.add_table(rows=1, cols=9)
    table.style = "Table Grid"
    headers = ["#", "Location", "Slug", "Overall", "Home", "FA", "Contact", "Phone", "Admin phone"]
    for i, h in enumerate(headers):
        cell = table.rows[0].cells[i]
        cell.text = h
        set_shading(cell, "1F4E79")
        for run in cell.paragraphs[0].runs:
            run.font.bold = True
            run.font.color.rgb = RGBColor(255, 255, 255)
            run.font.size = Pt(8)

    for i, r in enumerate(data.get("results") or [], 1):
        c = r.get("checks") or {}
        vals = [
            str(i),
            r.get("name", ""),
            r.get("slug", ""),
            r.get("overall", ""),
            c.get("home_form", ""),
            c.get("free_assessment", ""),
            c.get("contact_form", ""),
            c.get("phone_link", ""),
            r.get("admin_phone", ""),
        ]
        row = table.add_row().cells
        for j, v in enumerate(vals):
            row[j].text = v
            for para in row[j].paragraphs:
                for run in para.runs:
                    run.font.size = Pt(7)

    doc.add_heading("Next steps", level=2)
    doc.add_paragraph(
        "1) Live form-submit batches for Corey receipt confirmation. "
        "2) Fix MA lowercase path redirects. "
        "3) Optional chat/call-forwarding spot checks."
    )
    doc.add_paragraph(
        "Prepared by 5Four Digital · 26 November 2026 · Staging only · Labeled test traffic — no follow-up needed"
    )
    doc.save(str(OUT_DOCX))
    print("DOCX:", OUT_DOCX)


def main():
    data = json.loads(IN_JSON.read_text(encoding="utf-8"))
    make_pdf(data)
    make_docx(data)


if __name__ == "__main__":
    main()
