import re
from step2_fact_categories import FACT_CATEGORIES

with open('extracted_sentences.txt', 'r', encoding='utf-8') as f:
    text = f.read()

entries = re.findall(r'\[(\d+)\] ([^\n]+)\n(.*?)(?=\n\n\[|\Z)', text, re.DOTALL)
print(f"Total extracted tag occurrences: {len(entries)}")

# Match order (most specific first)
ORDER = list(FACT_CATEGORIES.keys())

unmatched = []
matched_counts = {fid: 0 for fid in FACT_CATEGORIES}

for num, page, sentence in entries:
    s_lower = sentence.lower()
    assigned = None
    
    # Check specific context matches first:
    # 1. umrah-visa-fee-pakistan table cells for insurance and portal
    if 'umrah-visa-fee-pakistan' in page and sentence.strip() == 'SAR ___':
        # Check if it was insurance or portal charge by tag position or context
        # Let's inspect which one it is
        pass

    for fid in ORDER:
        kws = FACT_CATEGORIES[fid]['kws']
        if any(kw.lower() in s_lower for kw in kws):
            assigned = fid
            break
            
    if assigned:
        matched_counts[assigned] += 1
    else:
        unmatched.append((num, page, sentence))

print(f"\nMatched: {len(entries) - len(unmatched)} / {len(entries)}")
print(f"Unmatched: {len(unmatched)}")

for num, page, s in unmatched:
    print(f"[{num}] ({page}): {repr(s)}")
