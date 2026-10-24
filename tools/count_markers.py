import os
import glob
import re

bodies = glob.glob("public_html/storage/content/bodies/*/*.html")
total_verify = 0
total_scholar = 0

per_file = {}

for b in bodies:
    rel = os.path.relpath(b, "public_html/storage/content/bodies")
    with open(b, "r", encoding="utf-8") as f:
        c = f.read()
    # verify matches
    v_matches = len(re.findall(r'class=["\']verify["\']', c))
    # scholar review matches
    s_matches = len(re.findall(r'scholar-review', c))
    total_verify += v_matches
    total_scholar += s_matches
    if v_matches > 0 or s_matches > 0:
        per_file[rel] = {"verify": v_matches, "scholar": s_matches}

print(f"Total [VERIFY] tags in published bodies: {total_verify}")
print(f"Total [SCHOLAR-REVIEW] tags in published bodies: {total_scholar}")
for f, counts in sorted(per_file.items()):
    print(f"  - {f}: {counts['verify']} verify, {counts['scholar']} scholar")
