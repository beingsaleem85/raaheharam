import glob
import re
import os

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))

# Build mapping of Fact ID -> occurrences with snippets and pages
from tag_facts_step5 import FACT_DEFS

fact_data = {fid: {'def': FACT_DEFS[fid], 'matches': []} for fid in FACT_DEFS}

for f in files:
    rel = os.path.relpath(f, 'public_html/storage/content/bodies').replace('\\', '/')
    with open(f, 'r', encoding='utf-8') as fp:
        c = fp.read()
    
    matches = list(re.finditer(r'<span class=[\'"]verify[\'"] data-fact=[\'"]([^\'"]+)[\'"]>\[VERIFY\]</span>', c))
    for m in matches:
        fid = m.group(1)
        start = max(0, m.start() - 80)
        end = min(len(c), m.end() + 80)
        snippet = re.sub(r'<[^>]+>', ' ', c[start:end]).strip()
        snippet = re.sub(r'\s+', ' ', snippet)
        if fid in fact_data:
            fact_data[fid]['matches'].append({'page': rel, 'snippet': snippet})

# Write docs/owner-verify-list.md
with open('docs/owner-verify-list.md', 'w', encoding='utf-8') as out:
    out.write("# Marvelous Travel Services — Owner & Vendor Verification Registry\n\n")
    out.write("> **Purpose:** This registry groups all 220 `[VERIFY]` tags appearing in the website content into **24 discrete, manageable fact categories**.\n")
    out.write("> Before public production launch, the business owner must confirm each fact category against vendor contracts or official portals. Once confirmed, the corresponding `data-fact` tags can be resolved.\n\n")
    out.write("---\n\n")
    out.write("## 1. Verification Master Matrix\n\n")
    out.write("| Fact ID | Category Name | Total Tags | Unique Pages | Official Verification Portal / Authority |\n")
    out.write("| :--- | :--- | :---: | :---: | :--- |\n")
    for fid in sorted(fact_data.keys()):
        d = fact_data[fid]
        pages = sorted(list(set(m['page'] for m in d['matches'])))
        out.write(f"| **{fid}** | {d['def']['name']} | {len(d['matches'])} | {len(pages)} | {d['def']['portal']} |\n")
    
    out.write("\n---\n\n")
    out.write("## 2. Itemized Fact Categories & Context Snippets\n\n")
    for fid in sorted(fact_data.keys()):
        d = fact_data[fid]
        matches = d['matches']
        pages = sorted(list(set(m['page'] for m in matches)))
        out.write(f"### {fid}: {d['def']['name']}\n")
        out.write(f"- **Authority / Portal:** `{d['def']['portal']}`\n")
        out.write(f"- **Total Tag Occurrences:** {len(matches)} tags across {len(pages)} pages\n")
        if pages:
            out.write(f"- **Appears In:** {', '.join(f'`{p}`' for p in pages)}\n")
            out.write("- **Representative Text Snippets:**\n")
            seen_snips = set()
            for m in matches[:3]:
                snip_short = m['snippet'][:140] + "..." if len(m['snippet']) > 140 else m['snippet']
                if snip_short not in seen_snips:
                    seen_snips.add(snip_short)
                    out.write(f"  - *[{m['page']}]:* \"{snip_short}\"\n")
        else:
            out.write("- *No current tags in published text (reserved fact ID).*\n")
        out.write("\n")

print("Generated docs/owner-verify-list.md successfully.")
