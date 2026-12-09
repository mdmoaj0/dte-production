import re
import zipfile
import xml.etree.ElementTree as ET
from collections import defaultdict

path = r"c:\Users\mdmoa\Downloads\DTE - Launch Tracker (Locations, Checklist, Analytics).xlsx"
NS = "{http://schemas.openxmlformats.org/spreadsheetml/2006/main}"
z = zipfile.ZipFile(path)
ss = []
root = ET.fromstring(z.read("xl/sharedStrings.xml"))
for si in root.findall(f"{NS}si"):
    texts = [t.text or "" for t in si.findall(".//" + NS + "t")]
    ss.append("".join(texts))

rels = ET.fromstring(z.read("xl/_rels/workbook.xml.rels"))
rid_to_target = {}
for rel in rels:
    rid_to_target[rel.attrib["Id"]] = rel.attrib["Target"]

wb = ET.fromstring(z.read("xl/workbook.xml"))
sheet_file = None
for sh in wb.findall(f"{NS}sheets/{NS}sheet"):
    if sh.attrib.get("name") == "Locations":
        rid = sh.attrib["{http://schemas.openxmlformats.org/officeDocument/2006/relationships}id"]
        sheet_file = "xl/" + rid_to_target[rid].lstrip("/")
        break

xml = ET.fromstring(z.read(sheet_file))


def colrow(ref):
    m = re.match(r"([A-Z]+)(\d+)", ref)
    return m.group(1), int(m.group(2))


def cell_val(c):
    t = c.attrib.get("t")
    v = c.find(f"{NS}v")
    if v is None or v.text is None:
        is_el = c.find(f"{NS}is")
        if is_el is not None:
            return "".join(x.text or "" for x in is_el.findall(".//" + NS + "t"))
        return ""
    if t == "s":
        return ss[int(v.text)]
    return v.text


rows = defaultdict(dict)
for c in xml.findall(f".//{NS}c"):
    ref = c.attrib.get("r")
    if not ref:
        continue
    col, row = colrow(ref)
    rows[row][col] = cell_val(c)

print("ROW COUNT", max(rows) if rows else 0)
for r in range(1, 8):
    print("ROW", r)
    for col in sorted(rows[r], key=lambda x: (len(x), x)):
        val = rows[r][col]
        if val:
            print(f"  {col}: {val[:90]}")

# Guess chat column
chat_cols = [c for c, n in header.items() if re.search(r"chat", n, re.I)]
print("CHAT COLS", chat_cols, [header[c] for c in chat_cols])
slug_col = [c for c, n in header.items() if re.search(r"slug", n, re.I)]
name_col = [c for c, n in header.items() if re.search(r"location|name", n, re.I)]
print("SLUG", slug_col, "NAME", name_col[:4])
