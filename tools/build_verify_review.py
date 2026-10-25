#!/usr/bin/env python3
"""
MTS Verify-Tag Review & CSV Generator
Parses all 29 body files, extracts every tag and its enclosing sentence.
"""
import glob
import os
import re
import csv

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
body_files = sorted(glob.glob(os.path.join(root, 'public_html', 'storage', 'content', 'bodies', '*', '*.html')))

rows = []
for bf in body_files:
    rel_path = os.path.relpath(bf, root).replace('\\', '/')
    page_name = os.path.basename(bf).replace('.html', '')
    category = 'services' if '/services/' in rel_path else 'guides'
    
    with open(bf, 'r', encoding='utf-8') as f:
        content = f.read()

    # Split by blocks or paragraphs to identify enclosing sentence
    # Find all <span class="verify" data-fact="...">[VERIFY]</span>
    pattern = re.compile(r'([^.<>\n]*?<span class=["\']verify["\'] data-fact=["\']([^"\']+)["\']>[^<]*</span>[^.<>\n]*)', re.IGNORECASE)
    
    # Better sentence splitter
    # Clean text to sentences
    paragraphs = re.split(r'</?(?:p|li|td|h[1-6]|div)[^>]*>', content)
    for p in paragraphs:
        if '<span class="verify"' not in p and "<span class='verify'" not in p:
            continue
        # Split sentences by period followed by space or tag
        # Find matches within paragraph
        # A tag match:
        matches = re.finditer(r'<span class=["\']verify["\'] data-fact=["\']([^"\']+)["\']>\s*\[VERIFY\]\s*</span>', p)
        for m in matches:
            fact_id = m.group(1)
            # Extract sentence around match
            tag_start = m.start()
            tag_end = m.end()
            
            # Look backwards for start of sentence (period, exclamation, question mark, or start of block)
            before = p[:tag_start]
            after = p[tag_end:]
            
            # Find last sentence boundary in before
            m_before = list(re.finditer(r'[.!?]\s+(?=[A-Z0-9"\'(])', before))
            start_idx = m_before[-1].end() if m_before else 0
            
            # Find next sentence boundary in after
            m_after = re.search(r'[.!?](?:\s+|$)', after)
            end_idx = tag_end + m_after.end() if m_after else len(p)
            
            raw_sentence = p[start_idx:end_idx].strip()
            # Clean HTML tags except verify
            clean_s = re.sub(r'<span class=["\']verify["\'][^>]*>.*?</span>', '', raw_sentence)
            clean_s = re.sub(r'<[^>]+>', ' ', clean_s)
            clean_s = ' '.join(clean_s.split())
            clean_s = re.sub(r'\s+([.,;:!?])', r'\1', clean_s)

            rows.append({
                'category': category,
                'page': page_name,
                'rel_path': rel_path,
                'fact_id': fact_id,
                'clean_sentence': clean_s,
                'raw_sentence': raw_sentence
            })

print(f"Total verify tags found across 29 bodies: {len(rows)}")

# Output to docs/verify-review.csv
csv_path = os.path.join(root, 'docs', 'verify-review.csv')
with open(csv_path, 'w', encoding='utf-8', newline='') as f:
    writer = csv.writer(f)
    writer.writerow(['Index', 'Category', 'Page', 'Assigned_Fact', 'Sentence', 'Owner_Confirmation_Action'])
    for idx, r in enumerate(rows, 1):
        writer.writerow([idx, r['category'], r['page'], r['fact_id'], r['clean_sentence'], f"Confirm fact against supplier contracts / vendor pricing / official regulation for {r['page']}"])

print(f"Generated {csv_path} with {len(rows)} rows.")
