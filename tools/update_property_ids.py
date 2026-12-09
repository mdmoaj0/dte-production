import json

with open("inc/analytics-locations.json", "r") as f:
    d = json.load(f)

locs = d["locations"]

with open("tools/pending_queue.json", "r") as f:
    pending = json.load(f)

# Fix manual entries
overrides = {
    "Murfreesboro (TN)": "murfreesboro",
    "Naperville (IL)": "naperville",
    "Tulsa (OK)": "tulsa",
    "Chicago (IL)": "chitown",
    "Hendersonville (TN)": "hendersonville"
}

updated_count = 0
for item in pending:
    sheet_name = item["sheet_name"]
    pid = item["pid"]
    key = overrides.get(sheet_name, item["key"])
    
    if key and key in locs:
        if locs[key].get("property_id") != pid:
            locs[key]["property_id"] = pid
            updated_count += 1

with open("inc/analytics-locations.json", "w") as f:
    json.dump(d, f, indent=2)

print(f"Updated property_id for {updated_count} locations in inc/analytics-locations.json")
