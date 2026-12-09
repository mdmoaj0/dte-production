#!/usr/bin/env python3
"""Build a Google Docs–ready Word file for DTE GA4 setup and testing."""

from pathlib import Path

from docx import Document
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUT = Path(__file__).resolve().parents[1] / "docs" / "DTE-GA4-Analytics-Conversion-Tracking-Setup.docx"
NAVY = RGBColor(0x0A, 0x31, 0x57)
BLUE = RGBColor(0x07, 0x62, 0xA8)
MUTED = RGBColor(0x4A, 0x5C, 0x6A)
WHITE = RGBColor(0xFF, 0xFF, 0xFF)


def shade(cell, hex_color):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), hex_color)
    shd.set(qn("w:val"), "clear")
    tcPr.append(shd)


def set_run(run, size=11, bold=False, color=None, italic=False):
    run.bold = bold
    run.italic = italic
    run.font.size = Pt(size)
    run.font.name = "Calibri"
    if color:
        run.font.color.rgb = color
    r = run._element
    rPr = r.get_or_add_rPr()
    rFonts = rPr.find(qn("w:rFonts"))
    if rFonts is None:
        rFonts = OxmlElement("w:rFonts")
        rPr.append(rFonts)
    rFonts.set(qn("w:ascii"), "Calibri")
    rFonts.set(qn("w:hAnsi"), "Calibri")


def add_p(doc, text, size=11, bold=False, color=None, space_after=8, space_before=0, italic=False):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(space_after)
    p.paragraph_format.space_before = Pt(space_before)
    p.paragraph_format.line_spacing = 1.15
    run = p.add_run(text)
    set_run(run, size=size, bold=bold, color=color, italic=italic)
    return p


def add_h(doc, text, level=1):
    p = doc.add_heading(text, level=level)
    for run in p.runs:
        run.font.color.rgb = NAVY
        run.font.name = "Calibri"
    return p


def add_bullets(doc, items):
    for item in items:
        p = doc.add_paragraph(item, style="List Bullet")
        p.paragraph_format.space_after = Pt(4)
        for run in p.runs:
            set_run(run, size=11, color=NAVY if False else RGBColor(0x1A, 0x1A, 0x1A))


def add_steps(doc, items):
    for item in items:
        p = doc.add_paragraph(item, style="List Number")
        p.paragraph_format.space_after = Pt(4)


def table(doc, headers, rows, col_widths=None):
    t = doc.add_table(rows=1 + len(rows), cols=len(headers))
    t.style = "Table Grid"
    t.alignment = WD_TABLE_ALIGNMENT.CENTER
    for i, h in enumerate(headers):
        cell = t.rows[0].cells[i]
        cell.text = ""
        p = cell.paragraphs[0]
        run = p.add_run(h)
        set_run(run, size=10, bold=True, color=WHITE)
        shade(cell, "0A3157")
    for r_i, row in enumerate(rows):
        fill = "F4F8FB" if r_i % 2 == 0 else "FFFFFF"
        for c_i, val in enumerate(row):
            cell = t.rows[r_i + 1].cells[c_i]
            cell.text = ""
            p = cell.paragraphs[0]
            run = p.add_run(str(val))
            set_run(run, size=10)
            shade(cell, fill)
    if col_widths:
        for row in t.rows:
            for i, w in enumerate(col_widths):
                row.cells[i].width = Inches(w)
    doc.add_paragraph()
    return t


def main():
    doc = Document()
    section = doc.sections[0]
    section.top_margin = Inches(0.85)
    section.bottom_margin = Inches(0.85)
    section.left_margin = Inches(1.0)
    section.right_margin = Inches(1.0)

    add_p(doc, "DOG TRAINING ELITE  ·  5FOUR DIGITAL", size=10, bold=True, color=BLUE, space_after=4)
    add_p(
        doc,
        "GA4 analytics and conversion tracking",
        size=26,
        bold=True,
        color=NAVY,
        space_after=4,
    )
    add_p(
        doc,
        "Setup, location-by-location install on staging, and how to test",
        size=14,
        color=MUTED,
        space_after=12,
    )
    add_p(
        doc,
        "For franchise operators, DTE staff, and the 5Four internal team.  Last updated 24 November 2026.",
        size=11,
        italic=True,
        color=MUTED,
        space_after=16,
    )

    add_h(doc, "1. What this document is", 1)
    add_p(
        doc,
        "This is the working guide for the new dogtrainingelite.com analytics stack. It is written so a franchise owner can follow the staging steps, and so internal teams can test conversions in Google Analytics 4 (GA4) without polluting live reports.",
    )
    add_p(
        doc,
        "Share this file in Google Drive: Upload → right-click → Open with Google Docs. That is the Google Docs copy. Keep this Word file as the source if you need to regenerate it.",
        italic=True,
        color=MUTED,
    )

    add_h(doc, "2. How tracking works (plain language)", 1)
    add_p(
        doc,
        "Every public page on dogtrainingelite.com sends data to the company GA4 property. Each location page also sends the same visit to that city’s own GA4 property. A franchise therefore sees only its market. Headquarters sees the whole .com site.",
    )
    add_bullets(
        doc,
        [
            "Company property: DTE Website — measurement ID G-HPMBELEV0X (all .com pages).",
            "Location property: that city’s own G- ID (location home and every page under it, such as /phoenix/training).",
            "Old Ninthroot tags stay on the live site until cutover. Do not reuse them for this new stack.",
        ],
    )
    add_p(
        doc,
        "Until the new Tag Manager container is published, the WordPress theme sends these hits with Google’s gtag snippet. Location Tracking scripts in WP Admin are the per-studio copy of that city’s G- tag (and any extra pixels for that studio only).",
    )

    add_h(doc, "3. Live vs staging — why staging is quiet by default", 1)
    add_p(
        doc,
        "Staging hosts (WP Engine preview, Laragon, local, anything that is not dogtrainingelite.com) do not send normal hits into GA4. That is the staging hostname filter. QA traffic must not look like real customers.",
    )
    table(
        doc,
        ["Host", "What happens"],
        [
            ["dogtrainingelite.com / www.dogtrainingelite.com", "Tracking is on. Hits go to G-HPMBELEV0X and the city G- ID."],
            ["Staging, local, preview hosts", "Tracking is off unless you add ?dte_debug=1 to the URL."],
            ["Staging + ?dte_debug=1", "Hits go to GA4 DebugView only (debug_mode). Use this for tests."],
        ],
        col_widths=[3.0, 3.6],
    )
    add_p(doc, "Example staging URL (Albuquerque):", bold=True, space_after=4)
    add_p(
        doc,
        "https://YOUR-STAGING-HOST/albuquerque/?dte_debug=1",
        size=10,
        color=BLUE,
        space_after=12,
    )
    add_p(
        doc,
        "Keep DebugView open in a second window while you click. Close the tab when you are done so leftover debug hits stop.",
    )

    add_h(doc, "4. How to add tracking on staging, location by location", 1)
    add_p(
        doc,
        "Use one of the three methods below. Do not use all three for the same G- ID on the same page or you can double-count. The theme already dual-sends when the city has a measurement ID. Location Tracking scripts are for the studio-level snippet (and extra tags such as ads pixels). If the G- ID is already on the page, the theme will not inject it a second time.",
    )

    add_h(doc, "4.1 Fastest: bulk CSV (recommended for launch)", 2)
    add_p(
        doc,
        "A tracking CSV is already built in the theme: tools/location-tracking-import.csv. Each row is one studio: slug, public URL, name, measurement ID, and the official gtag script.",
    )
    add_steps(
        doc,
        [
            "On staging WordPress, go to Locations (the DTE location manager, not a random plugin).",
            "Click Import tracking CSV — or drop the file on the Upload a CSV area.",
            "Choose tools/location-tracking-import.csv from the theme.",
            "Wait for the import to finish. Do not close the tab.",
            "Read the two lists: Updated and Needs manual.",
        ],
    )
    add_p(doc, "How matching works:", bold=True, space_after=4)
    add_bullets(
        doc,
        [
            "The importer looks at URL first (dogtrainingelite.com/phoenix matches that studio).",
            "If URL is missing or does not match, it uses slug / path (phoenix or /phoenix).",
            "Only the Tracking scripts field is written. Name, address, phone, chat, and lead form are left alone.",
            "Updated = that studio now has the script. Needs manual = you paste that one by hand (no URL/slug match, empty script, or more than one match).",
        ],
    )
    add_p(
        doc,
        "Rows that currently have no G- in the CSV (paste these by hand or fill the CSV then re-import): Knoxville, Mesa, Fitchburg, Lowell, North Boston, North Shore, Worcester. If Knoxville and Mesa now have streams, put their G- IDs in those two CSV rows and import again — only those rows need to be filled; re-import will update matching studios.",
        space_after=12,
    )

    add_h(doc, "4.2 One location in WordPress", 2)
    add_steps(
        doc,
        [
            "Locations → open the studio → Tracking scripts.",
            "Paste the city’s gtag snippet (from the launch tracker column Z, or from the CSV tracking_scripts cell).",
            "A measurement ID alone on its own line is also valid, for example G-TDXPTZQ7CB.",
            "Save location.",
            "Open that studio on staging with ?dte_debug=1 and confirm DebugView (section 6).",
        ],
    )
    add_p(
        doc,
        "These scripts load only on that studio’s pages (location home and pages under it). Other cities are unchanged.",
        space_after=12,
    )

    add_h(doc, "4.3 Theme dual-send (already in code — do not paste a second company tag)", 2)
    add_p(
        doc,
        "On a location URL the theme configs G-HPMBELEV0X and that city’s G- from inc/analytics-locations.json. You do not paste the company tag into every location. Location Tracking is the per-city G- (and extra pixels). Corporate always comes from the theme on live .com, or on staging when debug is on.",
    )

    add_h(doc, "5. Conversions and events", 1)
    add_p(
        doc,
        "These names are the ones the site sends. In GA4 they were created with code. Do not recreate them “without code.” Do not attach a default dollar value.",
    )
    table(
        doc,
        ["Event", "Key event?", "When it fires", "Who verifies"],
        [
            ["assessment_form_submit", "Yes", "Native assessment / lead form succeeds, or Vendasta form success", "QA on staging"],
            ["booking_started", "Yes", "Book Online opens the scheduler (#scheduler)", "QA on staging"],
            ["chat_started", "Yes", "Vendasta chat starts (inbx_web_chat_start_chat). Skip cities marked Do not embed.", "QA + widget live"],
            ["phone_click", "Yes", "Visitor clicks a tel: link", "QA on staging"],
            ["phone_call", "Yes", "CallRail connected call. Not fired by the website.", "CallRail / MD"],
            ["location_selected", "No — named event only", "Location picker / franchise location changes", "QA on staging"],
        ],
        col_widths=[1.7, 1.2, 2.4, 1.3],
    )
    add_p(doc, "Parameters sent with events (for reports and hidden form fields when wired):", bold=True, space_after=4)
    add_bullets(
        doc,
        [
            "franchise_location, franchise_slug, zip",
            "landing_page, channel, campaign, medium (90-day first-touch cookie dte_attr)",
            "ga_client_id (also stored in dte_cid, 90 days)",
            "ga4_property_id for the city when known",
        ],
    )

    add_h(doc, "6. How to test (DebugView)", 1)
    add_p(doc, "Do this on staging. Do not generate fake live traffic on the production hostname.", italic=True, color=MUTED)
    add_steps(
        doc,
        [
            "In GA4, open the company property DTE Website (G-HPMBELEV0X) → Admin is not required: go to Admin → DebugView, or Reports → Realtime after debug_mode is on.",
            "In a Chrome window, open the location URL with ?dte_debug=1. Example: /albuquerque/?dte_debug=1 then /phoenix/?dte_debug=1.",
            "Confirm a page_view (or first_visit) appears in DebugView within about 30 seconds. Confirm franchise_location is that city.",
            "Open the same location’s own GA4 property (that city’s G- ID) DebugView. The same page_view should arrive there too. That is dual-send.",
            "Submit the assessment / lead form once → assessment_form_submit.",
            "Click Book Online → booking_started.",
            "Click the location phone number → phone_click.",
            "If chat is embedded for that city, start a chat → chat_started. Do not force chat on Albuquerque until a widget is approved.",
            "Repeat for at least one other city so slug routing is not Albuquerque-only.",
        ],
    )
    add_p(doc, "Pass / fail:", bold=True, space_after=4)
    table(
        doc,
        ["Check", "Pass"],
        [
            ["Staging without ?dte_debug=1", "No new hits in company or city GA4 (or only leftover debug from another tab)."],
            ["Staging with ?dte_debug=1", "Hits in DebugView, not mixed into normal live reports as ordinary users."],
            ["Location page", "Company G-HPMBELEV0X and that city’s G- both receive the view."],
            ["National / non-location page", "Company property only (no random city G-)."],
            ["Old test IDs", "No hits to G-RVYGLQ3P87 or G-Z0LBF0W6QT from this new theme path."],
        ],
        col_widths=[2.4, 4.2],
    )

    add_h(doc, "7. IDs you can use vs IDs you must not touch", 1)
    table(
        doc,
        ["Use", "ID / name"],
        [
            ["Company GA4", "DTE Website · G-HPMBELEV0X · property 565245383"],
            ["Example city (Albuquerque)", "G-TDXPTZQ7CB · property 509000543 · keep the existing .co stream as-is"],
            ["Other cities", "Each row’s G- in the launch tracker (column Z) / location-tracking-import.csv"],
            ["New GTM container (not live yet)", "DTE Website · GTM-TS7H5FLZ — created, unpublished. Do not install on the theme until leadership says so."],
        ],
        col_widths=[2.4, 4.2],
    )
    table(
        doc,
        ["Do not use on .com", "Why"],
        [
            ["GTM-W8Q93ZN5 / G-RVYGLQ3P87", "Nov 19 test stack, wrong account."],
            ["GTM-P59BWML / G-Z0LBF0W6QT", "Old live tags. Leave until Dec 1 cutover; do not copy into the new Tracking field."],
            ["GTM-W5L6R523", "Live New Mexico .co microsite. Not for dogtrainingelite.com."],
            ["Auto-created GTM-P* Google tags on streams", "Do not install those on the site."],
        ],
        col_widths=[2.4, 4.2],
    )

    add_h(doc, "8. Google Ads (carry-forward)", 1)
    add_p(
        doc,
        "AW-439887999 remains on the site until ads are migrated into the new GTM container. Do not delete it during staging QA. Conversion Linker / ads migration is a later GTM task, not a per-location paste.",
    )

    add_h(doc, "9. Roles", 1)
    table(
        doc,
        ["Who", "Does"],
        [
            ["Franchise / DTE operator", "Confirm the city URL is correct. Do not paste random GTM containers. Report if DebugView is empty after ?dte_debug=1."],
            ["5Four / MD", "Import CSV on staging, fill Needs manual rows, run DebugView, keep GTM unpublished until go-ahead."],
            ["Corey / analytics lead", "Property access, Vendasta, CallRail phone_call, go-live on GTM-TS7H5FLZ."],
        ],
        col_widths=[2.0, 4.6],
    )

    add_h(doc, "10. Internal checklist (5Four)", 1)
    add_bullets(
        doc,
        [
            "corporate.gtm_id stays empty until GTM-TS7H5FLZ is ready to load on staging.",
            "Do not Submit / publish GTM-TS7H5FLZ to live .com without a written go-ahead.",
            "Launch tracker: W = GA4 property ID, X = mapping notes (do not overwrite casually), Z = per-city gtag script.",
            "CSV import path: WP Admin → Locations → Import tracking CSV → tools/location-tracking-import.csv.",
            "After import, paste Needs manual cities (Knoxville, Mesa if G- now exists, plus any slug mismatch).",
            "phone_call stays CallRail-only.",
            "Hidden Vendasta attribution fields still need the agreed field list before they are marked done.",
            "Dress rehearsal 26 Nov 2026 · DNS 28 Nov · public launch 1 Dec 2026 (confirm with the launch checklist if dates move).",
        ],
    )

    add_h(doc, "11. Quick reference — location-wise staging test", 1)
    add_p(doc, "Copy this block into a QA ticket or Slack thread.", italic=True, color=MUTED, space_after=6)
    add_p(
        doc,
        "City: ____________   Slug: ____________   G- ID: ____________\n"
        "Staging URL: https://HOST/SLUG/?dte_debug=1\n"
        "[ ] Import or paste tracking script for this slug only\n"
        "[ ] DebugView DTE Website (G-HPMBELEV0X): page_view + franchise_location\n"
        "[ ] DebugView city property: same page_view\n"
        "[ ] assessment_form_submit\n"
        "[ ] booking_started\n"
        "[ ] phone_click\n"
        "[ ] chat_started (skip if Do not embed)\n"
        "[ ] Staging without debug: no extra live hits\n"
        "Tester: ____________   Date: ____________",
        size=10,
        color=NAVY,
    )

    footer = doc.sections[0].footer
    fp = footer.paragraphs[0]
    fp.alignment = WD_ALIGN_PARAGRAPH.LEFT
    run = fp.add_run("Dog Training Elite  ·  Confidential  ·  GA4 setup and test  ·  24 Nov 2026")
    set_run(run, size=8, color=MUTED)

    OUT.parent.mkdir(parents=True, exist_ok=True)
    doc.save(OUT)
    print(f"Wrote {OUT}")


if __name__ == "__main__":
    main()
