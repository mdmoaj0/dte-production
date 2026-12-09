import json

sheet_data = [
    (1, "Albuquerque / Santa Fe (NM)", "509000543"),
    (2, "Annapolis (MD)", "565154496"),
    (3, "Asheville (NC)", "565236946"),
    (4, "Northeast Atlanta (GA)", "565234749"),
    (5, "Augusta (GA)", "565178972"),
    (6, "Austin (TX)", "535009183"),
    (7, "Baltimore (MD)", "565179352"),
    (8, "Northern Central New Jersey (NJ)", "565233407"),
    (9, "Carmel / Fishers (IN)", "565137731"),
    (10, "Lowcountry (SC)", "565165007"),
    (11, "Charlotte (NC)", "565230782"),
    (12, "Chattanooga (TN)", "565227971"),
    (13, "Chicagoland North (IL)", "565216391"),
    (14, "Chicago (IL)", "565177637"),
    (15, "Greater Cincinnati (OH)", "508982871"),
    (16, "Clarksville (TN)", "565148054"),
    (17, "Midlands SC (SC)", "565197533"),
    (18, "Columbus (OH)", "508959839"),
    (19, "Southern CT (CT)", "534987671"),
    (20, "Coastal Bend (TX)", "508954997"),
    (21, "Dallas (TX)", "547179827"),
    (22, "Northern Utah (UT)", "565165227"),
    (23, "Denver (CO)", "565235258"),
    (24, "Des Moines (IA)", "565243959"),
    (25, "Durham (NC)", "565174929"),
    (26, "Broward (FL)", "565239527"),
    (27, "Northeast Indiana (IN)", "565250116"),
    (28, "Fort Worth (TX)", "549818751"),
    (29, "Frisco (TX)", "549792767"),
    (30, "Gilbert (AZ)", "565126379"),
    (31, "West Michigan (MI)", "565143117"),
    (32, "Greater Cleveland (OH)", "565239923"),
    (33, "Greater Philadelphia (PA)", "565254955"),
    (34, "Northeast Wisconsin (WI)", "565234200"),
    (35, "Upstate SC (SC)", "565227968"),
    (36, "Henderson (NV)", "565235986"),
    (37, "Hendersonville (TN)", "565246304"),
    (38, "Hill Country (TX)", "565250033"),
    (39, "Howard & Anne Arundel County (MD)", "565188529"),
    (40, "Huntsville (AL)", "508958327"),
    (41, "Indianapolis (IN)", "565132344"),
    (42, "First Coast (FL)", "565229830"),
    (43, "Kansas City (MO)", "508997821"),
    (44, "Katy (TX)", "565159979"),
    (45, "Kenosha & Racine (WI)", "565246455"),
    (46, "Kentuckiana (KY)", "565233406"),
    (47, "Knoxville (TN)", "565149857"),
    (48, "Lancaster (PA)", "565139974"),
    (49, "Southwest Las Vegas (NV)", "565232666"),
    (50, "Lexington (KY)", "565235172"),
    (51, "Little Rock (AR)", "565252521"),
    (52, "Los Angeles (CA)", "565243961"),
    (53, "Louisville (KY)", "565134932"),
    (54, "Madison (WI)", "565148876"),
    (55, "Greater New Hampshire (NH)", "565202617"),
    (56, "Mesa (AZ)", "565132430"),
    (57, "Southeast Michigan (MI)", "563325951"),
    (58, "Mid Oregon (OR)", "565150574"),
    (59, "Milwaukee (WI)", "565179354"),
    (60, "Twin Cities (MN)", "565150581"),
    (61, "Montgomery County (MD)", "565246377"),
    (62, "Murfreesboro (TN)", "565133952"),
    (63, "Naperville (IL)", "508986001"),
    (64, "Central Nashville (TN)", "565142207"),
    (65, "North East Houston (TX)", "565237028"),
    (66, "North Orlando (FL)", "565236953"),
    (67, "Northeast Ohio (OH)", "565150578"),
    (68, "OKC (OK)", "565247818"),
    (69, "Omaha (NE)", "565235513"),
    (70, "Orlando (FL)", "508987730"),
    (71, "Palm Beach County (FL)", "565238795"),
    (72, "Panama City (FL)", "565216678"),
    (73, "Park City (UT)", "565185519"),
    (74, "Phoenix (AZ)", "565171291"),
    (75, "Greater Pittsburgh (PA)", "565225308"),
    (76, "Treasure Coast (FL)", "509008722"),
    (77, "Providence (RI)", "565246450"),
    (78, "Raleigh (NC)", "565181256"),
    (79, "Reno (NV)", "534980141"),
    (80, "Richmond (VA)", "508962877"),
    (81, "Salt Lake City (UT)", "565233409"),
    (82, "San Antonio (TX)", "508957526"),
    (83, "San Francisco (CA)", "565239451"),
    (84, "Sarasota / Venice (FL)", "565236956"),
    (85, "Savannah (GA)", "565179647"),
    (86, "Scottsdale (AZ)", "565150164"),
    (87, "Michiana (IN)", "565170792"),
    (88, "South Houston (TX)", "565231435"),
    (89, "South Boston (MA)", "565139363"),
    (90, "Springfield (MO)", "565229833"),
    (91, "St. George (UT)", "565161975"),
    (92, "St. Louis (MO)", "508997226"),
    (93, "St. Petersburg (FL)", "565147336"),
    (94, "Suncoast (FL)", "565235988"),
    (95, "Greater Tampa (FL)", "508985900"),
    (96, "The Woodlands (TX)", "565177825"),
    (97, "Northern Michigan (MI)", "565148874"),
    (98, "Tulsa (OK)", "565168843"),
    (99, "Utah County (UT)", "565229836"),
    (100, "West Houston (TX)", "565237029"),
    (101, "Main Line (PA)", "565231104"),
    (102, "Westchester (NY)", "509001863"),
    (103, "Wilmington (NC)", "565170168"),
]

with open("inc/analytics-locations.json", "r") as f:
    d = json.load(f)

locs = d["locations"]

with open("tools/routes.json", "r") as f:
    routes = json.load(f)["locations"]

stored_to_public = {r["stored"]: r["public"] for r in routes}

# Manual overrides / aliases
aliases = {
    "Denver (CO)": "denver",
    "OKC (OK)": "oklahoma-city",
    "Orlando (FL)": "orlando-fl",
    "Providence (RI)": "providence",
    "Sarasota / Venice (FL)": "sarasota",
    "South Boston (MA)": "southie", # or north-boston / southie
    "Main Line (PA)": "west-philadelphia",
    "Westchester (NY)": "westchester-county",
    "Howard & Anne Arundel County (MD)": "howard-county",
    "Greater New Hampshire (NH)": "manchester",
    "Twin Cities (MN)": "minneapolis",
    "Southeast Michigan (MI)": "metro-detroit",
    "Greater Pittsburgh (PA)": "pittsburgh",
    "Treasure Coast (FL)": "port-st-lucie",
}

pending = []
for row_num, name, pid in sheet_data:
    # find key
    clean = name.split("(")[0].strip()
    key = None
    if name in aliases:
        key = aliases[name]
    else:
        for k, v in locs.items():
            if v.get("property_id") == pid or v.get("name", "").lower() == clean.lower():
                key = k
                break
            if clean.lower() in v.get("name", "").lower() or v.get("name", "").lower() in clean.lower():
                key = k
                break

    if key and locs[key].get("measurement_id"):
        continue
    
    live_slug = stored_to_public.get(key, key)
    pending.append({
        "row": row_num,
        "sheet_name": name,
        "pid": pid,
        "key": key,
        "live_slug": live_slug,
        "ga_name": locs.get(key, {}).get("name", clean)
    })

print(f"Total pending: {len(pending)}")
with open("tools/pending_queue.json", "w") as out:
    json.dump(pending, out, indent=2)

for p in pending:
    print(f"Row {p['row']:3} | PID: {p['pid']:10} | Key: {str(p['key']):20} | Slug: {str(p['live_slug']):15} | Name: {p['sheet_name']}")
