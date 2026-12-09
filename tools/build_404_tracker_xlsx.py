from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter
from openpyxl.worksheet.datavalidation import DataValidation
from openpyxl.formatting.rule import FormulaRule
import json

src = r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite\tools\moz_404_pages.json"
out = r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite\tools\DTE_404_Pages_Tracker.xlsx"
rows = json.load(open(src, encoding="utf-8"))

wb = Workbook()
ws = wb.active
ws.title = "Pages"

headers = ["#", "Page URL", "Status", "Category", "Goes to", "Notes", "Moz status"]
ws.append(headers)
for i, r in enumerate(rows, 1):
    ws.append([i, r["url"], r["status"], r["category"], r["live"], r["note"], r["moz"]])

thin = Border(
    left=Side(style="thin", color="D0D5DD"),
    right=Side(style="thin", color="D0D5DD"),
    top=Side(style="thin", color="D0D5DD"),
    bottom=Side(style="thin", color="D0D5DD"),
)
head_fill = PatternFill("solid", fgColor="1F4E3D")
head_font = Font(bold=True, color="FFFFFF")
for col in range(1, 8):
    cell = ws.cell(1, col)
    cell.fill = head_fill
    cell.font = head_font
    cell.alignment = Alignment(horizontal="center", vertical="center")

done_fill = PatternFill("solid", fgColor="D1FADF")
not_fill = PatternFill("solid", fgColor="FEE4E2")
ws.conditional_formatting.add(
    "C2:C326", FormulaRule(formula=['C2="Done"'], fill=done_fill)
)
ws.conditional_formatting.add(
    "C2:C326", FormulaRule(formula=['C2="Not done"'], fill=not_fill)
)

dv = DataValidation(type="list", formula1='"Done,Not done"', allow_blank=False)
dv.error = "Pick Done or Not done"
dv.errorTitle = "Status"
dv.prompt = "Done or Not done"
dv.promptTitle = "Status"
ws.add_data_validation(dv)
dv.add("C2:C326")

ws.auto_filter.ref = "A1:G326"
ws.freeze_panes = "A2"
ws.row_dimensions[1].height = 22
widths = [6, 78, 14, 16, 70, 40, 12]
for i, w in enumerate(widths, 1):
    ws.column_dimensions[get_column_letter(i)].width = w
for row in ws.iter_rows(min_row=1, max_row=326, min_col=1, max_col=7):
    for c in row:
        c.border = thin
        c.alignment = Alignment(vertical="center", wrap_text=False)

sm = wb.create_sheet("Summary", 0)
sm["A1"] = "DTE Moz 4xx pages tracker"
sm["A1"].font = Font(bold=True, size=16, color="1F4E3D")
sm["A2"] = (
    "325 www pages from the 12.3.2026 4xx report (images excluded). "
    "Status is a Done / Not done dropdown."
)
sm.merge_cells("A2:D2")
sm["A4"] = "Status"
sm["B4"] = "Count"
sm["A4"].font = Font(bold=True)
sm["B4"].font = Font(bold=True)
sm["A5"] = "Done"
sm["B5"] = '=COUNTIF(Pages!C:C,"Done")'
sm["A6"] = "Not done"
sm["B6"] = '=COUNTIF(Pages!C:C,"Not done")'
sm["A7"] = "Total pages"
sm["B7"] = "=COUNTA(Pages!C2:C326)"
sm["A5"].fill = done_fill
sm["A6"].fill = not_fill
sm["A9"] = "Google Sheets"
sm["A9"].font = Font(bold=True)
sm["A10"] = "Upload this file to Google Drive and Open with Google Sheets."
sm["A11"] = (
    "If the dropdown is missing: Pages column C, Data > Data validation > "
    "Dropdown > Done, Not done."
)
for col, w in enumerate([22, 16, 20, 80], 1):
    sm.column_dimensions[get_column_letter(col)].width = w

wb.save(out)
done = sum(1 for r in rows if r["status"] == "Done")
print(out)
print("rows", len(rows), "done", done, "not", len(rows) - done)
