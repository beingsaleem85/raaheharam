#!/usr/bin/env python3
"""
Marvelous Travel Services — Content Repetition, 5-Gram & Skeleton Similarity Audit

Source hash inputs:
- All HTML files in public_html/storage/content/bodies/*/*.html
- public_html/storage/content/site-content.json
"""

import glob
import re
import os
import sys
import hashlib
from collections import defaultdict
import itertools
from datetime import datetime

sys.stdout.reconfigure(encoding='utf-8')

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
files = sorted(glob.glob(os.path.join(root, 'public_html/storage/content/bodies/*/*.html')))
print(f"Total HTML files analyzed: {len(files)}")

sentence_pages = defaultdict(set)
page_sentences = defaultdict(set)

PROPER_NOUNS = r'\b(?:makkah|madinah|jeddah|pakistan|karachi|lahore|islamabad|haram|ka\'bah|kabah|nusuk|saudia|pia|airblue|serene|stc|mobily|zain)\b'

def extract_sentences(html):
    # Strip verify tags cleanly without creating stray whitespace before punctuation/parentheses
    clean_html = re.sub(r'<span class="verify"[^>]*>\[VERIFY\]</span>', '[VERIFY]', html)
    text = re.sub(r'<(?:p|h\d|li|div|td|th|details|summary)[^>]*>', ' . ', clean_html, flags=re.IGNORECASE)
    text = re.sub(r'<[^>]+>', ' ', text)
    # Fix generator whitespace before punctuation and closing parentheses
    text = re.sub(r'\s+([,.:;?!)\'"])', r'\1', text)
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

def get_sentence_skeletons(html):
    clean_html = re.sub(r'<span class="verify"[^>]*>\[VERIFY\]</span>', '', html)
    text = re.sub(r'<(?:p|h\d|li|div|td|th|details|summary)[^>]*>', ' . ', clean_html, flags=re.IGNORECASE)
    text = re.sub(r'<[^>]+>', ' ', text)
    text = re.sub(r'\s+([,.:;?!)\'"])', r'\1', text)
    raw_s = re.split(r'[\.\?\!\n\r]+', text)
    skeletons = set()
    for s in raw_s:
        s_clean = re.sub(r'\s+', ' ', s).strip().lower()
        words = s_clean.split()
        if len(words) < 7:
            continue
        # Mask numbers as #
        sk = re.sub(r'\b\d+(?:,\d+)*(?:\.\d+)?\b', '#', s_clean)
        # Mask proper nouns as X
        sk = re.sub(PROPER_NOUNS, 'X', sk, flags=re.IGNORECASE)
        sk = ' '.join(sk.split())
        skeletons.add(sk)
    return skeletons

def get_h2_skeletons(html):
    h2s = re.findall(r'<h2[^>]*>(.*?)</h2>', html, flags=re.IGNORECASE)
    skeletons = set()
    for h in h2s:
        clean = re.sub(r'<[^>]+>', '', h).strip().lower()
        clean = re.sub(r'\b\d+(?:,\d+)*(?:\.\d+)?\b', '#', clean)
        clean = re.sub(PROPER_NOUNS, 'X', clean, flags=re.IGNORECASE)
        clean = ' '.join(clean.split())
        if clean:
            skeletons.add(clean)
    return skeletons

page_5grams = {}
page_skeletons = {}
page_h2s = {}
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
    page_skeletons[rel] = get_sentence_skeletons(html)
    page_h2s[rel] = get_h2_skeletons(html)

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

# Calculate pairwise sentence skeleton overlap across all 29 pages
all_pages = sorted(list(page_skeletons.keys()))
skeleton_pairs = []
for p1, p2 in itertools.combinations(all_pages, 2):
    s1 = page_skeletons[p1]
    s2 = page_skeletons[p2]
    inter = len(s1.intersection(s2))
    union = len(s1.union(s2))
    sim = (inter / union * 100) if union > 0 else 0
    skeleton_pairs.append((p1, p2, sim, inter, union))
skeleton_pairs.sort(key=lambda x: x[2], reverse=True)

# Calculate pairwise H2 overlap across all 29 pages
h2_pairs = []
for p1, p2 in itertools.combinations(all_pages, 2):
    h1 = page_h2s[p1]
    h2 = page_h2s[p2]
    inter = len(h1.intersection(h2))
    union = len(h1.union(h2))
    sim = (inter / union * 100) if union > 0 else 0
    h2_pairs.append((p1, p2, sim, inter, union))
h2_pairs.sort(key=lambda x: x[2], reverse=True)

# Check thresholds
max_5gram = max([p[2] for p in service_pairs] + [p[2] for p in guide_pairs])
max_skeleton = skeleton_pairs[0][2] if skeleton_pairs else 0
max_h2 = h2_pairs[0][2] if h2_pairs else 0

fail_reasons = []
if max_5gram > 25.0:
    fail_reasons.append(f"Max 5-gram similarity {max_5gram:.2f}% exceeds 25.0% threshold!")
if max_skeleton > 15.0:
    fail_reasons.append(f"Max sentence skeleton similarity {max_skeleton:.2f}% ({skeleton_pairs[0][0]} vs {skeleton_pairs[0][1]}) exceeds 15.0% threshold!")
if max_h2 > 15.0:
    fail_reasons.append(f"Max H2 heading similarity {max_h2:.2f}% ({h2_pairs[0][0]} vs {h2_pairs[0][1]}) exceeds 15.0% threshold!")

def compute_source_hash(root_dir):
    h = hashlib.sha256()
    for p in sorted(glob.glob(os.path.join(root_dir, 'public_html/storage/content/bodies/*/*.html'))):
        with open(p, 'rb') as f:
            h.update(f.read())
    with open(os.path.join(root_dir, 'public_html/storage/content/site-content.json'), 'rb') as f:
        h.update(f.read())
    return h.hexdigest()

rep_source_hash = compute_source_hash(root)
report_path = os.path.join(root, 'docs/repetition-report.md')
with open(report_path, 'w', encoding='utf-8') as out:
    out.write(f"<!-- Generated by tools/generate_repetition_report.py at {datetime.now().strftime('%Y-%m-%d %H:%M:%S')} PKT. Do not hand-edit. -->\n<!-- source-hash: {rep_source_hash} -->\n# Marvelous Travel Services — Content Repetition & Structural Uniqueness Report\n\n")
    out.write(f"**Execution Timestamp:** {datetime.now().strftime('%Y-%m-%d %H:%M:%S')} (PKT / UTC+05:00)\n")
    out.write(f"**Total Content Files Analyzed:** {len(files)} (15 Services + 14 Guides)\n")
    out.write(f"**Peak 5-Gram Service Pair Similarity:** `{service_pairs[0][2]:.2f}%` ({service_pairs[0][0]} vs {service_pairs[0][1]})\n")
    out.write(f"**Peak 5-Gram Guide Pair Similarity:** `{guide_pairs[0][2]:.2f}%` ({guide_pairs[0][0]} vs {guide_pairs[0][1]})\n")
    out.write(f"**Peak Sentence Skeleton Similarity:** `{max_skeleton:.2f}%` ({skeleton_pairs[0][0]} vs {skeleton_pairs[0][1]})\n")
    out.write(f"**Peak H2 Heading Skeleton Similarity:** `{max_h2:.2f}%` ({h2_pairs[0][0]} vs {h2_pairs[0][1]})\n")
    out.write(f"**Compliance Status:** {'FAIL' if fail_reasons else 'PASS'} (All 5-gram <= 25.0%; All Skeletons & H2 <= 15.0%)\n\n")
    out.write("---\n\n")

    out.write("## 1. Top Sentence Skeleton Similarity Pairs (Numbers '#' & Names 'X' Masked)\n\n")
    out.write("| # | Pair 1 | Pair 2 | Skeleton Similarity | Shared Skeletons | Total Union |\n")
    out.write("|---|---|---|:---:|:---:|:---:|\n")
    for i, (p1, p2, sim, inter, union) in enumerate(skeleton_pairs[:10], 1):
        out.write(f"| {i} | `{p1}` | `{p2}` | **{sim:.2f}%** | {inter} | {union} |\n")

    out.write("\n## 2. Top H2 Heading Overlap Pairs\n\n")
    out.write("| # | Pair 1 | Pair 2 | H2 Similarity | Shared Headings | Total Union |\n")
    out.write("|---|---|---|:---:|:---:|:---:|\n")
    for i, (p1, p2, sim, inter, union) in enumerate(h2_pairs[:10], 1):
        out.write(f"| {i} | `{p1}` | `{p2}` | **{sim:.2f}%** | {inter} | {union} |\n")

    out.write("\n## 3. Top 5-Gram Jaccard Similarity (Services)\n\n")
    out.write("| # | Pair 1 | Pair 2 | 5-Gram Similarity | Shared 5-Grams | Total Union |\n")
    out.write("|---|---|---|:---:|:---:|:---:|\n")
    for i, (p1, p2, sim, inter, union) in enumerate(service_pairs[:10], 1):
        out.write(f"| {i} | `{p1}` | `{p2}` | **{sim:.2f}%** | {inter} | {union} |\n")

    out.write("\n## 4. Top 5-Gram Jaccard Similarity (Guides)\n\n")
    out.write("| # | Pair 1 | Pair 2 | 5-Gram Similarity | Shared 5-Grams | Total Union |\n")
    out.write("|---|---|---|:---:|:---:|:---:|\n")
    for i, (p1, p2, sim, inter, union) in enumerate(guide_pairs[:10], 1):
        out.write(f"| {i} | `{p1}` | `{p2}` | **{sim:.2f}%** | {inter} | {union} |\n")

    out.write("\n## 5. Top Repeated Sentences (>= 8 Words)\n\n")
    out.write("| # | Repetition Count | Pages | Sentence Text |\n")
    out.write("|---|:---:|---|---|\n")
    for i, (s, cnt, plist) in enumerate(top_repeated[:15], 1):
        p_str = ", ".join(f"`{p}`" for p in plist)
        out.write(f"| {i} | **{cnt}** | {p_str} | \"{s}\" |\n")

print(f"Report successfully generated at: {report_path}")
print(f"Peak 5-gram: {max_5gram:.2f}%")
print(f"Peak Sentence Skeleton: {max_skeleton:.2f}%")
print(f"Peak H2 Pattern: {max_h2:.2f}%")

if fail_reasons:
    print("\nFATAL ERRORS:")
    for r in fail_reasons:
        print(f"  - ❌ {r}")
    sys.exit(1)

print("\n✓ PASS: All repetition and structural similarity metrics within allowable limits!")
sys.exit(0)
