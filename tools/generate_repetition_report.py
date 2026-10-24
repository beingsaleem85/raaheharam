import glob
import re
import os
import sys
from collections import defaultdict
import itertools

sys.stdout.reconfigure(encoding='utf-8')

files = sorted(glob.glob('public_html/storage/content/bodies/*/*.html'))
print(f"Total HTML files: {len(files)}")

# Map of sentence -> list of pages
sentence_pages = defaultdict(set)
page_sentences = defaultdict(set)

# Helper to split text into clean sentences >= 8 words
def extract_sentences(html):
    # strip tags but replace block tags with period to avoid sentence merge
    text = re.sub(r'<(?:p|h\d|li|div|td|th|details|summary)[^>]*>', ' . ', html, flags=re.IGNORECASE)
    text = re.sub(r'<[^>]+>', ' ', text)
    # split into sentences on . ? !
    raw_s = re.split(r'[\.\?\!\n\r]+', text)
    clean_s = []
    for s in raw_s:
        s_clean = re.sub(r'\s+', ' ', s).strip()
        words = s_clean.split()
        if len(words) >= 8:
            clean_s.append(s_clean)
    return clean_s

for f in files:
    rel = os.path.relpath(f, 'public_html/storage/content/bodies').replace('\\', '/')
    with open(f, 'r', encoding='utf-8') as fp:
        html = fp.read()
    s_list = extract_sentences(html)
    for s in s_list:
        sentence_pages[s].add(rel)
        page_sentences[rel].add(s)

# Sort sentences by page frequency descending
sorted_sentences = sorted(sentence_pages.items(), key=lambda x: len(x[1]), reverse=True)

print("\n--- TOP 25 MOST REPEATED SENTENCES (>=8 words) ---")
top_repeated = []
for s, pset in sorted_sentences[:25]:
    print(f"Count: {len(pset)} pages | Sentence: {s[:90]}...")
    top_repeated.append((s, len(pset), sorted(list(pset))))

# Pairwise shared sentences between service pages
services = [p for p in page_sentences.keys() if p.startswith('services/')]
pairwise_shared = []
for p1, p2 in itertools.combinations(sorted(services), 2):
    shared = page_sentences[p1].intersection(page_sentences[p2])
    pairwise_shared.append((p1, p2, len(shared)))

pairwise_shared.sort(key=lambda x: x[2], reverse=True)

print("\n--- TOP PAIRS OF SERVICE PAGES SHARING SENTENCES ---")
for p1, p2, count in pairwise_shared[:15]:
    print(f"{p1} <-> {p2}: {count} shared sentences")

# Write docs/repetition-report.md
with open('docs/repetition-report.md', 'w', encoding='utf-8') as out:
    out.write("# Marvelous Travel Services — Content Repetition & Boilerplate Audit Report\n\n")
    out.write(f"**Execution Date:** 2026-10-24 18:11 PKT\n")
    out.write(f"**Total Content Files Analyzed:** {len(files)} (15 Services + 14 Guides)\n\n")
    
    out.write("## 1. Top 20 Most Repeated Sentences (>= 8 words)\n\n")
    out.write("| # | Repetition Count | Pages | Sentence Text |\n")
    out.write("|---|:---:|---|---|\n")
    for idx, (s, count, plist) in enumerate(top_repeated[:20]):
        plist_str = ", ".join(f"`{p}`" for p in plist)
        out.write(f"| {idx+1} | **{count}** | {plist_str} | \"{s}\" |\n")
        
    out.write("\n---\n\n")
    out.write("## 2. Pairwise Shared Sentences Across Service Pages\n\n")
    out.write("| Service Page A | Service Page B | Shared Sentences (>= 8 words) |\n")
    out.write("|---|---|:---:|\n")
    for p1, p2, count in pairwise_shared[:20]:
        out.write(f"| `{p1}` | `{p2}` | **{count}** |\n")

print("\nGenerated docs/repetition-report.md successfully.")
