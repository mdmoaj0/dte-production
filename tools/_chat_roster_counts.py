import re
import zipfile
import xml.etree.ElementTree as ET
from collections import Counter, defaultdict

path = r"c:\Users\mdmoa\Downloads\DTE - Launch Tracker (Locations, Checklist, Analytics).xlsx"
NS = "{http://schemas.openxmlformats.org/spreadsheetml/2006/main}"
z = zipfile.ZipFile(path)
ss = []
root = ET.fromstring(z.read("xl/sharedStrings.xml"))
for si in root.findall(f"{NS}si"):
    texts = [t.text or "" for t in si.findall(".//" + NS + "t")]
    ss.append("".join(texts))
rels = ET.fromstring(z.read("xl/_rels/workbook.xml.rels"))
rid_to_target = {rel.attrib["Id"]: rel.attrib["Target"] for rel in rels}
wb = ET.fromstring(z.read("xl/workbook.xml"))
sheet_file = None
for sh in wb.findall(f"{NS}sheets/{NS}sheet"):
    if sh.attrib.get("name") == "Locations":
        rid = sh.attrib["{http://schemas.openxmlformats.org/officeDocument/2006/relationships}id"]
        sheet_file = "xl/" + rid_to_target[rid].lstrip("/")
xml = ET.fromstring(z.read(sheet_file))


def colrow(ref):
    m = re.match(r"([A-Z]+)(\d+)", ref)
    return m.group(1), int(m.group(2))


def cell_val(c):
    t = c.attrib.get("t")
    v = c.find(f"{NS}v")
    if v is None or v.text is None:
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

m_counts = Counter()
n_counts = Counter()
do_not = []
code_recv = []
for r in range(5, max(rows) + 1):
    slug = (rows[r].get("D") or "").strip()
    loc = (rows[r].get("C") or "").strip()
    m = (rows[r].get("M") or "").strip()
    n = (rows[r].get("N") or "").strip()
    if not slug:
        continue
    m_counts[m or "(blank)"] += 1
    n_counts[n or "(blank)"] += 1
    low = m.lower()
    if "do not" in low:
        do_not.append((slug, loc, m, n))
    elif "code received" in low or "available" in low or "live" in low:
        code_recv.append((slug, loc, m, n))

print("M Chat code (Corey) counts:")
for k, v in m_counts.most_common():
    print(f"  {v:3} {k}")
print("N Chat installed (MD) counts:")
for k, v in n_counts.most_common():
    print(f"  {v:3} {k}")
print(f"\nDO NOT EMBED ({len(do_not)}):")
for x in do_not:
    print(" ", x)
print(f"\nCODE RECEIVED / should embed ({len(code_recv)}):")
for x in code_recv:
    print(" ", x)
