#!/usr/bin/env python3
"""
Marvelous Travel Services — Content Repetition & 5-Gram Jaccard Similarity Audit
Analyzes:
1. Top repeated sentences (>= 8 words) across all 29 HTML bodies.
2. Pairwise shared sentences between service pages.
3. 5-gram Jaccard similarity across all service pairs and guide pairs.
Fails if any pair exceeds 25% similarity.
"""

import glob
import re
import os
import sys
from collections import defaultdict
import itertools

sys.stdout.reconfigure(encoding='utf-8')

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
files = sorted(glob.glob(os.path.join(root, 'public_html/storage/content/bodies/*/*.html')))
print(f"Total HTML files analyzed: {len(files)}")

sentence_pages = defaultdict(set)
page_sentences = defaultdict(set)

def extract_sentences(html):
    text = re.sub(r'<(?:p|h\d|li|div|td|th|details|summary)[^>]*>', ' . ', html, flags=re.IGNORECASE)
    text = re.sub(r'<[^>]+>', ' ', text)
    raw_s = re.split(r'[\.\?\!\n\r]+', text)
    clean_s = []
    for s in raw_s:
        s_clean = re.sub(r'\s+', ' ', s).strip()
        words = s_clean.split()
        if len(words) >= 8:
            clean_s.append(s_clean)
    return clean_s

def get_5grams(text):
    clean = re.sub(r'<[^>]+>', ' ', text)
    words = re.findall(r'[a-zA-Z0-9]+', clean.lower())
    if len(words) < 5:
        return set()
    return set(tuple(words[i:i+5]) for i in range(len(words) - 4))

page_5grams = {}
services = []
guides = []

for f in files:
    rel = os.path.relpath(f, os.path.join(root, 'public_html/storage/content/bodies')).replace('\\', '/')
    with open(f, 'r', encoding='utf-8') as fp:
        html = fp.read()
    s_list = extract_sentences(html)
    for s in s_list:
        sentence_pages[s].add(rel)
        page_sentences[rel].add(s)

    page_5grams[rel] = get_5grams(html)
    if rel.startswith('services/'):
        services.append(rel)
    elif rel.startswith('guides/'):
        guides.append(rel)

sorted_sentences = sorted(sentence_pages.items(), key=lambda x: len(x[1]), reverse=True)
top_repeated = []
for s, pset in sorted_sentences[:20]:
    top_repeated.append((s, len(pset), sorted(list(pset))))

def calc_jaccard_pairs(page_list):
    results = []
    for p1, p2 in itertools.combinations(sorted(page_list), 2):
        s1 = page_5grams[p1]
        s2 = page_5grams[p2]
        union = len(s1.union(s2))
        inter = len(s1.intersection(s2))
        sim = (inter / union * 100) if union > 0 else 0
        results.append((p1, p2, sim, inter, union))
    results.sort(key=lambda x: x[2], reverse=True)
    return results

service_pairs = calc_jaccard_pairs(services)
guide_pairs = calc_jaccard_pairs(guides)

# Check threshold
max_sim = max([p[2] for p in service_pairs] + [p[2] for p in guide_pairs])
if max_sim > 25.0:
    print(f"FATAL: Max similarity {max_sim:.2f}% exceeds 25.0% threshold!")
    sys.exit(1)

report_path = os.path.join(root, 'docs/repetition-report.md')
with open(report_path, 'w', encoding='utf-8') as out:
    out.write("# Marvelous Travel Services — Content Repetition & 5-Gram Similarity Audit\n\n")
    out.write(f"**Execution Date / Snapshot:** 2026-10-24\n")
    out.write(f"**Total Content Files Analyzed:** {len(files)} (15 Services + 14 Guides)\n")
    out.write(f"**Peak Service Pair Similarity:** `{service_pairs[0][2]:.2f}%` ({service_pairs[0][0]} vs {service_pairs[0][1]})\n")
    out.write(f"**Peak Guide Pair Similarity:** `{guide_pairs[0][2]:.2f}%` ({guide_pairs[0][0]} vs {guide_pairs[0][1]})\n")
    out.write(f"**Compliance Threshold:** Strict fail if any pair > 25.0% (Current maximum: `{max_sim:.2f}%` — PASS)\n\n")
    out.write("---\n\n")

    out.write("## 1. Top 20 Most Repeated Sentences (>= 8 words)\n\n")
    out.write("| # | Repetition Count | Pages | Sentence Text |\n")
    out.write("|---|:---:|---|---|\n")
    for idx, (s, count, plist) in enumerate(top_repeated[:20]):
        plist_str = ", ".join(f"`{p}`" for p in plist)
        out.write(f"| {idx+1} | **{count}** | {plist_str} | \"{s}\" |\n")

    out.write("\n---\n\n")
    out.write("## 2. Top 15 Service Pairs by 5-Gram Jaccard Similarity\n\n")
    out.write("| Rank | Service Page A | Service Page B | 5-Gram Jaccard Similarity | Shared 5-Grams | Total Unique 5-Grams |\n")
    out.write("|:---:|---|---|:---:|:---:|:---:|\n")
    for idx, (p1, p2, sim, inter, union) in enumerate(service_pairs[:15], 1):
        out.write(f"| {idx} | `{p1}` | `{p2}` | **{sim:.2f}%** | {inter} | {union} |\n")

    out.write("\n---\n\n")
    out.write("## 3. Top 15 Guide Pairs by 5-Gram Jaccard Similarity\n\n")
    out.write("| Rank | Guide Page A | Guide Page B | 5-Gram Jaccard Similarity | Shared 5-Grams | Total Unique 5-Grams |\n")
    out.write("|:---:|---|---|:---:|:---:|:---:|\n")
    for idx, (p1, p2, sim, inter, union) in enumerate(guide_pairs[:15], 1):
        out.write(f"| {idx} | `{p1}` | `{p2}` | **{sim:.2f}%** | {inter} | {union} |\n")

print(f"Generated {report_path} successfully. Max similarity: {max_sim:.2f}%.")
