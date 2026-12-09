import csv
from pathlib import Path

csv_path = Path(r"C:\Users\mdmoa\.cursor\projects\d-Klizos-laragon-www-wp-content-themes-dogtrainingelite\attachments\55b3bc27-2b10-4e34-8217-90453de14c3d\Dog_Training_Elite_Complete_Meta_Social_Media_Directory.xlsx_-_Master_Franchise_Directory.csv")

# Same slug keys as location-social generator, keyed by franchise name.
NAME_KEYS = {
    "Dog Training Elite Huntsville": ["huntsville", "huntsville-al"],
    "Dog Training Elite Little Rock": ["little-rock", "little-rock-ar"],
    "Dog Training Elite Gilbert": ["gilbert", "gilbertaz"],
    "Dog Training Elite Mesa": ["mesa", "mesaaz"],
    "Dog Training Elite Phoenix": ["phoenix", "phoenixaz"],
    "Dog Training Elite Scottsdale": ["scottsdale", "scottsdale-az"],
    "Dog Training Elite Los Angeles": ["los-angeles", "west-la"],
    "Dog Training Elite San Francisco": ["san-francisco", "sanfrancisco"],
    "Dog Training Elite Colorado": ["denver", "denver-co", "colorado"],
    "Dog Training Elite Southern CT": ["connecticut", "southern-connecticut", "southern-ct", "new-haven"],
    "Dog Training Elite Broward": ["fort-lauderdale", "broward", "broward-county"],
    "Dog Training Elite Emerald Coast": ["panama-city", "emerald-coast", "emeraldcoast"],
    "Dog Training Elite First Coast": ["jacksonville", "first-coast"],
    "Dog Training Elite Greater Tampa": ["tampa", "greater-tampa", "greater-tampa-south-hillsborough", "south-hillsborough", "west-tampa"],
    "Dog Training Elite North Orlando": ["north-orlando"],
    "Dog Training Elite Orlando": ["orlando", "orlando-fl"],
    "Dog Training Elite Palm Beach County": ["palm-beach-county", "west-palm-beach", "palmbeach"],
    "Dog Training Elite Southwest Florida": ["sarasota", "southwest-florida", "swfl", "venice", "sarasota-venice"],
    "Dog Training Elite St Petersburg": ["st-petersburg", "st-petersburg-fl"],
    "Dog Training Elite Suncoast": ["suncoast"],
    "Dog Training Elite Treasure Coast": ["port-st-lucie", "treasure-coast", "treasurecoast"],
    "Dog Training Elite Augusta": ["augusta", "augusta-ga"],
    "Dog Training Elite Northeast Atlanta": ["atlanta", "northeast-atlanta", "cobb-county", "cobbcounty"],
    "Dog Training Elite Savannah": ["savannah", "savannah-ga"],
    "Dog Training Elite Des Moines": ["des-moines", "des-moines-ia"],
    "Dog Training Elite Chicago": ["chicago", "chitown", "chi-town"],
    "Dog Training Elite Chicagoland North": ["chicagoland", "chicagoland-north"],
    "Dog Training Elite Western Chicago": ["naperville", "naperville-il", "western-chicago"],
    "Dog Training Elite Carmel / Fishers": ["carmel-fishers", "carmel", "fishers", "carmel-fishers-in"],
    "Dog Training Elite Indianapolis": ["indianapolis", "indianapolis-in"],
    "Dog Training Elite Michiana": ["south-bend", "michiana"],
    "Dog Training Elite Northeast Indiana": ["fort-wayne", "fort-wayne-in", "northeast-indiana"],
    "Dog Training Elite Kentuckiana": ["kentuckiana", "kentuckiana-ky"],
    "Dog Training Elite Lexington": ["lexington", "central-kentucky"],
    "Dog Training Elite Louisville": ["louisville", "louisville-ky"],
    "Dog Training Elite Bristol - Plymouth": ["bristol-plymouth"],
    "Dog Training Elite Annapolis": ["annapolis", "annapolis-md"],
    "Dog Training Elite Baltimore": ["baltimore", "baltimore-md"],
    "Dog Training Elite Central Maryland": ["central-maryland", "howard-county", "howard-and-anne-arundel-county"],
    "Dog Training Elite Montgomery County": ["montgomery-county", "montgomery"],
    "Dog Training Elite Northern Michigan": ["traverse-city", "northern-michigan"],
    "Dog Training Elite Southeast Michigan": ["metro-detroit", "southeast-michigan"],
    "Dog Training Elite West Michigan": ["grand-rapids", "west-michigan"],
    "Dog Training Elite Twin Cities": ["minneapolis", "twin-cities"],
    "Dog Training Elite Kansas City": ["kansas-city", "kansas-city-south"],
    "Dog Training Elite Springfield": ["springfield", "springfield-mo"],
    "Dog Training Elite St Louis": ["st-louis", "stlouis"],
    "Dog Training Elite Asheville": ["asheville", "asheville-nc"],
    "Dog Training Elite Charlotte": ["charlotte", "charlotte-nc"],
    "Dog Training Elite NC Triangle - Durham": ["durham", "nc-triangle"],
    "Dog Training Elite NC Triangle - Raleigh": ["raleigh", "raleigh-nc"],
    "Dog Training Elite Wilmington": ["wilmington", "wilmington-nc"],
    "Dog Training Elite Omaha": ["omaha", "omaha-ne"],
    "Dog Training Elite Greater New Hampshire": ["manchester", "greater-new-hampshire", "greater-nh", "new-hampshire"],
    "Dog Training Elite Northern Central New Jersey": ["bridgewater", "northern-central-nj", "northern-central-new-jersey"],
    "Dog Training Elite New Mexico": ["albuquerque", "nm", "albuquerque-santa-fe", "santa-fe"],
    "Dog Training Elite Henderson": ["henderson", "henderson-nv"],
    "Dog Training Elite Reno": ["reno", "reno-nv"],
    "Dog Training Elite Southwest Las Vegas": ["las-vegas", "southwest-las-vegas", "sw-las-vegas"],
    "Dog Training Elite Westchester": ["westchester-county", "westchester"],
    "Dog Training Elite Columbus": ["columbus", "columbus-oh"],
    "Dog Training Elite Greater Cincinnati": ["cincinnati", "greater-cincinnati"],
    "Dog Training Elite Greater Cleveland": ["greater-cleveland"],
    "Dog Training Elite Northeast Ohio": ["cleveland", "northeast-ohio"],
    "Dog Training Elite Oklahoma - OKC": ["oklahoma-city", "okc"],
    "Dog Training Elite Oklahoma - Tulsa": ["tulsa", "oklahoma"],
    "Dog Training Elite Mid Oregon": ["mid-oregon", "midoregon"],
    "Dog Training Elite Greater Philadelphia": ["philadelphia", "greater-philadelphia"],
    "Dog Training Elite Lancaster": ["lancaster", "lancaster-pa"],
    "Dog Training Elite Main Line": ["west-philadelphia", "main-line"],
    "Dog Training Elite Pittsburgh": ["pittsburgh", "pittsburgh-pa", "greater-pittsburgh"],
    "Dog Training Elite Rhode Island": ["rhode-island", "providence"],
    "Dog Training Elite Lowcountry": ["charleston", "lowcountry"],
    "Dog Training Elite Midlands SC": ["columbia-sc", "midlands", "midlands-sc"],
    "Dog Training Elite Upstate SC": ["greenville", "upstate-sc", "upstatesc"],
    "Dog Training Elite Central Nashville": ["nashville", "central-nashville"],
    "Dog Training Elite Chattanooga": ["chattanooga", "chattanooga-tn"],
    "Dog Training Elite Clarksville": ["clarksville", "clarksville-tn"],
    "Dog Training Elite Greater Nashville - Hendersonville": ["hendersonville"],
    "Dog Training Elite Greater Nashville - Murfreesboro": ["murfreesboro", "murfreesboro-tn"],
    "Dog Training Elite Knoxville": ["knoxville", "knoxville-tn"],
    "Dog Training Elite Austin": ["austin", "austintx"],
    "Dog Training Elite Coastal Bend": ["corpus-christi", "corpus-christi-tx", "coastal-bend"],
    "Dog Training Elite Dallas": ["dallas", "dallas-fort-worth", "dallas-fort-worth-tx", "dallasfortworth", "dfw"],
    "Dog Training Elite Fort Worth": ["fort-worth"],
    "Dog Training Elite Frisco": ["frisco"],
    "Dog Training Elite Hill Country": ["hillcountry", "hill-country"],
    "Dog Training Elite Katy": ["katy", "katy-tx"],
    "Dog Training Elite North East Houston": ["north-east-houston"],
    "Dog Training Elite San Antonio": ["san-antonio", "sanantonio"],
    "Dog Training Elite South Houston": ["south-houston"],
    "Dog Training Elite The Woodlands": ["the-woodlands", "the-woodlands-tx", "woodlands"],
    "Dog Training Elite West Houston": ["west-houston"],
    "Dog Training Elite Northern Utah": ["davis-weber-county", "northern-utah"],
    "Dog Training Elite Park City": ["park-city", "park-city-ut"],
    "Dog Training Elite Salt Lake City": ["salt-lake-city", "slc", "tooele-valley", "tooelevalley"],
    "Dog Training Elite St George": ["st-george", "stgeorgeut"],
    "Dog Training Elite Utah County": ["utah-county", "utahcounty"],
    "Dog Training Elite Richmond": ["richmond", "richmond-va"],
    "Dog Training Elite Kenosha & Racine": ["kenosha", "kenosha-wi", "kenosha-and-racine"],
    "Dog Training Elite Madison": ["madison", "madison-wi"],
    "Dog Training Elite Milwaukee": ["milwaukee", "milwaukee-wi"],
    "Dog Training Elite Northeast Wisconsin": ["green-bay", "northeast-wisconsin", "gb-appleton"],
}

with csv_path.open(newline="", encoding="utf-8-sig") as f:
    rows = list(csv.reader(f))
header = rows[1]
name_i = header.index("Franchise / Territory Name")
g_i = header.index("Google Business Profile ")
out = {}
unknown = []
for row in rows[2:]:
    if not row or not row[0].strip():
        continue
    name = row[name_i].strip()
    google = (row[g_i] if g_i < len(row) else "").strip()
    keys = NAME_KEYS.get(name)
    if not keys:
        unknown.append(name)
        continue
    for k in keys:
        out[k] = google
print("mapped", len(out), "unknown", unknown)
lines = []
for k, v in out.items():
    v = v.replace("\\", "\\\\").replace("'", "\\'")
    lines.append(f"\t\t'{k}' => '{v}',")
Path(r"d:\Klizos\laragon\www\wp-content\themes\dogtrainingelite\tools\_google_listings.phpfrag").write_text("\n".join(lines), encoding="utf-8")
print("wrote frag", len(lines))
