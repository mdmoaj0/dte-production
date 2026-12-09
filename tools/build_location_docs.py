#!/usr/bin/env python3
"""Build one polished DOCX per location + company master report from crawl JSON."""
from __future__ import annotations

import json
from datetime import datetime
from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "docs" / "location-matrix-rollout"
RAW = OUT / "raw-crawl"
DOCX_DIR = OUT / "03-PER-LOCATION-DOCX"
NAVY = "1F4E79"
ALT = "F5F8FB"


def set_cell_shading(cell, hex_color: str) -> None:
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), hex_color)
    shd.set(qn("w:val"), "clear")
    tcPr.append(shd)


def style_header_row(table, hex_color: str = NAVY) -> None:
    for cell in table.rows[0].cells:
        set_cell_shading(cell, hex_color)
        for p in cell.paragraphs:
            for run in p.runs:
                run.bold = True
                run.font.color.rgb = RGBColor(255, 255, 255)
                run.font.size = Pt(10)


def add_table(doc: Document, headers: list[str], rows: list[list[str]]) -> None:
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = "Table Grid"
    for i, h in enumerate(headers):
        table.rows[0].cells[i].text = h
    for r_i, row in enumerate(rows, start=1):
        for c_i, val in enumerate(row):
            table.rows[r_i].cells[c_i].text = str(val if val is not None else "")
            if r_i % 2 == 0:
                set_cell_shading(table.rows[r_i].cells[c_i], ALT)
    style_header_row(table)
    doc.add_paragraph()


def result_for(data: dict, key: str, fallback: str) -> str:
    live = data.get("live") or {}
    return live.get(key, fallback)


def build_location_docx(data: dict, path: Path) -> None:
    doc = Document()
    for section in doc.sections:
        section.top_margin = Inches(0.7)
        section.bottom_margin = Inches(0.7)
        section.left_margin = Inches(0.75)
        section.right_margin = Inches(0.75)

    title = doc.add_paragraph()
    run = title.add_run("DTE Website Test Matrix")
    run.bold = True
    run.font.size = Pt(18)
    run.font.color.rgb = RGBColor(31, 78, 121)

    sub = doc.add_paragraph()
    s = sub.add_run(f"{data['location_name']} — Staging verification")
    s.font.size = Pt(12)
    s.font.color.rgb = RGBColor(89, 89, 89)

    meta = doc.add_paragraph()
    meta.add_run(
        "Benchmark: Corey Albuquerque pilot (Nov 24) + 5Four retest approved (Nov 25). "
        "John ordered multi-location rollout (Nov 25). Staging only."
    )

    doc.add_heading("1. Report metadata", level=2)
    add_table(
        doc,
        ["Field", "Detail"],
        [
            ["Location", data.get("location_name", "")],
            ["Slug", data.get("slug", "")],
            ["Type", data.get("type", "")],
            ["Staging URL", data.get("staging_url", "")],
            ["Status", data.get("status", "")],
            ["Expected phone (sheet)", data.get("expected_phone") or "—"],
            ["Observed tel: (HTML crawl)", data.get("observed_phone") or "—"],
            ["Phone check", data.get("phone_result", "Unverified")],
            ["Home Vendasta widgets", str(data.get("home_vendasta", 0))],
            ["popupContact detected", str(data.get("popup_contact"))],
            ["Privacy link detected", str(data.get("privacy_link"))],
            ["Chat HTML signal", str(data.get("webchat_signal"))],
            ["Crawled at", data.get("crawled_at", "")],
            ["Tester", "5Four Digital / MD"],
            ["Test message", "DTE WEBSITE TEST — no follow-up needed"],
            ["SMS on labeled submits", "Left unchecked (when live submit completed)"],
        ],
    )

    doc.add_heading("2. Page availability", level=2)
    page_rows = []
    labels = {
        "home": "Home",
        "get_started": "Free Assessment (/get-started)",
        "contact": "Contact",
        "pricing": "Package Details (/pricing)",
        "package_details": "Direct /package-details",
    }
    for key, label in labels.items():
        p = (data.get("pages") or {}).get(key, {})
        note = ""
        if key == "package_details" and p.get("status") == 404:
            note = "Path note — use /pricing (Albuquerque pattern)"
        elif p.get("final_url") and p.get("final_url") != p.get("url"):
            note = f"Final URL: {p.get('final_url')}"
        page_rows.append([label, p.get("url", ""), str(p.get("status", "")), note])
    add_table(doc, ["Page", "URL", "HTTP", "Notes"], page_rows)

    doc.add_heading("3. Results vs Albuquerque benchmark", level=2)
    live = data.get("live") or {}
    gs_ok = (data.get("pages") or {}).get("get_started", {}).get("ok")
    ct_ok = (data.get("pages") or {}).get("contact", {}).get("ok")
    pr_ok = (data.get("pages") or {}).get("pricing", {}).get("ok")
    checks = [
        ["1", "Home form", result_for(data, "home_form", "Pending live submit"), live.get("home_email", "—"), live.get("home_notes", "Widget count: " + str(data.get("home_vendasta", 0)))],
        ["2", "Free Assessment body", result_for(data, "get_started", "Pending live submit" if gs_ok else "Fail"), live.get("get_started_email", "—"), ""],
        ["3", "Contact body", result_for(data, "contact", "Pending live submit" if ct_ok else "Fail"), live.get("contact_email", "—"), ""],
        ["4", "Package Details footer", result_for(data, "pricing_footer", "Pending live submit" if pr_ok else "Fail"), live.get("pricing_footer_email", "—"), "Nav Package Details → /pricing"],
        ["5", "Package Details modal", result_for(data, "pricing_modal", "Pending live submit" if data.get("popup_contact") else "N/A"), live.get("pricing_modal_email", "—"), ""],
        ["6", "Required fields + SMS", result_for(data, "validation_sms", "Pending live submit"), "—", "Blank submit + independent SMS toggles"],
        ["7", "PupChat", result_for(data, "chat", "Partial" if data.get("webchat_signal") else "Unverified"), "—", "Inbox delivery pending client confirm"],
        ["8", "Phone link", data.get("phone_result", "Unverified"), "—", f"Expected {data.get('expected_phone') or 'n/a'}"],
        ["9", "Mobile + policy links", result_for(data, "mobile_policy", "Pass-structural" if data.get("privacy_link") else "Fail"), "—", "Privacy Policy link crawl"],
    ]
    add_table(doc, ["#", "Check", "Result", "Test email", "Notes"], checks)

    doc.add_heading("4. Issues / notes", level=2)
    issues = data.get("issues") or []
    if issues:
        add_table(
            doc,
            ["Severity", "Category", "Detail", "URL"],
            [[i.get("severity", ""), i.get("category", ""), i.get("detail", ""), i.get("url", "")] for i in issues],
        )
    else:
        doc.add_paragraph("No structural issues logged.")

    doc.add_heading("5. Next steps", level=2)
    for item in [
        "Complete any Pending live submit rows with labeled emails (md-rollout-{slug}-{date}-{nn}@example.invalid).",
        "Confirm Vendasta records + ServiceMinder receipts with Corey / DTE ops.",
        "Optionally verify PupChat inbox delivery and call forwarding.",
    ]:
        doc.add_paragraph(item, style="List Number")

    foot = doc.add_paragraph()
    foot.alignment = WD_ALIGN_PARAGRAPH.CENTER
    fr = foot.add_run(
        "Prepared by 5Four Digital · Staging only · Labeled test traffic — no follow-up needed"
    )
    fr.italic = True
    fr.font.size = Pt(9)
    fr.font.color.rgb = RGBColor(89, 89, 89)

    path.parent.mkdir(parents=True, exist_ok=True)
    doc.save(path)


def build_master(all_data: list[dict], path: Path) -> None:
    doc = Document()
    for section in doc.sections:
        section.top_margin = Inches(0.7)
        section.bottom_margin = Inches(0.7)
        section.left_margin = Inches(0.75)
        section.right_margin = Inches(0.75)

    t = doc.add_paragraph()
    r = t.add_run("DTE Website Test Matrix — Multi-Location Rollout")
    r.bold = True
    r.font.size = Pt(18)
    r.font.color.rgb = RGBColor(31, 78, 121)

    doc.add_paragraph(
        f"Company submit package · Generated {datetime.now().strftime('%Y-%m-%d %H:%M')} · "
        "Environment: https://dogtrainings.wpenginepowered.com"
    )
    doc.add_paragraph(
        "Albuquerque pilot approved by Corey (Nov 25). John directed rollout to remaining locations. "
        "This package contains one DOCX per location plus structural crawl evidence for all staging URLs."
    )

    phone_pass = sum(1 for d in all_data if d.get("phone_result") == "Link pass")
    phone_fail = sum(1 for d in all_data if d.get("phone_result") == "Fail")
    pkg_404 = sum(
        1
        for d in all_data
        if (d.get("pages") or {}).get("package_details", {}).get("status") == 404
    )
    blockers = sum(1 for d in all_data for i in d.get("issues") or [] if i.get("severity") == "Blocker")
    approved = sum(1 for d in all_data if d.get("status") == "Skipped-Approved")

    doc.add_heading("Executive dashboard", level=2)
    add_table(
        doc,
        ["Metric", "Count"],
        [
            ["Locations in package", str(len(all_data))],
            ["Skipped-Approved (Albuquerque)", str(approved)],
            ["Phone Link pass (HTML crawl)", str(phone_pass)],
            ["Phone Fail / missing in HTML*", str(phone_fail)],
            ["/package-details 404 with /pricing OK", str(pkg_404)],
            ["Structural Blocker findings", str(blockers)],
        ],
    )
    doc.add_paragraph(
        "*Some locations inject Call Tracking / CTM numbers via JavaScript; HTML crawl may mark Fail "
        "even when the live page shows the correct click-to-call number. Re-verify Fail phone rows in browser."
    )

    doc.add_heading("Method", level=2)
    for item in [
        "Same 9-check Albuquerque benchmark (forms, validation/SMS, chat, phone, mobile/policy).",
        "Structural crawl of home, get-started, contact, pricing, package-details for every slug.",
        "Per-location DOCX mirrors the Albuquerque retest report layout.",
        "Live Vendasta UI confirmation rows marked Pending until interactive submit is completed for that placement.",
        "Receipt IDs never invented — Vendasta/ServiceMinder remain Pending until client confirms.",
    ]:
        doc.add_paragraph(item, style="List Bullet")

    doc.add_heading("Location index", level=2)
    rows = []
    for d in sorted(all_data, key=lambda x: x.get("slug", "")):
        rows.append(
            [
                d.get("slug", ""),
                d.get("location_name", ""),
                d.get("type", ""),
                d.get("status", ""),
                d.get("phone_result", ""),
                str(len(d.get("issues") or [])),
            ]
        )
    add_table(doc, ["Slug", "Location", "Type", "Status", "Phone", "Issues"], rows)

    doc.add_heading("Known systemic notes", level=2)
    for item in [
        "Almost all locations: /{slug}/package-details returns 404; Package Details navigation uses /{slug}/pricing.",
        "Albuquerque remains the gold standard and is Skipped-Approved.",
        "Shared metro slugs (austin, chicago, cleveland, houston, orlando, philadelphia) included with type=shared_metro.",
    ]:
        doc.add_paragraph(item, style="List Bullet")

    foot = doc.add_paragraph()
    foot.alignment = WD_ALIGN_PARAGRAPH.CENTER
    fr = foot.add_run("Prepared by 5Four Digital for internal company submit · Staging only")
    fr.italic = True

    path.parent.mkdir(parents=True, exist_ok=True)
    doc.save(path)


def main() -> None:
    files = sorted(RAW.glob("*.json"))
    all_data = []
    for f in files:
        if f.name.startswith("_"):
            continue
        data = json.loads(f.read_text(encoding="utf-8"))
        all_data.append(data)
        build_location_docx(data, DOCX_DIR / f"{data['slug']}.docx")
        print("DOCX", data["slug"])

    build_master(all_data, OUT / "04-COMPANY-SUBMIT-REPORT.docx")
    print(f"Master written. Locations={len(all_data)} Dir={DOCX_DIR}")


if __name__ == "__main__":
    main()
